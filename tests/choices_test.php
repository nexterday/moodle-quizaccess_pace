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

use mod_quiz\form\preflight_check_form;
use mod_quiz\quiz_settings;
use PHPUnit\Framework\Attributes\CoversClass;
use quizaccess_pace\form\view_form;
use quizaccess_pace\local\choices;
use quizaccess_pace\local\settings;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/quiz/accessrule/pace/tests/fixtures/pace_testcase.php');

/**
 * Tests of what a student decides before the start.
 *
 * @package    quizaccess_pace
 * @category   test
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(choices::class)]
#[CoversClass(view_form::class)]
#[CoversClass(\quizaccess_pace::class)]
final class choices_test extends pace_testcase {
    /**
     * The form in front of a new attempt.
     *
     * @param \stdClass $quiz the quiz
     * @return string
     */
    private function render_form(\stdClass $quiz): string {
        global $PAGE, $USER;
        $PAGE->set_url('/mod/quiz/view.php', ['id' => $quiz->cmid]);
        $quizobj = quiz_settings::create((int) $quiz->id, (int) $USER->id);
        $form = $quizobj->get_access_manager(time())->get_preflight_check_form($quizobj->start_attempt_url(), null);
        $this->assertInstanceOf(preflight_check_form::class, $form);
        return $form->render();
    }

    /**
     * Logs in a new student.
     */
    private function set_student(): void {
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course));
    }

    public function test_form_shows_the_plan(): void {
        $quiz = $this->create_quiz([], [1, 1, 4], [1 => 'Basics & units', 3 => '<b>Filters</b>']);
        $this->set_student();
        $html = $this->render_form($quiz);
        $this->assertStringContainsString('You have 60 minutes for 6 marks.', $html);
        $this->assertStringContainsString('Basics &amp; units', $html);
        $this->assertStringNotContainsString('<b>Filters', $html);
        $this->assertStringContainsString('36 minutes', $html);
        $this->assertStringContainsString('name="pace_start"', $html);
        $this->assertStringContainsString('name="pace_view"', $html);
    }

    public function test_form_uses_extra_time_and_the_closing_date(): void {
        global $DB;
        $quiz = $this->create_quiz();
        $this->set_student();
        $DB->insert_record('quiz_overrides', ['quiz' => $quiz->id, 'userid' => $GLOBALS['USER']->id, 'timelimit' => 5400]);
        $this->assertStringContainsString('You have 90 minutes', $this->render_form($quiz));
        $DB->set_field('quiz', 'timeclose', time() + 1205, ['id' => $quiz->id]);
        \cache_helper::purge_all();
        $this->assertStringContainsString('You have 20 minutes', $this->render_form($quiz));
    }

    public function test_hidden_marks_and_secret_names_stay_hidden(): void {
        $quiz = $this->create_quiz(
            ['maxmarksduring' => 0, 'marksduring' => 0, 'quizpassword' => 'ohm'],
            [1, 9],
            [1 => 'Basics', 2 => 'Surprise']
        );
        $this->set_student();
        $html = $this->render_form($quiz);
        $this->assertStringContainsString('You have 60 minutes.', $html);
        $this->assertStringNotContainsString('marks.', $html);
        $this->assertStringNotContainsString('Surprise', $html);
        $this->assertStringContainsString('Section 2', $html);
        $this->assertSame(2, substr_count($html, '27 minutes'));
    }

    public function test_in_order_there_is_no_choice_where_to_begin(): void {
        $quiz = $this->create_quiz(['navmethod' => 'sequential'], [1, 1], [1 => 'A', 2 => 'B']);
        $this->set_student();
        $this->assertStringNotContainsString('pace_start', $this->render_form($quiz));
    }

    public function test_a_prepared_attempt_is_asked_too(): void {
        global $DB;
        $quiz = $this->create_quiz();
        $attempt = $this->start_attempt($quiz);
        $manager = quiz_settings::create((int) $quiz->id)->get_access_manager(time());
        $this->assertFalse($manager->is_preflight_check_required($attempt->id));
        $DB->set_field('quiz_attempts', 'state', 'notstarted', ['id' => $attempt->id]);
        $this->assertTrue($manager->is_preflight_check_required($attempt->id));
    }

    public function test_nothing_is_asked_without_a_plan(): void {
        foreach ([['timelimit' => 0], ['pace_preset' => 'figures'], ['pace_preset' => 'off']] as $case) {
            $quiz = $this->create_quiz($case);
            $this->set_student();
            $manager = quiz_settings::create((int) $quiz->id)->get_access_manager(time());
            $html = $manager->is_preflight_check_required(null) ? $this->render_form($quiz) : '';
            $this->assertStringNotContainsString('pace_', $html);
        }
    }

    public function test_the_description_says_what_is_recorded(): void {
        foreach (['coach' => true, 'figures' => false, 'off' => null] as $preset => $guide) {
            $quiz = $this->create_quiz(['pace_preset' => $preset]);
            $this->set_student();
            $text = implode(' ', quiz_settings::create((int) $quiz->id)->get_access_manager(time())->describe_rules());
            $this->assertSame($guide !== null, str_contains($text, 'is recorded'));
            $this->assertSame((bool) $guide, str_contains($text, 'pace/view.php'));
            $this->assertStringNotContainsString('pace/plan.php', $text);
            $this->setAdminUser();
        }
        $quiz = $this->create_quiz();
        $text = implode(' ', quiz_settings::create((int) $quiz->id)->get_access_manager(time())->describe_rules());
        $this->assertStringContainsString('pace/plan.php', $text);
    }

    public function test_answers_are_applied_once(): void {
        global $DB, $SESSION;
        $quiz = $this->create_quiz([], [1, 1, 1, 1], [1 => 'A', 3 => 'B']);
        $quizobj = quiz_settings::create((int) $quiz->id);
        $settings = settings::from_quiz($quizobj->get_quiz());
        $attempt = $this->start_attempt($quiz);
        choices::keep($quiz->id, ['pace_view' => 'words', 'pace_check' => '20', 'pace_start' => '1']);
        $this->assertSame('words', choices::get_view());
        // The pages in the layout: 1, 2 | 4, 3 after shuffling.
        $attempt->layout = '1,0,2,0,4,0,3,0';
        $this->assertSame(2, choices::apply($quizobj, $settings, $attempt));
        $this->assertSame(20, choices::get_check_share($attempt->id));
        $this->assertSame(0, choices::apply($quizobj, $settings, $attempt));
        $this->assertSame(1, $DB->count_records('quizaccess_pace_attempt'));
        $this->assertSame([], $SESSION->quizaccess_pace);
    }

    public function test_wrong_answers_change_nothing(): void {
        global $DB;
        $quiz = $this->create_quiz();
        $quizobj = quiz_settings::create((int) $quiz->id);
        $settings = settings::from_quiz($quizobj->get_quiz());
        $attempt = $this->start_attempt($quiz);
        $cases = [
            [],
            ['pace_view' => '<b>', 'pace_check' => '99', 'pace_start' => '-3'],
            ['pace_check' => '10', 'pace_start' => '77'],
        ];
        foreach ($cases as $data) {
            choices::keep($quiz->id, $data);
            $this->assertSame(0, choices::apply($quizobj, $settings, $attempt));
        }
        $this->assertSame('lines', choices::get_view());
        $this->assertNull(choices::get_check_share($attempt->id));
        $this->assertSame(0, $DB->count_records('quizaccess_pace_attempt'));
    }

    public function test_only_the_known_views_are_accepted_as_a_preference(): void {
        $this->set_student();
        $this->assertSame('words', \core_user::clean_preference('words', 'quizaccess_pace_view'));
        $this->assertSame('lines', \core_user::clean_preference('<b>', 'quizaccess_pace_view'));
        $this->assertTrue(\core_user::can_edit_preference('quizaccess_pace_view', $GLOBALS['USER']));
        $this->assertFalse(\core_user::can_edit_preference('quizaccess_pace_view', get_admin()));
    }

    public function test_form_for_the_own_choice(): void {
        $this->set_student();
        $html = (new view_form(null, ['cmid' => 1]))->render();
        foreach (choices::VIEWS as $view) {
            $this->assertStringContainsString("value=\"$view\"", $html);
        }
    }
}
