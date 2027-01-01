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
 * Draws the guide: two lines, one sentence, details on request, a hint and the list for checking.
 *
 * @module     quizaccess_pace/guide
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getString} from 'core/str';
import {setUserPreference} from 'core_user/repository';
import Notification from 'core/notification';
import * as Questions from 'quizaccess_pace/questions';
import {compare, isLong, nextMilestone} from 'quizaccess_pace/progress';

/** So long after the last key a hint waits, in milliseconds. */
const TYPING_PAUSE = 4000;

/**
 * Short form for the texts of the plugin. All of them are in the page already.
 *
 * @param {String} key name of the text
 * @param {String|Object} [param] value inside of the text
 * @returns {Promise}
 */
const text = (key, param) => getString(key, 'quizaccess_pace', param);

/**
 * An amount of time in words, like classes/local/text.php.
 *
 * @param {Number} seconds the time
 * @returns {Promise}
 */
const duration = seconds => {
    const minutes = Math.round(seconds / 60);
    if (seconds < 50) {
        return text('lessthanaminute');
    }
    return minutes <= 1 ? text('oneminute') : text('minutes', minutes);
};

export default class Guide {
    /**
     * @param {HTMLElement} root element of the guide
     * @param {Object} config data of the server
     * @param {Meter} meter the measured times
     */
    constructor(root, config, meter) {
        this.root = root;
        this.config = config;
        this.meter = meter;
        this.opened = Date.now();
        this.lastKey = 0;
        this.slot = null;
        this.message = '';
        this.told = new Set(JSON.parse(this.recall('told') || '[]'));
        this.folded = config.folded;
        this.bind();
        this.showFolded();
    }

    /**
     * Finds a part of the guide.
     *
     * @param {String} name its name
     * @returns {HTMLElement}
     */
    region(name) {
        return this.root.querySelector(`[data-region=${name}]`);
    }

    /**
     * Reads something this browser window remembers for the attempt.
     *
     * @param {String} name its name
     * @returns {String|null}
     */
    recall(name) {
        try {
            return window.sessionStorage.getItem(`quizaccess_pace_${this.config.attempt}_${name}`);
        } catch (e) {
            return null;
        }
    }

    /**
     * Remembers something for the next pages of the attempt.
     *
     * @param {String} name its name
     * @param {String} value the value
     */
    remember(name, value) {
        try {
            window.sessionStorage.setItem(`quizaccess_pace_${this.config.attempt}_${name}`, value);
        } catch (e) {
            // Without storage a hint may come twice. Nothing else depends on it.
        }
    }

    /**
     * Connects the buttons.
     */
    bind() {
        document.addEventListener('keydown', () => {
            this.lastKey = Date.now();
        }, true);
        this.root.addEventListener('click', event => {
            const button = event.target.closest('button');
            const actions = {
                details: () => this.toggleDetails(button),
                fold: () => this.toggleFold(),
                later: () => this.comeBackLater(this.slot),
                goon: () => this.goOn(this.slot),
                close: () => this.say('', []),
                open: () => Questions.open(Number(button.dataset.slot)),
            };
            actions[button?.dataset.action]?.();
        });
    }

    /**
     * Opens or closes the details.
     *
     * @param {HTMLElement} button the button
     */
    toggleDetails(button) {
        const details = this.region('details');
        details.hidden = !details.hidden;
        button.setAttribute('aria-expanded', String(!details.hidden));
        this.update(this.slot);
    }

    /**
     * Folds the guide to a dot or brings it back. The choice stays for all quizzes.
     */
    toggleFold() {
        this.folded = !this.folded;
        this.showFolded();
        this.update(this.slot);
        setUserPreference('quizaccess_pace_folded', this.folded ? 1 : 0).catch(Notification.exception);
    }

    /**
     * Shows whether the guide is folded.
     */
    async showFolded() {
        const button = this.root.querySelector('[data-action=fold]');
        this.root.classList.toggle('quizaccess_pace-folded', this.folded);
        button.setAttribute('aria-expanded', String(!this.folded));
        const label = await text(this.folded ? 'unfold' : 'fold');
        button.setAttribute('aria-label', label);
        button.title = label;
    }

