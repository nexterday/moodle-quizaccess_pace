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

use core_question\local\bank\question_version_status;
use mod_quiz\quiz_settings;
use mod_quiz\structure;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/quiz/locallib.php');
require_once($CFG->dirroot . '/course/lib.php');

/**
 * Shared helpers of the unit tests.
 *
 * @package    quizaccess_pace
 * @category   test
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class pace_testcase extends \advanced_testcase {
    /** @var \stdClass the course */
    protected \stdClass $course;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->course = $this->getDataGenerator()->create_course();
    }

    #[\Override]
    protected function tearDown(): void {
        unset($_POST['quizaccess_pace_time'], $_POST['slots']);
        parent::tearDown();
    }

    /**
     * Creates a quiz with the pace guide. Each question gets a page of its own.
     *
     * @param array $settings settings of the quiz
     * @param array $marks marks of the questions
     * @param string[] $sections first slot => name of the section
     * @return \stdClass the quiz, with cmid
     */
    protected function create_quiz(array $settings = [], array $marks = [1, 2, 3], array $sections = []): \stdClass {
        global $DB;
        $quiz = $this->getDataGenerator()->create_module('quiz', $settings + [
            'course' => $this->course->id,
            'timelimit' => 3600,
            'grade' => 10,
            'sumgrades' => array_sum($marks),
            'pace_preset' => 'coach',
        ]);
        /** @var \core_question_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $generator->create_question_category(['contextid' => \context_module::instance($quiz->cmid)->id]);
        foreach ($marks as $i => $mark) {
            $question = $generator->create_question('shortanswer', null, [
                'category' => $category->id,
                'name' => 'Ohm ' . ($i + 1),
                'status' => question_version_status::QUESTION_STATUS_READY,
            ]);
            quiz_add_quiz_question($question->id, $quiz, $i + 1, $mark);
        }
        $quizobj = quiz_settings::create((int) $quiz->id);
        foreach ($sections as $slot => $name) {
            if ($slot === 1) {
                $DB->set_field('quiz_sections', 'heading', $name, ['quizid' => $quiz->id]);
            } else {
                structure::create_for_quiz($quizobj)->add_section_heading($slot, $name);
            }
        }
        $quizobj->get_grade_calculator()->recompute_quiz_sumgrades();
        $quiz->sumgrades = $DB->get_field('quiz', 'sumgrades', ['id' => $quiz->id]);
        return $quiz;
    }

    /**
     * Starts an attempt of a new student, who stays the current user.
     *
     * @param \stdClass $quiz the quiz
     * @param int|null $time start of the attempt
     * @param \stdClass|null $user somebody else than a new student
     * @return \stdClass row of quiz_attempts
     */
    protected function start_attempt(\stdClass $quiz, ?int $time = null, ?\stdClass $user = null): \stdClass {
        global $DB;
        $time = $time ?? time();
        $user = $user ?? $this->getDataGenerator()->create_and_enrol($this->course);
        $this->setUser($user);
        $quizobj = quiz_settings::create((int) $quiz->id, (int) $user->id);
        $quba = \question_engine::make_questions_usage_by_activity('mod_quiz', $quizobj->get_context());
        $quba->set_preferred_behaviour($quizobj->get_quiz()->preferredbehaviour);
        $number = 1 + $DB->count_records('quiz_attempts', ['quiz' => $quiz->id, 'userid' => $user->id]);
        $attempt = quiz_create_attempt($quizobj, $number, false, $time, $quizobj->is_preview_user(), $user->id);
        quiz_start_new_attempt($quizobj, $quba, $attempt, $number, $time);
        quiz_attempt_save_started($quizobj, $quba, $attempt, $time);
        return $DB->get_record('quiz_attempts', ['id' => $attempt->id], '*', MUST_EXIST);
    }

    /**
     * Deletes an activity.
     *
     * @param int $cmid the activity
     */
    protected function delete_activity(int $cmid): void {
        $this->setAdminUser();
        if (method_exists(\core_courseformat\local\cmactions::class, 'delete')) {
            \core_courseformat\formatactions::cm($this->course->id)->delete($cmid);
        } else {
            course_delete_module($cmid);
        }
    }
}
