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

namespace quizaccess_antiai\task;

/**
 * Deletes findings that are too old, and everything that belongs to deleted attempts.
 *
 * @package   quizaccess_antiai
 * @copyright 2027 Nexterday {@link https://github.com/Nexterday}
 * @author    Nexterday
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cleanup extends \core\task\scheduled_task {
    #[\Override]
    public function get_name() {
        return get_string('taskcleanup', 'quizaccess_antiai');
    }

    #[\Override]
    public function execute() {
        global $DB;

        $retention = (int)get_config('quizaccess_antiai', 'retention');
        if ($retention > 0) {
            $DB->delete_records_select('quizaccess_antiai_log', 'timelast < ?', [time() - $retention]);
        }
        foreach (['quizaccess_antiai_log', 'quizaccess_antiai_state'] as $table) {
            $DB->delete_records_select($table, 'attemptid NOT IN (SELECT id FROM {quiz_attempts})');
        }
    }
}
