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
 * Measures how long each question of the page is looked at. No access to the page here, so that it can be tested without a browser.
 *
 * With several questions on one page nobody knows which one a person thinks about. The time goes to the one touched last, which
 * is why the texts call it an estimate.
 *
 * @module     quizaccess_pace/meter
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** Longest gap between two ticks that still counts. A longer one means that the computer slept. */
const MAX_GAP = 5000;

export default class Meter {
    /**
     * @param {Object} stored times known to the server when the page opened: slot => [seconds, visits]
     * @param {Number} now time in milliseconds
     */
    constructor(stored, now) {
        this.stored = stored;
        this.passed = {};
        this.last = now;
    }

    /**
     * Counts the time since the last tick.
     *
     * @param {Number|null} slot the question in use, null for none
     * @param {Number} now time in milliseconds
     * @param {Boolean} visible whether the page can be seen
     */
    tick(slot, now, visible) {
        const gap = now - this.last;
        this.last = now;
        if (visible && slot !== null && gap > 0 && gap <= MAX_GAP) {
            this.passed[slot] = (this.passed[slot] || 0) + gap;
        }
    }

    /**
     * Seconds spent on a question in all visits.
     *
     * @param {Number} slot the question
     * @returns {Number}
     */
    seconds(slot) {
        return this.before(slot) + Math.floor((this.passed[slot] || 0) / 1000);
    }

    /**
     * Seconds spent on a question before this page was opened.
     *
     * @param {Number} slot the question
     * @returns {Number}
     */
    before(slot) {
        return (this.stored[slot] || [0, 0])[0];
    }

    /**
     * Text for the server: "slot:seconds:visits", divided by commas. Always totals, so sending it twice does no harm.
     *
     * @returns {String}
     */
    serialise() {
        return Object.keys(this.passed)
            .filter(slot => this.passed[slot] >= 1000)
            .map(slot => [slot, this.seconds(slot), (this.stored[slot] || [0, 0])[1] + 1].join(':'))
            .join(',');
    }
}
