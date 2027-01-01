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
 * Compares the time used with the work done. No access to the page here, so that it can be tested without a browser.
 *
 * Everything is a part of the whole time, from 0 to 1. The plan gives each question its part. Work counts as soon as somebody
 * spends time on a question, up to its planned part, and in full once it has an answer. Without the first rule everybody would
 * fall behind while working on a long question.
 *
 * @module     quizaccess_pace/progress
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** Difference between time and work that is still called on course. */
const TOLERANCE = 0.05;

/** Hints come never earlier than this, in seconds. Else a question worth one mark in a short quiz would cause one at once. */
const SHORTEST_HINT = 45;

/**
 * Where somebody stands.
 *
 * @param {Object} input
 * @param {Object} input.parts slot => part of the time
 * @param {Number} input.check part of the time kept for checking
 * @param {Number} input.elapsed seconds since the start
 * @param {Number} input.left seconds until the end
 * @param {Function} input.isDone tells whether the question in a slot has an answer
 * @param {Function} input.getSeconds seconds spent on the question in a slot
 * @returns {Object} total (seconds), time, work, lag (all parts of the total), state (even, behind or ahead), checking, finished
 */
export const compare = ({parts, check, elapsed, left, isDone, getSeconds}) => {
    const total = Math.max(1, elapsed + Math.max(0, left));
    const slots = Object.keys(parts).map(Number);
    const work = slots.reduce((sum, slot) =>
        sum + (isDone(slot) ? parts[slot] : Math.min(parts[slot], getSeconds(slot) / total)), 0);
    const time = Math.min(1, elapsed / total);
    const lag = time - work;
    const finished = slots.every(slot => isDone(slot) || !parts[slot]);
    let state = 'even';
    if (lag > TOLERANCE && !finished) {
        state = 'behind';
    } else if (lag < -TOLERANCE) {
        state = 'ahead';
    }
    // The comparison allows for rounding: 54 of 60 minutes are the beginning of the last tenth.
    return {total, time, work, lag, state, finished, checking: check > 0 && time >= 1 - check - 1e-9};
};

/**
 * Whether a question has taken so long that a hint may help.
 *
 * @param {Number} part planned part of the time
 * @param {Number} total the whole time in seconds
 * @param {Number} seconds time spent on the question
 * @param {Number} factor hint after this many times the planned time, 0 for no hints
 * @returns {Boolean}
 */
export const isLong = (part, total, seconds, factor) =>
    factor > 0 && part > 0 && seconds >= Math.max(SHORTEST_HINT, part * total * factor);

/**
 * The next milestone that is not reached yet.
 *
 * @param {Array} milestones objects with slot and part, in order
 * @param {Object} parts slot => part of the time
 * @param {Function} isDone tells whether the question in a slot has an answer
 * @returns {Object|null}
 */
export const nextMilestone = (milestones, parts, isDone) => milestones.find(milestone =>
    Object.keys(parts).map(Number).some(slot => slot <= milestone.slot && parts[slot] > 0 && !isDone(slot))) || null;
