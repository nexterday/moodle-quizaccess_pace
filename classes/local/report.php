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
use mod_quiz\quiz_settings;
use mod_quiz\structure;

/**
 * Figures for teachers: how long the questions take, and whether the time limit was enough.
 *
 * They come from the first finished attempt of each person, because later ones are faster. Nobody is named, and figures from
 * fewer than five people are left out. Time says nothing about honesty, so there is no list of fast or slow people.
 *
 * @package    quizaccess_pace
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class report {
    /** @var int fewest people behind a figure */
    public const MIN_PEOPLE = 5;

    /** @var int seconds before the deadline that still count as running out of time, for the last click and the clock */
    private const MARGIN = 5;

    /** @var float a question is called long when half of the people needed this many times the planned time */
    private const LONG = 1.5;

    /** @var \stdClass[]|null first finished attempt of each person, by id */
    private ?array $attempts = null;

    /**
     * Prepares the report.
     *
     * @param quiz_settings $quizobj the quiz, without overrides of a person
     * @param \stdClass $settings settings of the guide
     * @param int $groupid only this group, 0 for everybody
     */
    public function __construct(
        /** @var quiz_settings the quiz */
        private readonly quiz_settings $quizobj,
        /** @var \stdClass settings of the guide */
        private readonly \stdClass $settings,
        /** @var int only this group, 0 for everybody */
        private readonly int $groupid,
    ) {
    }

    /**
     * Group whose figures the current person sees.
     *
     * @param \stdClass|\cm_info $cm the quiz
     * @return int|null 0 for everybody, null if this person may see nobody
     */
    public static function get_group(\stdClass|\cm_info $cm): ?int {
        $group = (int) groups_get_activity_group($cm, true);
        $all = groups_get_activity_groupmode($cm) != SEPARATEGROUPS
            || has_capability('moodle/site:accessallgroups', \context_module::instance($cm->id));
        return $group || $all ? $group : null;
    }

    /**
     * First finished attempt of each person, with the own time limit and closing date.
     *
     * @return \stdClass[]
     */
    private function get_attempts(): array {
        global $DB;
        if ($this->attempts !== null) {
            return $this->attempts;
        }
        $params = ['quizid' => $this->quizobj->get_quizid(), 'quizid2' => $this->quizobj->get_quizid(), 'deleted' => 0];
        [$statesql, $stateparams] = $DB->get_in_or_equal([quiz_attempt::FINISHED, 'submitted'], SQL_PARAMS_NAMED);
        $groupsql = '';
        if ($this->groupid) {
            $groupsql = 'JOIN {groups_members} g ON g.userid = a.userid AND g.groupid = :groupid';
            $params['groupid'] = $this->groupid;
        }
        $timesql = quiz_get_attempt_usertime_sql('iquiza.quiz = :quizid2');
        $sql = "SELECT a.id, a.userid, a.timestart, a.timefinish, own.usertimelimit, own.usertimeclose
                  FROM {quiz_attempts} a
                  JOIN {user} u ON u.id = a.userid AND u.deleted = :deleted
                  $groupsql
                  JOIN ($timesql) own ON own.id = a.id
                 WHERE a.quiz = :quizid AND a.preview = 0 AND a.state $statesql
                       AND EXISTS (SELECT 1 FROM {quizaccess_pace_time} t WHERE t.attemptid = a.id)
              ORDER BY a.attempt, a.id";
        $this->attempts = $seen = [];
        foreach ($DB->get_records_sql($sql, $params + $stateparams) as $attempt) {
            if (!isset($seen[$attempt->userid])) {
                $seen[$attempt->userid] = true;
                $this->attempts[$attempt->id] = $attempt;
            }
        }
        return $this->attempts;
    }

    /**
     * Number of people behind the figures.
     *
     * @return int
     */
    public function count_people(): int {
        return count($this->get_attempts());
    }

    /**
     * Times of all people, by question and by attempt.
     *
     * @return array[] slot => sorted seconds, and attempt => seconds
     */
    private function get_times(): array {
        global $DB;
        $attempts = $this->get_attempts();
        $slots = $totals = [];
        $rows = $DB->get_recordset_select(
            'quizaccess_pace_time',
            'quizid = ? AND seconds > 0',
            [$this->quizobj->get_quizid()],
            'slot, seconds',
            'attemptid, slot, seconds'
        );
        foreach ($rows as $row) {
            if (isset($attempts[$row->attemptid])) {
                $slots[$row->slot][] = (int) $row->seconds;
                $totals[$row->attemptid] = ($totals[$row->attemptid] ?? 0) + $row->seconds;
            }
        }
        $rows->close();
        return [$slots, $totals];
    }

    /**
     * A value below which a part of all values lies.
     *
     * @param int[] $values sorted values, at least one
     * @param float $part 0.5 for the middle
     * @return float
     */
    public static function quantile(array $values, float $part): float {
        $place = (count($values) - 1) * $part;
        $low = (int) floor($place);
        $high = (int) ceil($place);
        return $values[$low] + ($values[$high] - $values[$low]) * ($place - $low);
    }

    /**
     * Figures of each question.
     *
     * @param array[] $times slot => sorted seconds
     * @return \stdClass[] slot, number, name, mark, planned, and if enough people were there: people, low, middle, high, long
     */
    private function get_questions(array $times): array {
        $quiz = $this->quizobj->get_quiz();
        $structure = structure::create_for_quiz($this->quizobj);
        $plan = plan::create($quiz, $this->settings, $structure->get_slots());
        $questions = [];
        foreach ($structure->get_slots() as $slot) {
            $values = $times[$slot->slot] ?? [];
            $enough = count($values) >= self::MIN_PEOPLE;
            $planned = $plan->parts[$slot->slot] * $quiz->timelimit;
            $middle = $enough ? self::quantile($values, 0.5) : null;
            $questions[] = (object) [
                'slot' => (int) $slot->slot,
                'number' => $structure->get_displayed_number_for_slot($slot->slot),
                'name' => $slot->name,
                'mark' => quiz_format_question_grade($quiz, $slot->maxmark),
                'planned' => $quiz->timelimit ? $planned : null,
                'people' => $enough ? count($values) : null,
                'low' => $enough ? self::quantile($values, 0.25) : null,
                'middle' => $middle,
                'high' => $enough ? self::quantile($values, 0.75) : null,
                'long' => $enough && $planned > 0 && $middle > $planned * self::LONG,
            ];
        }
        return $questions;
    }

    /**
     * How many people ran out of time, and which limit would have been enough for nine of ten.
     *
     * People with extra time or with less time than usual are left out of the suggestion.
     *
     * @param int[] $totals attempt => seconds on all questions
     * @return array
     */
    private function get_limit(array $totals): array {
        $limit = (int) $this->quizobj->get_quiz()->timelimit;
        $ranout = 0;
        $usual = $usualranout = [];
        foreach ($this->get_attempts() as $attempt) {
            $ends = array_filter([
                $attempt->usertimelimit ? $attempt->timestart + $attempt->usertimelimit : 0,
                (int) $attempt->usertimeclose,
            ]);
            $late = $ends && $attempt->timefinish >= min($ends) - self::MARGIN;
            $ranout += $late ? 1 : 0;
            $cut = $limit && $attempt->usertimeclose && $attempt->timestart + $limit > $attempt->usertimeclose;
            if ((int) $attempt->usertimelimit === $limit && !$cut) {
                // Without a limit, an attempt may be open for days. Then only the time on the questions counts.
                $usual[] = $limit ? $attempt->timefinish - $attempt->timestart : $totals[$attempt->id] ?? 0;
                $usualranout[] = $late && $limit;
            }
        }
        $result = ['ranout' => $ranout, 'usual' => count($usual)];
        if (count($usual) >= self::MIN_PEOPLE) {
            sort($usual);
            $need = self::quantile($usual, 0.9);
            $result += [
                'need' => text::duration($need),
                'suggestion' => text::duration(ceil($need / (5 * MINSECS)) * 5 * MINSECS),
                // With so many people stopped by the clock, nobody knows how long they would have needed.
                'tooshort' => count(array_filter($usualranout)) * 10 > count($usual),
            ];
        }
        return $result;
    }

    /**
     * Data of the page.
     *
     * @return array
     */
    public function export(): array {
        $people = $this->count_people();
        if ($people < self::MIN_PEOPLE) {
            return ['enough' => false, 'minimum' => self::MIN_PEOPLE];
        }
        [$times, $totals] = $this->get_times();
        $questions = $this->get_questions($times);
        $longest = max([1, ...array_column($questions, 'high'), ...array_column($questions, 'planned')]);
        $percent = fn($value) => round($value / $longest * 100, 1);
        $exact = fn($value) => $value === null ? null : text::exact($value);
        return [
            'enough' => true,
            'people' => $people,
            'hasplan' => (bool) $this->quizobj->get_quiz()->timelimit,
            'questions' => array_map(fn($question) => [
                'number' => $question->number,
                'name' => format_string($question->name),
                'mark' => $question->mark,
                'hasfigures' => $question->middle !== null,
                'middle' => $exact($question->middle),
                'low' => $exact($question->low),
                'high' => $exact($question->high),
                'planned' => $exact($question->planned),
                'long' => $question->long,
                'barstart' => $percent($question->low),
                'barwidth' => $percent($question->high - $question->low),
                'middleat' => $percent($question->middle),
                'plannedat' => $percent($question->planned),
            ], $questions),
        ] + $this->get_limit($totals);
    }

    /**
     * Rows for a file. Seconds as whole numbers, so that a spreadsheet can calculate with them.
     *
     * @return array[]
     */
    public function get_rows(): array {
        if ($this->count_people() < self::MIN_PEOPLE) {
            return [];
        }
        $round = fn($value) => $value === null ? '' : (int) round($value);
        return array_map(fn($question) => [
            'number' => self::make_safe($question->number),
            'name' => self::make_safe(html_to_text(format_string($question->name), 0, false)),
            'mark' => $question->mark,
            'people' => $question->people ?? '',
            'low' => $round($question->low),
            'middle' => $round($question->middle),
            'high' => $round($question->high),
            'planned' => $round($question->planned),
        ], $this->get_questions($this->get_times()[0]));
    }

    /**
     * Names of the columns of the file.
     *
     * @return string[]
     */
    public static function get_columns(): array {
        $columns = [
            'number' => get_string('question'),
            'name' => get_string('name'),
            'mark' => get_string('marks', 'quizaccess_pace'),
        ];
        foreach (['people', 'low', 'middle', 'high', 'planned'] as $name) {
            $columns[$name] = get_string('column_' . $name, 'quizaccess_pace');
        }
        return $columns;
    }

    /**
     * Keeps a spreadsheet from reading a name as a formula.
     *
     * @param string $text the text
     * @return string
     */
    private static function make_safe(string $text): string {
        return preg_match('/^[=+\-@\t\r]/', $text) ? "'" . $text : $text;
    }
}
