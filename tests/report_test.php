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
use quizaccess_antiai\external\report;
use quizaccess_antiai\local\guard;
use quizaccess_antiai\local\token;

#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_antiai\external\report::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_antiai\local\token::class)]
/**
 * Tests of the web service.
 *
 * @package   quizaccess_antiai
 * @copyright 2027 Nexterday {@link https://github.com/Nexterday}
 * @author    Nexterday
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \quizaccess_antiai\external\report
 * @covers    \quizaccess_antiai\local\token
 */
final class report_test extends \advanced_testcase {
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
     * Makes a token of the learner.
     *
     * @param string $source
     * @param int|null $time
     * @return string
     */
    private function token(string $source, ?int $time = null): string {
        return token::create($this->attempt->id, (int)$this->student->id, $source, $time ?? time());
    }

    public function test_clean_and_blocked(): void {
        $this->assertTrue(report::execute($this->attempt->id, $this->token('gate'), 'gate')['allowed']);
        $this->assertTrue(guard::has_pass($this->attempt->id, time()));
        $findings = [['kind' => 'element', 'detail' => '<b>x']];
        $result = report::execute($this->attempt->id, $this->token('page'), 'page', $findings);
        $this->assertFalse(\core_external\external_api::clean_returnvalue(report::execute_returns(), $result)['allowed']);
    }

    public function test_switched_off_meanwhile(): void {
        global $DB;
        $DB->delete_records('quizaccess_antiai');
        $findings = [['kind' => 'element', 'detail' => 'x']];
        $this->assertTrue(report::execute($this->attempt->id, $this->token('page'), 'page', $findings)['allowed']);
        $this->assertEquals(0, $DB->count_records('quizaccess_antiai_log'));
    }

    public function test_page_cannot_pretend_to_be_the_check(): void {
        $this->expectExceptionMessage(get_string('invalidtoken', 'quizaccess_antiai'));
        report::execute($this->attempt->id, $this->token('page'), 'gate');
    }

    public function test_old_token(): void {
        $this->expectExceptionMessage(get_string('invalidtoken', 'quizaccess_antiai'));
        report::execute($this->attempt->id, $this->token('gate', time() - HOURSECS), 'gate');
    }

    public function test_attempt_of_somebody_else(): void {
        $other = $this->getDataGenerator()->create_and_enrol(get_course($this->quiz->course));
        $token = $this->token('gate');
        $this->setUser($other);
        $this->expectException(\dml_missing_record_exception::class);
        report::execute($this->attempt->id, $token, 'gate');
    }
}
