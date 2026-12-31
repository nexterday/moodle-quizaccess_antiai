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
 * Site settings of the rule.
 *
 * @package   quizaccess_antiai
 * @copyright 2027 Nexterday {@link https://github.com/Nexterday}
 * @author    Nexterday
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    foreach (['extensions', 'elements', 'storage', 'probes'] as $name) {
        $settings->add(new admin_setting_configtextarea(
            'quizaccess_antiai/' . $name,
            get_string($name, 'quizaccess_antiai'),
            get_string($name . '_desc', 'quizaccess_antiai'),
            \quizaccess_antiai\local\signatures::DEFAULTS[$name],
            PARAM_RAW
        ));
    }
    $settings->add(new admin_setting_configduration(
        'quizaccess_antiai/checktime',
        get_string('checktime', 'quizaccess_antiai'),
        get_string('checktime_desc', 'quizaccess_antiai'),
        3,
        1
    ));
    $settings->add(new admin_setting_configduration(
        'quizaccess_antiai/retention',
        get_string('retention', 'quizaccess_antiai'),
        get_string('retention_desc', 'quizaccess_antiai'),
        180 * DAYSECS,
        DAYSECS
    ));
}