    /**
     * Seconds until the end. The clock of the quiz knows first when somebody gets more time.
     *
     * @returns {Number}
     */
    getSecondsLeft() {
        const end = window.M?.mod_quiz?.timer?.endtime;
        return end ? (end - Date.now()) / 1000 : this.config.left - (Date.now() - this.opened) / 1000;
    }

    /**
     * Where the person stands now.
     *
     * @returns {Object} see compare()
     */
    getProgress() {
        return compare({
            parts: this.config.parts,
            check: this.config.check,
            elapsed: this.config.elapsed + (Date.now() - this.opened) / 1000,
            left: this.getSecondsLeft(),
            isDone: Questions.isDone,
            getSeconds: slot => this.meter.seconds(slot),
        });
    }

    /**
     * Brings everything up to date. Called every second, so it only touches what has changed.
     *
     * @param {Number} slot the question in use
     */
    async update(slot) {
        this.slot = slot;
        const progress = this.getProgress();
        const hidden = this.config.view === 'check' && !progress.checking;
        this.root.hidden = hidden;
        if (hidden || this.folded) {
            return;
        }
        ['time', 'work'].forEach(name => {
            const width = `${(progress[name] * 100).toFixed(1)}%`;
            const line = this.root.querySelector(`[data-line=${name}]`);
            if (line.style.width !== width) {
                line.style.width = width;
            }
        });
        const sentence = await text(progress.finished ? 'state_finished' : `state_${progress.state}`);
        if (this.region('sentence').textContent !== sentence) {
            this.region('sentence').textContent = sentence;
            this.region('lines').setAttribute('aria-label', sentence);
        }
        if (!this.region('details').hidden) {
            await this.updateDetails(progress);
        }
        if (progress.checking) {
            await this.showChecking();
        } else if (this.message.startsWith('hint') && (this.message !== `hint${slot}` || Questions.isDone(slot))) {
            // Somebody went on or answered, so the hint has done its work.
            this.say('', []);
        } else {
            await this.showHint(progress);
        }
    }

    /**
     * Writes the details: the only place with minutes.
     *
     * @param {Object} progress where the person stands
     */
    async updateDetails(progress) {
        const {parts, milestones, check} = this.config;
        const slots = Questions.getQuestions().map(question => question.slot);
        const lines = [
            text('detail_page', {
                planned: await duration(slots.reduce((sum, slot) => sum + (parts[slot] || 0), 0) * progress.total),
                used: await duration(slots.reduce((sum, slot) => sum + this.meter.seconds(slot), 0)),
            }),
        ];
        if (progress.state !== 'even' && !progress.finished) {
            lines.push(text(`detail_${progress.state}`, await duration(Math.abs(progress.lag) * progress.total)));
        }
        const milestone = nextMilestone(milestones, parts, Questions.isDone);
        if (milestone) {
            const wait = (milestone.part - progress.time) * progress.total;
            lines.push(text(wait > 0 ? 'detail_milestone' : 'detail_milestone_passed', {
                number: Questions.getNumber(milestone.slot),
                time: await duration(Math.abs(wait)),
            }));
        }
        if (check && !progress.checking) {
            lines.push(text('detail_check', await duration((1 - check - progress.time) * progress.total)));
        }
        const html = await Promise.all(lines);
        const list = this.region('details').querySelector('ul');
        if (list.dataset.shown !== html.join()) {
            list.dataset.shown = html.join();
            list.replaceChildren(...html.map(content => {
                const item = document.createElement('li');
                item.textContent = content;
                return item;
            }));
        }
        const later = this.region('details').querySelector('[data-action=later]');
        if (later) {
            later.hidden = !this.findNext(this.slot);
        }
    }

    /**
     * Shows a message with buttons in the polite region, or clears it.
     *
     * @param {String} key name of the message, empty for none
     * @param {Array} nodes its content
     */
    say(key, nodes) {
        this.message = key;
        this.region('message').replaceChildren(...nodes);
    }

