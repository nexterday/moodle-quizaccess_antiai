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

namespace quizaccess_antiai\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * What the rule stores about learners.
 *
 * @package   quizaccess_antiai
 * @copyright 2027 Nexterday {@link https://github.com/Nexterday}
 * @author    Nexterday
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /** @var string[] Tables with data of learners. */
    private const TABLES = ['quizaccess_antiai_log', 'quizaccess_antiai_state'];

    #[\Override]
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('quizaccess_antiai_log', [
            'attemptid' => 'privacy:metadata:attemptid',
            'quizid' => 'privacy:metadata:quizid',
            'userid' => 'privacy:metadata:userid',
            'kind' => 'privacy:metadata:kind',
            'detail' => 'privacy:metadata:detail',
            'hits' => 'privacy:metadata:hits',
            'timecreated' => 'privacy:metadata:timecreated',
            'timelast' => 'privacy:metadata:timelast',
        ], 'privacy:metadata:log');
        $collection->add_database_table('quizaccess_antiai_state', [
            'attemptid' => 'privacy:metadata:attemptid',
            'quizid' => 'privacy:metadata:quizid',
            'userid' => 'privacy:metadata:userid',
            'blocked' => 'privacy:metadata:blocked',
            'passuntil' => 'privacy:metadata:passuntil',
            'timechecked' => 'privacy:metadata:timechecked',
        ], 'privacy:metadata:state');
        return $collection;
    }

    #[\Override]
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        foreach (self::TABLES as $table) {
            $contextlist->add_from_sql(
                "SELECT ctx.id
                   FROM {context} ctx
                   JOIN {course_modules} cm ON cm.id = ctx.instanceid AND ctx.contextlevel = :level
                   JOIN {modules} m ON m.id = cm.module AND m.name = 'quiz'
                   JOIN {" . $table . "} t ON t.quizid = cm.instance
                  WHERE t.userid = :userid",
                ['level' => CONTEXT_MODULE, 'userid' => $userid]
            );
        }
        return $contextlist;
    }

    #[\Override]
    public static function get_users_in_context(userlist $userlist) {
        $quizid = self::quizid($userlist->get_context());
        if ($quizid) {
            foreach (self::TABLES as $table) {
                $sql = "SELECT userid FROM {" . $table . "} WHERE quizid = :quizid";
                $userlist->add_from_sql('userid', $sql, ['quizid' => $quizid]);
            }
        }
    }

    #[\Override]
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;

        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if (!$quizid = self::quizid($context)) {
                continue;
            }
            $conditions = ['quizid' => $quizid, 'userid' => $userid];
            $findings = array_map(fn($row) => (object)[
                'attemptid' => $row->attemptid,
                'kind' => $row->kind,
                'detail' => $row->detail,
                'hits' => $row->hits,
                'timecreated' => transform::datetime($row->timecreated),
                'timelast' => transform::datetime($row->timelast),
            ], array_values($DB->get_records('quizaccess_antiai_log', $conditions, 'id')));
            $states = array_map(fn($row) => (object)[
                'attemptid' => $row->attemptid,
                'blocked' => transform::yesno($row->blocked),
                'passuntil' => $row->passuntil ? transform::datetime($row->passuntil) : null,
                'timechecked' => $row->timechecked ? transform::datetime($row->timechecked) : null,
            ], array_values($DB->get_records('quizaccess_antiai_state', $conditions, 'id')));
            if ($findings || $states) {
                writer::with_context($context)->export_data(
                    [get_string('pluginname', 'quizaccess_antiai')],
                    (object)['findings' => $findings, 'states' => $states]
                );
            }
        }
    }

    #[\Override]
    public static function delete_data_for_all_users_in_context(\context $context) {
        if ($quizid = self::quizid($context)) {
            self::delete($quizid);
        }
    }

    #[\Override]
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        foreach ($contextlist->get_contexts() as $context) {
            if ($quizid = self::quizid($context)) {
                self::delete($quizid, [$contextlist->get_user()->id]);
            }
        }
    }

    #[\Override]
    public static function delete_data_for_users(approved_userlist $userlist) {
        $quizid = self::quizid($userlist->get_context());
        if ($quizid && $userlist->get_userids()) {
            self::delete($quizid, $userlist->get_userids());
        }
    }

    /**
     * Deletes the data of a quiz.
     *
     * @param int $quizid
     * @param int[]|null $userids only these people, or everybody
     */
    private static function delete(int $quizid, ?array $userids = null): void {
        global $DB;

        $select = 'quizid = :quizid';
        $params = ['quizid' => $quizid];
        if ($userids !== null) {
            [$insql, $inparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
            $select .= " AND userid $insql";
            $params += $inparams;
        }
        foreach (self::TABLES as $table) {
            $DB->delete_records_select($table, $select, $params);
        }
    }

    /**
     * The quiz of a context.
     *
     * @param \context $context
     * @return int 0 if the context does not belong to a quiz
     */
    private static function quizid(\context $context): int {
        if (!$context instanceof \context_module) {
            return 0;
        }
        $cm = get_coursemodule_from_id('quiz', $context->instanceid);
        return $cm ? (int)$cm->instance : 0;
    }
}
