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

namespace quizaccess_antiai\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use mod_quiz\quiz_settings;
use quizaccess_antiai\local\guard;
use quizaccess_antiai\local\token;

/**
 * Receives the report of a page and answers whether questions may be shown.
 *
 * @package   quizaccess_antiai
 * @copyright 2027 Nexterday {@link https://github.com/Nexterday}
 * @author    Nexterday
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class report extends external_api {
    /** @var int Findings that are read from one report. */
    private const MAX_FINDINGS = 20;

    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'attemptid' => new external_value(PARAM_INT, 'Attempt of the current user'),
            'token' => new external_value(PARAM_ALPHANUMEXT, 'Token of the page'),
            'source' => new external_value(PARAM_ALPHA, 'gate or page'),
            'findings' => new external_multiple_structure(new external_single_structure([
                'kind' => new external_value(PARAM_ALPHA, 'Kind of the finding'),
                'detail' => new external_value(PARAM_RAW, 'Selector, name or slot'),
            ]), 'What was found', VALUE_DEFAULT, []),
        ]);
    }

    /**
     * Takes the report.
     *
     * @param int $attemptid
     * @param string $token
     * @param string $source
     * @param array $findings
     * @return array
     */
    public static function execute(int $attemptid, string $token, string $source, array $findings = []): array {
        global $DB, $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'attemptid' => $attemptid,
            'token' => $token,
            'source' => $source,
            'findings' => $findings,
        ]);
        $now = time();
        $userid = (int)$USER->id;
        $attempt = $DB->get_record(
            'quiz_attempts',
            ['id' => $params['attemptid'], 'userid' => $userid],
            'id, quiz, userid',
            MUST_EXIST
        );
        $quizobj = quiz_settings::create((int)$attempt->quiz, $userid);
        self::validate_context($quizobj->get_context());
        if (!token::is_valid($params['token'], (int)$attempt->id, $userid, $params['source'], $now)) {
            throw new \moodle_exception('invalidtoken', 'quizaccess_antiai');
        }

        $mode = (int)($quizobj->get_quiz()->antiai_mode ?? guard::OFF);
        // The teacher may have switched the rule off while the page was open.
        $allowed = $mode === guard::OFF || guard::report(
            $attempt,
            $mode,
            $params['source'],
            array_slice($params['findings'], 0, self::MAX_FINDINGS),
            $quizobj->get_context(),
            $now
        );
        return ['allowed' => $allowed];
    }

    /**
     * Return value.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'allowed' => new external_value(PARAM_BOOL, 'Whether questions may be shown'),
        ]);
    }
}
