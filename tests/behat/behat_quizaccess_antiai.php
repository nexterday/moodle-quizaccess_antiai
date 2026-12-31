<?php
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

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../../../lib/behat/behat_base.php');

/**
 * Steps that act like an answer extension.
 *
 * @package   quizaccess_antiai
 * @copyright 2027 Nexterday {@link https://github.com/Nexterday}
 * @author    Nexterday
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_quizaccess_antiai extends behat_base {
    /**
     * Adds an element like the one of Crowdly.
     *
     * @When /^an answer extension adds its element to the page$/
     */
    public function an_answer_extension_adds_its_element(): void {
        $this->execute_script("const e = document.createElement('div'); e.id = 'crowdly-test'; document.body.append(e);");
    }

    /**
     * Chooses the first answer of every question on the page without a click.
     *
     * @When /^a script answers every question on the page$/
     */
    public function a_script_answers_every_question(): void {
        $this->execute_script(
            "document.querySelectorAll('.que').forEach((q) => { q.querySelector('.answer input[type=radio]').checked = true; });"
        );
    }

    /**
     * Reads the page again in the background, as an extension can do with the login of the learner.
     *
     * @Then /^a script should not be able to fetch "(?P<text>[^"]*)" in the background$/
     * @param string $text
     */
    public function a_script_should_not_fetch(string $text): void {
        $this->execute_script(
            "window.qacFetched = null; fetch(location.href).then((r) => r.text()).then((t) => { window.qacFetched = t; });"
        );
        $page = $this->spin(fn() => $this->evaluate_script('return window.qacFetched;'), [], 20);
        if (str_contains($page, $text) || !str_contains($page, 'qac-gate')) {
            throw new \Behat\Mink\Exception\ExpectationException('The questions were sent', $this->getSession());
        }
    }

    /**
     * Leaves data under the address of the site, as an extension may do.
     *
     * @When /^an answer extension stores data in the browser$/
     */
    public function an_answer_extension_stores_data(): void {
        $this->execute_script("localStorage.setItem('crowdly-cache', 'x'); localStorage.setItem('notes', 'x');");
    }

    /**
     * Checks that only the data of the extension has gone.
     *
     * @Then /^only the data of the answer extension should be deleted$/
     */
    public function only_the_data_should_be_deleted(): void {
        $this->spin(function () {
            $left = $this->evaluate_script(
                "return [localStorage.getItem('crowdly-cache'), localStorage.getItem('notes')].join('|');"
            );
            return $left === '|x';
        }, [], 20, new \Behat\Mink\Exception\ExpectationException('Wrong data in the browser', $this->getSession()));
    }
}
