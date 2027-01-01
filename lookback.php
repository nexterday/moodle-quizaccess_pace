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
 * Where the time of an attempt went.
 *
 * @package    quizaccess_pace
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use quizaccess_pace\event\times_viewed;
use quizaccess_pace\local\lookback;
use quizaccess_pace\local\settings;

require_once(__DIR__ . '/../../../../config.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');

$attemptid = required_param('attempt', PARAM_INT);
$attemptobj = quiz_create_attempt_handling_errors($attemptid);
require_login($attemptobj->get_course(), false, $attemptobj->get_cm());

$PAGE->set_url(lookback::url($attemptid));
$settings = settings::from_quiz($attemptobj->get_quiz());
$lookback = $settings ? new lookback($attemptobj, $settings) : null;
if (!$lookback?->is_allowed()) {
    throw new moodle_exception('error_nolookback', 'quizaccess_pace', $attemptobj->view_url());
}

$title = get_string('lookback', 'quizaccess_pace');
$PAGE->set_title($title . ': ' . format_string($attemptobj->get_quiz_name()));
$PAGE->set_heading($attemptobj->get_course()->fullname);
$PAGE->navbar->add($title);
$PAGE->activityheader->disable();
$PAGE->add_body_class('limitedwidth');

if (!$attemptobj->is_own_attempt()) {
    $title .= ': ' . fullname(core_user::get_user($attemptobj->get_userid(), '*', MUST_EXIST));
    times_viewed::create([
        'objectid' => $attemptid,
        'relateduserid' => $attemptobj->get_userid(),
        'context' => $attemptobj->get_context(),
    ])->trigger();
}

echo $OUTPUT->header();
echo $OUTPUT->heading(s($title));
echo $OUTPUT->render_from_template('quizaccess_pace/lookback', $lookback->export());
echo $OUTPUT->footer();