    /**
     * Creates a button.
     *
     * @param {String} action what it does
     * @param {String} label its text
     * @param {Number} [slot] the question it opens
     * @returns {HTMLButtonElement}
     */
    static button(action, label, slot) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn btn-outline-secondary btn-sm';
        button.dataset.action = action;
        button.textContent = label;
        if (slot) {
            button.dataset.slot = slot;
        }
        return button;
    }

    /**
     * Shows one hint when a question takes far longer than planned: once per question, and never while somebody types.
     *
     * @param {Object} progress where the person stands
     */
    async showHint(progress) {
        const {hintfactor, parts, free} = this.config;
        const slot = this.slot;
        const long = seconds => isLong(parts[slot], progress.total, seconds, hintfactor);
        // Was it long already when the page opened? Then the hint came on an earlier visit, maybe on another device.
        if (this.told.has(slot) || !long(this.meter.seconds(slot)) || long(this.meter.before(slot))) {
            return;
        }
        if (Date.now() - this.lastKey < TYPING_PAUSE) {
            return;
        }
        this.told.add(slot);
        this.remember('told', JSON.stringify([...this.told]));
        const nodes = [document.createElement('span')];
        nodes[0].textContent = await text(free ? 'hint' : 'hint_inorder', Questions.getNumber(slot));
        if (free && this.findNext(slot)) {
            nodes.push(Guide.button('later', await text('later')), Guide.button('goon', await text('goon')));
        }
        nodes.push(Guide.button('close', await text('close')));
        this.say(`hint${slot}`, nodes);
    }

    /**
     * Shows what is open and flagged when the time for checking begins.
     */
    async showChecking() {
        const {parts, free} = this.config;
        const slots = Object.keys(parts).map(Number);
        const open = slots.filter(slot => parts[slot] > 0 && !Questions.isDone(slot));
        const flagged = free ? slots.filter(slot => Questions.isFlagged(slot) && !open.includes(slot)) : [];
        const key = `check:${open}:${flagged}`;
        if (key === this.message) {
            return;
        }
        // Said once. Later changes of the list are only seen, so nobody is interrupted by them.
        this.region('message').setAttribute('aria-live', this.message.startsWith('check') ? 'off' : 'polite');
        const title = document.createElement('strong');
        title.textContent = await text('checking');
        const nodes = [title];
        for (const [name, list] of [['checking_open', open], ['checking_flagged', flagged]]) {
            if (list.length) {
                const label = document.createElement('span');
                label.textContent = await text(name, free ? '' : list.map(Questions.getNumber).join(', '));
                nodes.push(label);
                if (free) {
                    nodes.push(...await Promise.all(list.map(async slot => {
                        const button = Guide.button('open', Questions.getNumber(slot), slot);
                        button.setAttribute('aria-label', await text('opennumber', Questions.getNumber(slot)));
                        return button;
                    })));
                }
            }
        }
        if (nodes.length === 1) {
            const label = document.createElement('span');
            label.textContent = await text(free ? 'checking_nothing' : 'checking_nothing_inorder');
            nodes.push(label);
        }
        this.say(key, nodes);
    }

    /**
     * The next question without an answer, first behind this one, then from the beginning.
     *
     * @param {Number} slot the question in use
     * @returns {Number|undefined}
     */
    findNext(slot) {
        const open = Object.keys(this.config.parts).map(Number)
            .filter(other => other !== slot && this.config.parts[other] > 0 && !Questions.isDone(other));
        return open.find(other => other > slot) || open[0];
    }

    /**
     * Goes on with the next open question.
     *
     * @param {Number} slot the question in use
     */
    goOn(slot) {
        const next = this.findNext(slot);
        this.say('', []);
        if (next) {
            Questions.open(next);
        }
    }

    /**
     * Flags a question and goes on.
     *
     * @param {Number} slot the question in use
     */
    comeBackLater(slot) {
        Questions.flag(slot);
        this.goOn(slot);
    }
}
