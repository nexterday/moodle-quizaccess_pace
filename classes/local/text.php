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
 * Words for amounts of time.
 *
 * @package    quizaccess_pace
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class text {
    /**
     * A planned time in words. Plans are estimates, so there are no seconds.
     *
     * @param float $seconds the time
     * @return string for example "4 minutes" or "less than a minute"
     */
    public static function duration(float $seconds): string {
        $minutes = (int) round($seconds / MINSECS);
        return match (true) {
            $seconds < 50 => get_string('lessthanaminute', 'quizaccess_pace'),
            $minutes <= 1 => get_string('oneminute', 'quizaccess_pace'),
            default => get_string('minutes', 'quizaccess_pace', $minutes),
        };
    }

    /**
     * A measured time in minutes and seconds.
     *
     * @param float $seconds the time
     * @return string for example "4:07"
     */
    public static function exact(float $seconds): string {
        $seconds = (int) round($seconds);
        return sprintf('%d:%02d', intdiv($seconds, MINSECS), $seconds % MINSECS);
    }
}
