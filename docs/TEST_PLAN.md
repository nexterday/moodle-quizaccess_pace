# Test plan

| Tester | Date | Version of the plugin | Moodle, PHP, database | Browser |
| --- | --- | --- | --- | --- |
| | | | | |

Copy this page and tick the copy.

## Short test, about 15 minutes

- [ ] Choose the preset "Coach" in a quiz with a time limit and save.
- [ ] Look at the page of the quiz as a student: it says that the time per question is recorded.
- [ ] Press "Attempt quiz": the form shows the time and the marks.
- [ ] Start: two lines above the first question. "Time" grows.
- [ ] Answer the question: "Work" jumps to the end of its part.
- [ ] Press "Details": times in words.
- [ ] Press "Flag it and go on": the next open question is on the screen, the first has a flag.
- [ ] Fold the guide, open the next page: still a dot.
- [ ] Submit and follow "Look back": the times match what happened.
- [ ] As the teacher, open "Time per question": figures, or the sentence about five people.
- [ ] As the teacher, give a question the weight 3: its planned time grows while typing.
- [ ] Choose "Off": the page of the quiz and the attempt look as before.

## What you need

- Moodle 5.0 to 5.3 with PHP 8.2 to 8.4, on MariaDB or PostgreSQL. Debugging on "DEVELOPER", so that notices are seen.
- The setting "Auto-save delay" of the quiz on 5 seconds makes the cases about saving quicker.
- Chrome, Firefox and Safari, one of them as wide as a phone (390 pixels). The themes Boost and Classic.
- Test data: `php mod/quiz/accessrule/pace/tests/fixtures/example_course.php --people=300`, run in the folder of Moodle. From 5.1 on the path begins with `public/`. It needs the development packages of Moodle (`composer install`) and takes about a minute.

| What the script creates | |
| --- | --- |
| Course | Electronics 1 |
| Quiz | Circuits: final exam, 60 minutes, 12 questions, 25 marks, separate groups A, B, C |
| Attempts | 300 finished, 12 of them with 90 minutes |
| Accounts | a teacher, a tutor in group A, a tutor without a group, 300 students. The script prints the names, the password is `test` |

## Automatic tests

| What | Command, from the folder of Moodle |
| --- | --- |
| Unit tests | `vendor/bin/phpunit --testsuite quizaccess_pace_testsuite` |
| One unit test | `vendor/bin/phpunit --filter test_suggestion_for_the_time_limit mod/quiz/accessrule/pace/tests/report_test.php` |
| Browser tests | `php admin/tool/behat/cli/run.php --tags=@quizaccess_pace` |
| JavaScript | `node --test tests/js/*.test.mjs`, in the folder of the plugin |
| Style | `moodle-plugin-ci codechecker --max-warnings 0` |

A pass has no failure, no skipped test and no notice. The automatic tests cover TP-10 to TP-15, TP-40 to TP-44, TP-50 to TP-57 and TP-60 to TP-65 on the side of the server, and TP-13, TP-17, TP-21, TP-24 and TP-40 in a browser.

## Saving the times

- [ ] TP-01 Student, one question per page: wait ten seconds, press "Next page", go back. The first question has about ten seconds.
- [ ] TP-02 Student: type an answer, wait for the autosave, close the browser, open the attempt again. The time until the autosave is there.
- [ ] TP-03 Student, quiz with a limit of 20 seconds: do nothing. The quiz submits by itself, and the time of the open question is stored.
- [ ] TP-04 Student, four questions on a page: answer the third one for a while. Its time grows, that of the others does not.
- [ ] TP-05 Student: write in the editor of an essay for a minute without clicking outside of it. The time goes to the essay.
- [ ] TP-06 Student: leave the page open for a minute without typing. The browser sends nothing.

## Plan and choices before the start

- [ ] TP-10 Teacher: choose each preset once, save, open the settings again. "Own settings" shows nine more fields.
- [ ] TP-11 Teacher, page "Weights and milestones": weight 8 for question 4, milestone 40. The planned times change while typing and are the same after saving.
- [ ] TP-12 Teacher: milestone 30 after milestone 40. Nothing is saved, the field is marked, the other fields keep what was typed.
- [ ] TP-13 Student, three sections: the form before the start shows marks and minutes of each. Begin with the third one. The attempt opens there, and only once.
- [ ] TP-14 Student with 90 instead of 60 minutes: the form says 90 minutes.
- [ ] TP-15 Quiz with a password and the marks hidden during the attempt: the form shows "Section 2" instead of its name, no marks, and equal times.
- [ ] TP-16 Student: open the address of the page "Weights and milestones". No permission.
- [ ] TP-17 Student: choose "Nothing" under "Change what you see". The choice is still there in another quiz.
- [ ] TP-18 Administrator: lock the site default. Teachers see the field but cannot change it.

## During the attempt

- [ ] TP-20 Student, 60 minutes: after 15 minutes with three short questions answered, the line "Work" is shorter than "Time". "Details" says how far behind, and when the time for checking begins.
- [ ] TP-21 Student: fold the guide, open the next page. It is still a dot, also in the next quiz.
- [ ] TP-22 Student, preset Coach: stay on a question for more than twice its planned time without typing. One hint appears. Reload the page: it does not come again.
- [ ] TP-23 Student: keep typing past that moment. The hint waits until four seconds after the last key.
- [ ] TP-24 Student: press "Flag it and go on". The question is flagged and the next open one is on the screen.
- [ ] TP-25 Student: wait for the time for checking. The list shows the questions without an answer and the flagged ones, and a click opens them.
- [ ] TP-26 Teacher saves an override of 90 instead of 60 minutes for a student during the attempt. The student types: with the next autosave the clock shows the new time, the line "Time" gets shorter and "Details" shows longer planned times, without a reload. The same with an override for a group.
- [ ] TP-31 As TP-26, but the student only reads: clock and guide keep the old time until the next page or a reload.
- [ ] TP-27 Quiz in order: no "Flag it and go on", and the list for checking has no buttons.
- [ ] TP-28 Student, "Only when the time for checking begins": nothing is on the screen before that.
- [ ] TP-29 Screen reader: the hint and the list are read once, and nothing else speaks up.
- [ ] TP-30 Place "Always in view": scroll down on a phone. Clock and guide stay, and the question below is still readable.

