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

use mod_quiz\local\access_rule_base;
use mod_quiz\quiz_settings;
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
    #[\Override]
    public static function make(quiz_settings $quizobj, $timenow, $canignoretimelimits) {
        // The Moodle App refuses a quiz with a rule it does not know. This one restricts nothing, so it keeps out of the way there.
        if (empty($quizobj->get_quiz()->pace_enabled) || page::is_web_service()) {
            return null;
        }
        return new self($quizobj, $timenow);
    }

    #[\Override]
    public function setup_attempt_page($page) {
        page::setup($page, $this->quiz);
    }

    #[\Override]
    public static function add_settings_form_fields(mod_quiz_mod_form $quizform, MoodleQuickForm $mform) {
        settings::add_fields($mform, $quizform->get_context());
    }

    #[\Override]
    public static function save_settings($quiz) {
        settings::save_from_form($quiz);
    }

    #[\Override]
    public static function delete_settings($quiz) {
        global $DB;
        $DB->delete_records('quizaccess_pace_time', ['quizid' => $quiz->id]);
        $DB->delete_records('quizaccess_pace', ['quizid' => $quiz->id]);
    }

    #[\Override]
    public static function get_settings_sql($quizid) {
        return ['pace.enabled AS pace_enabled', 'LEFT JOIN {quizaccess_pace} pace ON pace.quizid = quiz.id', []];
    }
}
