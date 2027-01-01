# Design decisions

| Decision | Reason | Price |
| --- | --- | --- |
| Two lines instead of a second countdown | The clock is there already. What it cannot say is whether the work keeps up. | Students have to learn what "Work" means. |
| No red, no blinking, no warning | Somebody who is behind knows pressure already. | A student may miss that the plan is broken. |
| One hint per question, never while typing | More than one is nagging. | It can come late. |
| The question being worked on counts bit by bit | Otherwise everybody falls behind in each long question. | The line also moves for somebody who does nothing. |
| The times travel in the form of the quiz | No extra requests in a full exam room. | After a reload without saving, some seconds are missing. |
| The browser measures, the server only limits | The server sees pages, not questions. Nobody can add more time than has passed since the last save. | A student could change their own times. That changes no marks. |
| Divided by number when marks are hidden | The plan would give hidden marks away. | The plan is less exact. |
| No figures below five people | They would be about persons, not about questions. | Small courses see none. |
| No suggestion for a limit when many were cut off | The time they would have needed is unknown. | The teacher gets no number. |
| No list of fast or slow people | Time proves nothing about a person. | Somebody will ask for it. |
| The times are stored even if nobody sees them | The look back and the figures need them. | Students are told so on the page of the quiz. |
