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

use mod_quiz\question\display_options;
use question_display_options;

/**
 * Divides the time of a quiz among its questions.
 *
 * The result is one number per question: its part of the whole time. Everything else follows from that. Extra time only makes
 * the whole longer, and the planned time of finished work is the sum of its parts, in whatever order somebody works.
 *
 * @package    quizaccess_pace
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class plan {
    /** @var int highest weight of a question */
    public const MAX_WEIGHT = 1000;

    /** @var float[] slot => part of the whole time */
    public readonly array $parts;

    /** @var float[] last slot of each milestone => part of the time at which it should be reached */
    public readonly array $notches;

    /**
     * Calculates the plan.
     *
     * @param float[] $weights slot => weight, in the order of the quiz
     * @param float $check part of the time kept for checking, 0 to below 1
     * @param float[] $milestones slot => part of the time at which this question and all before it should be done
     */
    public function __construct(
        array $weights,
        /** @var float part of the time kept for checking */
        public readonly float $check,
        array $milestones = [],
    ) {
        if ($weights && !array_sum($weights)) {
            // A quiz in which nothing has a weight: all questions count the same.
            $weights = array_fill_keys(array_keys($weights), 1);
        }
        $parts = $notches = $segment = [];
        $from = 0;
        $open = count(array_filter($weights));
        foreach ($weights as $slot => $weight) {
            $segment[$slot] = $weight;
            $open -= $weight > 0 ? 1 : 0;
            $until = $milestones[$slot] ?? 0;
            // A mark that leaves no time for what comes before or after it cannot be kept, so it does not count.
            if ($until > $from && $until < 1 - $check && $open && array_sum($segment)) {
                $parts += self::divide($segment, $until - $from);
                $notches[$slot] = $until;
                $from = $until;
                $segment = [];
            }
        }
        $this->parts = $parts + self::divide($segment, 1 - $check - $from);
        $this->notches = $notches;
    }

    /**
     * Divides a stretch of time by weight.
     *
     * @param float[] $weights slot => weight
     * @param float $time the stretch
     * @return float[] slot => part
     */
    private static function divide(array $weights, float $time): array {
        $sum = array_sum($weights);
        return array_map(fn($weight) => $sum ? $time * $weight / $sum : 0.0, $weights);
    }

    /**
     * Plan of a quiz.
     *
     * @param \stdClass $quiz settings of the quiz
     * @param \stdClass $settings settings of the guide
     * @param \stdClass[] $slots rows of quiz_slots in order
     * @param int|null $checkshare own share of a student in percent, null for that of the quiz
     * @return self
     */
    public static function create(\stdClass $quiz, \stdClass $settings, array $slots, ?int $checkshare = null): self {
        $equal = $settings->basis === 'equal' || !self::marks_visible($quiz);
        $check = ($checkshare ?? $settings->checkshare) / 100;
        // Milestones are set for the share of the quiz. With an own share they move along.
        $scale = (1 - $check) / (1 - $settings->checkshare / 100) / 100;
        $weights = $milestones = [];
        foreach ($slots as $slot) {
            $mark = (float) $slot->maxmark;
            $weights[(int) $slot->slot] = $settings->weights[$slot->id] ?? ($equal ? (float) ($mark > 0) : $mark);
            if (isset($settings->milestones[$slot->id])) {
                $milestones[(int) $slot->slot] = $settings->milestones[$slot->id] * $scale;
            }
        }
        return new self($weights, $check, $milestones);
    }

    /**
     * Whether students see during the attempt how many marks a question is worth. If not, the plan must not give it away.
     *
     * @param \stdClass $quiz settings of the quiz
     * @return bool
     */
    public static function marks_visible(\stdClass $quiz): bool {
        return display_options::make_from_quiz($quiz, display_options::DURING)->marks >= question_display_options::MAX_ONLY;
    }

    /**
     * The questions of a quiz.
     *
     * @param int $quizid the quiz
     * @return \stdClass[] id, slot, page, maxmark
     */
    public static function get_slots(int $quizid): array {
        global $DB;
        return $DB->get_records('quiz_slots', ['quizid' => $quizid], 'slot', 'id, slot, page, maxmark');
    }
}
