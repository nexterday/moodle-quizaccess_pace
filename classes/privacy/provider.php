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
use core_privacy\local\request\writer;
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
    \core_privacy\local\request\user_preference_provider,
    quizaccess_provider,
    quizaccess_user_provider {
    /** @var string[] tables with data of persons */
    private const TABLES = ['quizaccess_pace_time', 'quizaccess_pace_attempt'];

    #[\Override]
    public static function get_metadata(collection $collection): collection {
        $fields = [];
        foreach (['quizid', 'attemptid', 'userid', 'slot', 'seconds', 'visits'] as $name) {
            $fields[$name] = 'privacy:metadata:time:' . $name;
        }
        $collection->add_database_table('quizaccess_pace_time', $fields, 'privacy:metadata:time');
        $fields = [];
        foreach (['quizid', 'attemptid', 'userid', 'checkshare'] as $name) {
            $fields[$name] = 'privacy:metadata:attempt:' . $name;
        }
        $collection->add_database_table('quizaccess_pace_attempt', $fields, 'privacy:metadata:attempt');
        $collection->add_user_preference('quizaccess_pace_view', 'privacy:metadata:preference:view');
        $collection->add_user_preference('quizaccess_pace_folded', 'privacy:metadata:preference:folded');
        return $collection;
    }

    #[\Override]
    public static function export_user_preferences(int $userid) {
        foreach (['view', 'folded'] as $name) {
            $value = get_user_preferences('quizaccess_pace_' . $name, null, $userid);
            if ($value !== null) {
                writer::export_user_preference(
                    'quizaccess_pace',
                    'quizaccess_pace_' . $name,
                    $value,
                    get_string('privacy:metadata:preference:' . $name, 'quizaccess_pace')
                );
            }
        }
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
        $rows = $DB->get_records(
            'quizaccess_pace_attempt',
            ['quizid' => $quiz->get_quizid(), 'userid' => $user->id],
            'attemptid',
            'attemptid, checkshare'
        );
        if ($rows) {
            $data->choices = array_values($rows);
        }
        return $data;
    }

    #[\Override]
    public static function delete_quizaccess_data_for_all_users_in_context(quiz_settings $quiz) {
        global $DB;
        foreach (self::TABLES as $table) {
            $DB->delete_records($table, ['quizid' => $quiz->get_quizid()]);
        }
    }

    #[\Override]
    public static function delete_quizaccess_data_for_user(quiz_settings $quiz, \stdClass $user) {
        global $DB;
        foreach (self::TABLES as $table) {
            $DB->delete_records($table, ['quizid' => $quiz->get_quizid(), 'userid' => $user->id]);
        }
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
            foreach (self::TABLES as $table) {
                $DB->delete_records_select($table, "quizid = :quizid AND userid $sql", $params);
            }
        }
    }
}
