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
 * Own choice of a student: how much of the guide to see. It counts for all quizzes.
 *
 * @package    quizaccess_pace
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_quiz\quiz_settings;
use quizaccess_pace\form\view_form;

require_once(__DIR__ . '/../../../../config.php');

$cmid = required_param('cmid', PARAM_INT);
$quizobj = quiz_settings::create_for_cmid($cmid);
require_login($quizobj->get_course(), false, $quizobj->get_cm());
require_capability('mod/quiz:view', $quizobj->get_context());
if (isguestuser()) {
    throw new moodle_exception('noguest');
}

$PAGE->set_url('/mod/quiz/accessrule/pace/view.php', ['cmid' => $cmid]);
$PAGE->set_title(get_string('pluginname', 'quizaccess_pace'));
$PAGE->set_heading($quizobj->get_course()->fullname);
$PAGE->navbar->add(get_string('pluginname', 'quizaccess_pace'));
$PAGE->activityheader->disable();
$PAGE->add_body_class('limitedwidth');

$form = new view_form(null, ['cmid' => $cmid]);
if ($form->is_cancelled()) {
    redirect($quizobj->view_url());
}
if ($data = $form->get_data()) {
    set_user_preference('quizaccess_pace_view', $data->view);
    redirect($quizobj->view_url(), get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('pluginname', 'quizaccess_pace'));
echo html_writer::tag('p', get_string('view_intro', 'quizaccess_pace'));
$form->display();
echo $OUTPUT->footer();
