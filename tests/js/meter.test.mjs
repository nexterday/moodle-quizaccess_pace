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
 * Tests of the time meter. Run with: node --test tests/js/*.test.mjs
 *
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import assert from 'node:assert/strict';
import test from 'node:test';
import Meter from '../../amd/src/meter.js';

const run = (meter, slot, from, seconds, visible = true) => {
    for (let second = 1; second <= seconds; second++) {
        meter.tick(slot, from + second * 1000, visible);
    }
    return from + seconds * 1000;
};

test('the time goes to the question in use and starts from what the server knows', () => {
    const meter = new Meter({1: [30, 1]}, 0);
    const now = run(meter, 1, 0, 20);
    run(meter, 2, now, 5);
    assert.equal(meter.serialise(), '1:50:2,2:5:1');
    assert.equal(meter.before(1), 30);
});

test('a page that cannot be seen does not count', () => {
    const meter = new Meter({}, 0);
    run(meter, 1, run(meter, 1, 0, 10), 60, false);
    assert.equal(meter.serialise(), '1:10:1');
});

test('the sleep of a laptop does not count', () => {
    const meter = new Meter({}, 0);
    const now = run(meter, 1, 0, 10);
    meter.tick(1, now + 3600000, true);
    run(meter, 1, now + 3600000, 5);
    assert.equal(meter.serialise(), '1:15:1');
});

test('a clock that is set back does not count', () => {
    const meter = new Meter({}, 100000);
    meter.tick(1, 50000, true);
    run(meter, 1, 50000, 3);
    assert.equal(meter.serialise(), '1:3:1');
});

test('nothing is sent before a full second', () => {
    const meter = new Meter({4: [9, 1]}, 0);
    meter.tick(4, 400, true);
    assert.equal(meter.serialise(), '');
});
