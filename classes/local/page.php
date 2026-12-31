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

use mod_quiz\quiz_settings;
use moodle_page;
use stdClass;

/**
 * Puts the check in front of a page with questions, or the watch into it.
 *
 * @package   quizaccess_antiai
 * @copyright 2027 Nexterday {@link https://github.com/Nexterday}
 * @author    Nexterday
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class page {
    /** @var string[] Pages that print questions and ask the access rules before they do. */
    private const SCRIPTS = ['/mod/quiz/attempt.php', '/mod/quiz/review.php'];

    /**
     * Whether the current person is checked at all.
     *
     * @param quiz_settings $quizobj
     * @return bool
     */
    public static function applies(quiz_settings $quizobj): bool {
        return !$quizobj->is_preview_user()
            && !has_capability('quizaccess/antiai:exempt', $quizobj->get_context(), null, false);
    }

    /**
     * Called before any question is loaded.
     *
     * @param moodle_page $page
     * @param stdClass $quiz
     * @param \context $context
     */
    public static function setup(moodle_page $page, stdClass $quiz, \context $context): void {
        global $DB, $SCRIPT, $USER;

        if (!in_array($SCRIPT, self::SCRIPTS, true)) {
            return;
        }
        $attemptid = optional_param('attempt', 0, PARAM_INT);
        $attempt = $DB->get_record('quiz_attempts', ['id' => $attemptid, 'quiz' => $quiz->id], 'id, quiz, userid');
        // Teachers who read the attempt of somebody else are not checked.
        if (!$attempt || (int)$attempt->userid !== (int)$USER->id) {
            return;
        }

        $mode = (int)$quiz->antiai_mode;
        $fetched = self::is_fetched();
        if ($fetched) {
            guard::store($attempt, ['kind' => 'fetched', 'detail' => basename($SCRIPT)], $context, time());
        }
        if ($mode === guard::BLOCK && ($fetched || !guard::has_pass((int)$attempt->id, time()))) {
            self::show_gate($page, $attempt, $context);
        }
        self::add_script($page, $attempt, $mode, token::PAGE);
    }

    /** @var string[] Values of Sec-Fetch-Dest that a real top-level page load sends. */
    private const NAVIGATION_DESTS = ['document', 'iframe', 'frame', 'nested-document', 'object', 'embed'];

    /**
     * Whether a script asks for the page in the background instead of a person opening it.
     *
     * An extension can read every page of a quiz this way, with the login of the learner, and never show them. Two signals
     * tell a background request from a real page load, and a script cannot forge either without giving itself away:
     *
     *  - Sec-Fetch-Dest, which the browser sets: a page load is "document", a background fetch is "empty". Sent over HTTPS.
     *  - the Accept header: a page load asks for "text/html", a background fetch sends "*\/*". Sent over HTTP and HTTPS.
     *
     * When neither header looks like a real page load, the request is treated as a background one. A plain navigation always
     * carries at least one of them, so a person is never kept out.
     *
     * @return bool
     */
    public static function is_fetched(): bool {
        $dest = $_SERVER['HTTP_SEC_FETCH_DEST'] ?? '';
        if ($dest !== '') {
            return !in_array($dest, self::NAVIGATION_DESTS, true);
        }
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        return stripos($accept, 'text/html') === false;
    }

    /**
     * Sends the check instead of the questions and ends the request.
     *
     * @param moodle_page $page
     * @param stdClass $attempt
     * @param \context $context
     */
    private static function show_gate(moodle_page $page, stdClass $attempt, \context $context): void {
        global $OUTPUT;

        $page->set_title(get_string('checktitle', 'quizaccess_antiai'));
        $page->set_heading(format_string($page->course->fullname, true, ['context' => $context]));
        $page->activityheader->disable();
        $page->blocks->show_only_fake_blocks();
        self::add_script($page, $attempt, guard::BLOCK, token::GATE);

        echo $OUTPUT->header();
        echo $OUTPUT->render_from_template('quizaccess_antiai/gate', [
            'summaryurl' => (new \moodle_url('/mod/quiz/summary.php', ['attempt' => $attempt->id]))->out(false),
        ]);
        echo $OUTPUT->footer();
        die;
    }

    /**
     * Loads the script with everything it needs, so that its messages do not depend on the connection later.
     *
     * @param moodle_page $page
     * @param stdClass $attempt
     * @param int $mode
     * @param string $source
     */
    private static function add_script(moodle_page $page, stdClass $attempt, int $mode, string $source): void {
        $strings = [];
        foreach (['pageblocked', 'pageoffline'] as $name) {
            $strings[$name] = get_string($name, 'quizaccess_antiai');
        }
        $checktime = get_config('quizaccess_antiai', 'checktime');
        $page->requires->data_for_js('quizaccessAntiai', [
            'attemptid' => (int)$attempt->id,
            'token' => token::create((int)$attempt->id, (int)$attempt->userid, $source, time()),
            'source' => $source,
            'block' => $mode === guard::BLOCK,
            'interval' => guard::INTERVAL * 1000,
            'checktime' => min(15, max(1, $checktime === false ? 3 : (int)$checktime)) * 1000,
            'extensions' => signatures::get('extensions'),
            'elements' => signatures::get('elements'),
            'storage' => signatures::get('storage'),
            'probes' => signatures::get('probes'),
            'strings' => $strings,
        ]);
        $page->requires->js_call_amd('quizaccess_antiai/' . $source, 'init');
    }
}
