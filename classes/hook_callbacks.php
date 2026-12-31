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

namespace quizaccess_antiai;

use core\hook\output\before_http_headers;
use mod_quiz\quiz_settings;
use quizaccess_antiai\local\guard;
use quizaccess_antiai\local\page;

/**
 * Covers the window with a single question of a review: Moodle does not ask the access rules there.
 *
 * @package   quizaccess_antiai
 * @copyright 2027 Nexterday {@link https://github.com/Nexterday}
 * @author    Nexterday
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * Leads to the review page, where the check runs, as long as there is no pass.
     *
     * This runs on every page of the site, so it leaves at once everywhere else.
     *
     * @param before_http_headers $hook
     */
    public static function before_http_headers(before_http_headers $hook): void {
        global $DB, $SCRIPT, $USER;

        if ($SCRIPT !== '/mod/quiz/reviewquestion.php') {
            return;
        }
        $attemptid = optional_param('attempt', 0, PARAM_INT);
        $attempt = $DB->get_record('quiz_attempts', ['id' => $attemptid, 'userid' => $USER->id], 'id, quiz');
        if (!$attempt) {
            return;
        }
        $quizobj = quiz_settings::create((int)$attempt->quiz, (int)$USER->id);
        $mode = (int)($quizobj->get_quiz()->antiai_mode ?? guard::OFF);
        $open = !page::is_fetched() && guard::has_pass((int)$attempt->id, time());
        if ($mode === guard::BLOCK && !$open && page::applies($quizobj)) {
            redirect($quizobj->review_url($attempt->id));
        }
    }
}
