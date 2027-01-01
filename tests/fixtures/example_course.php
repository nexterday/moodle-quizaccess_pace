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

/**
 * Creates an example course for tests by hand: a quiz with twelve questions and many finished attempts.
 *
 * For test sites only. Run it from the folder of Moodle:
 * php mod/quiz/accessrule/pace/tests/fixtures/example_course.php --people=300
 * (from Moodle 5.1 on the path begins with public/). All accounts have the password "test".
 *
 * @package    quizaccess_pace
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../../../../config.php');
require_once(($CFG->root ?? $CFG->dirroot) . '/vendor/autoload.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/testing/generator/lib.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');
require_once($CFG->dirroot . '/group/lib.php');

use core\session\manager;
use mod_quiz\quiz_attempt;
use mod_quiz\quiz_settings;
use quizaccess_pace\local\time_store;

[$options] = cli_get_params(['people' => 300]);
manager::set_user(get_admin());
$generator = new testing_data_generator();
$tag = 'pace' . time();
$course = $generator->create_course(['fullname' => 'Electronics 1', 'shortname' => $tag]);

// Name, type, marks, and the seconds a person usually needs.
$questions = [
    ['Voltage across R2', 'shortanswer', 1, 90], ['Current through the coil', 'truefalse', 1, 120],
    ['Cut-off frequency of the filter', 'shortanswer', 2, 200], ['Why does the diode block?', 'essay', 4, 420],
    ['Gain of the amplifier', 'truefalse', 1, 300], ['Resonance of the LC circuit', 'shortanswer', 1, 110],
    ['Power lost in the cable', 'shortanswer', 2, 230], ['Explain the Schmitt trigger', 'essay', 6, 780],
    ['Charge on the capacitor', 'truefalse', 1, 80], ['Phase between U and I', 'shortanswer', 1, 140],
    ['Ripple of the rectifier', 'shortanswer', 2, 260], ['Design a voltage divider', 'essay', 3, 390],
];
$quiz = $generator->create_module('quiz', [
    'course' => $course->id, 'name' => 'Circuits: final exam', 'timelimit' => HOURSECS, 'grade' => 25, 'attempts' => 0,
    'pace_preset' => 'coach', 'groupmode' => SEPARATEGROUPS,
]);
$questiongenerator = $generator->get_plugin_generator('core_question');
$category = $questiongenerator->create_question_category(['contextid' => context_module::instance($quiz->cmid)->id]);
foreach ($questions as $i => [$name, $type, $mark]) {
    $question = $questiongenerator->create_question($type, null, ['category' => $category->id, 'name' => $name]);
    quiz_add_quiz_question($question->id, $quiz, $i + 1, $mark);
}
quiz_settings::create($quiz->id)->get_grade_calculator()->recompute_quiz_sumgrades();

$groups = [];
foreach (['A', 'B', 'C'] as $name) {
    $groups[] = $generator->create_group(['courseid' => $course->id, 'name' => 'Group ' . $name])->id;
}
foreach (['teacher' => 'editingteacher', 'tutor' => 'teacher', 'nogroup' => 'teacher'] as $name => $role) {
    $user = $generator->create_user(['username' => "$tag-$name", 'password' => 'test', 'firstname' => 'Ines', 'lastname' => $name]);
    $generator->enrol_user($user->id, $course->id, $role);
    if ($name === 'tutor') {
        groups_add_member($groups[0], $user->id);
    }
}

$first = ['Mira', 'Jonas', 'Aylin', 'Tom', 'Zoë', '<b>Ann</b>', 'José', 'Lin'];
$last = ['Keller', 'Brandt', "O'Neil", 'A & B', 'Moser'];
mt_srand(7);
for ($i = 0; $i < $options['people']; $i++) {
    $user = $generator->create_user([
        'username' => "$tag-$i", 'password' => 'test', 'firstname' => $first[$i % 8], 'lastname' => $last[$i % 5],
    ]);
    $generator->enrol_user($user->id, $course->id, 'student');
    groups_add_member($groups[$i % 3], $user->id);
    // One of 25 has half an hour more.
    $limit = $i % 25 ? HOURSECS : 90 * MINSECS;
    if ($limit > HOURSECS) {
        $DB->insert_record('quiz_overrides', ['quiz' => $quiz->id, 'userid' => $user->id, 'timelimit' => $limit]);
    }
    $speed = mt_rand(50, 100) / 100;
    $times = [];
    $used = 0;
    foreach ($questions as $slot => [, , , $usual]) {
        $seconds = min($limit - $used, (int) ($usual * $speed * mt_rand(60, 160) / 100));
        $used += $seconds;
        if ($seconds) {
            $times[] = ($slot + 1) . ":$seconds:" . mt_rand(1, 3);
        }
    }
    manager::set_user($user);
    $start = time() - 3 * DAYSECS + $i;
    $quizobj = quiz_settings::create($quiz->id, $user->id);
    $usage = question_engine::make_questions_usage_by_activity('mod_quiz', $quizobj->get_context());
    $usage->set_preferred_behaviour($quizobj->get_quiz()->preferredbehaviour);
    $attempt = quiz_create_attempt($quizobj, 1, false, $start, false, $user->id);
    quiz_start_new_attempt($quizobj, $usage, $attempt, 1, $start);
    quiz_attempt_save_started($quizobj, $usage, $attempt, $start);
    time_store::record($attempt, implode(',', $times), $start + $used);
    $attemptobj = quiz_attempt::create($attempt->id);
    $attemptobj->process_submit($start + $used, false);
    $attemptobj->process_grade_submission($start + $used);
}
cli_writeln("Course $tag: accounts $tag-teacher, $tag-tutor (group A), $tag-nogroup, $tag-0 and so on.");
