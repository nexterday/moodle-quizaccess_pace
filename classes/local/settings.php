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

use mod_quiz\quiz_attempt;

/**
 * Settings of the pace guide in one quiz: the stored row, the presets and the fields of the quiz form.
 *
 * Most teachers only choose a preset. Its values are stored with the quiz, so a later version of a preset changes no exam.
 *
 * @package    quizaccess_pace
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class settings {
    /** @var int version of the format in the column "details" */
    public const FORMAT = 1;

    /** @var string[] stored columns that also are fields of the quiz form, with the prefix pace_ */
    public const FIELDS = [
        'preset', 'visible', 'basis', 'checkshare', 'hints', 'hintfactor', 'place', 'overview', 'lookback',
    ];

    /** @var array what each preset sets */
    public const PRESETS = [
        'quiet' => [
            'visible' => 1, 'basis' => 'marks', 'checkshare' => 10, 'hints' => 0, 'hintfactor' => 200,
            'place' => 'top', 'overview' => 1, 'lookback' => 0,
        ],
        'coach' => [
            'visible' => 1, 'basis' => 'marks', 'checkshare' => 10, 'hints' => 1, 'hintfactor' => 200,
            'place' => 'top', 'overview' => 1, 'lookback' => 1,
        ],
        'figures' => [
            'visible' => 0, 'basis' => 'marks', 'checkshare' => 10, 'hints' => 0, 'hintfactor' => 200,
            'place' => 'top', 'overview' => 0, 'lookback' => 0,
        ],
    ];

    /** @var array values offered for the single settings */
    private const CHOICES = [
        'visible' => [1, 0],
        'basis' => ['marks', 'equal'],
        'checkshare' => [0, 5, 10, 15, 20, 25, 30],
        'hints' => [0, 1],
        'hintfactor' => [150, 200, 300, 400],
        'place' => ['top', 'clock'],
        'overview' => [1, 0],
        'lookback' => [0, 1],
    ];

    /**
     * Settings that came with the quiz, see get_settings_sql() of the rule.
     *
     * @param \stdClass $quiz settings of the quiz
     * @return \stdClass|null null when the guide is off
     */
    public static function from_quiz(\stdClass $quiz): ?\stdClass {
        if (($quiz->pace_preset ?? 'off') === 'off') {
            return null;
        }
        $settings = new \stdClass();
        foreach (self::FIELDS as $name) {
            $value = $quiz->{'pace_' . $name};
            $settings->$name = is_numeric($value) ? (int) $value : $value;
        }
        [$settings->weights, $settings->milestones] = self::decode_details($quiz->pace_details ?? null);
        return $settings;
    }

    /**
     * Reads weights and milestones. Anything unusable counts as not set.
     *
     * @param string|null $json the stored text
     * @return array[] weights and milestones (percent of the time), both by id of the slot
     */
    public static function decode_details(?string $json): array {
        $data = json_decode($json ?? '', true);
        if (!is_array($data) || ($data['v'] ?? 0) !== self::FORMAT) {
            return [[], []];
        }
        $read = fn($values, $max) => array_map('floatval', array_filter(
            is_array($values) ? $values : [],
            fn($value) => is_numeric($value) && $value >= 0 && $value <= $max
        ));
        return [$read($data['weights'] ?? [], plan::MAX_WEIGHT), $read($data['milestones'] ?? [], 100)];
    }

    /**
     * Stores weights and milestones.
     *
     * @param int $quizid the quiz
     * @param float[] $weights by id of the slot
     * @param int[] $milestones percent of the time by id of the slot
     */
    public static function save_details(int $quizid, array $weights, array $milestones): void {
        global $DB;
        $json = $weights || $milestones ? json_encode([
            'v' => self::FORMAT,
            'weights' => (object) $weights,
            'milestones' => (object) $milestones,
        ]) : null;
        $DB->set_field('quizaccess_pace', 'details', $json, ['quizid' => $quizid]);
    }

    /**
     * Adds the fields to the settings form of the quiz.
     *
     * @param \MoodleQuickForm $mform the form
     * @param \context $context the quiz, or the course while the quiz is being created
     * @param \stdClass|null $quiz the quiz, null for a new one
     */
    public static function add_fields(\MoodleQuickForm $mform, \context $context, ?\stdClass $quiz): void {
        $site = get_config('quizaccess_pace');
        $options = [];
        foreach (['off', 'quiet', 'coach', 'figures', 'own'] as $name) {
            $options[$name] = get_string('preset_' . $name, 'quizaccess_pace');
        }
        $mform->addElement('select', 'pace_preset', get_string('preset', 'quizaccess_pace'), $options);
        $mform->addHelpButton('pace_preset', 'preset', 'quizaccess_pace');
        $mform->setDefault('pace_preset', $site->preset ?? 'off');
        $mform->setAdvanced('pace_preset', !empty($site->preset_adv));

        foreach (self::CHOICES as $name => $values) {
            $labels = [];
            foreach ($values as $value) {
                $labels[$value] = self::label($name, $value);
            }
            $mform->addElement('select', 'pace_' . $name, get_string($name, 'quizaccess_pace'), $labels);
            $mform->addHelpButton('pace_' . $name, $name, 'quizaccess_pace');
            $mform->setDefault('pace_' . $name, self::PRESETS['coach'][$name]);
            $mform->hideIf('pace_' . $name, 'pace_preset', 'neq', 'own');
            if (in_array($name, ['hintfactor'])) {
                $mform->hideIf('pace_' . $name, 'pace_hints', 'eq', 0);
            }
            if (in_array($name, ['checkshare', 'hints', 'hintfactor', 'place', 'overview'])) {
                $mform->hideIf('pace_' . $name, 'pace_visible', 'eq', 0);
            }
        }
        if (!has_capability('quizaccess/pace:manage', $context) || !empty($site->preset_locked)) {
            $mform->hardFreeze(array_map(fn($name) => 'pace_' . $name, self::FIELDS));
        } else if ($quiz) {
            self::add_notes($mform, $quiz);
        }
    }

    /**
     * Adds the link to the plan, and says so if people are in the middle of the quiz.
     *
     * @param \MoodleQuickForm $mform the form
     * @param \stdClass $quiz the quiz
     */
    private static function add_notes(\MoodleQuickForm $mform, \stdClass $quiz): void {
        global $DB;
        $notes = [];
        [$sql, $params] = $DB->get_in_or_equal([quiz_attempt::IN_PROGRESS, quiz_attempt::OVERDUE], SQL_PARAMS_NAMED);
        $running = $DB->count_records_select(
            'quiz_attempts',
            "quiz = :quiz AND preview = 0 AND state $sql",
            $params + ['quiz' => $quiz->id]
        );
        if ($running) {
            $notes[] = get_string('runningattempts', 'quizaccess_pace', $running);
        }
        if ($DB->record_exists_select('quizaccess_pace', "quizid = ? AND preset <> 'off'", [$quiz->id])) {
            $url = new \moodle_url('/mod/quiz/accessrule/pace/plan.php', ['cmid' => $quiz->coursemodule]);
            $notes[] = \html_writer::link($url, get_string('planlink', 'quizaccess_pace'));
        }
        if ($notes) {
            $mform->addElement('static', 'pace_notes', '', implode('<br>', $notes));
        }
    }

    /**
     * Name of a value.
     *
     * @param string $name the setting
     * @param int|string $value the value
     * @return string
     */
    private static function label(string $name, int|string $value): string {
        return match ($name) {
            'basis', 'place' => get_string($name . '_' . $value, 'quizaccess_pace'),
            'checkshare' => get_string('percents', 'moodle', $value),
            'hintfactor' => get_string('hintfactor_value', 'quizaccess_pace', format_float($value / 100, 1, true, true)),
            default => get_string($value ? 'yes' : 'no'),
        };
    }

    /**
     * Stores what the quiz form sent. Without the field (web services, other plugins) or the right, everything stays as it is.
     *
     * @param \stdClass $quiz data of the quiz form, with the id of the quiz
     */
    public static function save_from_form(\stdClass $quiz): void {
        global $DB;
        $preset = $quiz->pace_preset ?? null;
        if (!in_array($preset, ['off', 'own', ...array_keys(self::PRESETS)], true)) {
            return;
        }
        if (!has_capability('quizaccess/pace:manage', \context_module::instance($quiz->coursemodule))) {
            return;
        }
        $row = ['preset' => $preset];
        if ($preset !== 'off') {
            $row += self::PRESETS[$preset] ?? self::clean(fn($name) => $quiz->{'pace_' . $name} ?? null);
        }
        $id = $DB->get_field('quizaccess_pace', 'id', ['quizid' => $quiz->id]);
        if ($id) {
            $DB->update_record('quizaccess_pace', ['id' => $id] + $row);
        } else if ($preset !== 'off') {
            $DB->insert_record('quizaccess_pace', ['quizid' => $quiz->id] + $row);
        }
    }

    /**
     * Keeps only values that the form offers. Anything else becomes the value of the preset "coach".
     *
     * @param callable $read gets the name of a setting, returns its value
     * @return array by name
     */
    private static function clean(callable $read): array {
        $row = [];
        foreach (self::CHOICES as $name => $values) {
            $value = $read($name);
            // Forms and backups hold text, so the comparison is made with text.
            $row[$name] = in_array((string) $value, array_map('strval', $values), true) ? $value : self::PRESETS['coach'][$name];
        }
        return $row;
    }

    /**
     * Stores the settings from a backup. The file may come from anywhere, so nothing in it is trusted.
     *
     * @param int $quizid the new quiz
     * @param array $data fields of the old row
     * @param callable $newslot gets the old id of a slot, returns the new one or false
     */
    public static function restore(int $quizid, array $data, callable $newslot): void {
        global $DB;
        $preset = $data['preset'] ?? null;
        if (!in_array($preset, ['off', 'own', ...array_keys(self::PRESETS)], true)) {
            return;
        }
        $row = ['quizid' => $quizid, 'preset' => $preset] + self::clean(fn($name) => $data[$name] ?? null);
        $DB->insert_record('quizaccess_pace', $row);
        $details = [];
        foreach (self::decode_details($data['details'] ?? null) as $i => $values) {
            $details[$i] = [];
            foreach ($values as $slotid => $value) {
                $new = $newslot($slotid);
                if ($new) {
                    $details[$i][$new] = $value;
                }
            }
        }
        self::save_details($quizid, ...$details);
    }

    /**
     * Shares of the time a student may keep for checking.
     *
     * @return int[] percent
     */
    public static function check_shares(): array {
        return self::CHOICES['checkshare'];
    }
}
