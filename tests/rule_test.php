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

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use mod_quiz\quiz_settings;
use quizaccess_antiai\local\guard;
use quizaccess_antiai\local\page;
use quizaccess_antiai\local\signatures;
use quizaccess_antiai\local\token;
use quizaccess_antiai\privacy\provider;

#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_antiai::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_antiai\local\page::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_antiai\local\signatures::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_antiai\task\cleanup::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_antiai\privacy\provider::class)]
/**
 * Tests of the setting, its copy, the clean-up and the data of learners.
 *
 * @package   quizaccess_antiai
 * @copyright 2027 Nexterday {@link https://github.com/Nexterday}
 * @author    Nexterday
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \quizaccess_antiai
 * @covers    \quizaccess_antiai\local\page
 * @covers    \quizaccess_antiai\local\signatures
 * @covers    \quizaccess_antiai\task\cleanup
 * @covers    \quizaccess_antiai\privacy\provider
 */
final class rule_test extends \advanced_testcase {
    /** @var \stdClass The quiz. */
    private \stdClass $quiz;

    /** @var \stdClass The learner. */
    private \stdClass $student;

    /** @var \stdClass The attempt of the learner. */
    private \stdClass $attempt;

    /** @var \context_module Context of the quiz. */
    private \context_module $context;

    /**
     * A quiz that blocks, with one open attempt.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $this->student = $generator->create_and_enrol($course);
        $this->quiz = $generator->create_module('quiz', [
            'course' => $course->id,
            'sumgrades' => 1,
            'grade' => 10,
            'antiai_mode' => guard::BLOCK,
        ]);
        $this->context = \context_module::instance($this->quiz->cmid);
        $questions = $generator->get_plugin_generator('core_question');
        $category = $questions->create_question_category(['contextid' => $this->context->id]);
        quiz_add_quiz_question($questions->create_question('truefalse', null, ['category' => $category->id])->id, $this->quiz);
        quiz_settings::create($this->quiz->id)->get_grade_calculator()->recompute_quiz_sumgrades();
        $this->setUser($this->student);
        $attempt = $generator->get_plugin_generator('mod_quiz')->create_attempt($this->quiz->id, $this->student->id);
        $this->attempt = (object)['id' => (int)$attempt->id, 'quiz' => $this->quiz->id, 'userid' => $this->student->id];
    }

    /**
     * Writes one finding of the learner.
     */
    private function add_finding(): void {
        $findings = [['kind' => 'element', 'detail' => 'A & B']];
        guard::report($this->attempt, guard::BLOCK, token::PAGE, $findings, $this->context, time());
    }

    public function test_setting_is_saved_changed_and_kept(): void {
        global $DB;
        $mode = fn() => $DB->get_field('quizaccess_antiai', 'mode', ['quizid' => $this->quiz->id]);
        $this->assertEquals(guard::BLOCK, $mode());
        \quizaccess_antiai::save_settings((object)['id' => $this->quiz->id]);
        $this->assertEquals(guard::BLOCK, $mode());
        \quizaccess_antiai::save_settings((object)['id' => $this->quiz->id, 'antiai_mode' => 1]);
        $this->assertEquals(guard::RECORD, $mode());
        \quizaccess_antiai::save_settings((object)['id' => $this->quiz->id, 'antiai_mode' => 0]);
        $this->assertFalse($mode());
        $this->assertNull(\quizaccess_antiai::make(quiz_settings::create($this->quiz->id), time(), false));
    }

