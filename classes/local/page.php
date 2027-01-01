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

use core\hook\output\before_footer_html_generation;
use mod_quiz\quiz_attempt;
use mod_quiz\quiz_settings;

/**
 * Brings the pace guide onto the page of a running attempt.
 *
 * A quiz rule may prepare the page but cannot print anything. So setup() collects what the browser needs while the quiz
 * prepares the page, print_guide() prints it in front of the footer, and the script moves it to its place above the questions.
 * That costs no request and works in every theme and in the secure window.
 *
 * @package    quizaccess_pace
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class page {
    /** @var array|null what the script of this page gets, null on all other pages */
    private static ?array $config = null;

    /** @var \moodle_url|null page with the times of the reviewed attempt */
    private static ?\moodle_url $lookback = null;

    /** @var bool|null answer for unit tests, which cannot change the constant of Moodle */
    private static ?bool $webservice = null;

    /**
     * Whether this request comes from the Moodle App or another program instead of a browser page.
     *
     * @return bool
     */
    public static function is_web_service(): bool {
        return self::$webservice ?? WS_SERVER;
    }

    /**
     * Prepares the guide if this is the page of an own running attempt.
     *
     * The quiz calls this for the start, summary and review pages as well.
     *
     * @param \moodle_page $page the page
     * @param quiz_settings $quizobj the quiz, with overrides of the person
     * @param \stdClass $settings settings of the guide
     */
    public static function setup(\moodle_page $page, quiz_settings $quizobj, \stdClass $settings): void {
        global $DB, $USER;
        self::$config = null;
        self::$lookback = null;
        $path = $page->url->get_path();
        if (str_ends_with($path, '/mod/quiz/review.php')) {
            $lookback = new lookback(quiz_attempt::create((int) $page->url->param('attempt')), $settings);
            self::$lookback = $lookback->is_allowed() ? lookback::url((int) $page->url->param('attempt')) : null;
        }
        if (!str_ends_with($path, '/mod/quiz/attempt.php')) {
            return;
        }
        $attempt = $DB->get_record('quiz_attempts', ['id' => (int) $page->url->param('attempt'), 'quiz' => $quizobj->get_quizid()]);
        if (!$attempt || (int) $attempt->userid !== (int) $USER->id) {
            return;
        }
        $start = choices::apply($quizobj, $settings, $attempt);
        if ($start && !$page->url->param('page')) {
            redirect(new \moodle_url($page->url, ['page' => $start]));
        }
        self::$config = [
            'attempt' => (int) $attempt->id,
            'times' => (object) time_store::get($attempt->id),
        ] + self::get_guide($page, $quizobj, $settings, $attempt);
        $page->requires->js_call_amd('quizaccess_pace/attempt', 'init');
    }

    /**
     * What the guide needs beside the times.
     *
     * @param \moodle_page $page the page
     * @param quiz_settings $quizobj the quiz, with overrides of the person
     * @param \stdClass $settings settings of the guide
     * @param \stdClass $attempt row of quiz_attempts
     * @return array empty if this person gets no guide
     */
    private static function get_guide(
        \moodle_page $page,
        quiz_settings $quizobj,
        \stdClass $settings,
        \stdClass $attempt
    ): array {
        $quiz = $quizobj->get_quiz();
        $view = choices::get_view();
        if (!$settings->visible || !$quiz->timelimit || $view === 'off') {
            return [];
        }
        $end = $attempt->timestart + $quiz->timelimit;
        if ($quiz->timeclose) {
            $end = min($end, $quiz->timeclose);
        }
        $now = time();
        $plan = plan::create($quiz, $settings, plan::get_slots($quiz->id), choices::get_check_share($attempt->id));
        // With these in the page, the script has all texts without a request.
        $page->requires->strings_for_js([
            'checking', 'checking_flagged', 'checking_nothing', 'checking_nothing_inorder', 'checking_open', 'close',
            'detail_ahead', 'detail_behind', 'detail_check', 'detail_milestone', 'detail_milestone_passed', 'detail_page',
            'fold', 'goon', 'hint', 'hint_inorder', 'later', 'lessthanaminute', 'minutes', 'oneminute', 'opennumber',
            'state_ahead', 'state_behind', 'state_even', 'state_finished', 'unfold',
        ], 'quizaccess_pace');
        return [
            'elapsed' => max(0, $now - $attempt->timestart),
            'left' => $end - $now,
            'parts' => (object) $plan->parts,
            'check' => $plan->check,
            'milestones' => array_map(
                fn($slot, $part) => ['slot' => $slot, 'part' => $part],
                array_keys($plan->notches),
                $plan->notches
            ),
            'hintfactor' => $settings->hints ? $settings->hintfactor / 100 : 0,
            'free' => $quiz->navmethod === QUIZ_NAVMETHOD_FREE,
            'place' => $settings->place,
            'view' => $view,
            'folded' => (bool) get_user_preferences('quizaccess_pace_folded', 0),
        ];
    }

    /**
     * Prints the guide in front of the footer. Called on every page of the site, so it leaves at once where there is nothing to do.
     *
     * @param before_footer_html_generation $hook the hook
     */
    public static function print_guide(before_footer_html_generation $hook): void {
        if (self::$lookback) {
            $link = \html_writer::link(self::$lookback, get_string('lookback_link', 'quizaccess_pace'));
            $hook->add_html(\html_writer::tag('p', $link, ['class' => 'quizaccess_pace-link']));
            self::$lookback = null;
        }
        if (self::$config === null) {
            return;
        }
        $check = self::$config['check'] ?? 0;
        $hook->add_html($hook->renderer->render_from_template('quizaccess_pace/guide', [
            'config' => json_encode(self::$config),
            'place' => self::$config['place'] ?? 'top',
            'view' => self::$config['view'] ?? 'off',
            'check' => $check * 100,
            'checkstart' => (1 - $check) * 100,
            'free' => self::$config['free'] ?? false,
            'notches' => array_map(
                fn($milestone) => ['position' => round($milestone['part'] * 100, 2)],
                self::$config['milestones'] ?? []
            ),
        ]));
        self::$config = null;
    }
}
