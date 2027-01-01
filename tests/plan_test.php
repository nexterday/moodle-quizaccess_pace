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
use PHPUnit\Framework\Attributes\DataProvider;
use quizaccess_pace\event\plan_saved;
use quizaccess_pace\local\plan;
use quizaccess_pace\local\plan_page;
use quizaccess_pace\local\settings;
use quizaccess_pace\local\text;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/quiz/accessrule/pace/tests/fixtures/pace_testcase.php');

/**
 * Tests of the plan, the presets and the page of the teacher.
 *
 * @package    quizaccess_pace
 * @category   test
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(plan::class)]
#[CoversClass(plan_page::class)]
#[CoversClass(plan_saved::class)]
#[CoversClass(settings::class)]
#[CoversClass(text::class)]
final class plan_test extends pace_testcase {
    /**
     * Cases shared with the test of the browser.
     *
     * @return array
     */
    public static function plan_provider(): array {
        $cases = json_decode(file_get_contents(__DIR__ . '/fixtures/plans.json'), true);
        return array_combine(array_column($cases, 'name'), array_map(fn($case) => [$case], $cases));
    }

    /**
     * The time is divided in the same way on the server and in the browser.
     *
     * @param array $case weights, check, milestones and the expected parts
     */
    #[DataProvider('plan_provider')]
    public function test_time_is_divided(array $case): void {
        $plan = new plan($case['weights'], $case['check'], $case['milestones']);
        $this->assertEqualsWithDelta($case['parts'], $plan->parts, 1e-9);
        if ($case['parts']) {
            $this->assertEqualsWithDelta(1 - $case['check'], array_sum($plan->parts), 1e-9);
        }
    }

    /**
     * Plan of a quiz as a student gets it.
     *
     * @param \stdClass $quiz the quiz
     * @param int|null $check own share for checking
     * @return plan
     */
    private function get_plan(\stdClass $quiz, ?int $check = null): plan {
        $settings = quiz_settings::create((int) $quiz->id)->get_quiz();
        return plan::create($settings, settings::from_quiz($settings), plan::get_slots($quiz->id), $check);
    }

    public function test_weights_and_milestones(): void {
        $quiz = $this->create_quiz([], [1, 1, 2, 4]);
        $ids = array_keys(plan::get_slots($quiz->id));
        $this->assertEqualsWithDelta([1 => 0.1125, 0.1125, 0.225, 0.45], $this->get_plan($quiz)->parts, 1e-9);

        settings::save_details($quiz->id, [$ids[0] => 3.0], [$ids[1] => 45]);
        $plan = $this->get_plan($quiz);
        $this->assertEqualsWithDelta([1 => 0.3375, 0.1125, 0.15, 0.3], $plan->parts, 1e-9);
        $this->assertEqualsWithDelta([2 => 0.45], $plan->notches, 1e-9);

        // With an own share for checking, the milestones move along.
        $plan = $this->get_plan($quiz, 20);
        $this->assertEqualsWithDelta([2 => 0.4], $plan->notches, 1e-9);
        $this->assertEqualsWithDelta(0.8, array_sum($plan->parts), 1e-9);
    }

    public function test_hidden_marks_are_not_given_away(): void {
        $quiz = $this->create_quiz(['maxmarksduring' => 0, 'marksduring' => 0], [1, 9]);
        $this->assertEqualsWithDelta([1 => 0.45, 0.45], $this->get_plan($quiz)->parts, 1e-9);
    }

    public function test_damaged_details_count_as_none(): void {
        foreach ([null, '', '[]', '{"v":2,"weights":{"1":5}}', 'nonsense', '{"v":1,"weights":7}'] as $json) {
            $this->assertSame([[], []], settings::decode_details($json));
        }
        $this->assertSame(
            [[2 => 5.0], []],
            settings::decode_details('{"v":1,"weights":{"1":-1,"2":5,"3":"x","4":5000},"milestones":{"1":200}}')
        );
    }

    public function test_presets_and_own_settings(): void {
        foreach (settings::PRESETS as $name => $values) {
            $quiz = $this->create_quiz(['pace_preset' => $name, 'pace_checkshare' => 30]);
            $settings = settings::from_quiz(quiz_settings::create((int) $quiz->id)->get_quiz());
            $this->assertSame(['preset' => $name] + $values, array_intersect_key((array) $settings, ['preset' => 1] + $values));
        }
        $quiz = $this->create_quiz([
            'pace_preset' => 'own',
            'pace_checkshare' => '25',
            'pace_basis' => 'equal',
            'pace_place' => '<b>',
            'pace_hintfactor' => 7,
        ]);
        $settings = settings::from_quiz(quiz_settings::create((int) $quiz->id)->get_quiz());
        $this->assertSame([25, 'equal', 'top', 200], [
            $settings->checkshare, $settings->basis, $settings->place, $settings->hintfactor,
        ]);
    }

    public function test_switching_off_and_on_keeps_the_weights(): void {
        $quiz = $this->create_quiz();
        $ids = array_keys(plan::get_slots($quiz->id));
        settings::save_details($quiz->id, [$ids[0] => 9.0], []);
        foreach (['off', 'quiet'] as $preset) {
            settings::save_from_form((object) ['id' => $quiz->id, 'coursemodule' => $quiz->cmid, 'pace_preset' => $preset]);
        }
        $settings = settings::from_quiz(quiz_settings::create((int) $quiz->id)->get_quiz());
        $this->assertSame([$ids[0] => 9.0], $settings->weights);
    }

    /**
     * Opens the page of the plan.
     *
     * @param \stdClass $quiz the quiz
     * @return plan_page
     */
    private function open_page(\stdClass $quiz): plan_page {
        $quizobj = quiz_settings::create((int) $quiz->id);
        return new plan_page($quizobj, settings::from_quiz($quizobj->get_quiz()));
    }

    public function test_page_stores_and_shows_the_plan(): void {
        $quiz = $this->create_quiz([], [1, 2, 3], [1 => 'Basics & units', 2 => 'Filters']);
        $ids = array_keys(plan::get_slots($quiz->id));
        $sink = $this->redirectEvents();
        $this->assertTrue($this->open_page($quiz)->save([$ids[0] => ' 2.5 ', $ids[1] => ''], [$ids[1] => '50', 999 => '60']));
        $events = array_filter($sink->get_events(), fn($event) => $event instanceof plan_saved);
        $this->assertCount(1, $events);
        $this->assertStringContainsString('time plan', reset($events)->get_description());
        $this->assertStringEndsWith('/mod/quiz/accessrule/pace/plan.php', reset($events)->get_url()->get_path());

        $data = $this->open_page($quiz)->export();
        $this->assertSame(['2.5', '', ''], array_column($data['rows'], 'weight'));
        $this->assertSame(['', '50', ''], array_column($data['rows'], 'by'));
        $this->assertSame(['Basics &amp; units', 'Filters', null], array_column($data['rows'], 'section'));
        $this->assertSame('24.0 min', $data['rows'][2]['planned']);
    }

    /**
     * Texts that cannot be stored.
     *
     * @return array
     */
    public static function wrong_provider(): array {
        return [
            'text' => [['many', '', ''], ['', '', '']],
            'negative' => [['-1', '', ''], ['', '', '']],
            'too heavy' => [['1001', '', ''], ['', '', '']],
            'backwards' => [['', '', ''], ['50', '40', '']],
            'in the time for checking' => [['', '', ''], ['', '90', '']],
            'part of a percent' => [['', '', ''], ['12.5', '', '']],
        ];
    }

    /**
     * One wrong field: nothing is stored, and what was typed stays in the form.
     *
     * @param string[] $weights text of each question
     * @param string[] $milestones text of each question
     */
    #[DataProvider('wrong_provider')]
    public function test_wrong_fields_store_nothing(array $weights, array $milestones): void {
        global $DB;
        $quiz = $this->create_quiz();
        $ids = array_keys(plan::get_slots($quiz->id));
        $weights = array_combine($ids, $weights);
        $milestones = array_combine($ids, $milestones);
        $page = $this->open_page($quiz);
        $this->assertFalse($page->save($weights, $milestones));
        $this->assertNull($DB->get_field('quizaccess_pace', 'details', ['quizid' => $quiz->id]));
        $data = $page->export($weights, $milestones);
        $this->assertTrue($data['haserrors']);
        $this->assertSame(array_values($weights), array_column($data['rows'], 'weight'));
        $errors = array_merge(array_column($data['rows'], 'weighterror'), array_column($data['rows'], 'byerror'));
        $this->assertCount(1, array_filter($errors));
    }

    public function test_times_in_words(): void {
        $this->assertSame('less than a minute', text::duration(49));
        $this->assertSame('1 minute', text::duration(50));
        $this->assertSame('1 minute', text::duration(89));
        $this->assertSame('2 minutes', text::duration(91));
    }
}
