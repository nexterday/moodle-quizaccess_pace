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

/**
 * Event observers of the quiz pace guide.
 *
 * All of them run after the transaction of the quiz is committed: a fault here must never undo an answer.
 *
 * @package    quizaccess_pace
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$observers = [];

foreach (['attempt_updated', 'attempt_autosaved', 'attempt_submitted', 'attempt_becameoverdue'] as $name) {
    $observers[] = [
        'eventname' => '\\mod_quiz\\event\\' . $name,
        'callback' => '\\quizaccess_pace\\local\\observer::attempt_saved',
        'internal' => false,
    ];
}

$observers[] = [
    'eventname' => '\\core\\event\\course_reset_ended',
    'callback' => '\\quizaccess_pace\\local\\observer::course_reset',
    'internal' => false,
];

$observers[] = [
    'eventname' => '\\mod_quiz\\event\\attempt_deleted',
    'callback' => '\\quizaccess_pace\\local\\observer::attempt_deleted',
    'internal' => false,
];
