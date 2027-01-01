<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace quizaccess_pace;

use mod_quiz\quiz_attempt;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use quizaccess_pace\local\observer;
use quizaccess_pace\local\time_store;
use quizaccess_pace\task\cleanup;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/quiz/accessrule/pace/tests/fixtures/pace_testcase.php');

/**
 * Tests of the stored times and of everything that saves an attempt.
 *
 * @package    quizaccess_pace
 * @category   test
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(time_store::class)]
#[CoversClass(observer::class)]
#[CoversClass(cleanup::class)]
final class time_store_test extends pace_testcase {
    /**
     * Texts a browser may send and what is read from them.
     *
     * @return array
     */
    public static function parse_provider(): array {
        return [
            'one question' => ['1:35:2', [1 => [35, 2]]],
            'two questions' => ['1:35:2,12:60:1', [1 => [35, 2], 12 => [60, 1]]],
            'nothing' => ['', []],
            'line break at the end' => ["1:35:2\n", []],
            'negative' => ['1:-5:1', []],
            'script' => ['<script>', []],
            'comma at the end' => ['1:35:2,', []],
            'too long' => [str_repeat('1:1:1,', 2000) . '1:1:1', []],
        ];
    }

    /**
     * Only the exact form is read.
     *
     * @param string $sent text of the browser
     * @param array $expected slot => [seconds, visits]
     */
    #[DataProvider('parse_provider')]
    public function test_parse(string $sent, array $expected): void {
        $this->assertSame($expected, time_store::parse($sent));
    }

    public function test_repeated_and_late_saves_count_once(): void {
        $attempt = $this->start_attempt($this->create_quiz());
        $now = $attempt->timestart + 300;
        time_store::record($attempt, '1:100:1', $now);
        time_store::record($attempt, '1:100:1', $now);
        time_store::record($attempt, '1:60:1,2:20:1', $now);
        $this->assertSame([1 => [100, 1], 2 => [20, 1]], time_store::get($attempt->id));
    }

    public function test_never_more_than_the_time_since_the_start(): void {
        $attempt = $this->start_attempt($this->create_quiz());
        time_store::record($attempt, '1:500:1,2:900:1', $attempt->timestart + 600);
        $this->assertSame([1 => [500, 1], 2 => [130, 1]], time_store::get($attempt->id));
        time_store::record($attempt, '2:9999999:2', $attempt->timestart + 600);
        $this->assertSame([130, 2], time_store::get($attempt->id)[2]);
    }

    public function test_questions_of_other_quizzes_are_ignored(): void {
        $attempt = $this->start_attempt($this->create_quiz());
        time_store::record($attempt, '7:10:1,0:10:1', $attempt->timestart + 60);
        $this->assertSame([], time_store::get($attempt->id));
    }

    /**
     * The ways of saving an attempt that core offers on a page.
     *
     * @return array
     */
    public static function saving_provider(): array {
        return [
            'next page' => [false, false, 60],
            'submitting' => [true, false, 60],
            'end of the time' => [false, true, 1800],
            'autosave' => [null, false, 60],
        ];
    }

    /**
     * The times arrive with every normal way of saving, after the quiz has committed its own changes.
     *
     * @param bool|null $finish whether the attempt is submitted, null for an autosave
     * @param bool $timeup whether the clock of the quiz has sent the form
     * @param int $seconds time since the start
     */
    #[DataProvider('saving_provider')]
    public function test_times_travel_with_the_normal_saving(?bool $finish, bool $timeup, int $seconds): void {
        $this->preventResetByRollback();
        $this->redirectMessages();
        $attempt = $this->start_attempt($this->create_quiz(['timelimit' => 1800]), time() - $seconds);
        $_POST['quizaccess_pace_time'] = '1:40:1';
        $attemptobj = quiz_attempt::create($attempt->id);
        if ($finish === null) {
            $_POST['slots'] = '';
            $attemptobj->process_auto_save(time());
        } else {
            $attemptobj->process_attempt(time(), $finish, $timeup, 0);
        }
        $this->assertSame([1 => [40, 1]], time_store::get($attempt->id));
        $this->assertSame($finish || $timeup ? 'finished' : 'inprogress', quiz_attempt::create($attempt->id)->get_state());
    }

    public function test_nothing_is_stored_when_the_guide_is_off(): void {
        $this->preventResetByRollback();
        $attempt = $this->start_attempt($this->create_quiz(['pace_preset' => 'off']));
        $_POST['quizaccess_pace_time'] = '1:10:1';
        quiz_attempt::create($attempt->id)->process_attempt(time(), false, false, 0);
        $this->assertSame([], time_store::get($attempt->id));
    }

    public function test_a_save_without_times_asks_nothing(): void {
        global $DB;
        $quiz = $this->create_quiz();
        $attempt = $this->start_attempt($quiz);
        $event = \mod_quiz\event\attempt_updated::create([
            'objectid' => $attempt->id,
            'relateduserid' => $attempt->userid,
            'context' => \context_module::instance($quiz->cmid),
            'other' => ['quizid' => $quiz->id, 'page' => 0],
        ]);
        $reads = $DB->perf_get_reads();
        observer::attempt_saved($event);
        $this->assertSame($reads, $DB->perf_get_reads());
    }

    public function test_times_leave_with_attempt_and_quiz(): void {
        global $DB;
        $this->preventResetByRollback();
        $quiz = $this->create_quiz();
        $first = $this->start_attempt($quiz);
        time_store::record($first, '1:10:1', $first->timestart + 60);
        $second = $this->start_attempt($quiz);
        time_store::record($second, '1:10:1', $second->timestart + 60);
        $third = $this->start_attempt($quiz);
        time_store::record($third, '1:10:1', $third->timestart + 60);

        quiz_delete_attempt($first, $quiz);
        $this->assertSame([], time_store::get($first->id));

        // The reset of a course deletes attempts without an event.
        $DB->delete_records('quiz_attempts', ['id' => $second->id]);
        $this->expectOutputRegex('/Deleted times: 1/');
        (new cleanup())->execute();
        $this->assertSame([], time_store::get($second->id));
        $this->assertSame([1 => [10, 1]], time_store::get($third->id));

        $this->delete_activity($quiz->cmid);
        $this->assertSame(0, $DB->count_records('quizaccess_pace_time'));
        $this->assertSame(0, $DB->count_records('quizaccess_pace'));
    }
}
