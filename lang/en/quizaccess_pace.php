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
 * Texts of the quiz pace guide.
 *
 * @package    quizaccess_pace
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['backtoquiz'] = 'Back to the quiz';
$string['basis'] = 'Divide the time by';
$string['basis_equal'] = 'Number of questions';
$string['basis_help'] = 'By marks, a question worth four marks gets four times the time of a question worth one. Single questions can get another weight on the page "Time plan". If students do not see the marks during the attempt, the time is always divided by the number of questions.';
$string['basis_marks'] = 'Marks';
$string['before'] = 'Your time';
$string['before_marks'] = 'You have {$a->time} for {$a->marks} marks.';
$string['before_time'] = 'You have {$a}.';
$string['check'] = 'Keep for checking at the end';
$string['check_none'] = 'Nothing';
$string['check_option'] = '{$a->share}: {$a->time}';
$string['checking'] = 'Time for checking.';
$string['checking_flagged'] = 'Flagged: {$a}';
$string['checking_nothing'] = 'Every question has an answer. You can read them once more.';
$string['checking_nothing_inorder'] = 'Every question has an answer.';
$string['checking_open'] = 'Without an answer: {$a}';
$string['checkshare'] = 'Time for checking';
$string['checkshare_help'] = 'This part of the time is kept free at the end. Each student can choose another share before the start.';
$string['close'] = 'Close';
$string['column_high'] = 'Three quarters needed up to (seconds)';
$string['column_low'] = 'One quarter needed up to (seconds)';
$string['column_middle'] = 'Half needed up to (seconds)';
$string['column_people'] = 'People';
$string['column_planned'] = 'Planned (seconds)';
$string['detail_ahead'] = 'Compared with your plan, you have about {$a} in hand.';
$string['detail_behind'] = 'Compared with your plan, you are about {$a} behind.';
$string['detail_check'] = 'The time for checking begins in about {$a}.';
$string['detail_milestone'] = 'Next milestone: everything up to question {$a->number}, in about {$a->time}.';
$string['detail_milestone_passed'] = 'Next milestone: everything up to question {$a->number}. Its time was about {$a->time} ago.';
$string['detail_page'] = 'This page: planned {$a->planned}, used {$a->used}.';
$string['details'] = 'Details';
$string['error_milestone'] = 'A whole number from {$a->min} to {$a->max}, higher than the one before.';
$string['error_nogroup'] = 'You are in no group of this quiz, so there are no figures you may see.';
$string['error_nolookback'] = 'The times of this attempt are not available. They can be seen after the end of the attempt, if the teacher has switched the look back on.';
$string['error_off'] = 'The pace guide is off in this quiz.';
$string['error_weight'] = 'A number from 0 to {$a}.';
$string['event_plan_saved'] = 'Time plan changed';
$string['event_report_viewed'] = 'Figures of the pace guide viewed';
$string['event_times_viewed'] = 'Time per question viewed';
$string['fold'] = 'Fold the pace guide';
$string['fromto'] = '{$a->low} to {$a->high}';
$string['goon'] = 'Go on without a flag';
$string['hint'] = 'Question {$a} takes longer than planned. You can come back to it later.';
$string['hint_inorder'] = 'Question {$a} takes longer than planned.';
$string['hintfactor'] = 'Hint after';
$string['hintfactor_help'] = 'How long a question may take before the hint comes, compared with its planned time.';
$string['hintfactor_value'] = '{$a} times the planned time';
$string['hints'] = 'Hint at a long question';
$string['hints_help'] = 'One quiet sentence when a question takes far longer than planned, at most once per question and never while somebody is typing.';
$string['later'] = 'Flag it and go on';
$string['lessthanaminute'] = 'less than a minute';
$string['line_time'] = 'Time';
$string['line_work'] = 'Work';
$string['lookback'] = 'Look back';
$string['lookback_bars'] = 'Used time above, planned time below';
$string['lookback_caption'] = 'Time per question';
$string['lookback_empty'] = 'No times were recorded in this attempt.';
$string['lookback_help'] = 'After the attempt, students see how much time each question took. Marks are beside it only when the quiz shows them.';
$string['lookback_link'] = 'Look back: where the time went';
$string['lookback_newest'] = 'Look back at the time of your last attempt';
$string['lookback_shared'] = 'Some pages had several questions. Their times are estimates: the time goes to the question used last.';
$string['lookback_total'] = 'You see how long each question was on the screen: {$a->total} of {$a->duration} minutes in total.';
$string['markof'] = '{$a->mark} of {$a->max}';
$string['marks'] = 'Marks';
$string['maxmark'] = 'of {$a}';
$string['middle'] = 'Middle';
$string['milestone'] = 'Done by (% of the time)';
$string['milestone_of'] = 'Question {$a} and all before it done by this percentage of the time';
$string['minutes'] = '{$a} minutes';
$string['minutes_short'] = '{$a} min';
$string['notmarked'] = 'not marked yet, of {$a}';
$string['oneminute'] = '1 minute';
$string['opennumber'] = 'Open question {$a}';
$string['overview'] = 'Plan before the start';
$string['overview_help'] = 'Shows the marks and the planned time of each section in the form in front of the attempt. The names of the sections are replaced by numbers if the quiz asks for a password or something similar in the same form.';
$string['pace:manage'] = 'Change the settings of the pace guide in a quiz';
$string['pace:viewreport'] = 'See the time per question of the students';
$string['place'] = 'Place';
$string['place_clock'] = 'Always in view, below the clock';
$string['place_help'] = 'Where the two lines are during the attempt.';
$string['place_top'] = 'Above the questions';
$string['plan'] = 'Time plan';
$string['plan_errors'] = 'Nothing was saved. Please correct the marked fields.';
$string['plan_hiddenmarks'] = 'Students do not see the marks during the attempt. So the time is divided by the number of questions, because the plan would give the marks away.';
$string['plan_intro'] = 'The time is divided among the questions, and {$a}% of it stays free for checking. Give a question another weight if it takes longer than its marks suggest. With "Done by" you set a milestone, for example 50 at the last question of the first half.';
$string['plan_notimelimit'] = 'This quiz has no time limit, so students see no plan. Here, the planned time is a share of the whole.';
$string['planlink'] = 'Weights and milestones';
$string['planned'] = 'Planned';
$string['plannedtime'] = 'Planned time';
$string['plansaved'] = 'Saved. Running attempts use it from their next page.';
$string['pluginname'] = 'Quiz pace guide';
$string['preset'] = 'Pace guide';
$string['preset_coach'] = 'Coach: lines, hints and a look back';
$string['preset_figures'] = 'Only figures for teachers';
$string['preset_help'] = 'Helps students to divide their time. It compares the time used with the work done and never keeps anybody out.

