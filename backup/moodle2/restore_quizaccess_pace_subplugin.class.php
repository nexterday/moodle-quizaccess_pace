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

use quizaccess_pace\local\settings;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/quiz/backup/moodle2/restore_mod_quiz_access_subplugin.class.php');

/**
 * Restore of the pace guide.
 *
 * @package    quizaccess_pace
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_quizaccess_pace_subplugin extends restore_mod_quiz_access_subplugin {
    /** @var array|null settings of the old quiz */
    private ?array $settings = null;

    /** @var array[] table => rows with the old id of the attempt */
    private array $rows = [];

    #[\Override]
    protected function define_quiz_subplugin_structure() {
        return [new restore_path_element('quizaccess_pace', $this->get_pathfor('/quizaccess_pace'))];
    }

    #[\Override]
    protected function define_attempt_subplugin_structure() {
        return [
            new restore_path_element('quizaccess_pace_attempt', $this->get_pathfor('/quizaccess_pace_attempt')),
            new restore_path_element(
                'quizaccess_pace_time',
                $this->get_pathfor('/quizaccess_pace_times/quizaccess_pace_time')
            ),
        ];
    }

    /**
     * Keeps the settings until the questions of the quiz exist: weights and milestones belong to them.
     *
     * @param array $data the row
     */
    public function process_quizaccess_pace($data) {
        $this->settings = (array) $data;
    }

    /**
     * Stores the settings.
     */
    protected function after_execute_quiz() {
        if ($this->settings) {
            settings::restore(
                (int) $this->get_new_parentid('quiz'),
                $this->settings,
                fn($slotid) => $this->get_mappingid('quiz_question_instance', $slotid)
            );
        }
    }

    /**
     * Keeps the choice before the start until the attempt exists.
     *
     * @param array $data the row
     */
    public function process_quizaccess_pace_attempt($data) {
        $data = (array) $data;
        if (in_array((int) $data['checkshare'], settings::check_shares(), true)) {
            $this->rows['quizaccess_pace_attempt'][$data['attemptid']] = [
                'oldid' => $data['attemptid'],
                'checkshare' => (int) $data['checkshare'],
            ];
        }
    }

    /**
     * Keeps the time of a question until the attempt exists.
     *
     * @param array $data the row
     */
    public function process_quizaccess_pace_time($data) {
        $data = (array) $data;
        $slot = (int) $data['slot'];
        $this->rows['quizaccess_pace_time'][$data['attemptid'] . '-' . $slot] = [
            'oldid' => $data['attemptid'],
            'slot' => $slot,
            'seconds' => min(YEARSECS, max(0, (int) $data['seconds'])),
            'visits' => min(99999, max(0, (int) $data['visits'])),
        ];
    }

    /**
     * Stores the rows of all attempts that were restored.
     */
    protected function after_execute_attempt() {
        global $DB;
        $quizid = (int) $this->get_new_parentid('quiz');
        $owners = $DB->get_records_menu('quiz_attempts', ['quiz' => $quizid], '', 'id, userid');
        foreach ($this->rows as $table => $rows) {
            $new = [];
            foreach ($rows as $row) {
                $attemptid = $this->get_mappingid('quiz_attempt', $row['oldid']);
                unset($row['oldid']);
                if ($attemptid && isset($owners[$attemptid])) {
                    $new[] = ['quizid' => $quizid, 'attemptid' => $attemptid, 'userid' => $owners[$attemptid]] + $row;
                }
            }
            $DB->insert_records($table, $new);
        }
        $this->rows = [];
    }
}
