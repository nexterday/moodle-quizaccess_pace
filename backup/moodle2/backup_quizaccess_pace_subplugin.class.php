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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/quiz/backup/moodle2/backup_mod_quiz_access_subplugin.class.php');

/**
 * Backup of the pace guide.
 *
 * @package    quizaccess_pace
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_quizaccess_pace_subplugin extends backup_mod_quiz_access_subplugin {
    #[\Override]
    protected function define_quiz_subplugin_structure() {
        $subplugin = $this->get_subplugin_element();
        $wrapper = new backup_nested_element($this->get_recommended_name());
        $settings = new backup_nested_element('quizaccess_pace', null, [
            'preset', 'visible', 'basis', 'checkshare', 'hints', 'hintfactor', 'place', 'overview', 'lookback', 'details',
        ]);
        $subplugin->add_child($wrapper);
        $wrapper->add_child($settings);
        $settings->set_source_table('quizaccess_pace', ['quizid' => backup::VAR_ACTIVITYID]);
        return $subplugin;
    }

    /**
     * Times and choices of one attempt. The quiz only asks for them when user data is part of the backup.
     *
     * The id of the attempt is stored once more: if somebody is missing in the new course, the quiz skips the attempt, and
     * the rows must not end up with the attempt before it.
     *
     * @return backup_subplugin_element
     */
    protected function define_attempt_subplugin_structure() {
        $subplugin = $this->get_subplugin_element();
        $wrapper = new backup_nested_element($this->get_recommended_name());
        $choice = new backup_nested_element('quizaccess_pace_attempt', null, ['attemptid', 'checkshare']);
        $times = new backup_nested_element('quizaccess_pace_times');
        $time = new backup_nested_element('quizaccess_pace_time', null, ['attemptid', 'slot', 'seconds', 'visits']);
        $subplugin->add_child($wrapper);
        $wrapper->add_child($choice);
        $wrapper->add_child($times);
        $times->add_child($time);
        $choice->set_source_table('quizaccess_pace_attempt', ['attemptid' => backup::VAR_PARENTID]);
        $time->set_source_table('quizaccess_pace_time', ['attemptid' => backup::VAR_PARENTID], 'slot');
        return $subplugin;
    }
}
