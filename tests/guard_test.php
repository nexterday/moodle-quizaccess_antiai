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

use mod_quiz\quiz_settings;
use quizaccess_antiai\event\extension_detected;
use quizaccess_antiai\local\guard;
use quizaccess_antiai\local\token;

#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_antiai\local\guard::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_antiai\event\extension_detected::class)]
/**
 * Tests of the decision whether questions may be shown.
 *
 * @package   quizaccess_antiai
 * @copyright 2027 Nexterday {@link https://github.com/Nexterday}
 * @author    Nexterday
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \quizaccess_antiai\local\guard
 * @covers    \quizaccess_antiai\event\extension_detected
 */
final class guard_test extends \advanced_testcase {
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
     * Sends a report.
     *
     * @param string $source
     * @param array $findings kind => detail
     * @param int $now
     * @param int $mode
     * @return bool
     */
    private function report(string $source, array $findings, int $now, int $mode = guard::BLOCK): bool {
        $list = array_map(fn($finding) => ['kind' => $finding[0], 'detail' => $finding[1]], $findings);
        return guard::report($this->attempt, $mode, $source, $list, $this->context, $now);
    }

    public function test_pass_needs_a_clean_check_and_ends(): void {
        $this->assertFalse(guard::has_pass($this->attempt->id, 1000));
        $this->assertTrue($this->report(token::GATE, [], 1000));
        $this->assertTrue(guard::has_pass($this->attempt->id, 1000 + guard::PASS));
        $this->assertFalse(guard::has_pass($this->attempt->id, 1001 + guard::PASS));
        $this->assertTrue($this->report(token::PAGE, [], 1100));
        $this->assertTrue(guard::has_pass($this->attempt->id, 1100 + guard::PASS));
    }

    public function test_only_the_check_ends_a_block(): void {
        $this->report(token::GATE, [], 1000);
        $this->assertFalse($this->report(token::PAGE, [['element', '[id^="crowdly"]']], 1010));
        $this->assertFalse(guard::has_pass($this->attempt->id, 1010));
        $this->assertFalse($this->report(token::PAGE, [], 1020));
        $this->assertFalse($this->report(token::GATE, [['bait', 'answered']], 1030));
        $this->assertTrue($this->report(token::GATE, [], 1040));
        $this->assertTrue(guard::has_pass($this->attempt->id, 1040));
    }

    public function test_two_answers_by_script_block(): void {
        $this->report(token::GATE, [], 1000);
        $this->assertTrue($this->report(token::PAGE, [['scripted', 'question-1-1']], 1010));
        $this->assertTrue($this->report(token::PAGE, [['scripted', 'question-1-1']], 1020));
        $this->assertFalse($this->report(token::PAGE, [['scripted', 'question-1-2']], 1030));
        // The same two findings do not count again after a clean check.
        $this->assertTrue($this->report(token::GATE, [], 1040));
        $this->assertTrue($this->report(token::PAGE, [], 1050));
    }

    public function test_hints_and_unknown_kinds_do_not_block(): void {
        global $DB;
        $findings = [['foreign', 'moz-extension://x'], ['storage', 'crowdly-cache'], ['nonsense', 'x']];
        $this->assertTrue($this->report(token::GATE, $findings, 1000));
        $this->assertEquals(2, $DB->count_records('quizaccess_antiai_log'));
    }

    public function test_record_mode_never_blocks(): void {
        global $DB;
        $this->assertTrue($this->report(token::PAGE, [['element', 'x']], 1000, guard::RECORD));
        $this->assertEquals(1, $DB->count_records('quizaccess_antiai_log', ['kind' => 'element']));
    }

    public function test_harmless_findings_leave_room_for_the_others(): void {
        global $DB;
        for ($i = 0; $i < 60; $i++) {
            $this->report(token::PAGE, [['foreign', 'moz-extension://' . $i]], 1000);
        }
        $this->assertEquals(50, $DB->count_records('quizaccess_antiai_log'));
        $this->assertFalse($this->report(token::PAGE, [['element', str_repeat('é', 300)]], 1000));
        $this->assertEquals(100, \core_text::strlen($DB->get_field('quizaccess_antiai_log', 'detail', ['kind' => 'element'])));
    }

    public function test_event_comes_once_for_each_finding(): void {
        $sink = $this->redirectEvents();
        $this->report(token::PAGE, [['element', 'x']], 1000);
        $this->report(token::PAGE, [['element', 'x']], 1010);
        $events = array_filter($sink->get_events(), fn($event) => $event instanceof extension_detected);
        $this->assertCount(1, $events);
        $event = reset($events);
        $this->assertEquals($this->context->id, $event->contextid);
        $this->assertEquals($this->student->id, $event->relateduserid);
        $this->assertStringContainsString('element', $event->get_description());
    }
}
