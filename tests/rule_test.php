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
use mod_quiz\quiz_settings;
use PHPUnit\Framework\Attributes\CoversClass;
use quizaccess_pace\local\page;
use quizaccess_pace\local\plan;
use quizaccess_pace\local\settings;
use quizaccess_pace\local\time_store;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/quiz/accessrule/pace/tests/fixtures/pace_testcase.php');

/**
 * Tests of the rule, its settings and the page of the attempt.
 *
 * @package    quizaccess_pace
 * @category   test
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(\quizaccess_pace::class)]
#[CoversClass(page::class)]
#[CoversClass(settings::class)]
final class rule_test extends pace_testcase {
    /**
     * What the plugin prints on a page of the quiz.
     *
     * @param \stdClass $quiz the quiz
     * @param \moodle_url $url address of the page
     * @return string
     */
    private function render_guide(\stdClass $quiz, \moodle_url $url): string {
        global $USER;
        $page = new \moodle_page();
        $page->set_url($url);
        $page->set_context(\context_module::instance($quiz->cmid));
        quiz_settings::create((int) $quiz->id, (int) $USER->id)->get_access_manager(time())->setup_attempt_page($page);
        $hook = new before_footer_html_generation($page->get_renderer('core'));
        page::print_guide($hook);
        return $hook->get_output();
    }

    public function test_the_guide_is_on_the_attempt_page_only(): void {
        $quiz = $this->create_quiz();
        $attempt = $this->start_attempt($quiz);
        time_store::record($attempt, '2:25:1', $attempt->timestart + 60);
        $html = $this->render_guide($quiz, new \moodle_url('/mod/quiz/attempt.php', ['attempt' => $attempt->id]));
        $this->assertStringContainsString('id="quizaccess_pace"', $html);
        $this->assertStringContainsString('&quot;2&quot;:[25,1]', $html);
        foreach (['summary', 'review', 'view'] as $name) {
            $this->assertSame('', $this->render_guide($quiz, new \moodle_url("/mod/quiz/$name.php", ['attempt' => $attempt->id])));
        }
    }

    /**
     * Data of the script on the page of an attempt.
     *
     * @param \stdClass $quiz the quiz
     * @param \stdClass $attempt the attempt
     * @return array
     */
    private function get_config(\stdClass $quiz, \stdClass $attempt): array {
        $html = $this->render_guide($quiz, new \moodle_url('/mod/quiz/attempt.php', ['attempt' => $attempt->id]));
        $this->assertSame(1, preg_match('/data-config="([^"]*)"/', $html, $matches));
        return json_decode(html_entity_decode($matches[1]), true);
    }

    public function test_the_script_gets_plan_and_time(): void {
        global $DB;
        $quiz = $this->create_quiz(['pace_preset' => 'coach'], [1, 2]);
        $ids = array_keys(plan::get_slots($quiz->id));
        settings::save_details($quiz->id, [], [$ids[0] => 50]);
        $attempt = $this->start_attempt($quiz, time() - 600);
        $config = $this->get_config($quiz, $attempt);
        $this->assertEqualsWithDelta([1 => 0.5, 0.4], $config['parts'], 1e-9);
        $this->assertSame([['slot' => 1, 'part' => 0.5]], $config['milestones']);
        $this->assertEqualsWithDelta(600, $config['elapsed'], 30);
        $this->assertEqualsWithDelta(3000, $config['left'], 30);
        $this->assertSame([2, true, 'lines', false, 'top'], [
            $config['hintfactor'], $config['free'], $config['view'], $config['folded'], $config['place'],
        ]);

        // Extra time and an own share for checking change the next page.
        $DB->insert_record('quiz_overrides', ['quiz' => $quiz->id, 'userid' => $attempt->userid, 'timelimit' => 5400]);
        $DB->insert_record('quizaccess_pace_attempt', [
            'quizid' => $quiz->id,
            'attemptid' => $attempt->id,
            'userid' => $attempt->userid,
            'checkshare' => 20,
        ]);
        $config = $this->get_config($quiz, $attempt);
        $this->assertEqualsWithDelta(4800, $config['left'], 30);
        $this->assertSame(0.2, $config['check']);
    }

    public function test_the_closing_date_ends_the_plan(): void {
        $quiz = $this->create_quiz(['timeclose' => time() + 900]);
        $this->assertEqualsWithDelta(900, $this->get_config($quiz, $this->start_attempt($quiz))['left'], 30);
    }

    public function test_only_the_times_are_there_when_nobody_sees_the_guide(): void {
        foreach ([['pace_preset' => 'figures'], ['timelimit' => 0], []] as $case) {
            $quiz = $this->create_quiz($case);
            $attempt = $this->start_attempt($quiz);
            if (!$case) {
                set_user_preference('quizaccess_pace_view', 'off');
            }
            $this->assertSame(['attempt', 'times'], array_keys($this->get_config($quiz, $attempt)));
            $this->setAdminUser();
        }
    }

    public function test_attempts_of_others_give_nothing(): void {
        $quiz = $this->create_quiz();
        $attempt = $this->start_attempt($quiz);
        $this->start_attempt($quiz);
        $url = new \moodle_url('/mod/quiz/attempt.php', ['attempt' => $attempt->id]);
        $this->assertSame('', $this->render_guide($quiz, $url));
    }

    public function test_nothing_happens_when_the_guide_is_off(): void {
        $quiz = $this->create_quiz(['pace_preset' => 'off']);
        $attempt = $this->start_attempt($quiz);
        $url = new \moodle_url('/mod/quiz/attempt.php', ['attempt' => $attempt->id]);
        $this->assertSame('', $this->render_guide($quiz, $url));
    }

    public function test_the_rule_never_refuses(): void {
        $quiz = $this->create_quiz();
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course));
        $manager = quiz_settings::create((int) $quiz->id)->get_access_manager(time());
        $this->assertContains('quizaccess_pace', $manager->get_active_rule_names());
        $this->assertSame([], $manager->prevent_access());
        $this->assertSame([], $manager->prevent_new_attempt(0, false));
    }

    /**
     * The Moodle App opens no quiz with a rule it has no support for, so the rule must not be listed there.
     */
    public function test_the_app_does_not_see_the_rule(): void {
        $quiz = $this->create_quiz();
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course));
        $flag = new \ReflectionProperty(page::class, 'webservice');
        $flag->setValue(null, true);
        $result = \mod_quiz_external::get_quiz_access_information($quiz->id);
        $this->assertNotContains('quizaccess_pace', $result['activerulenames']);
        $this->assertSame([], $result['preventaccessreasons']);
        $flag->setValue(null, null);
    }

    public function test_only_people_with_the_right_change_the_settings(): void {
        global $DB;
        $quiz = $this->create_quiz();
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'editingteacher']);
        $teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $this->setUser($teacher);
        $data = (object) ['id' => $quiz->id, 'coursemodule' => $quiz->cmid, 'pace_preset' => 'off'];
        \quizaccess_pace::save_settings($data);
        $this->assertSame('off', $DB->get_field('quizaccess_pace', 'preset', ['quizid' => $quiz->id]));

        assign_capability('quizaccess/pace:manage', CAP_PROHIBIT, $roleid, \context_course::instance($this->course->id), true);
        $data->pace_preset = 'quiet';
        \quizaccess_pace::save_settings($data);
        $this->assertSame('off', $DB->get_field('quizaccess_pace', 'preset', ['quizid' => $quiz->id]));
    }

    public function test_a_save_without_the_field_changes_nothing(): void {
        global $DB;
        $quiz = $this->create_quiz();
        \quizaccess_pace::save_settings((object) ['id' => $quiz->id, 'coursemodule' => $quiz->cmid]);
        $this->assertSame('coach', $DB->get_field('quizaccess_pace', 'preset', ['quizid' => $quiz->id]));
    }
}
