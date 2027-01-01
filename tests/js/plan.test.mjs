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
 * Tests of the plan in the browser, with the same cases as the unit test of the server.
 *
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import test from 'node:test';
import {divideTime} from '../../amd/src/plan.js';

const cases = JSON.parse(readFileSync(new URL('../fixtures/plans.json', import.meta.url)));

cases.forEach(({name, weights, check, milestones, parts}) => test(name, () => {
    const result = divideTime(weights, check, milestones);
    assert.equal(result.length, parts.length);
    result.forEach((part, i) => assert.ok(Math.abs(part - parts[i]) < 1e-9, `question ${i + 1}: ${part}`));
}));
