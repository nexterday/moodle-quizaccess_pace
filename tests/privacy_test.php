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

namespace quizaccess_pace;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\writer;
use mod_quiz\quiz_settings;
use PHPUnit\Framework\Attributes\CoversClass;
use quizaccess_pace\local\time_store;
use quizaccess_pace\privacy\provider;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/quiz/accessrule/pace/tests/fixtures/pace_testcase.php');

/**
 * Tests of the privacy provider.
 *
 * @package    quizaccess_pace
 * @category   test
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(provider::class)]
final class privacy_test extends pace_testcase {
    public function test_all_columns_are_declared_with_a_text(): void {
        global $DB;
        $declared = ['quizaccess_pace_time' => [], 'quizaccess_pace_attempt' => []];
        foreach (provider::get_metadata(new collection('quizaccess_pace'))->get_collection() as $item) {
            $this->assertTrue(get_string_manager()->string_exists($item->get_summary(), 'quizaccess_pace'));
            if ($item instanceof \core_privacy\local\metadata\types\user_preference) {
                continue;
            }
            foreach ($item->get_privacy_fields() as $name => $text) {
                $declared[$item->get_name()][] = $name;
                $this->assertTrue(get_string_manager()->string_exists($text, 'quizaccess_pace'), $text);
            }
        }
        foreach ($declared as $table => $fields) {
            $this->assertEqualsCanonicalizing(array_diff(array_keys($DB->get_columns($table)), ['id']), $fields);
        }
    }

    public function test_preferences_are_exported(): void {
        $user = $this->getDataGenerator()->create_user();
        provider::export_user_preferences($user->id);
        $writer = writer::with_context(\context_system::instance());
        $this->assertFalse($writer->has_any_data());
        set_user_preference('quizaccess_pace_view', 'words', $user);
        provider::export_user_preferences($user->id);
        $this->assertSame('words', $writer->get_user_preferences('quizaccess_pace')->quizaccess_pace_view->value);
    }

    public function test_export_and_deletion_concern_one_person(): void {
        global $DB;
        $quiz = $this->create_quiz();
        $attempts = [];
        foreach ([10, 20, 30] as $seconds) {
            $attempts[] = $attempt = $this->start_attempt($quiz);
            time_store::record($attempt, "1:$seconds:1", $attempt->timestart + 60);
            $DB->insert_record('quizaccess_pace_attempt', [
                'quizid' => $quiz->id, 'attemptid' => $attempt->id, 'userid' => $attempt->userid, 'checkshare' => $seconds,
            ]);
        }
        $quizobj = quiz_settings::create((int) $quiz->id);
        $data = provider::export_quizaccess_user_data($quizobj, (object) ['id' => $attempts[0]->userid]);
        $this->assertCount(1, $data->times);
        $this->assertEquals(10, $data->times[0]->seconds);
        $this->assertEquals([(object) ['attemptid' => $attempts[0]->id, 'checkshare' => 10]], $data->choices);

        provider::delete_quizaccess_data_for_user($quizobj, (object) ['id' => $attempts[0]->userid]);
        $this->assertSame([], time_store::get($attempts[0]->id));
        $context = \context_module::instance($quiz->cmid);
        provider::delete_quizaccess_data_for_users(new approved_userlist($context, 'mod_quiz', [$attempts[1]->userid]));
        $this->assertSame([], time_store::get($attempts[1]->id));
        $this->assertNotSame([], time_store::get($attempts[2]->id));
        $this->assertSame([$attempts[2]->id], $DB->get_fieldset_select('quizaccess_pace_attempt', 'attemptid', ''));
        provider::delete_quizaccess_data_for_all_users_in_context($quizobj);
        $this->assertSame(0, $DB->count_records('quizaccess_pace_attempt'));
        $this->assertSame([], time_store::get($attempts[2]->id));
    }

    public function test_uninstalling_removes_the_choices_of_people(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/quiz/accessrule/pace/db/uninstall.php');
        $user = $this->getDataGenerator()->create_user();
        set_user_preference('quizaccess_pace_view', 'words', $user);
        set_user_preference('quizaccess_pace_folded', 1, $user);
        set_user_preference('quizaccess_other', 1, $user);
        xmldb_quizaccess_pace_uninstall();
        $this->assertSame(0, $DB->count_records_select('user_preferences', "name LIKE 'quizaccess_pace%'"));
        $this->assertSame(1, $DB->count_records('user_preferences', ['name' => 'quizaccess_other']));
    }
}
