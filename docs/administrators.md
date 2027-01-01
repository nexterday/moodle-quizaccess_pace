# For administrators

## Install

Copy the folder to `mod/quiz/accessrule/pace` (from Moodle 5.1 on `public/mod/quiz/accessrule/pace`) and run the upgrade. Nothing changes in existing quizzes until somebody chooses a pace guide.

Site administration, Plugins, Activity modules, Quiz, "Quiz pace guide" has one setting: the choice for new quizzes. Locked, teachers cannot change it in their quiz.

## Rights

| Right | Who has it | For |
| --- | --- | --- |
| `quizaccess/pace:manage` | as `mod/quiz:manage` | settings of a quiz, weights and milestones |
| `quizaccess/pace:viewreport` | as `mod/quiz:viewreports` | figures, and the times of single attempts |

Separate groups count: tutors without "Access all groups" see their groups only, and are refused when they are in none.

## Load

The guide sends no requests of its own. The times travel in the form of the quiz with each page and autosave. Folding the guide and choosing a view save a user preference.

## Privacy

Stored per attempt and question: seconds on the screen and number of visits, with the ids of the quiz, the attempt and the person. If a student chose another share for checking, that number too. Two user preferences hold the chosen view and whether the guide is folded.

Nothing leaves the site. The data is part of the privacy export, and is deleted with the attempt, the person or the quiz. A daily task removes what is left of attempts that were deleted in another way.

Teachers see times with names only for single attempts, and each look is logged. The figures of a quiz need at least five people and hold no names.

Depending on your rules, recording the time per question may need to be named in your privacy notice, or agreed with a staff or student council.

## Secure window

With the setting "Full screen pop-up with some JavaScript security" Moodle shows the form before the start twice: once on the page of the quiz and once in the pop-up. It does so in every quiz with a time limit or a password, with and without the pace guide. The second answer counts.

## Remove

Uninstalling deletes its tables, settings and preferences. Quizzes, attempts and marks stay as they are.

## If something looks wrong

| You see | Look at |
| --- | --- |
| No guide during an attempt | Is there a time limit? Did the student choose "Nothing"? Is the preset "Only figures"? |
| No times after an attempt | JavaScript must run in the browser. Attempts in the Moodle app have no times. |
| Old texts or behaviour after an update | Purge the caches. |
| Lines do not move | The browser console, and whether another plugin replaces the page of the attempt. |
