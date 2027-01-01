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

/**
 * Settings of the pace guide in one quiz: fields of the quiz form and the stored row.
 *
 * @package    quizaccess_pace
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class settings {
    /**
     * Adds the fields to the settings form of the quiz.
     *
     * @param \MoodleQuickForm $mform the form
     * @param \context $context the quiz, or the course while the quiz is being created
     */
    public static function add_fields(\MoodleQuickForm $mform, \context $context): void {
        $mform->addElement('selectyesno', 'pace_enabled', get_string('enabled', 'quizaccess_pace'));
        $mform->addHelpButton('pace_enabled', 'enabled', 'quizaccess_pace');
        $mform->setDefault('pace_enabled', 0);
        if (!has_capability('quizaccess/pace:manage', $context)) {
            $mform->hardFreeze('pace_enabled');
        }
    }

    /**
     * Stores what the quiz form sent. Without the field (web services, other plugins) or the right, everything stays as it is.
     *
     * @param \stdClass $quiz data of the quiz form, with the id of the quiz
     */
    public static function save_from_form(\stdClass $quiz): void {
        global $DB;
        if (!isset($quiz->pace_enabled)) {
            return;
        }
        if (!has_capability('quizaccess/pace:manage', \context_module::instance($quiz->coursemodule))) {
            return;
        }
        $row = ['quizid' => $quiz->id, 'enabled' => empty($quiz->pace_enabled) ? 0 : 1];
        $id = $DB->get_field('quizaccess_pace', 'id', ['quizid' => $quiz->id]);
        if ($id) {
            $DB->update_record('quizaccess_pace', ['id' => $id] + $row);
        } else {
            $DB->insert_record('quizaccess_pace', $row);
        }
    }
}
