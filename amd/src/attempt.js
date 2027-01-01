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
 * The pace guide on the page of a running attempt.
 *
 * @module     quizaccess_pace/attempt
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Guide from 'quizaccess_pace/guide';
import Meter from 'quizaccess_pace/meter';
import * as Questions from 'quizaccess_pace/questions';

/**
 * How many pixels of an element are inside of the window.
 *
 * @param {HTMLElement} element the element
 * @returns {Number}
 */
const visibleHeight = element => {
    const box = element.getBoundingClientRect();
    return Math.max(0, Math.min(box.bottom, window.innerHeight) - Math.max(box.top, 0));
};

/**
 * Creates the field that carries the times.
 *
 * It is a text field and not a hidden one: the autosave of the quiz watches hidden fields and would save every minute although
 * nobody has changed an answer.
 *
 * @param {HTMLFormElement} form the form of the attempt
 * @returns {HTMLInputElement}
 */
const addField = form => {
    const field = document.createElement('input');
    field.type = 'text';
    field.name = 'quizaccess_pace_time';
    field.hidden = true;
    field.autocomplete = 'off';
    form.append(field);
    return field;
};

/**
 * Follows which question is in use: the one touched last, or the one that fills most of the window once that is out of sight.
 *
 * @param {Array} questions the questions of the page
 * @returns {Function} returns the slot in use
 */
const followQuestion = questions => {
    let current = questions[0];
    const touch = event => {
        current = questions.find(question => question.element.contains(event.target)) || current;
    };
    ['focusin', 'pointerdown', 'input', 'change'].forEach(name => document.addEventListener(name, touch, true));
    return () => {
        // Typing in an editor happens in a frame of its own, and the page only sees that the frame has the focus.
        const active = questions.find(question => question.element.contains(document.activeElement));
        current = active || current;
        if (!visibleHeight(current.element)) {
            current = questions.reduce((best, question) =>
                visibleHeight(question.element) > visibleHeight(best.element) ? question : best, current);
        }
        return current.slot;
    };
};

/**
 * Places the guide. Below the clock it stays in view, so it has to know how much room the clock takes.
 *
 * @param {HTMLElement} root element of the guide
 * @param {HTMLFormElement} form the form of the attempt
 */
const place = (root, form) => {
    form.before(root);
    const clock = document.getElementById('quiz-timer-wrapper');
    if (clock && root.classList.contains('quizaccess_pace-clock')) {
        const top = (parseFloat(getComputedStyle(clock).top) || 0) + clock.offsetHeight;
        root.style.setProperty('--quizaccess-pace-top', `${top}px`);
    }
};

/**
 * Starts measuring, and the guide if this person wants to see it.
 */
export const init = () => {
    const root = document.getElementById('quizaccess_pace');
    const form = document.getElementById('responseform');
    const questions = Questions.getQuestions();
    if (!root || !form || !questions.length) {
        return;
    }
    const config = JSON.parse(root.dataset.config);
    const meter = new Meter(config.times, Date.now());
    const field = addField(form);
    const currentSlot = followQuestion(questions);
    let guide = null;
    if (config.parts && Questions.hasNavigation()) {
        place(root, form);
        ['input', 'change'].forEach(name => form.addEventListener(name, event => {
            const question = questions.find(({element}) => element.contains(event.target));
            if (question && !event.target.closest('.questionflag')) {
                Questions.touch(question.slot);
            }
        }));
        guide = new Guide(root, config, meter);
        guide.update(currentSlot());
    }
    window.setInterval(() => {
        const slot = currentSlot();
        meter.tick(slot, Date.now(), document.visibilityState === 'visible');
        // Written on every tick: when the time is over, the quiz sends the form without any event that could be caught.
        field.value = meter.serialise();
        guide?.update(slot);
    }, 1000);
};