## Look back

- [ ] TP-40 Student, preset Coach: submit, then follow "Look back" on the review page. The times match what happened, with the plan beside them.
- [ ] TP-41 Student, marks switched off in the review options: the times are there, the marks are not. The same while the grade is hidden in the gradebook.
- [ ] TP-42 Student: open the address of somebody else's look back. It is refused, and so is the own one while the attempt is running.
- [ ] TP-43 Tutor in a quiz with separate groups: the look back opens for the own group only.
- [ ] TP-44 Student who leaves an essay empty: the mark is 0. With an answer it says "not marked yet" until somebody marks it.

## Figures for teachers

- [ ] TP-50 Teacher, quiz with 300 finished attempts: "Time per question" opens in about a second. A question with a median far above the plan carries "Takes much longer than planned".
- [ ] TP-51 Quiz with four finished attempts: a sentence says why there are no figures. The same for a group of four, and in the download.
- [ ] TP-52 Tutor in a quiz with separate groups: only the own group counts, also with the id of another group in the address. Without a group the page is refused.
- [ ] TP-53 Student: the address of the page is refused.
- [ ] TP-54 Twelve of 300 people have 50% extra time. They are not part of the suggested time limit, and count as out of time only when their own time was over.
- [ ] TP-55 More than one of ten ran out of time: no suggestion, but a sentence that the limit was short.
- [ ] TP-56 Download as CSV and Excel: a question called `=1+1` arrives as text, one called `U & I < 5` without codes.
- [ ] TP-57 Second attempts of the same people change nothing.

## Copy, backup, reset, privacy

- [ ] TP-60 Teacher: duplicate a quiz with weights and milestones. The copy has them at the same questions.
- [ ] TP-61 Backup with user data, restore as a new course on another site: times, choices and figures are the same.
- [ ] TP-62 Backup without user data: settings are there, times are not.
- [ ] TP-63 Reset the course with "Delete all quiz attempts": the page "Time per question" has no figures any more.
- [ ] TP-64 Privacy export of a student: the times per question and the chosen view are in it. After the deletion of the person they are gone.
- [ ] TP-65 Restore a backup whose quiz.xml was changed by hand (place `<b>x</b>`, 999% for checking, -5 seconds): the quiz gets usual values.

## Network, windows, other programs

- [ ] TP-70 Student: switch the network off, type, wait ten seconds, switch it on, press "Next page". The guide went on all the time, and the seconds are stored.
- [ ] TP-71 Student: the same attempt in two windows, used one after the other. The sum of the times is not longer than the attempt, apart from half a minute.
- [ ] TP-72 Teacher chooses "Off" while a student is in the quiz. The next page has no guide, and the answers are there. Back to "Coach": the guide is there again with the old times.
- [ ] TP-73 Moodle app or web service: start, save and finish the quiz. It works as without the plugin, and there are no times.
- [ ] TP-74 Right-to-left language: the lines grow from the right.
- [ ] TP-75 Classic, and the secure window: the guide is above the first question and nothing covers it. In the secure window Moodle asks the questions of the start form twice, also without this plugin. What was chosen the second time counts.
- [ ] TP-76 Two sittings of the laptop: close the lid for five minutes. These minutes count for the line "Time", but for no question.
- [ ] TP-77 Uninstall the plugin and open the quiz: it works, and the attempts are complete.

## Real test

A quiz with 12 questions on a page each, 300 people who log in within a few seconds, start, type, save twice per page and submit. Twelve have extra time. Measure the time of each kind of request with the guide and, in a second quiz with the same questions, without it. It passes when no request fails, every saved page has its times, and the times of the requests differ by no more than they do between two runs of the same quiz.

Figures of version 0.9.0, 1 January 2027, Moodle 5.3, PostgreSQL 17, all on one laptop with 16 workers of the web server of PHP. They compare the two quizzes and say nothing about a real server.

| | With the guide | Without |
| --- | --- | --- |
| 60 people, 30 at a time: autosave, middle value | 428 ms | 561 ms |
| 60 people, 30 at a time: next page, middle value | 477 ms | 632 ms |
| 300 people, 100 at a time: failed requests | 0 of 4,500 | |
| "Time per question" with more than 300 attempts | 5 queries, 45 ms | |
| Backup and restore of this course | 18 s and 24 s, times and figures the same | |

The faster figures with the guide come from the order of the runs, not from the guide.

## Looking for a fault

1. Purge the caches and try again with the theme Boost.
2. Look at the source of the page of the attempt: `quizaccess_pace` must be there once. Without it, the guide is off, or the person is not the owner of the attempt.
3. Browser console: errors of `quizaccess_pace/attempt` or of another script before it.
4. Network panel: the field `quizaccess_pace_time` in `processattempt.php` and `autosave.ajax.php`, for example `1:65:2,2:10:1` for question, seconds, visits.
5. Table `quizaccess_pace_time`: one row per attempt and question. More seconds than have passed since the start are cut off.

A report needs the versions of Moodle and the plugin, the theme, the browser, the preset, the number of questions per page and the steps.
