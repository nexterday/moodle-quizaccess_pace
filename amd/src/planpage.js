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
 * Shows the effect of a changed weight or milestone at once.
 *
 * @module     quizaccess_pace/planpage
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {divideTime} from 'quizaccess_pace/plan';
import {getString} from 'core/str';

/**
 * Shows the planned time of all questions.
 *
 * @param {HTMLFormElement} form the form
 */
const update = async form => {
    const separator = form.dataset.separator;
    const seconds = Number(form.dataset.seconds);
    const read = text => Number(text.trim().replace(separator, '.'));
    const rows = [...form.querySelectorAll('tr[data-slot]')];
    const weights = rows.map(row => read(row.querySelector('[name^=weight]').value || row.dataset.default));
    const milestones = rows.map(row => read(row.querySelector('[name^=by]').value) / 100);
    if (weights.concat(milestones).some(value => !(value >= 0))) {
        // Half a number. The server says what is wrong if it stays like this.
        return;
    }
    const parts = divideTime(weights, Number(form.dataset.check) / 100, milestones);
    const texts = await Promise.all(parts.map(part => {
        const value = (part * (seconds ? seconds / 60 : 100)).toFixed(1).replace('.', separator);
        return seconds ? getString('minutes_short', 'quizaccess_pace', value) : getString('percents', 'moodle', value);
    }));
    rows.forEach((row, i) => {
        row.querySelector('[data-region=planned]').textContent = texts[i];
    });
};

/**
 * Starts the page.
 */
export const init = () => {
    const form = document.querySelector('.quizaccess_pace-plan');
    form.addEventListener('input', () => update(form));
};
