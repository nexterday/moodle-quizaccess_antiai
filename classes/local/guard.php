<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace quizaccess_antiai\local;

use quizaccess_antiai\event\extension_detected;
use stdClass;

/**
 * Decides on the server whether an attempt may see questions.
 *
 * An attempt needs a pass. Only the check in front of a page gives the first one, and pages with questions keep it alive by
 * reporting. After a finding the pass is gone, and only a clean check in front of the page brings it back.
 *
 * @package   quizaccess_antiai
 * @copyright 2027 Nexterday {@link https://github.com/Nexterday}
 * @author    Nexterday
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class guard {
    /** @var int The rule is off. */
    public const OFF = 0;

    /** @var int Findings are written down, nothing is blocked. */
    public const RECORD = 1;

    /** @var int Questions are only sent after a clean check. */
    public const BLOCK = 2;

    /** @var int Seconds between two reports of a page with questions. */
    public const INTERVAL = 45;

    /** @var int How long a pass lasts: two reports may get lost before the next page is checked again. */
    public const PASS = 150;

    /** @var string[] Findings that block at once. */
    private const CERTAIN = ['element', 'extension', 'bait', 'probe'];

    /** @var string[] Findings that are written down. Answers without a hand on the page block from the second question on. */
    private const HINTS = ['scripted', 'offer', 'injected', 'foreign', 'fetched', 'storage'];

    /** @var int Rows per attempt for each of the two groups, so that harmless ones cannot use up the room of the others. */
    private const MAX_ROWS = 50;

    /**
     * Whether questions may be sent now.
     *
     * @param int $attemptid
     * @param int $now
     * @return bool
     */
    public static function has_pass(int $attemptid, int $now): bool {
        global $DB;
        $state = $DB->get_record('quizaccess_antiai_state', ['attemptid' => $attemptid]);
        return $state && !$state->blocked && $state->passuntil >= $now;
    }

    /**
     * Takes a report and decides.
     *
     * @param stdClass $attempt id, quiz and userid of the attempt
     * @param int $mode mode of the quiz
     * @param string $source page that reports, see token
     * @param array $findings list of ['kind' => string, 'detail' => string]
     * @param \context $context context of the quiz
     * @param int $now
     * @return bool true if questions may be shown
     */
    public static function report(
        stdClass $attempt,
        int $mode,
        string $source,
        array $findings,
        \context $context,
        int $now
    ): bool {
        global $DB;

        $certain = false;
        foreach ($findings as $finding) {
            if (in_array($finding['kind'], self::CERTAIN, true)) {
                $certain = true;
            } else if (!in_array($finding['kind'], self::HINTS, true)) {
                continue;
            }
            self::store($attempt, $finding, $context, $now);
        }

        $state = self::state($attempt);
        // The check sees no real question, so earlier answers by script must not keep it from ending a block.
        $found = $certain || ($source === token::PAGE && self::has_scripted_answers($attempt, (int)$state->timechecked));
        if ($mode === self::BLOCK && $found) {
            $state->blocked = 1;
            $state->passuntil = 0;
        } else if ($source === token::GATE) {
            $state->blocked = 0;
            $state->passuntil = $now + self::PASS;
            $state->timechecked = $now;
        } else if (!$state->blocked) {
            $state->passuntil = $now + self::PASS;
        }
        $DB->update_record('quizaccess_antiai_state', $state);
        return !$state->blocked;
    }

    /**
     * Whether two or more questions were answered by a script since the last clean check.
     *
     * One question alone can be the work of an assistive tool or of a slow browser.
     *
     * @param stdClass $attempt
     * @param int $since
     * @return bool
     */
    private static function has_scripted_answers(stdClass $attempt, int $since): bool {
        global $DB;
        return $DB->count_records_select(
            'quizaccess_antiai_log',
            'attemptid = :attemptid AND kind = :kind AND timelast > :since',
            ['attemptid' => $attempt->id, 'kind' => 'scripted', 'since' => $since]
        ) >= 2;
    }

    /**
     * The state of an attempt, made when it is asked for first.
     *
     * @param stdClass $attempt
     * @return stdClass
     */
    private static function state(stdClass $attempt): stdClass {
        global $DB;
        $conditions = ['attemptid' => $attempt->id];
        if ($state = $DB->get_record('quizaccess_antiai_state', $conditions)) {
            return $state;
        }
        try {
            $DB->insert_record('quizaccess_antiai_state', $conditions + [
                'quizid' => $attempt->quiz,
                'userid' => $attempt->userid,
            ]);
        } catch (\dml_write_exception $e) {
            // A second window was faster. Its row is read below; if there is none, that call reports the real fault.
            unset($e);
        }
        return $DB->get_record('quizaccess_antiai_state', $conditions, '*', MUST_EXIST);
    }

    /**
     * Writes a finding down, or counts it if it is known already.
     *
     * @param stdClass $attempt
     * @param array $finding
     * @param \context $context
     * @param int $now
     */
    public static function store(stdClass $attempt, array $finding, \context $context, int $now): void {
        global $DB;

        $detail = \core_text::substr(trim(fix_utf8($finding['detail'])), 0, 100);
        $row = ['attemptid' => $attempt->id, 'kind' => $finding['kind'], 'detail' => $detail];
        $known = $DB->get_records('quizaccess_antiai_log', $row, 'id', '*', 0, 1);
        if ($known) {
            $known = reset($known);
            $known->hits++;
            $known->timelast = $now;
            $DB->update_record('quizaccess_antiai_log', $known);
            return;
        }

        $group = in_array($finding['kind'], self::CERTAIN, true) ? self::CERTAIN : self::HINTS;
        [$insql, $params] = $DB->get_in_or_equal($group, SQL_PARAMS_NAMED);
        $select = "attemptid = :attemptid AND kind $insql";
        $params['attemptid'] = $attempt->id;
        if ($DB->count_records_select('quizaccess_antiai_log', $select, $params) >= self::MAX_ROWS) {
            return;
        }
        $DB->insert_record('quizaccess_antiai_log', $row + [
            'quizid' => $attempt->quiz,
            'userid' => $attempt->userid,
            'hits' => 1,
            'timecreated' => $now,
            'timelast' => $now,
        ]);
        extension_detected::create([
            'context' => $context,
            'objectid' => $attempt->id,
            'relateduserid' => $attempt->userid,
            'other' => ['quizid' => (int)$attempt->quiz, 'kind' => $finding['kind']],
        ])->trigger();
    }
}
