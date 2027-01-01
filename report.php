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

/**
 * How long the questions take, for teachers.
 *
 * @package    quizaccess_pace
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_quiz\quiz_settings;
use quizaccess_pace\event\report_viewed;
use quizaccess_pace\local\report;
use quizaccess_pace\local\settings;

require_once(__DIR__ . '/../../../../config.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');

$cmid = required_param('cmid', PARAM_INT);
$download = optional_param('download', '', PARAM_ALPHA);
$quizobj = quiz_settings::create_for_cmid($cmid);
require_login($quizobj->get_course(), false, $quizobj->get_cm());
require_capability('quizaccess/pace:viewreport', $quizobj->get_context());

$url = new moodle_url('/mod/quiz/accessrule/pace/report.php', ['cmid' => $cmid]);
$title = get_string('report', 'quizaccess_pace');
$PAGE->set_url($url);
$PAGE->set_title($title . ': ' . format_string($quizobj->get_quiz_name()));
$PAGE->set_heading($quizobj->get_course()->fullname);
$PAGE->navbar->add($title);
$PAGE->activityheader->disable();
$PAGE->add_body_class('limitedwidth');

$settings = settings::from_quiz($quizobj->get_quiz());
if (!$settings) {
    throw new moodle_exception('error_off', 'quizaccess_pace', $quizobj->view_url());
}
$groupid = report::get_group($quizobj->get_cm());
if ($groupid === null) {
    throw new moodle_exception('error_nogroup', 'quizaccess_pace', $quizobj->view_url());
}
$report = new report($quizobj, $settings, $groupid);

report_viewed::create([
    'context' => $quizobj->get_context(),
    'other' => ['quizid' => $quizobj->get_quizid(), 'groupid' => $groupid],
])->trigger();

if ($download) {
    \core\dataformat::download_data(
        clean_filename($title . ' ' . $quizobj->get_quiz_name()),
        $download,
        report::get_columns(),
        $report->get_rows()
    );
    die();
}

$data = $report->export();
echo $OUTPUT->header();
echo $OUTPUT->heading($title);
groups_print_activity_menu($quizobj->get_cm(), $url);
echo $OUTPUT->render_from_template('quizaccess_pace/report', $data);
if ($data['enough']) {
    echo $OUTPUT->download_dataformat_selector(get_string('download'), $url->out_omit_querystring(), 'download', ['cmid' => $cmid]);
}
echo $OUTPUT->footer();
