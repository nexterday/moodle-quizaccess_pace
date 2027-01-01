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

use mod_quiz\quiz_settings;

/**
 * What a student decides before the start: how much to see, how much time to keep for checking, and where to begin.
 *
 * The quiz asks before the attempt exists. So the answers wait in the session until its first page opens.
 *
 * @package    quizaccess_pace
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class choices {
    /** @var string[] how much somebody sees during the attempt */
    public const VIEWS = ['lines', 'words', 'check', 'off'];

    /** @var string[] rules that ask for nothing secret before the start */
    private const OPEN_RULES = [
        'quizaccess_delaybetweenattempts', 'quizaccess_ipaddress', 'quizaccess_numattempts', 'quizaccess_openclosedate',
        'quizaccess_pace', 'quizaccess_seb', 'quizaccess_securewindow', 'quizaccess_timelimit',
    ];

    /**
     * How much the current person wants to see.
     *
     * @return string one of VIEWS
     */
    public static function get_view(): string {
        $view = get_user_preferences('quizaccess_pace_view', 'lines');
        return in_array($view, self::VIEWS, true) ? $view : 'lines';
    }

    /**
     * Names of the views for a select.
     *
     * @return string[]
     */
    public static function view_options(): array {
        $options = [];
        foreach (self::VIEWS as $view) {
            $options[$view] = get_string('view_' . $view, 'quizaccess_pace');
        }
        return $options;
    }

    /**
     * Adds the plan and the choices to the form in front of a new attempt.
     *
     * @param \MoodleQuickForm $mform the form
     * @param quiz_settings $quizobj the quiz, with overrides of the person
     * @param \stdClass $settings settings of the guide
     * @param int $seconds time of an attempt that starts now
     */
    public static function add_fields(
        \MoodleQuickForm $mform,
        quiz_settings $quizobj,
        \stdClass $settings,
        int $seconds
    ): void {
        global $OUTPUT;
        $quiz = $quizobj->get_quiz();
        $sections = self::get_sections($quizobj);
        $mform->addElement('header', 'pace_header', get_string('before', 'quizaccess_pace'));
        if ($settings->overview) {
            $mform->addElement('html', $OUTPUT->render_from_template(
                'quizaccess_pace/before',
                self::export_overview($quiz, $settings, $sections, $seconds)
            ));
        }
        $shares = [];
        foreach (settings::check_shares() as $share) {
            $shares[$share] = $share
                ? get_string('check_option', 'quizaccess_pace', [
                    'share' => get_string('percents', 'moodle', $share),
                    'time' => text::duration($seconds * $share / 100),
                ])
                : get_string('check_none', 'quizaccess_pace');
        }
        $mform->addElement('select', 'pace_check', get_string('check', 'quizaccess_pace'), $shares);
        $mform->setDefault('pace_check', $settings->checkshare);
        $mform->hideIf('pace_check', 'pace_view', 'eq', 'off');
        if ($quiz->navmethod === QUIZ_NAVMETHOD_FREE && count($sections) > 1) {
            $mform->addElement('select', 'pace_start', get_string('start', 'quizaccess_pace'), array_column($sections, 'name'));
        }
        $mform->addElement('select', 'pace_view', get_string('view', 'quizaccess_pace'), self::view_options());
        $mform->setDefault('pace_view', self::get_view());
    }

    /**
     * Data of the table with marks and minutes per section.
     *
     * @param \stdClass $quiz settings of the quiz
     * @param \stdClass $settings settings of the guide
     * @param array $sections see get_sections()
     * @param int $seconds time of the attempt
     * @return array
     */
    private static function export_overview(\stdClass $quiz, \stdClass $settings, array $sections, int $seconds): array {
        $slots = plan::get_slots($quiz->id);
        $plan = plan::create($quiz, $settings, $slots);
        $showmarks = plan::marks_visible($quiz);
        $rows = [];
        $marks = array_column($slots, 'maxmark', 'slot');
        foreach ($sections as $section) {
            $own = array_flip($section['slots']);
            $rows[] = [
                'name' => $section['name'],
                'marks' => format_float(array_sum(array_intersect_key($marks, $own)), 2, true, true),
                'time' => text::duration($seconds * array_sum(array_intersect_key($plan->parts, $own))),
            ];
        }
        return [
            'time' => text::duration($seconds),
            'showmarks' => $showmarks,
            'marks' => format_float(array_sum($marks), 2, true, true),
            'hassections' => count($rows) > 1,
            'sections' => $rows,
        ];
    }

    /**
     * Sections of a quiz with their questions.
     *
     * Their names may say what the exam is about. If a rule asks for a password or something similar in the same form, somebody
     * could read them from outside of the room, so they are numbered then.
     *
     * @param quiz_settings $quizobj the quiz
     * @return array[] name and slots
     */
    public static function get_sections(quiz_settings $quizobj): array {
        global $DB;
        $rules = $quizobj->get_access_manager(time())->get_active_rule_names();
        $named = !array_diff($rules, self::OPEN_RULES);
        $slots = $DB->get_fieldset_select('quiz_slots', 'slot', 'quizid = ? ORDER BY slot', [$quizobj->get_quizid()]);
        $rows = array_values($DB->get_records('quiz_sections', ['quizid' => $quizobj->get_quizid()], 'firstslot'));
        $sections = [];
        foreach ($rows as $i => $row) {
            $end = $rows[$i + 1]->firstslot ?? PHP_INT_MAX;
            $name = $named ? format_string($row->heading, true, ['context' => $quizobj->get_context()]) : '';
            $sections[] = [
                'name' => $name !== '' ? $name : get_string('sectionnumber', 'quizaccess_pace', $i + 1),
                'slots' => array_values(array_filter($slots, fn($slot) => $slot >= $row->firstslot && $slot < $end)),
            ];
        }
        return $sections;
    }

    /**
     * Keeps the answers until the attempt exists. Missing or wrong ones are ignored, they must never stop anybody.
     *
     * @param int $quizid the quiz
     * @param array $data what the form sent
     */
    public static function keep(int $quizid, array $data): void {
        global $SESSION;
        if (in_array($data['pace_view'] ?? null, self::VIEWS, true)) {
            set_user_preference('quizaccess_pace_view', $data['pace_view']);
        }
        $check = clean_param($data['pace_check'] ?? -1, PARAM_INT);
        $SESSION->quizaccess_pace[$quizid] = [
            'check' => in_array($check, settings::check_shares(), true) ? $check : null,
            'start' => clean_param($data['pace_start'] ?? 0, PARAM_INT),
        ];
    }

    /**
     * Applies the answers on the first page of the attempt.
     *
     * @param quiz_settings $quizobj the quiz
     * @param \stdClass $settings settings of the guide
     * @param \stdClass $attempt row of quiz_attempts
     * @return int page on which the student wants to begin
     */
    public static function apply(quiz_settings $quizobj, \stdClass $settings, \stdClass $attempt): int {
        global $DB, $SESSION;
        $quizid = $quizobj->get_quizid();
        $kept = $SESSION->quizaccess_pace[$quizid] ?? null;
        if (!$kept) {
            return 0;
        }
        unset($SESSION->quizaccess_pace[$quizid]);
        if ($kept['check'] !== null && $kept['check'] !== $settings->checkshare) {
            if (!$DB->record_exists('quizaccess_pace_attempt', ['attemptid' => $attempt->id])) {
                $DB->insert_record('quizaccess_pace_attempt', [
                    'quizid' => $quizid,
                    'attemptid' => $attempt->id,
                    'userid' => $attempt->userid,
                    'checkshare' => $kept['check'],
                ]);
            }
        }
        if ($kept['start'] > 0 && $quizobj->get_quiz()->navmethod === QUIZ_NAVMETHOD_FREE) {
            $section = self::get_sections($quizobj)[$kept['start']] ?? null;
            return $section ? self::find_page($attempt->layout, $section['slots']) : 0;
        }
        return 0;
    }

    /**
     * First page with one of these questions. The order inside of a section may be shuffled.
     *
     * @param string $layout layout of the attempt, for example "1,2,0,3,0"
     * @param int[] $slots the questions
     * @return int
     */
    private static function find_page(string $layout, array $slots): int {
        $page = 0;
        foreach (explode(',', $layout) as $slot) {
            if (in_array((int) $slot, array_map('intval', $slots), true)) {
                return $page;
            }
            $page += (int) $slot === 0 ? 1 : 0;
        }
        return 0;
    }

    /**
     * Own share for checking of an attempt.
     *
     * @param int $attemptid the attempt
     * @return int|null percent, null for that of the quiz
     */
    public static function get_check_share(int $attemptid): ?int {
        global $DB;
        $share = $DB->get_field('quizaccess_pace_attempt', 'checkshare', ['attemptid' => $attemptid]);
        return $share === false ? null : (int) $share;
    }
}
