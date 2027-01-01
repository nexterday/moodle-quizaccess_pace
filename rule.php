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

use mod_quiz\form\preflight_check_form;
use mod_quiz\local\access_rule_base;
use mod_quiz\quiz_attempt;
use mod_quiz\quiz_settings;
use quizaccess_pace\local\choices;
use quizaccess_pace\local\lookback;
use quizaccess_pace\local\page;
use quizaccess_pace\local\settings;

/**
 * Quiz rule that helps people to divide their time. It never refuses anything.
 *
 * @package    quizaccess_pace
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class quizaccess_pace extends access_rule_base {
    /** @var stdClass settings of the guide */
    private stdClass $settings;

    /**
     * Creates the rule.
     *
     * @param quiz_settings $quizobj the quiz
     * @param int $timenow the time
     */
    public function __construct($quizobj, $timenow) {
        parent::__construct($quizobj, $timenow);
        $this->settings = settings::from_quiz($this->quiz);
    }

    #[\Override]
    public static function make(quiz_settings $quizobj, $timenow, $canignoretimelimits) {
        // The Moodle App refuses a quiz with a rule it does not know. This one restricts nothing, so it keeps out of the way there.
        if (!settings::from_quiz($quizobj->get_quiz()) || page::is_web_service()) {
            return null;
        }
        return new self($quizobj, $timenow);
    }

    #[\Override]
    public function description() {
        $context = $this->quizobj->get_context();
        $lines = [];
        if ($this->shows_plan()) {
            $url = new moodle_url('/mod/quiz/accessrule/pace/view.php', ['cmid' => $this->quizobj->get_cmid()]);
            $lines[] = get_string('rule_guide', 'quizaccess_pace') . ' ' . get_string('recorded', 'quizaccess_pace') . ' ' .
                html_writer::link($url, get_string('rule_change', 'quizaccess_pace'));
        } else {
            $lines[] = get_string('recorded', 'quizaccess_pace');
        }
        $url = $this->settings->visible && $this->settings->lookback ? lookback::newest_url($this->quiz->id) : null;
        if ($url) {
            $lines[] = html_writer::link($url, get_string('lookback_newest', 'quizaccess_pace'));
        }
        if (has_capability('quizaccess/pace:viewreport', $context)) {
            $url = new moodle_url('/mod/quiz/accessrule/pace/report.php', ['cmid' => $this->quizobj->get_cmid()]);
            $lines[] = html_writer::link($url, get_string('report', 'quizaccess_pace'));
        }
        if (has_capability('quizaccess/pace:manage', $context)) {
            $url = new moodle_url('/mod/quiz/accessrule/pace/plan.php', ['cmid' => $this->quizobj->get_cmid()]);
            $lines[] = html_writer::link($url, get_string('planlink', 'quizaccess_pace'));
        }
        return $lines;
    }

    /**
     * Whether students see a plan. Without a time limit there is nothing to divide.
     *
     * @return bool
     */
    private function shows_plan(): bool {
        return $this->settings->visible && $this->quiz->timelimit;
    }

    #[\Override]
    public function is_preflight_check_required($attemptid) {
        return $this->shows_plan() && ($attemptid === null || $this->waits_for_start($attemptid));
    }

    /**
     * Whether this attempt was only prepared by the scheduled task of the quiz and nobody has seen it yet.
     *
     * @param int $attemptid the attempt
     * @return bool
     */
    private function waits_for_start(int $attemptid): bool {
        global $DB;
        return $DB->record_exists('quiz_attempts', ['id' => $attemptid, 'state' => quiz_attempt::NOT_STARTED]);
    }

    #[\Override]
    public function add_preflight_check_form_fields(preflight_check_form $quizform, MoodleQuickForm $mform, $attemptid) {
        $seconds = (int) $this->quiz->timelimit;
        if ($this->quiz->timeclose) {
            $seconds = max(0, min($seconds, $this->quiz->timeclose - $this->timenow));
        }
        choices::add_fields($mform, $this->quizobj, $this->settings, $seconds);
    }

    #[\Override]
    public function validate_preflight_check($data, $files, $errors, $attemptid) {
        // The answers are only complete here. They wait in the session until the attempt exists.
        choices::keep($this->quiz->id, $data);
        return $errors;
    }

    #[\Override]
    public function setup_attempt_page($page) {
        page::setup($page, $this->quizobj, $this->settings);
    }

    #[\Override]
    public static function add_settings_form_fields(mod_quiz_mod_form $quizform, MoodleQuickForm $mform) {
        $quiz = $quizform->get_instance() ? $quizform->get_current() : null;
        settings::add_fields($mform, $quizform->get_context(), $quiz);
    }

    #[\Override]
    public static function save_settings($quiz) {
        settings::save_from_form($quiz);
    }

    #[\Override]
    public static function delete_settings($quiz) {
        global $DB;
        foreach (['quizaccess_pace_time', 'quizaccess_pace_attempt', 'quizaccess_pace'] as $table) {
            $DB->delete_records($table, ['quizid' => $quiz->id]);
        }
    }

    #[\Override]
    public static function get_settings_sql($quizid) {
        $fields = array_map(fn($name) => "pace.$name AS pace_$name", [...settings::FIELDS, 'details']);
        return [implode(', ', $fields), 'LEFT JOIN {quizaccess_pace} pace ON pace.quizid = quiz.id', []];
    }
}
