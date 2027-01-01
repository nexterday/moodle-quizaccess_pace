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

use mod_quiz\quiz_attempt;
use question_display_options;

/**
 * Shows after an attempt where the time went.
 *
 * The times belong to the student and can always be seen once the attempt is over. Marks are beside them only when the review
 * options of the quiz show them, and not while the grade is hidden in the gradebook.
 *
 * @package    quizaccess_pace
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class lookback {
    /**
     * Prepares the page.
     *
     * @param quiz_attempt $attemptobj the attempt
     * @param \stdClass $settings settings of the guide
     */
    public function __construct(
        /** @var quiz_attempt the attempt */
        private readonly quiz_attempt $attemptobj,
        /** @var \stdClass settings of the guide */
        private readonly \stdClass $settings,
    ) {
    }

    /**
     * Whether the current person may see the times of this attempt now.
     *
     * @return bool
     */
    public function is_allowed(): bool {
        if (!$this->attemptobj->is_finished()) {
            return false;
        }
        if ($this->attemptobj->is_own_attempt()) {
            return $this->settings->visible && $this->settings->lookback;
        }
        // The quiz checks the groups here.
        return $this->attemptobj->has_capability('quizaccess/pace:viewreport') && $this->attemptobj->is_review_allowed();
    }

    /**
     * Address of the page.
     *
     * @param int $attemptid the attempt
     * @return \moodle_url
     */
    public static function url(int $attemptid): \moodle_url {
        return new \moodle_url('/mod/quiz/accessrule/pace/lookback.php', ['attempt' => $attemptid]);
    }

    /**
     * Address for the newest finished attempt of the current person.
     *
     * @param int $quizid the quiz
     * @return \moodle_url|null
     */
    public static function newest_url(int $quizid): ?\moodle_url {
        global $USER;
        $attempts = quiz_get_user_attempts($quizid, $USER->id, 'finished', true);
        return $attempts ? self::url(end($attempts)->id) : null;
    }

    /**
     * How much of the marks may be shown.
     *
     * @return int one of the constants of question_display_options
     */
    private function get_marks_option(): int {
        $option = (int) $this->attemptobj->get_display_options(true)->marks;
        if ($option === question_display_options::MARK_AND_MAX && $this->attemptobj->is_own_attempt() && $this->is_grade_hidden()) {
            return question_display_options::MAX_ONLY;
        }
        return $option;
    }

    /**
     * Whether the grade is hidden in the gradebook.
     *
     * @return bool
     */
    private function is_grade_hidden(): bool {
        global $CFG;
        require_once($CFG->libdir . '/gradelib.php');
        $item = \grade_item::fetch([
            'courseid' => $this->attemptobj->get_courseid(),
            'itemtype' => 'mod',
            'itemmodule' => 'quiz',
            'iteminstance' => $this->attemptobj->get_quizid(),
            'itemnumber' => 0,
        ]);
        return $item && ($item->is_hidden() || $item->get_grade($this->attemptobj->get_userid(), false)->is_hidden());
    }

    /**
     * Data of the page.
     *
     * @return array
     */
    public function export(): array {
        $attempt = $this->attemptobj->get_attempt();
        $quiz = $this->attemptobj->get_quiz();
        $times = time_store::get($attempt->id);
        $plan = plan::create($quiz, $this->settings, plan::get_slots($quiz->id), choices::get_check_share($attempt->id));
        $limit = (int) $quiz->timelimit;
        $marks = $this->get_marks_option();
        $longest = max([1, ...array_column($times, 0), ...array_map(fn($part) => $part * $limit, $plan->parts)]);
        $rows = [];
        foreach ($this->attemptobj->get_slots() as $slot) {
            [$seconds, $visits] = $times[$slot] ?? [0, 0];
            $planned = ($plan->parts[$slot] ?? 0) * $limit;
            $rows[] = [
                'number' => $this->attemptobj->get_question_number($slot),
                'time' => text::exact($seconds),
                'planned' => $limit ? text::exact($planned) : null,
                'visits' => $visits,
                'mark' => $this->format_mark($slot, $marks),
                'width' => round($seconds / $longest * 100, 1),
                'plannedwidth' => round($planned / $longest * 100, 1),
            ];
        }
        return [
            'hastimes' => (bool) $times,
            'hasplan' => (bool) $limit,
            'showmarks' => $marks >= question_display_options::MAX_ONLY,
            'shared' => $this->has_shared_pages($attempt->layout),
            'total' => text::exact(array_sum(array_column($times, 0))),
            'duration' => text::exact(max(0, $attempt->timefinish - $attempt->timestart)),
            'rows' => $rows,
            'backurl' => $this->attemptobj->view_url()->out(false),
        ];
    }

    /**
     * Mark of a question, as far as it may be shown.
     *
     * @param int $slot the question
     * @param int $option see get_marks_option()
     * @return string
     */
    private function format_mark(int $slot, int $option): string {
        $question = $this->attemptobj->get_question_attempt($slot);
        $decimals = $this->attemptobj->get_quiz()->questiondecimalpoints;
        $decimals = $decimals == -1 ? $this->attemptobj->get_quiz()->decimalpoints : $decimals;
        $max = format_float((float) $question->get_max_mark(), $decimals, true, true);
        if (!(float) $question->get_max_mark()) {
            return '';
        }
        return match (true) {
            $option < question_display_options::MARK_AND_MAX => get_string('maxmark', 'quizaccess_pace', $max),
            $question->get_state() === \question_state::$needsgrading => get_string('notmarked', 'quizaccess_pace', $max),
            // A question without an answer has no mark of its own, and counts as zero.
            default => get_string('markof', 'quizaccess_pace', [
                'mark' => format_float((float) $question->get_mark(), $decimals, true, true),
                'max' => $max,
            ]),
        };
    }

    /**
     * Whether a page holds several questions. Then the time of each one is an estimate.
     *
     * @param string $layout layout of the attempt, for example "1,2,0,3,0"
     * @return bool
     */
    private function has_shared_pages(string $layout): bool {
        return (bool) preg_match('/[1-9]\d*,[1-9]/', $layout);
    }
}
