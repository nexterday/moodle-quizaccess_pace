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
        if (!str_ends_with($page->url->get_path(), '/mod/quiz/attempt.php')) {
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
        ];
        $page->requires->js_call_amd('quizaccess_pace/attempt', 'init');
    }

    /**
     * Prints the guide in front of the footer. Called on every page of the site, so it leaves at once where there is nothing to do.
     *
     * @param before_footer_html_generation $hook the hook
     */
    public static function print_guide(before_footer_html_generation $hook): void {
        if (self::$config === null) {
            return;
        }
        $hook->add_html(\html_writer::div('', 'quizaccess_pace', [
            'id' => 'quizaccess_pace',
            'hidden' => 'hidden',
            'data-config' => json_encode(self::$config),
        ]));
        self::$config = null;
    }
}
