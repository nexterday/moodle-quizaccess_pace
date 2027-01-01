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
 * Weights of single questions and milestones.
 *
 * @package    quizaccess_pace
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_quiz\quiz_settings;
use quizaccess_pace\local\plan_page;
use quizaccess_pace\local\settings;

require_once(__DIR__ . '/../../../../config.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');

$cmid = required_param('cmid', PARAM_INT);
$quizobj = quiz_settings::create_for_cmid($cmid);
require_login($quizobj->get_course(), false, $quizobj->get_cm());
require_capability('quizaccess/pace:manage', $quizobj->get_context());

$url = new moodle_url('/mod/quiz/accessrule/pace/plan.php', ['cmid' => $cmid]);
$PAGE->set_url($url);
$PAGE->set_title(get_string('plan', 'quizaccess_pace') . ': ' . format_string($quizobj->get_quiz_name()));
$PAGE->set_heading($quizobj->get_course()->fullname);
$PAGE->navbar->add(get_string('plan', 'quizaccess_pace'));
$PAGE->activityheader->disable();
$PAGE->add_body_class('limitedwidth');

$settings = settings::from_quiz($quizobj->get_quiz());
if (!$settings) {
    throw new moodle_exception('error_off', 'quizaccess_pace', $quizobj->view_url());
}

$planpage = new plan_page($quizobj, $settings);
$weights = $milestones = null;
if (optional_param('save', false, PARAM_BOOL)) {
    require_sesskey();
    $weights = optional_param_array('weight', [], PARAM_TEXT);
    $milestones = optional_param_array('by', [], PARAM_TEXT);
    if ($planpage->save($weights, $milestones)) {
        redirect($url, get_string('plansaved', 'quizaccess_pace'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
}
$data = $planpage->export($weights, $milestones);
$PAGE->requires->js_call_amd('quizaccess_pace/planpage', 'init');

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('plan', 'quizaccess_pace'));
echo $OUTPUT->render_from_template('quizaccess_pace/plan', $data);
echo $OUTPUT->footer();
