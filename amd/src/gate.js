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
 * The check in front of a page with questions.
 *
 * @module    quizaccess_antiai/gate
 * @copyright 2027 Nexterday {@link https://github.com/Nexterday}
 * @author    Nexterday
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {send} from 'quizaccess_antiai/report';
import {Watch} from 'quizaccess_antiai/watch';

/**
 * Shows one of the outcomes with the buttons below it.
 *
 * @param {string} name blocked or failed
 */
const show = (name) => {
    document.querySelector('[data-region="qac-running"]').hidden = true;
    document.querySelector('[data-region="qac-actions"]').hidden = false;
    const region = document.querySelector(`[data-region="qac-${name}"]`);
    region.hidden = false;
    region.focus();
};

/**
 * Watches the browser for some seconds, reports, and loads the page again when the server has given its pass.
 */
export const init = () => {
    const config = window.quizaccessAntiai;
    const findings = [];
    const watch = new Watch(config, (kind, detail) => findings.push({kind, detail}));
    document.querySelector('[data-action="qac-again"]').addEventListener('click', () => window.location.reload());
    setTimeout(async() => {
        try {
            if (await send(config, findings)) {
                window.location.reload();
                return;
            }
            // The outcome is settled and the page is not reloading, so stop watching: no need to keep
            // fighting a re-injecting extension behind the message.
            watch.stop();
            show('blocked');
        } catch (e) {
            watch.stop();
            show('failed');
        }
    }, config.checktime);
};
