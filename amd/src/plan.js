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
 * Divides the time of a quiz among its questions, the same way as classes/local/plan.php. Both are tested with the cases in
 * tests/fixtures/plans.json. Only the page of the teacher needs it here, to show the effect of a change at once.
 *
 * @module     quizaccess_pace/plan
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Divides a stretch of time by weight.
 *
 * @param {Array} weights the weights
 * @param {Number} time the stretch
 * @returns {Array}
 */
const divide = (weights, time) => {
    const sum = weights.reduce((a, b) => a + b, 0);
    return weights.map(weight => sum ? time * weight / sum : 0);
};

/**
 * Part of the whole time for each question.
 *
 * @param {Array} weights weight of each question in the order of the quiz
 * @param {Number} check part of the time kept for checking
 * @param {Array} milestones for each question the part of the time at which it should be done, 0 for none
 * @returns {Array}
 */
export const divideTime = (weights, check, milestones) => {
    if (!weights.some(weight => weight > 0)) {
        weights = weights.map(() => 1);
    }
    let parts = [];
    let segment = [];
    let from = 0;
    let open = weights.filter(weight => weight > 0).length;
    weights.forEach((weight, i) => {
        segment.push(weight);
        open -= weight > 0 ? 1 : 0;
        const until = milestones[i] || 0;
        if (until > from && until < 1 - check && open && segment.some(value => value > 0)) {
            parts = parts.concat(divide(segment, until - from));
            from = until;
            segment = [];
        }
    });
    return parts.concat(divide(segment, 1 - check - from));
};
