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

/**
 * Restore of the setting of a quiz.
 *
 * @package   quizaccess_antiai
 * @copyright 2027 Nexterday {@link https://github.com/Nexterday}
 * @author    Nexterday
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/quiz/backup/moodle2/restore_mod_quiz_access_subplugin.class.php');

/**
 * Brings the setting of the rule back with a quiz.
 *
 * @package   quizaccess_antiai
 * @copyright 2027 Nexterday {@link https://github.com/Nexterday}
 * @author    Nexterday
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_quizaccess_antiai_subplugin extends restore_mod_quiz_access_subplugin {
    /**
     * Where the setting is in the backup.
     *
     * @return restore_path_element[]
     */
    protected function define_quiz_subplugin_structure() {
        return [new restore_path_element('quizaccess_antiai', $this->get_pathfor('/quizaccess_antiai'))];
    }

    /**
     * Saves the setting for the new quiz. A backup file can be edited, so only known values are taken.
     *
     * @param array $data the setting from the backup
     */
    public function process_quizaccess_antiai($data) {
        global $DB;
        $mode = (int)($data['mode'] ?? 0);
        if (in_array($mode, [1, 2], true)) {
            $DB->insert_record('quizaccess_antiai', ['quizid' => $this->get_new_parentid('quiz'), 'mode' => $mode]);
        }
    }
}
