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
 * Stores the time per question of an attempt.
 *
 * The browser sends totals, never differences: what was stored when the page opened plus what has passed since. So the same
 * save may arrive twice, late or from two windows, and the larger total simply wins. Nothing is counted double.
 *
 * @package    quizaccess_pace
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class time_store {
    /** @var int longest text accepted from a browser, enough for about 800 questions */
    private const MAX_LENGTH = 10000;

    /** @var int seconds a browser may be ahead of the server, for slow pages and rounding */
    private const TOLERANCE = 30;

    /**
     * Stored times of an attempt.
     *
     * @param int $attemptid the attempt
     * @return array slot => [seconds, visits]
     */
    public static function get(int $attemptid): array {
        global $DB;
        $times = [];
        foreach ($DB->get_records('quizaccess_pace_time', ['attemptid' => $attemptid], 'slot', 'slot, seconds, visits') as $row) {
            $times[(int) $row->slot] = [(int) $row->seconds, (int) $row->visits];
        }
        return $times;
    }

    /**
     * Reads the text of a browser, for example "1:35:2,2:60:1" (slot, seconds, visits). Anything else gives nothing.
     *
     * @param string $sent the text
     * @return array slot => [seconds, visits]
     */
    public static function parse(string $sent): array {
        if (strlen($sent) > self::MAX_LENGTH || !preg_match('/^\d{1,5}:\d{1,7}:\d{1,4}(,\d{1,5}:\d{1,7}:\d{1,4})*$/D', $sent)) {
            return [];
        }
        $times = [];
        foreach (explode(',', $sent) as $part) {
            [$slot, $seconds, $visits] = array_map('intval', explode(':', $part));
            $times[$slot] = [$seconds, $visits];
        }
        return $times;
    }

    /**
     * Stores the times of one save.
     *
     * All questions together never get more than the time since the start of the attempt, whatever the browser claims.
     *
     * @param \stdClass $attempt row of quiz_attempts
     * @param string $sent the text of the browser
     * @param int $now time of the save
     */
    public static function record(\stdClass $attempt, string $sent, int $now): void {
        $slots = array_flip(array_filter(array_map('intval', explode(',', $attempt->layout))));
        $sent = array_intersect_key(self::parse($sent), $slots);
        if (!$sent) {
            return;
        }
        $stored = self::get($attempt->id);
        $elapsed = max(0, $now - $attempt->timestart) + self::TOLERANCE;
        $room = max(0, $elapsed - array_sum(array_column($stored, 0)));
        foreach ($sent as $slot => [$seconds, $visits]) {
            [$oldseconds, $oldvisits] = $stored[$slot] ?? [0, 0];
            $gain = min($room, max(0, $seconds - $oldseconds));
            $room -= $gain;
            if ($gain || $visits > $oldvisits) {
                self::write($attempt, $slot, $oldseconds + $gain, max($visits, $oldvisits));
            }
        }
    }

    /**
     * Writes one row. Two saves of one person can arrive together, then the second one finds the row of the first.
     *
     * @param \stdClass $attempt row of quiz_attempts
     * @param int $slot place of the question
     * @param int $seconds total time
     * @param int $visits total visits
     */
    private static function write(\stdClass $attempt, int $slot, int $seconds, int $visits): void {
        global $DB;
        $key = ['attemptid' => $attempt->id, 'slot' => $slot];
        $values = ['seconds' => $seconds, 'visits' => $visits];
        $id = $DB->get_field('quizaccess_pace_time', 'id', $key);
        if (!$id) {
            try {
                $DB->insert_record('quizaccess_pace_time', $key + $values + [
                    'quizid' => $attempt->quiz,
                    'userid' => $attempt->userid,
                ]);
                return;
            } catch (\dml_write_exception $e) {
                $id = $DB->get_field('quizaccess_pace_time', 'id', $key, MUST_EXIST);
            }
        }
        $DB->update_record('quizaccess_pace_time', ['id' => $id] + $values);
    }

    /**
     * Deletes times whose attempt is gone. Moodle reports neither deleted previews nor the reset of a course.
     *
     * @return int number of deleted rows
     */
    public static function delete_orphans(): int {
        global $DB;
        $count = 0;
        foreach (['quizaccess_pace_time', 'quizaccess_pace_attempt'] as $table) {
            $sql = "SELECT t.id
                      FROM {{$table}} t
                 LEFT JOIN {quiz_attempts} a ON a.id = t.attemptid
                     WHERE a.id IS NULL
                  ORDER BY t.id";
            while ($rows = $DB->get_records_sql($sql, [], 0, 1000)) {
                $DB->delete_records_list($table, 'id', array_keys($rows));
                $count += count($rows);
            }
        }
        return $count;
    }
}
