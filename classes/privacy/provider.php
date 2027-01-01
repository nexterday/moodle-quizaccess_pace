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

namespace quizaccess_pace\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_userlist;
use mod_quiz\privacy\quizaccess_provider;
use mod_quiz\privacy\quizaccess_user_provider;
use mod_quiz\quiz_settings;

/**
 * Privacy: the time per question of each attempt.
 *
 * @package    quizaccess_pace
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    quizaccess_provider,
    quizaccess_user_provider {
    #[\Override]
    public static function get_metadata(collection $collection): collection {
        $fields = [];
        foreach (['quizid', 'attemptid', 'userid', 'slot', 'seconds', 'visits'] as $name) {
            $fields[$name] = 'privacy:metadata:time:' . $name;
        }
        $collection->add_database_table('quizaccess_pace_time', $fields, 'privacy:metadata:time');
        return $collection;
    }

    #[\Override]
    public static function export_quizaccess_user_data(quiz_settings $quiz, \stdClass $user): \stdClass {
        global $DB;
        $rows = $DB->get_records(
            'quizaccess_pace_time',
            ['quizid' => $quiz->get_quizid(), 'userid' => $user->id],
            'attemptid, slot',
            'id, attemptid, slot, seconds, visits'
        );
        $data = new \stdClass();
        foreach ($rows as $row) {
            unset($row->id);
            $data->times[] = $row;
        }
        return $data;
    }

    #[\Override]
    public static function delete_quizaccess_data_for_all_users_in_context(quiz_settings $quiz) {
        global $DB;
        $DB->delete_records('quizaccess_pace_time', ['quizid' => $quiz->get_quizid()]);
    }

    #[\Override]
    public static function delete_quizaccess_data_for_user(quiz_settings $quiz, \stdClass $user) {
        global $DB;
        $DB->delete_records('quizaccess_pace_time', ['quizid' => $quiz->get_quizid(), 'userid' => $user->id]);
    }

    #[\Override]
    public static function delete_quizaccess_data_for_users(approved_userlist $userlist) {
        global $DB;
        $context = $userlist->get_context();
        if (!$context instanceof \context_module || !$userlist->get_userids()) {
            return;
        }
        $cm = get_coursemodule_from_id('quiz', $context->instanceid);
        if ($cm) {
            [$sql, $params] = $DB->get_in_or_equal($userlist->get_userids(), SQL_PARAMS_NAMED);
            $params['quizid'] = $cm->instance;
            $DB->delete_records_select('quizaccess_pace_time', "quizid = :quizid AND userid $sql", $params);
        }
    }
}
