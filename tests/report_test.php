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

use mod_quiz\quiz_settings;
use PHPUnit\Framework\Attributes\CoversClass;
use quizaccess_pace\event\report_viewed;
use quizaccess_pace\local\report;
use quizaccess_pace\local\settings;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/quiz/accessrule/pace/tests/fixtures/pace_testcase.php');

/**
 * Tests of the figures for teachers.
 *
 * @package    quizaccess_pace
 * @category   test
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(report::class)]
#[CoversClass(report_viewed::class)]
final class report_test extends pace_testcase {
    /**
     * Adds a finished attempt. Only the rows the report reads, so that many of them are quick.
     *
     * @param \stdClass $quiz the quiz
     * @param int $duration seconds from start to end
     * @param int[] $seconds slot => time
     * @param array $fields other fields of the attempt
     * @return int the person
     */
    private function add_attempt(\stdClass $quiz, int $duration, array $seconds, array $fields = []): int {
        global $DB;
        static $unique = 900000;
        $fields += ['userid' => $this->getDataGenerator()->create_and_enrol($this->course)->id, 'attempt' => 1];
        $start = time() - 86400;
        $attemptid = $DB->insert_record('quiz_attempts', $fields + [
            'quiz' => $quiz->id,
            'uniqueid' => $unique++,
            'layout' => '1,0,2,0,3,0',
            'preview' => 0,
            'state' => 'finished',
            'timestart' => $start,
            'timefinish' => $start + $duration,
            'timemodified' => $start,
        ]);
        foreach ($seconds as $slot => $value) {
            $DB->insert_record('quizaccess_pace_time', [
                'quizid' => $quiz->id,
                'attemptid' => $attemptid,
                'userid' => $fields['userid'],
                'slot' => $slot,
                'seconds' => $value,
                'visits' => 1,
            ]);
        }
        return $fields['userid'];
    }

    /**
     * Opens the report.
     *
     * @param \stdClass $quiz the quiz
     * @param int $groupid the group
     * @return report
     */
    private function open(\stdClass $quiz, int $groupid = 0): report {
        $quizobj = quiz_settings::create((int) $quiz->id);
        return new report($quizobj, settings::from_quiz($quizobj->get_quiz()), $groupid);
    }

    public function test_quantiles(): void {
        $this->assertSame(3.0, report::quantile([1, 2, 3, 4, 5], 0.5));
        $this->assertSame(2.5, report::quantile([1, 2, 3, 4], 0.5));
        $this->assertSame(7.0, report::quantile([7], 0.9));
        $this->assertEqualsWithDelta(4.6, report::quantile([1, 2, 3, 4, 5], 0.9), 1e-9);
    }

    public function test_figures_per_question(): void {
        $quiz = $this->create_quiz(['timelimit' => 1000, 'pace_preset' => 'figures'], [1, 1, 2]);
        foreach ([100, 200, 300, 400, 500] as $i => $seconds) {
            // The third question was opened by four people only.
            $this->add_attempt($quiz, 800, [1 => $seconds, 2 => 50] + ($i ? [3 => 20] : []));
        }
        $data = $this->open($quiz)->export();
        $this->assertSame([true, 5, 0], [$data['enough'], $data['people'], $data['ranout']]);
        [$first, $second, $third] = $data['questions'];
        $this->assertSame(['3:20', '5:00', '6:40', '3:45'], [$first['low'], $first['middle'], $first['high'], $first['planned']]);
        $this->assertSame([false, false], [$first['long'], $second['long']]);
        $this->assertSame([false, null], [$third['hasfigures'], $third['middle']]);

        $rows = $this->open($quiz)->get_rows();
        $this->assertSame([5, 200, 300, 400, 225], array_slice(array_values($rows[0]), 3));
        $this->assertSame('', $rows[2]['middle']);
        $this->assertSame(array_keys(report::get_columns()), array_keys($rows[0]));
    }

    public function test_long_questions_are_pointed_out(): void {
        $quiz = $this->create_quiz(['timelimit' => 1000], [1, 9]);
        for ($i = 0; $i < 5; $i++) {
            $this->add_attempt($quiz, 800, [1 => 200, 2 => 300]);
        }
        $this->assertSame([true, false], array_column($this->open($quiz)->export()['questions'], 'long'));
    }

    public function test_few_people_give_no_figures(): void {
        $quiz = $this->create_quiz();
        for ($i = 0; $i < 4; $i++) {
            $userid = $this->add_attempt($quiz, 800, [1 => 100]);
        }
        // None of these is a fifth person: a second attempt, a preview, a running attempt, one without times, a deleted account.
        $this->add_attempt($quiz, 800, [1 => 100], ['userid' => $userid, 'attempt' => 2]);
        $this->add_attempt($quiz, 800, [1 => 100], ['preview' => 1]);
        $this->add_attempt($quiz, 800, [1 => 100], ['state' => 'inprogress']);
        $this->add_attempt($quiz, 800, []);
        delete_user(\core_user::get_user($this->add_attempt($quiz, 800, [1 => 100])));
        $report = $this->open($quiz);
        $this->assertSame(4, $report->count_people());
        $this->assertSame(['enough' => false, 'minimum' => 5], $report->export());
        $this->assertSame([], $report->get_rows());
        $this->add_attempt($quiz, 800, [1 => 100]);
        $this->assertTrue($this->open($quiz)->export()['enough']);
    }

    public function test_suggestion_for_the_time_limit(): void {
        global $DB;
        $quiz = $this->create_quiz(['timelimit' => 3600]);
        foreach ([1000, 1100, 1200, 1300, 1400, 1500, 1600, 1700, 1800, 1900, 3600] as $duration) {
            $this->add_attempt($quiz, $duration, [1 => 900]);
        }
        // Somebody with extra time says nothing about the limit for the others, but ran out of the own time.
        $userid = $this->add_attempt($quiz, 7199, [1 => 900]);
        $DB->insert_record('quiz_overrides', ['quiz' => $quiz->id, 'userid' => $userid, 'timelimit' => 7200]);
        $data = $this->open($quiz)->export();
        $this->assertSame([12, 2, 11, false], [$data['people'], $data['ranout'], $data['usual'], $data['tooshort']]);
        $this->assertSame(['32 minutes', '35 minutes'], [$data['need'], $data['suggestion']]);

        $this->add_attempt($quiz, 3598, [1 => 900]);
        $this->assertTrue($this->open($quiz)->export()['tooshort']);
    }

    public function test_without_a_limit_the_time_on_the_questions_counts(): void {
        $quiz = $this->create_quiz(['timelimit' => 0]);
        for ($i = 0; $i < 5; $i++) {
            $this->add_attempt($quiz, 300000, [1 => 600, 2 => 570]);
        }
        $data = $this->open($quiz)->export();
        $this->assertSame([0, '20 minutes', '20 minutes', false], [
            $data['ranout'], $data['need'], $data['suggestion'], $data['hasplan'],
        ]);
        $this->assertNull($data['questions'][0]['planned']);
    }

    public function test_the_closing_date_cuts_an_attempt(): void {
        $quiz = $this->create_quiz(['timelimit' => 3600, 'timeclose' => time() - 86400 + 1800]);
        for ($i = 0; $i < 5; $i++) {
            $this->add_attempt($quiz, 1800, [1 => 600]);
        }
        $data = $this->open($quiz)->export();
        $this->assertSame([5, 0], [$data['ranout'], $data['usual']]);
        $this->assertArrayNotHasKey('suggestion', $data);
    }

    public function test_groups(): void {
        $quiz = $this->create_quiz(['groupmode' => SEPARATEGROUPS]);
        $generator = $this->getDataGenerator();
        $group = $generator->create_group(['courseid' => $this->course->id]);
        for ($i = 0; $i < 10; $i++) {
            $userid = $this->add_attempt($quiz, 800, [1 => $i < 5 ? 100 : 700]);
            if ($i < 5) {
                $generator->create_group_member(['groupid' => $group->id, 'userid' => $userid]);
            }
        }
        $this->assertSame('6:40', $this->open($quiz)->export()['questions'][0]['middle']);
        $this->assertSame('1:40', $this->open($quiz, $group->id)->export()['questions'][0]['middle']);

        $cm = get_coursemodule_from_id('quiz', $quiz->cmid);
        $this->assertSame(0, report::get_group($cm));
        $tutor = $generator->create_and_enrol($this->course, 'teacher');
        $this->setUser($tutor);
        $this->assertNull(report::get_group($cm));
        $generator->create_group_member(['groupid' => $group->id, 'userid' => $tutor->id]);
        $this->assertSame((int) $group->id, report::get_group($cm));
    }

    public function test_names_are_no_formulas_in_a_file(): void {
        global $DB;
        $quiz = $this->create_quiz([], [1, 1]);
        $DB->set_field('question', 'name', '=1+1', ['name' => 'Ohm 1']);
        $DB->set_field('question', 'name', 'U & I < 5', ['name' => 'Ohm 2']);
        for ($i = 0; $i < 5; $i++) {
            $this->add_attempt($quiz, 800, [1 => 100]);
        }
        $this->assertSame(["'=1+1", 'U & I < 5'], array_column($this->open($quiz)->get_rows(), 'name'));
    }

    public function test_event(): void {
        $quiz = $this->create_quiz();
        $event = report_viewed::create([
            'context' => \context_module::instance($quiz->cmid),
            'other' => ['quizid' => $quiz->id, 'groupid' => 0],
        ]);
        $this->assertStringContainsString("course module id '$quiz->cmid'", $event->get_description());
        $this->assertStringContainsString('report.php', $event->get_url()->out());
        $this->assertSame('Figures of the pace guide viewed', report_viewed::get_name());
        $this->assertSame(['quizid', 'groupid'], array_keys(report_viewed::get_other_mapping()));
    }
}
