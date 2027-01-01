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
 * The questions of an attempt, as the page shows them: the navigation block for all of them, and those of this page.
 *
 * Nothing is asked from the server. The guide says "answered" and never "right", so the states of the navigation block are enough.
 *
 * @module     quizaccess_pace/questions
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const NOT_DONE = ['notyetanswered', 'invalidanswer', 'notanswered', 'blocked'];

/** Questions of this page that were changed since it opened. */
const touched = new Set();

/**
 * The button of a question in the navigation block.
 *
 * @param {Number} slot the question
 * @returns {HTMLElement|null}
 */
const getButton = slot => document.getElementById(`quiznavbutton${slot}`);

/**
 * The questions of this page.
 *
 * @returns {Array} objects with slot and element
 */
export const getQuestions = () => [...document.querySelectorAll('#responseform .que[id^="question-"]')].map(element => ({
    slot: Number(element.id.split('-').pop()),
    element,
}));

/**
 * Whether the navigation block is on the page. Without it nobody knows what is answered.
 *
 * @returns {Boolean}
 */
export const hasNavigation = () => document.querySelector('[id^=quiznavbutton]') !== null;

/**
 * Remembers that somebody has changed the answer of a question.
 *
 * @param {Number} slot the question
 */
export const touch = slot => touched.add(slot);

/**
 * Whether a question has an answer.
 *
 * @param {Number} slot the question
 * @returns {Boolean}
 */
export const isDone = slot => {
    const button = getButton(slot);
    return touched.has(slot) || (button !== null && !NOT_DONE.some(name => button.classList.contains(name)));
};

/**
 * Whether a question is flagged. On this page, the flag itself is newer than the navigation block.
 *
 * @param {Number} slot the question
 * @returns {Boolean}
 */
export const isFlagged = slot => getButton(slot)?.classList.contains('flagged') || false;

/**
 * Number of a question as people see it, which is not its slot if there are descriptions.
 *
 * @param {Number} slot the question
 * @returns {String}
 */
export const getNumber = slot => {
    const button = getButton(slot);
    const own = [...(button?.childNodes || [])].filter(node => node.nodeType === Node.TEXT_NODE)
        .map(node => node.textContent.trim()).join('');
    return own || String(slot);
};

/**
 * Opens a question. On another page, the button of the quiz does it, so that all answers are saved as usual.
 *
 * @param {Number} slot the question
 */
export const open = slot => {
    const here = getQuestions().find(question => question.slot === slot);
    if (here) {
        here.element.scrollIntoView({block: 'center'});
        here.element.querySelector('input:not([type=hidden]), select, textarea, [contenteditable]')?.focus({preventScroll: true});
    } else {
        getButton(slot)?.click();
    }
};

/**
 * Flags a question with the flag of the quiz.
 *
 * @param {Number} slot the question
 */
export const flag = slot => {
    const box = getQuestions().find(question => question.slot === slot)?.element.querySelector('.questionflag.editable');
    const value = box?.querySelector('input.questionflagvalue')?.value;
    if (box && value !== '1') {
        box.querySelector('[role=button], input[type=checkbox]:not(.questionflagvalue)')?.click();
    }
};
