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
 * Listens to the quiz.
 *
 * Every way of saving an attempt (next page, autosave, end of the time, submitting) ends in one of these events, after the quiz
 * has checked the login, the session key and the owner. The times travel as one more field of the same form.
 *
 * @package    quizaccess_pace
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class observer {
    /**
     * An attempt was saved: store the times that came with it.
     *
     * @param \core\event\base $event the event
     */
    public static function attempt_saved(\core\event\base $event): void {
        global $DB;
        // Most quizzes never send the field, so they cost no query here.
        $sent = optional_param('quizaccess_pace_time', '', PARAM_RAW);
        if ($sent === '' || (int) $event->userid !== (int) $event->relateduserid) {
            return;
        }
        $attempt = $event->get_record_snapshot('quiz_attempts', $event->objectid);
        if ($DB->record_exists_select('quizaccess_pace', "quizid = ? AND preset <> 'off'", [$attempt->quiz])) {
            time_store::record($attempt, $sent, time());
        }
    }

    /**
     * An attempt was deleted: delete its times.
     *
     * @param \core\event\base $event the event
     */
    public static function attempt_deleted(\core\event\base $event): void {
        global $DB;
        $DB->delete_records('quizaccess_pace_time', ['attemptid' => $event->objectid]);
        $DB->delete_records('quizaccess_pace_attempt', ['attemptid' => $event->objectid]);
    }

    /**
     * A course was reset. The quiz deletes its attempts there without an event for each of them.
     */
    public static function course_reset(): void {
        time_store::delete_orphans();
    }
}