    public function test_who_is_checked(): void {
        global $DB;
        $quizobj = quiz_settings::create($this->quiz->id, $this->student->id);
        $this->assertTrue(page::applies($quizobj));
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'student']);
        assign_capability('quizaccess/antiai:exempt', CAP_ALLOW, $roleid, $this->context->id);
        $this->assertFalse(page::applies(quiz_settings::create($this->quiz->id, $this->student->id)));
        $this->setAdminUser();
        $this->assertFalse(page::applies(quiz_settings::create($this->quiz->id)));
    }

    public function test_copy_of_a_quiz_keeps_the_setting(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
        $this->setAdminUser();
        $this->add_finding();
        $admin = get_admin()->id;
        $backup = new \backup_controller(
            \backup::TYPE_1ACTIVITY,
            $this->quiz->cmid,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $admin
        );
        $backup->execute_plan();
        $id = $backup->get_backupid();
        $backup->destroy();
        $restore = new \restore_controller(
            $id,
            $this->quiz->course,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $admin,
            \backup::TARGET_CURRENT_ADDING
        );
        $restore->execute_precheck();
        $restore->execute_plan();
        $restore->destroy();
        $this->assertEquals(2, $DB->count_records('quizaccess_antiai', ['mode' => guard::BLOCK]));
        $this->assertEquals(1, $DB->count_records('quizaccess_antiai_log'));
    }

    public function test_background_requests_are_recognised(): void {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? null;
        unset($_SERVER['HTTP_SEC_FETCH_DEST'], $_SERVER['HTTP_ACCEPT']);
        // Over HTTPS the browser sends Sec-Fetch-Dest.
        $_SERVER['HTTP_SEC_FETCH_DEST'] = 'document';
        $this->assertFalse(page::is_fetched());
        $_SERVER['HTTP_SEC_FETCH_DEST'] = 'empty';
        $this->assertTrue(page::is_fetched());
        unset($_SERVER['HTTP_SEC_FETCH_DEST']);
        // Over plain HTTP it does not, so the Accept header decides: a page load asks for HTML.
        $_SERVER['HTTP_ACCEPT'] = 'text/html,application/xhtml+xml,*/*;q=0.8';
        $this->assertFalse(page::is_fetched());
        $_SERVER['HTTP_ACCEPT'] = '*/*';
        $this->assertTrue(page::is_fetched());
        $_SERVER['HTTP_ACCEPT'] = $accept ?? '';
        if ($accept === null) {
            unset($_SERVER['HTTP_ACCEPT']);
        }
    }

    public function test_deleting_the_quiz_leaves_nothing(): void {
        global $DB;
        $this->add_finding();
        \quizaccess_antiai::delete_settings((object)['id' => $this->quiz->id]);
        foreach (['', '_log', '_state'] as $end) {
            $this->assertEquals(0, $DB->count_records('quizaccess_antiai' . $end));
        }
    }

    public function test_cleanup(): void {
        global $DB;
        $this->add_finding();
        $task = new task\cleanup();
        $this->assertNotEmpty($task->get_name());
        $task->execute();
        $this->assertEquals(1, $DB->count_records('quizaccess_antiai_log'));
        $DB->set_field('quizaccess_antiai_log', 'timelast', time() - 181 * DAYSECS);
        $task->execute();
        $this->assertEquals(0, $DB->count_records('quizaccess_antiai_log'));
        $this->assertEquals(1, $DB->count_records('quizaccess_antiai_state'));
        $DB->delete_records('quiz_attempts');
        $task->execute();
        $this->assertEquals(0, $DB->count_records('quizaccess_antiai_state'));
    }

    public function test_faulty_signatures_are_left_out(): void {
        set_config('storage', "cr\n\ncrowdly\r\ncrowdly", 'quizaccess_antiai');
        $this->assertSame(['crowdly'], signatures::get('storage'));
        $id = str_repeat('a', 32);
        // With no override the current defaults are returned: Crowdly and the AI assistants.
        unset_config('extensions', 'quizaccess_antiai');
        $this->assertSame([
            'idipjdgkafkkbklacjonnhkammdpigol',
            'pninphncmkphpjgfffammoenglghcjii',
            'mhnlakgilnojmhinhkckjpncpbhabphi',
            'eanggfilgoajaocelnaflolkadkeghjp',
            'ddlbpiadoechcolndfeaonajmngmhblj',
        ], signatures::get('extensions'));
        set_config('extensions', "$id\n{71a7747e-7733-4548-8096-dc512a2337c7}\n$id", 'quizaccess_antiai');
        $this->assertSame([$id], signatures::get('extensions'));
        set_config('probes', "$id/icon.png\nhttps://example.com/x\n$id\n", 'quizaccess_antiai');
        $this->assertSame(["$id/icon.png"], signatures::get('probes'));
        set_config('elements', '', 'quizaccess_antiai');
        $this->assertSame([], signatures::get('elements'));
    }

    public function test_privacy(): void {
        global $DB;
        $this->add_finding();
        $this->assertEquals([$this->context->id], provider::get_contexts_for_userid($this->student->id)->get_contextids());
        $userlist = new userlist($this->context, 'quizaccess_antiai');
        provider::get_users_in_context($userlist);
        $this->assertEquals([$this->student->id], $userlist->get_userids());

        $contexts = new approved_contextlist($this->student, 'quizaccess_antiai', [$this->context->id]);
        provider::export_user_data($contexts);
        $data = writer::with_context($this->context)->get_data([get_string('pluginname', 'quizaccess_antiai')]);
        $this->assertSame('A & B', $data->findings[0]->detail);

        provider::delete_data_for_users(new approved_userlist($this->context, 'quizaccess_antiai', [get_admin()->id]));
        $this->assertEquals(1, $DB->count_records('quizaccess_antiai_log'));
        provider::delete_data_for_user($contexts);
        $this->assertEquals(0, $DB->count_records('quizaccess_antiai_log'));
        $this->add_finding();
        provider::delete_data_for_all_users_in_context($this->context);
        $this->assertEquals(0, $DB->count_records('quizaccess_antiai_state'));
    }

    public function test_every_text_of_the_provider_exists(): void {
        $collection = provider::get_metadata(new \core_privacy\local\metadata\collection('quizaccess_antiai'));
        foreach ($collection->get_collection() as $item) {
            foreach (array_merge([$item->get_summary()], array_values($item->get_privacy_fields())) as $key) {
                $this->assertTrue(get_string_manager()->string_exists($key, 'quizaccess_antiai'), $key);
            }
        }
    }
}
