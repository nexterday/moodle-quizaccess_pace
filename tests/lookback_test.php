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

use core\hook\output\before_footer_html_generation;
use mod_quiz\quiz_attempt;
use mod_quiz\quiz_settings;
use PHPUnit\Framework\Attributes\CoversClass;
use quizaccess_pace\event\times_viewed;
use quizaccess_pace\local\lookback;
use quizaccess_pace\local\page;
use quizaccess_pace\local\settings;
use quizaccess_pace\local\time_store;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/quiz/accessrule/pace/tests/fixtures/pace_testcase.php');

/**
 * Tests of the look back: who sees which times and marks.
 *
 * @package    quizaccess_pace
 * @category   test
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(lookback::class)]
#[CoversClass(times_viewed::class)]
#[CoversClass(page::class)]
final class lookback_test extends pace_testcase {
    /**
     * Makes a finished attempt with times.
     *
     * @param \stdClass $quiz the quiz
     * @param \stdClass|null $user who makes it, null for a new student
     * @return int id of the attempt
     */
    private function finish_attempt(\stdClass $quiz, ?\stdClass $user = null): int {
        // Read once: a second that passes in between would change the times.
        $now = time();
        $attempt = $this->start_attempt($quiz, $now - 1200, $user);
        time_store::record($attempt, '1:125:2,2:600:1', $now);
        $attemptobj = quiz_attempt::create($attempt->id);
        $attemptobj->process_submitted_actions($now, false, [1 => ['answer' => 'frog']]);
        $attemptobj = quiz_attempt::create($attempt->id);
        if (method_exists($attemptobj, 'process_submit')) {
            $attemptobj->process_submit($now, false);
            $attemptobj->process_grade_submission($now);
        } else {
            $attemptobj->process_finish($now, false);
        }
        return $attempt->id;
    }

    /**
     * Opens the look back as the current person.
     *
     * @param int $attemptid the attempt
     * @return lookback
     */
    private function open(int $attemptid): lookback {
        $attemptobj = quiz_attempt::create($attemptid);
        return new lookback($attemptobj, settings::from_quiz($attemptobj->get_quiz()));
    }

    public function test_times_plan_and_marks(): void {
        $quiz = $this->create_quiz(['timelimit' => 1800], [1, 2]);
        $lookback = $this->open($this->finish_attempt($quiz));
        $this->assertTrue($lookback->is_allowed());
        $data = $lookback->export();
        $this->assertSame(['2:05', '10:00'], array_column($data['rows'], 'time'));
        $this->assertSame(['9:00', '18:00'], array_column($data['rows'], 'planned'));
        $this->assertSame([2, 1], array_column($data['rows'], 'visits'));
        $this->assertSame(['1 of 1', '0 of 2'], array_column($data['rows'], 'mark'));
        $this->assertSame(['12:05', '20:00', false], [$data['total'], $data['duration'], $data['shared']]);
    }

    public function test_marks_wait_for_the_review_options(): void {
        global $DB;
        $quiz = $this->create_quiz([], [1, 2]);
        $attemptid = $this->finish_attempt($quiz);
        // Everything about marks off after the attempt.
        $DB->set_field('quiz', 'reviewmarks', 0, ['id' => $quiz->id]);
        \cache_helper::purge_all();
        $data = $this->open($attemptid)->export();
        $this->assertSame(['of 1', 'of 2'], array_column($data['rows'], 'mark'));
        $DB->set_field('quiz', 'reviewmaxmarks', 0, ['id' => $quiz->id]);
        \cache_helper::purge_all();
        $data = $this->open($attemptid)->export();
        $this->assertFalse($data['showmarks']);
        $this->assertSame('2:05', $data['rows'][0]['time']);
    }

    public function test_marks_stay_away_while_the_grade_is_hidden(): void {
        $quiz = $this->create_quiz([], [1, 2]);
        $attemptid = $this->finish_attempt($quiz);
        $item = \grade_item::fetch(['itemtype' => 'mod', 'itemmodule' => 'quiz', 'iteminstance' => $quiz->id]);
        $item->set_hidden(1);
        $this->assertSame('of 1', $this->open($attemptid)->export()['rows'][0]['mark']);
        // The teacher sees them.
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher'));
        $this->assertSame('1 of 1', $this->open($attemptid)->export()['rows'][0]['mark']);
    }

    public function test_who_may_look(): void {
        global $USER;
        $quiz = $this->create_quiz(['groupmode' => SEPARATEGROUPS]);
        $running = $this->start_attempt($quiz)->id;
        $this->assertFalse($this->open($running)->is_allowed());
        $attemptid = $this->finish_attempt($quiz);
        $student = $USER;
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course));
        $this->assertFalse($this->open($attemptid)->is_allowed());

        // A tutor sees the own group only, and nobody while being in no group.
        $generator = $this->getDataGenerator();
        $group = $generator->create_group(['courseid' => $this->course->id]);
        $other = $generator->create_group(['courseid' => $this->course->id]);
        $generator->create_group_member(['groupid' => $group->id, 'userid' => $student->id]);
        $tutor = $generator->create_and_enrol($this->course, 'teacher');
        $this->setUser($tutor);
        $this->assertFalse($this->open($attemptid)->is_allowed());
        $generator->create_group_member(['groupid' => $other->id, 'userid' => $tutor->id]);
        $this->assertFalse($this->open($attemptid)->is_allowed());
        $generator->create_group_member(['groupid' => $group->id, 'userid' => $tutor->id]);
        $this->assertTrue($this->open($attemptid)->is_allowed());
        $this->setUser($generator->create_and_enrol($this->course, 'editingteacher'));
        $this->assertTrue($this->open($attemptid)->is_allowed());
    }

    public function test_students_see_nothing_when_it_is_off(): void {
        $quiz = $this->create_quiz(['pace_preset' => 'quiet']);
        $this->assertFalse($this->open($this->finish_attempt($quiz))->is_allowed());
    }

    public function test_an_attempt_without_times_and_without_a_limit(): void {
        global $DB;
        $quiz = $this->create_quiz(['timelimit' => 0]);
        $attemptid = $this->finish_attempt($quiz);
        $DB->delete_records('quizaccess_pace_time');
        $DB->set_field('quiz_attempts', 'layout', '1,2,0,3,0', ['id' => $attemptid]);
        $data = $this->open($attemptid)->export();
        $this->assertSame([false, false, true], [$data['hastimes'], $data['hasplan'], $data['shared']]);
    }

    public function test_links_on_the_pages_of_the_quiz(): void {
        $quiz = $this->create_quiz();
        $this->assertNull(lookback::newest_url($quiz->id));
        $attemptid = $this->finish_attempt($quiz);
        $url = lookback::url($attemptid)->out(false);
        $manager = quiz_settings::create((int) $quiz->id)->get_access_manager(time());
        $this->assertStringContainsString($url, implode(' ', $manager->describe_rules()));

        $page = new \moodle_page();
        $page->set_context(\context_module::instance($quiz->cmid));
        $page->set_url('/mod/quiz/review.php', ['attempt' => $attemptid]);
        $manager->setup_attempt_page($page);
        $hook = new before_footer_html_generation($page->get_renderer('core'));
        page::print_guide($hook);
        $this->assertStringContainsString($url, $hook->get_output());
    }

    public function test_event(): void {
        $quiz = $this->create_quiz();
        $attemptid = $this->finish_attempt($quiz);
        $event = times_viewed::create([
            'objectid' => $attemptid,
            'relateduserid' => 5,
            'context' => \context_module::instance($quiz->cmid),
        ]);
        $this->assertStringContainsString("attempt with id '$attemptid'", $event->get_description());
        $this->assertSame((string) lookback::url($attemptid), (string) $event->get_url());
        $this->assertSame('Time per question viewed', times_viewed::get_name());
        $this->assertSame('quiz_attempt', times_viewed::get_objectid_mapping()['restore']);
    }
}
