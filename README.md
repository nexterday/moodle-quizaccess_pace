# Quiz pace guide

> [!NOTE]
> A clock says how much time is left, not whether you are on course. This plugin came from the wish to see that in one look.
> No confirmed science stands behind it, and nobody should expect better results from it. It is made for fun.

During a timed Moodle quiz, two thin lines show how much of the time is used and how much of the work is done.

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/overview-dark.svg"><img src="docs/images/overview-light.svg" width="100%" alt="With a clock alone, a student sees that 24 minutes and 10 seconds are left. With the pace guide, two lines show that 60 percent of the time is used and 40 percent of the work is done, so the student is about 12 minutes behind the plan."></picture>

Students see the guide above the questions of a quiz. Teachers switch it on in the settings of the quiz, with one field. It works with the quizzes, questions and overrides that are there already, and it never keeps anybody out.

## What happens when one question takes far too long?

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-long-dark.svg"><img src="docs/images/scene-long-light.svg" width="100%" alt="A student works on question 5, planned for 4 minutes. After more than twice that time one sentence says that question 5 takes longer than planned. The student flags it and goes on with question 6."></picture>

Nobody has to do anything. A student who wants to stay with the question stays. The hint comes once per question, and a teacher can leave hints out.

## What happens near the end?

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-check-dark.svg"><img src="docs/images/scene-check-light.svg" width="100%" alt="A tenth of the time is kept for checking. When it begins, the questions without an answer are listed, here 3 and 8, and the flagged ones, here 5. A click opens them."></picture>

The student decides before the start how much time to keep for checking, from nothing to 30%. The teacher sets the first choice.

## What happens when somebody gets more time in the middle of an exam?

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-extra-dark.svg"><img src="docs/images/scene-extra-light.svg" width="100%" alt="A student has used 45 of 60 minutes and done half of the work. The teacher adds 30 minutes. Now half of the time is used, and the student is on course."></picture>

The teacher adds the time as in every other quiz. The clock of the quiz and the guide follow together when the page of the student saves, usually within a minute of typing. A page on which nobody types learns of it with the next page or a reload. That is how the quiz itself works.

## What happens when somebody does not want to see it?

They choose "Nothing", one sentence instead of the lines, or only the list at the end. The choice counts for all their quizzes and can be changed on the page of the quiz. One click folds the guide to a dot.

## What do teachers get to see?

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-teacher-dark.svg"><img src="docs/images/scene-teacher-light.svg" width="100%" alt="An example of the figures for teachers: for each question the middle half of the people and the planned time, question 6 takes much longer than planned. 9 of 84 people ran out of time. A limit of 55 minutes would have been enough for nine of ten."></picture>

The numbers in this picture are an example. The figures need at least five people who have finished, and tutors see their own groups only.

## What it cannot do

- It measures how long a question is on the screen in the active window. It does not know whether somebody thinks, reads or looks out of the window.
- With several questions on a page, the time goes to the question used last. That is an estimate, and the pages say so.
- After a reload without saving, the seconds since the last save are missing.
- Without a time limit there is no plan. The times are still recorded.
- There is no guide in the Moodle app.
- Times are no sign of cheating and must not be used as one. There is no list of fast or slow people.
- It has not been tried in real courses, and nobody has measured whether it helps.

## Set it up

1. Copy the folder to `mod/quiz/accessrule/pace` (from Moodle 5.1 on `public/mod/quiz/accessrule/pace`) and run the upgrade.
2. Open the settings of a quiz with a time limit, section "Extra restrictions on attempts".
3. Choose a "Pace guide": "Quiet" for exams, "Coach" for practice, "Only figures" to learn how long your questions take.
4. If a question takes longer than its marks suggest, give it more weight under "Weights and milestones".

Moodle 5.0 to 5.3. No other plugin, no outside service.

## What was tested

Version 0.9.0: 89 unit tests with 305 checks on Moodle 5.0 to 5.3 with MariaDB and PostgreSQL, 26 tests of the JavaScript, 7 scenarios in Chrome with checks for accessibility. By script in Chrome, Firefox and WebKit, in Boost and Classic, from 390 to 1920 pixels, in light, dark and right-to-left. 300 people in one quiz on a laptop without a failed request.

Not tested: real courses, a real phone, a screen reader used by a person. The numbers do not replace a trial on your own site.

## Where to read on

| You want to | Page |
| --- | --- |
| Use it in a course | [For teachers](docs/teachers.md) |
| Understand what you see in a quiz | [For students](docs/students.md) |
| Install it, set rights, answer privacy questions | [For administrators](docs/administrators.md) |
| Know why it works this way | [Design decisions](docs/design.md) |
| Repeat the tests | [Test plan](docs/TEST_PLAN.md) |
| Report a fault | [Support](SUPPORT.md) |

## Colophon

| | |
| --- | --- |
| Checks | [![Result of the latest checks](https://img.shields.io/github/actions/workflow/status/nexterday/moodle-quizaccess_pace/ci.yml?branch=main&style=flat-square&label=&color=57534c)](https://github.com/nexterday/moodle-quizaccess_pace/actions/workflows/ci.yml) |
| Release | [![Latest release](https://img.shields.io/github/v/release/nexterday/moodle-quizaccess_pace?include_prereleases&style=flat-square&label=&color=57534c)](https://github.com/nexterday/moodle-quizaccess_pace/releases), [changes](CHANGELOG.md) |
| Moodle | 5.0, 5.1, 5.2, 5.3 |
| Licence | [GPL 3.0 or later](LICENSE) |
