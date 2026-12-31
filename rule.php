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

use mod_quiz\local\access_rule_base;
use mod_quiz\quiz_settings;
use quizaccess_antiai\local\guard;
use quizaccess_antiai\local\page;

/**
 * Keeps questions on the server until the browser has been checked for Crowdly.
 *
 * @package   quizaccess_antiai
 * @copyright 2027 Nexterday {@link https://github.com/Nexterday}
 * @author    Nexterday
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class quizaccess_antiai extends access_rule_base {
    #[\Override]
    public static function make(quiz_settings $quizobj, $timenow, $canignoretimelimits) {
        return empty($quizobj->get_quiz()->antiai_mode) ? null : new self($quizobj, $timenow);
    }

    /**
     * Whether questions are held back in this quiz.
     *
     * @return bool
     */
    private function blocks(): bool {
        return (int)$this->quiz->antiai_mode === guard::BLOCK;
    }

    #[\Override]
    public function description() {
        return get_string($this->blocks() ? 'descriptionblock' : 'descriptionrecord', 'quizaccess_antiai');
    }

    #[\Override]
    public function prevent_access() {
        // The Moodle App fetches questions through web services, where no check can run.
        if (defined('WS_SERVER') && WS_SERVER && $this->blocks() && page::applies($this->quizobj)) {
            return get_string('browseronly', 'quizaccess_antiai');
        }
        return false;
    }

    #[\Override]
    public function setup_attempt_page($page) {
        if (page::applies($this->quizobj)) {
            page::setup($page, $this->quiz, $this->quizobj->get_context());
        }
    }

    #[\Override]
    public static function add_settings_form_fields(mod_quiz_mod_form $quizform, MoodleQuickForm $mform) {
        $mform->addElement('select', 'antiai_mode', get_string('mode', 'quizaccess_antiai'), [
            guard::OFF => get_string('modeoff', 'quizaccess_antiai'),
            guard::RECORD => get_string('moderecord', 'quizaccess_antiai'),
            guard::BLOCK => get_string('modeblock', 'quizaccess_antiai'),
        ]);
        $mform->addHelpButton('antiai_mode', 'mode', 'quizaccess_antiai');
        $mform->setDefault('antiai_mode', guard::OFF);
    }

    #[\Override]
    public static function save_settings($quiz) {
        global $DB;
        // Without the field (web services, other plugins) the setting stays as it is.
        if (!isset($quiz->antiai_mode)) {
            return;
        }
        $mode = min(guard::BLOCK, max(guard::OFF, (int)$quiz->antiai_mode));
        $existing = $DB->get_record('quizaccess_antiai', ['quizid' => $quiz->id]);
        if ($mode === guard::OFF) {
            $DB->delete_records('quizaccess_antiai', ['quizid' => $quiz->id]);
        } else if ($existing) {
            $DB->update_record('quizaccess_antiai', ['id' => $existing->id, 'mode' => $mode]);
        } else {
            $DB->insert_record('quizaccess_antiai', ['quizid' => $quiz->id, 'mode' => $mode]);
        }
    }

    #[\Override]
    public static function delete_settings($quiz) {
        global $DB;
        foreach (['quizaccess_antiai', 'quizaccess_antiai_log', 'quizaccess_antiai_state'] as $table) {
            $DB->delete_records($table, ['quizid' => $quiz->id]);
        }
    }

    #[\Override]
    public static function get_settings_sql($quizid) {
        return [
            'antiai.mode AS antiai_mode',
            'LEFT JOIN {quizaccess_antiai} antiai ON antiai.quizid = quiz.id',
            [],
        ];
    }
}