* Quiet: for exams. Two lines, no hints.
* Coach: for practice. Also one hint per question that takes too long, and a look back after the attempt.
* Only figures: students see nothing. Teachers see how long the questions take.

It needs a time limit to show a plan. The time per question is recorded in each case, and students are told so.';
$string['preset_off'] = 'Off';
$string['preset_own'] = 'Own settings';
$string['preset_quiet'] = 'Quiet: two lines, no hints';
$string['preset_site'] = 'Chosen for new quizzes. If it is locked, teachers cannot change it in their quiz.';
$string['privacy:metadata:attempt'] = 'Own share of the time for checking, chosen before the start of an attempt';
$string['privacy:metadata:attempt:attemptid'] = 'The quiz attempt';
$string['privacy:metadata:attempt:checkshare'] = 'Percent of the time kept for checking';
$string['privacy:metadata:attempt:quizid'] = 'The quiz';
$string['privacy:metadata:attempt:userid'] = 'The person who made the attempt';
$string['privacy:metadata:preference:folded'] = 'Whether the guide is folded during an attempt';
$string['privacy:metadata:preference:view'] = 'How much of the guide the person wants to see';
$string['privacy:metadata:time'] = 'Time per question of a quiz attempt, as measured by the browser';
$string['privacy:metadata:time:attemptid'] = 'The quiz attempt';
$string['privacy:metadata:time:quizid'] = 'The quiz';
$string['privacy:metadata:time:seconds'] = 'Seconds during which the question was on the screen';
$string['privacy:metadata:time:slot'] = 'The place of the question in the quiz';
$string['privacy:metadata:time:userid'] = 'The person who made the attempt';
$string['privacy:metadata:time:visits'] = 'How often the page with the question was opened';
$string['recorded'] = 'The time you spend on each question is recorded.';
$string['report'] = 'Time per question';
$string['report_bars'] = 'Middle half of the people, with the middle and the planned time';
$string['report_few'] = 'Figures appear as soon as {$a} people have finished the quiz. With fewer, they would say more about single persons than about the questions.';
$string['report_intro'] = 'From the first finished attempt of each person. People: {$a}.';
$string['report_legend'] = 'The bar is the middle half of the people, the thick line on it the middle, the thin line the planned time. Times are in minutes and seconds. They tell how long a question was on the screen, not how somebody worked, and they are no sign of cheating.';
$string['report_long'] = 'Takes much longer than planned';
$string['report_ranout'] = 'Ran out of time: {$a->ranout} of {$a->people}.';
$string['report_suggestion'] = 'Nine of ten were done within {$a->need}. A time limit of {$a->suggestion} would have been enough for them. People with extra time or less time than usual are not part of this ({$a->usual} counted).';
$string['report_tooshort'] = 'More than one of ten was stopped by the clock. How long they would have needed cannot be seen from these figures, only that the time limit was short.';
$string['rule_change'] = 'Change what you see';
$string['rule_guide'] = 'A pace guide compares your time with your work.';
$string['runningattempts'] = 'Students are taking this quiz now: {$a}. Changes of the pace guide reach them with their next page.';
$string['section'] = 'Section';
$string['sectionnumber'] = 'Section {$a}';
$string['spread'] = 'Middle half';
$string['start'] = 'Begin with';
$string['state_ahead'] = 'You have time in hand.';
$string['state_behind'] = 'You are behind your plan.';
$string['state_even'] = 'You are on course.';
$string['state_finished'] = 'Every question has an answer.';
$string['taskcleanup'] = 'Delete times of quiz attempts that no longer exist';
$string['timeused'] = 'Used';
$string['toofew'] = 'too few';
$string['unfold'] = 'Show the pace guide';
$string['view'] = 'Show during the quiz';
$string['view_check'] = 'Only when the time for checking begins';
$string['view_intro'] = 'This counts for all your quizzes with a pace guide. You can change it at any time.';
$string['view_lines'] = 'Two lines: time used and work done';
$string['view_off'] = 'Nothing';
$string['view_words'] = 'One sentence';
$string['visible'] = 'Show to students';
$string['visible_help'] = 'Without it, only the time per question is recorded for the figures of the teachers.';
$string['visits'] = 'Visits';
$string['weight'] = 'Weight';
$string['weight_of'] = 'Weight of question {$a}';
