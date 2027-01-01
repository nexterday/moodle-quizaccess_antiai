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
 * Looks for signs of an answer extension. Used by the check and by pages with questions.
 *
 * @module    quizaccess_antiai/watch
 * @copyright 2027 Nexterday {@link https://github.com/Nexterday}
 * @author    Nexterday
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** Addresses that only extensions use. They work the same way in Chrome, Edge, Firefox and Safari. */
const FOREIGN = /^(chrome|moz|safari-web|ms-browser)-extension:/i;

/** How long after a key press or click in a question a changed answer counts as given by hand, in milliseconds. */
const HAND = 2000;

/** Fields that hold an answer. Hidden fields and those behind an editor are left out: Moodle fills them by script. */
const FIELDS = 'input[type="radio"], input[type="checkbox"], select, input[type="text"], input[type="number"], ' +
    'textarea.qtype_essay_response';

/** Words of buttons and panels that offer answers, whatever the element is called. */
const OFFER = /\bcrowdly|\b(solve|answer)\s+(this\s+)?(with|by|using)\s+(ai|gpt|chatgpt)\b|\bai\s+(answers?|solver?)\b/i;

/** Parts of the page in which Moodle itself adds elements while a question is open. */
const OWN = '#qac-note, .qac-gate, .modal, .toast-wrapper, .tox, .moodle-dialogue-base, .MathJax, mjx-container';

/**
 * Watches the page.
 *
 * @param {Object} config settings from the server
 * @param {Function} onFinding gets the kind and the detail, each combination only once
 */
export class Watch {
    /**
     * Starts watching.
     *
     * @param {Object} config settings from the server
     * @param {Function} onFinding called with kind and detail
     */
    constructor(config, onFinding) {
        this.config = config;
        this.onFinding = onFinding;
        this.known = new Set();
        this.hands = new WeakMap();
        this.answers = new Map();
        // One faulty selector must not switch off the others.
        this.selectors = config.elements.filter((selector) => {
            try {
                document.createDocumentFragment().querySelector(selector);
                return true;
            } catch (e) {
                return false;
            }
        });
        this.readAnswers(false);
        ['pointerdown', 'click', 'keydown', 'input', 'change'].forEach((type) => {
            document.addEventListener(type, (e) => this.noteHand(e), true);
        });
        // Timers sleep in a hidden tab. Without this look, a choice made just before would later seem to come from a script.
        document.addEventListener('visibilitychange', () => this.readAnswers(true));
        this.frame = null;
        this.observer = new MutationObserver((mutations) => {
            this.queueScan();
            mutations.forEach((mutation) => mutation.addedNodes.forEach((node) => this.inspect(node)));
        });
        this.observer.observe(document.documentElement, {
            childList: true,
            subtree: true,
            attributes: true,
            attributeFilter: ['id', 'class', 'src'],
        });
        this.scan();
        this.cleanStorage();
        this.probe();
        this.scanTimer = setInterval(() => {
            this.scan();
            this.readAnswers(true);
        }, 1000);
        this.cleanTimer = setInterval(() => this.cleanStorage(), 10000);
    }

    /**
     * Passes a finding on.
     *
     * @param {string} kind
     * @param {string} detail
     */
    found(kind, detail) {
        const key = kind + '|' + detail;
        if (!this.known.has(key)) {
            this.known.add(key);
            // When the caller says the finding is enough to block, stop watching. The server holds the
            // questions back from here on, so there is nothing to gain from fighting a re-injecting
            // extension over the same element, and that fight can otherwise peg a CPU core.
            if (this.onFinding(kind, detail) === true) {
                this.stop();
            }
        }
    }

    /**
     * Stops watching: no more element removal, scanning or storage cleaning. Used once a block is decided.
     */
    stop() {
        this.observer.disconnect();
        cancelAnimationFrame(this.frame);
        clearInterval(this.scanTimer);
        clearInterval(this.cleanTimer);
    }

    /**
     * Runs a scan at most once per frame. Removing an element that an extension keeps putting back would
     * otherwise loop tightly against it and freeze the tab; one scan per frame keeps the page responsive.
     */
    queueScan() {
        if (this.frame !== null) {
            return;
        }
        this.frame = requestAnimationFrame(() => {
            this.frame = null;
            this.scan();
        });
    }

    /**
     * Remembers when a person last touched a question.
     *
     * @param {Event} e
     */
    noteHand(e) {
        const question = e.isTrusted && e.target.closest ? e.target.closest('.que') : null;
        if (question) {
            this.hands.set(question, performance.now());
            if (e.type === 'input' || e.type === 'change') {
                this.answers.set(question, this.readQuestion(question));
            }
        }
    }

    /**
     * Looks at an element that was added after the page had loaded, for extensions whose names are not known.
     *
     * @param {Node} node
     */
    inspect(node) {
        if (node.nodeType !== Node.ELEMENT_NODE || node.closest(OWN)) {
            return;
        }
        const words = [node.id, node.getAttribute('class'), node.getAttribute('title'), node.getAttribute('aria-label'),
            (node.textContent || '').slice(0, 300), (node.shadowRoot?.textContent || '').slice(0, 300)].join(' ');
        if (OFFER.test(words)) {
            this.found('offer', node.tagName.toLowerCase());
        } else if (node.closest('.que') && node.shadowRoot) {
            this.found('injected', node.tagName.toLowerCase());
        }
    }

    /**
     * The answer that a question shows at the moment.
     *
     * @param {Element} question
     * @returns {string}
     */
    readQuestion(question) {
        return Array.from(question.querySelectorAll(FIELDS)).map((field) => {
            if (field.closest('.questionflag, .comment')) {
                return '';
            }
            if (field.type === 'radio' || field.type === 'checkbox') {
                return field.checked;
            }
            return field.value;
        }).join('\n');
    }

    /**
     * Removes the elements of the extension and looks for elements that load files of any extension.
     */
    scan() {
        this.selectors.forEach((selector) => {
            document.querySelectorAll(selector).forEach((element) => {
                // Never take the page itself away, should a selector match it.
                if (element !== document.documentElement && element !== document.body) {
                    element.remove();
                }
                this.found('element', selector);
            });
        });
        document.querySelectorAll('iframe[src], script[src], img[src]').forEach((element) => {
            const src = element.getAttribute('src');
            if (FOREIGN.test(src)) {
                // The host is the id of the extension; in Firefox and Safari it is random.
                const id = src.split('/')[2];
                this.found(this.config.extensions.includes(id) ? 'extension' : 'foreign', id);
            }
        });
    }

    /**
     * Compares the answers with the last look and reports those that changed without a hand on the question.
     *
     * @param {boolean} report false for the first look: the browser has just filled in the saved answers
     */
    readAnswers(report) {
        document.querySelectorAll('.que').forEach((question, index) => {
            const chosen = this.readQuestion(question);
            const before = this.answers.get(question);
            this.answers.set(question, chosen);
            if (!report || before === undefined || before === chosen) {
                return;
            }
            if (question.closest('.qac-bait')) {
                this.found('bait', 'answered');
            } else if (performance.now() - (this.hands.get(question) ?? -HAND) >= HAND) {
                this.found('scripted', question.id || String(index));
            }
        });
    }

    /**
     * Deletes what the extension has stored under the address of this site.
     *
     * @returns {Promise<void>}
     */
    async cleanStorage() {
        const matches = (name) => this.config.storage.some((start) => name.toLowerCase().startsWith(start.toLowerCase()));
        try {
            [window.localStorage, window.sessionStorage].forEach((storage) => {
                Object.keys(storage).filter(matches).forEach((name) => {
                    storage.removeItem(name);
                    this.found('storage', name);
                });
            });
            const databases = window.indexedDB?.databases ? await window.indexedDB.databases() : [];
            databases.map((database) => database.name ?? '').filter(matches).forEach((name) => {
                window.indexedDB.deleteDatabase(name);
                this.found('storage', name);
            });
        } catch (e) {
            // Storage can be switched off in the browser. Then there is nothing to clean.
        }
    }

    /**
     * Asks for public files of known extensions. Only browsers based on Chromium have fixed addresses.
     */
    probe() {
        if (!window.chrome) {
            return;
        }
        this.config.probes.forEach((file) => {
            fetch('chrome-extension://' + file)
                .then((response) => response.ok && this.found('probe', file))
                .catch(() => null);
        });
    }
}
