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
