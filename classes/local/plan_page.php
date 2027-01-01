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

namespace quizaccess_pace\local;

use mod_quiz\quiz_settings;
use mod_quiz\structure;
use quizaccess_pace\event\plan_saved;

/**
 * The page on which a teacher gives single questions another weight and sets milestones.
 *
 * @package    quizaccess_pace
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class plan_page {
    /** @var string[] texts of wrong fields, by name of the field */
    private array $errors = [];

    /**
     * Prepares the page.
     *
     * @param quiz_settings $quizobj the quiz
     * @param \stdClass $settings settings of the guide
     */
    public function __construct(
        /** @var quiz_settings the quiz */
        private readonly quiz_settings $quizobj,
        /** @var \stdClass settings of the guide */
        private readonly \stdClass $settings,
    ) {
    }

    /**
     * Checks and stores what was sent.
     *
     * @param string[] $weights text by id of the slot
     * @param string[] $milestones text by id of the slot
     * @return bool false if something is wrong, then nothing is stored
     */
    public function save(array $weights, array $milestones): bool {
        $cleanweights = $cleanmilestones = [];
        $last = 0;
        foreach (array_keys(plan::get_slots($this->quizobj->get_quizid())) as $id) {
            $weight = trim($weights[$id] ?? '');
            if ($weight !== '') {
                $cleanweights[$id] = $this->read_weight($id, $weight);
            }
            $milestone = trim($milestones[$id] ?? '');
            if ($milestone !== '') {
                $last = $cleanmilestones[$id] = $this->read_milestone($id, $milestone, $last);
            }
        }
        if ($this->errors) {
            return false;
        }
        settings::save_details($this->quizobj->get_quizid(), $cleanweights, $cleanmilestones);
        plan_saved::create([
            'objectid' => $this->quizobj->get_quizid(),
            'context' => $this->quizobj->get_context(),
        ])->trigger();
        return true;
    }

    /**
     * Reads a weight.
     *
     * @param int $id the slot
     * @param string $text what was typed
     * @return float
     */
    private function read_weight(int $id, string $text): float {
        $weight = unformat_float($text, true);
        if ($weight === false || $weight < 0 || $weight > plan::MAX_WEIGHT) {
            $this->errors["weight$id"] = get_string('error_weight', 'quizaccess_pace', plan::MAX_WEIGHT);
        }
        return round((float) $weight, 2);
    }

    /**
     * Reads a milestone.
     *
     * @param int $id the slot
     * @param string $text what was typed
     * @param int $last the mark before
     * @return int percent of the time, the mark before if this one is wrong
     */
    private function read_milestone(int $id, string $text, int $last): int {
        $limit = 100 - $this->settings->checkshare;
        if (ctype_digit($text) && (int) $text > $last && (int) $text < $limit) {
            return (int) $text;
        }
        $this->errors["by$id"] = get_string('error_milestone', 'quizaccess_pace', ['min' => $last + 1, 'max' => $limit - 1]);
        return $last;
    }

    /**
     * Data of the page.
     *
     * @param string[]|null $weights what was sent, null for the stored values
     * @param string[]|null $milestones what was sent, null for the stored values
     * @return array
     */
    public function export(?array $weights = null, ?array $milestones = null): array {
        $quiz = $this->quizobj->get_quiz();
        $structure = structure::create_for_quiz($this->quizobj);
        $plan = plan::create($quiz, $this->settings, $structure->get_slots());
        $format = fn($value) => $value === null ? '' : format_float($value, 2, true, true);
        $rows = [];
        foreach ($structure->get_sections() as $section) {
            foreach ($structure->get_slots_in_section($section->id) as $i => $number) {
                $slot = $structure->get_slot_by_number($number);
                $equal = $this->settings->basis === 'equal' || !plan::marks_visible($quiz);
                $rows[] = [
                    'section' => $i === 0 && $section->heading !== '' ? format_string($section->heading) : null,
                    'id' => $slot->id,
                    'slot' => $number,
                    'number' => $structure->get_displayed_number_for_slot($number),
                    'name' => format_string($slot->name),
                    'marks' => quiz_format_question_grade($quiz, $slot->maxmark),
                    'default' => format_float($equal ? (float) ($slot->maxmark > 0) : $slot->maxmark, 2, true, true),
                    'weight' => $weights ? ($weights[$slot->id] ?? '') : $format($this->settings->weights[$slot->id] ?? null),
                    'weighterror' => $this->errors["weight$slot->id"] ?? null,
                    'by' => $milestones ? ($milestones[$slot->id] ?? '') : $format($this->settings->milestones[$slot->id] ?? null),
                    'byerror' => $this->errors["by$slot->id"] ?? null,
                    'planned' => $this->planned($plan->parts[$number]),
                ];
            }
        }
        return [
            'action' => (new \moodle_url('/mod/quiz/accessrule/pace/plan.php'))->out(false),
            'cmid' => $this->quizobj->get_cmid(),
            'sesskey' => sesskey(),
            'hiddenmarks' => !plan::marks_visible($quiz),
            'haserrors' => (bool) $this->errors,
            'check' => $this->settings->checkshare,
            'seconds' => (int) $quiz->timelimit,
            'notimelimit' => !$quiz->timelimit,
            'separator' => get_string('decsep', 'langconfig'),
            'max' => 99 - $this->settings->checkshare,
            'rows' => $rows,
            'backurl' => $this->quizobj->view_url()->out(false),
        ];
    }

    /**
     * Planned time of a question, in minutes or in percent when the quiz has no time limit.
     *
     * @param float $part part of the time
     * @return string
     */
    private function planned(float $part): string {
        $limit = (int) $this->quizobj->get_quiz()->timelimit;
        return $limit
            ? get_string('minutes_short', 'quizaccess_pace', format_float($part * $limit / MINSECS, 1))
            : get_string('percents', 'moodle', format_float($part * 100, 1));
    }
}
