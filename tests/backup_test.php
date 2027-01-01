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

use PHPUnit\Framework\Attributes\CoversClass;
use quizaccess_pace\local\observer;
use quizaccess_pace\local\settings;
use quizaccess_pace\local\time_store;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/quiz/accessrule/pace/tests/fixtures/pace_testcase.php');
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

/**
 * Tests of backup, restore and the reset of a course.
 *
 * @package    quizaccess_pace
 * @category   test
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(\backup_quizaccess_pace_subplugin::class)]
#[CoversClass(\restore_quizaccess_pace_subplugin::class)]
#[CoversClass(settings::class)]
#[CoversClass(observer::class)]
final class backup_test extends pace_testcase {
    /**
     * Copies the course.
     *
     * @param bool $users whether attempts come along
     * @param callable|null $change gets the folder with the files of the backup
     * @return int id of the quiz in the copy
     */
    private function copy_course(bool $users, ?callable $change = null): int {
        global $CFG, $DB, $USER;
        $this->setAdminUser();
        $CFG->backup_file_logger_level = \backup::LOG_NONE;
        $mode = $users ? \backup::MODE_SAMESITE : \backup::MODE_IMPORT;
        $backup = new \backup_controller(
            \backup::TYPE_1COURSE,
            $this->course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            $users ? \backup::MODE_GENERAL : $mode,
            $USER->id
        );
        if ($users) {
            $backup->get_plan()->get_setting('users')->set_value(true);
        }
        $backup->execute_plan();
        $id = $backup->get_backupid();
        if ($users) {
            $file = $backup->get_results()['backup_destination'];
            $file->extract_to_pathname(get_file_packer('application/vnd.moodle.backup'), make_backup_temp_directory($id));
        }
        $backup->destroy();
        if ($change) {
            $change(make_backup_temp_directory($id));
        }
        $courseid = \restore_dbops::create_new_course('Copy', 'copy' . $id, $this->course->category);
        $restore = new \restore_controller(
            $id,
            $courseid,
            \backup::INTERACTIVE_NO,
            $mode,
            $USER->id,
            \backup::TARGET_NEW_COURSE
        );
        $this->assertTrue($restore->execute_precheck());
        $restore->execute_plan();
        $restore->destroy();
        return (int) $DB->get_field('quiz', 'id', ['course' => $courseid], MUST_EXIST);
    }

    /**
     * Ids of the slots of a quiz, in order.
     *
     * @param int $quizid the quiz
     * @return int[]
     */
    private function slots(int $quizid): array {
        global $DB;
        return array_map('intval', array_keys($DB->get_records('quiz_slots', ['quizid' => $quizid], 'slot', 'id')));
    }

    public function test_settings_weights_and_milestones_follow_the_questions(): void {
        global $DB;
        $quiz = $this->create_quiz([
            'pace_preset' => 'own', 'pace_checkshare' => 20, 'pace_place' => 'clock', 'pace_lookback' => 1,
        ]);
        [$first, , $third] = $this->slots($quiz->id);
        settings::save_details($quiz->id, [$first => 2.5], [$third => 60]);
        $copy = $this->copy_course(false);
        $row = $DB->get_record('quizaccess_pace', ['quizid' => $copy], '*', MUST_EXIST);
        $this->assertEquals(['own', 20, 'clock', 1], [$row->preset, $row->checkshare, $row->place, $row->lookback]);
        [$newfirst, , $newthird] = $this->slots($copy);
        $this->assertSame([[$newfirst => 2.5], [$newthird => 60.0]], settings::decode_details($row->details));
    }

    public function test_times_and_choices_follow_the_attempts(): void {
        global $DB;
        $quiz = $this->create_quiz();
        foreach ([120, 240] as $seconds) {
            $attempt = $this->start_attempt($quiz, time() - 900);
            time_store::record($attempt, "1:$seconds:2,3:30:1", time());
            $DB->insert_record('quizaccess_pace_attempt', [
                'quizid' => $quiz->id, 'attemptid' => $attempt->id, 'userid' => $attempt->userid, 'checkshare' => 20,
            ]);
        }
        $copy = $this->copy_course(true);
        $attempts = $DB->get_records('quiz_attempts', ['quiz' => $copy], 'id');
        $this->assertCount(2, $attempts);
        foreach ($attempts as $attempt) {
            $old = $DB->get_record('quiz_attempts', ['quiz' => $quiz->id, 'userid' => $attempt->userid]);
            $this->assertEquals(time_store::get($old->id), time_store::get($attempt->id));
            $this->assertEquals(20, $DB->get_field('quizaccess_pace_attempt', 'checkshare', ['attemptid' => $attempt->id]));
        }
        $this->assertSame(0, $DB->count_records_select('quizaccess_pace_time', 'quizid = ? AND userid = 0', [$copy]));

        // Without people there are no times.
        $this->assertFalse($DB->record_exists('quizaccess_pace_time', ['quizid' => $this->copy_course(false)]));
    }

    public function test_a_changed_backup_brings_no_bad_values(): void {
        global $DB;
        $quiz = $this->create_quiz();
        $attempt = $this->start_attempt($quiz, time() - 900);
        time_store::record($attempt, '1:120:2', time());
        $copy = $this->copy_course(true, function (string $folder): void {
            $file = glob($folder . '/activities/quiz_*/quiz.xml')[0];
            $xml = file_get_contents($file);
            $changed = strtr($xml, [
                '<place>top</place>' => '<place>&lt;b&gt;x</place>',
                '<checkshare>10<' => '<checkshare>999<',
                '<seconds>120<' => '<seconds>-5<',
                '<details>$@NULL@$</details>' => '<details>{"v":1,"weights":{"1":"x","77":3}}</details>',
            ]);
            $this->assertNotSame($xml, $changed);
            file_put_contents($file, $changed);
        });
        $row = $DB->get_record('quizaccess_pace', ['quizid' => $copy]);
        $this->assertEquals(['top', 10, null], [$row->place, $row->checkshare, $row->details]);
        $this->assertEquals(0, $DB->get_field('quizaccess_pace_time', 'seconds', ['quizid' => $copy, 'slot' => 1]));
    }

    public function test_reset_of_the_course(): void {
        global $DB;
        // The observer waits for the end of a transaction, and tests usually run inside of one.
        $this->preventResetByRollback();
        $quiz = $this->create_quiz();
        time_store::record($this->start_attempt($quiz, time() - 900), '1:120:2', time());
        $this->setAdminUser();
        $this->assertSame(1, $DB->count_records('quizaccess_pace_time'));
        reset_course_userdata((object) ['id' => $this->course->id, 'reset_quiz_attempts' => 1]);
        $this->assertSame(0, $DB->count_records('quiz_attempts'));
        $this->assertSame(0, $DB->count_records('quizaccess_pace_time'));
        $this->assertSame(1, $DB->count_records('quizaccess_pace'));
    }
}
