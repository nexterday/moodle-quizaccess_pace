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

namespace quizaccess_pace\event;

use quizaccess_pace\local\lookback;

/**
 * Somebody looked at the times of another person's attempt.
 *
 * @package    quizaccess_pace
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class times_viewed extends \core\event\base {
    #[\Override]
    protected function init() {
        $this->data['crud'] = 'r';
        $this->data['edulevel'] = self::LEVEL_TEACHING;
        $this->data['objecttable'] = 'quiz_attempts';
    }

    #[\Override]
    public static function get_name() {
        return get_string('event_times_viewed', 'quizaccess_pace');
    }

    #[\Override]
    public function get_description() {
        return "The user with id '$this->userid' viewed the time per question of the quiz attempt with id '$this->objectid' " .
            "by the user with id '$this->relateduserid'.";
    }

    #[\Override]
    public function get_url() {
        return lookback::url($this->objectid);
    }

    #[\Override]
    public static function get_objectid_mapping() {
        return ['db' => 'quiz_attempts', 'restore' => 'quiz_attempt'];
    }
}
