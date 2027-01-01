# Test plan

Written together with the plugin. Setup, test data and the figures of the last complete run follow with the first release.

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
- [ ] TP-26 Teacher adds 30 minutes for a student during the attempt. With the next autosave the line "Time" gets shorter.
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
