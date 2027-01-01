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
 * Tests of the comparison of time and work.
 *
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import assert from 'node:assert/strict';
import test from 'node:test';
import {compare, isLong, nextMilestone} from '../../amd/src/progress.js';

const parts = {1: 0.1, 2: 0.2, 3: 0, 4: 0.6};
const at = (elapsed, left, done = [], seconds = {}) => compare({
    parts, check: 0.1, elapsed, left, isDone: slot => done.includes(slot), getSeconds: slot => seconds[slot] || 0,
});

test('at the start everything is even', () => {
    const progress = at(0, 3600);
    assert.deepEqual([progress.time, progress.work, progress.state, progress.checking], [0, 0, 'even', false]);
});

test('work on a long question counts while it is going on', () => {
    assert.equal(at(1440, 2160, [1, 2], {4: 360}).state, 'even');
    assert.equal(at(1440, 2160, [1], {2: 1080}).state, 'behind');
});

test('work never counts more than planned', () => {
    assert.ok(Math.abs(at(1000, 2600, [], {1: 1000}).work - 0.1) < 1e-9);
});

test('an answered question counts in full', () => {
    const progress = at(360, 3240, [1, 2]);
    assert.equal(progress.state, 'ahead');
    assert.ok(Math.abs(progress.lag + 0.2) < 1e-9);
});

test('more time changes the picture at once', () => {
    assert.equal(at(1800, 1800, [1, 2]).state, 'behind');
    assert.equal(at(1800, 3600, [1, 2]).state, 'even');
});

test('nobody is behind with all answers, and questions worth nothing do not count', () => {
    const progress = at(3500, 100, [1, 2, 4]);
    assert.equal(progress.finished, true);
    assert.equal(progress.state, 'even');
});

test('the time for checking begins on the second and lasts past the end', () => {
    assert.equal(at(3239, 361).checking, false);
    assert.equal(at(3240, 360).checking, true);
    assert.equal(at(3700, -40).checking, true);
    assert.equal(at(3700, -40).time, 1);
});

test('without time for checking it never begins', () => {
    const progress = compare({parts, check: 0, elapsed: 3600, left: 0, isDone: () => false, getSeconds: () => 0});
    assert.equal(progress.checking, false);
});

test('a hint needs a plan, a factor and at least 45 seconds', () => {
    assert.equal(isLong(0.1, 3600, 719, 2), false);
    assert.equal(isLong(0.1, 3600, 720, 2), true);
    assert.equal(isLong(0.1, 60, 30, 2), false);
    assert.equal(isLong(0.1, 60, 45, 2), true);
    assert.equal(isLong(0.1, 3600, 9999, 0), false);
    assert.equal(isLong(0, 3600, 9999, 2), false);
    assert.equal(isLong(undefined, 3600, 9999, 2), false);
});

test('the next milestone is the first with an open question before it', () => {
    const milestones = [{slot: 2, part: 0.3}, {slot: 4, part: 0.8}];
    const next = done => nextMilestone(milestones, parts, slot => done.includes(slot))?.slot;
    assert.equal(next([1]), 2);
    assert.equal(next([1, 2]), 4);
    assert.equal(next([1, 2, 4]), undefined);
});
