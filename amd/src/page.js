// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Watches a page with questions and takes them away when an answer extension is found.
 *
 * @module    quizaccess_antiai/page
 * @copyright 2027 Nexterday {@link https://github.com/Nexterday}
 * @author    Nexterday
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {disableAllChecks} from 'core_form/changechecker';
import {send} from 'quizaccess_antiai/report';
import {Watch} from 'quizaccess_antiai/watch';

/** Signs that are certain enough to hide the questions before the server has answered. */
const CERTAIN = ['element', 'extension', 'probe'];

/** Time until a report is sent again after a failed one, in milliseconds. */
const RETRY = 5000;

let config = null;
let waiting = [];
let sending = false;
let hidden = false;
let timer = null;

/**
 * Takes the questions out of sight and says why. The form stays in the page, because it holds the answers.
 *
 * @param {string} text
 */
const hide = (text) => {
    let note = document.getElementById('qac-note');
    if (!note) {
        note = document.createElement('div');
        note.id = 'qac-note';
        note.className = 'alert alert-danger';
        note.setAttribute('role', 'alert');
        const main = document.querySelector('[role="main"]') || document.body;
        main.prepend(note);
    }
    note.textContent = text;
    document.querySelectorAll('.que').forEach((question) => {
        question.hidden = true;
        question.style.display = 'none';
    });
    hidden = true;
};

/**
 * Saves the answers and leads to the check. The server sends no question any more.
 */
const leave = () => {
    disableAllChecks();
    const form = document.getElementById('responseform');
    if (!form) {
        window.location.reload();
        return;
    }
    // Submitting by script skips the event on which the editor writes its text into the form.
    window.tinyMCE?.triggerSave();
    // Without a pressed button Moodle saves this page and opens it again.
    HTMLFormElement.prototype.submit.call(form);
};

/**
 * Sends what is waiting, or a sign of life.
 */
const report = async() => {
    clearTimeout(timer);
    if (sending) {
        return;
    }
    sending = true;
    const now = waiting;
    waiting = [];
    let next = config.interval;
    try {
        if (!await send(config, now)) {
            hide(config.strings.pageblocked);
            leave();
            return;
        }
    } catch (e) {
        waiting = now.concat(waiting);
        if (hidden) {
            hide(config.strings.pageoffline);
        }
        if (waiting.length) {
            next = RETRY;
        }
    }
    sending = false;
    timer = setTimeout(report, waiting.length ? Math.min(next, RETRY) : next);
};

/**
 * Starts the watch.
 */
export const init = () => {
    config = window.quizaccessAntiai;
    new Watch(config, (kind, detail) => {
        waiting.push({kind, detail});
        const block = config.block && CERTAIN.includes(kind);
        if (block) {
            hide(config.strings.pageblocked);
        }
        report();
        // Returning true stops the watch: the questions are already hidden and the server will withhold
        // them, so there is no reason to keep removing an element the extension keeps putting back.
        return block;
    });
    timer = setTimeout(report, config.interval);
};
