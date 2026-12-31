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

/**
 * Texts of the rule.
 *
 * @package   quizaccess_antiai
 * @copyright 2027 Nexterday {@link https://github.com/Nexterday}
 * @author    Nexterday
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['antiai:exempt'] = 'Take quizzes without the check for answer extensions';
$string['browseronly'] = 'This quiz can only be taken in a web browser, not in the Moodle App.';
$string['checkagain'] = 'Check again';
$string['checkbait'] = 'This line belongs to the check. It is not a question.';
$string['checkbaitno'] = 'No';
$string['checkbaityes'] = 'Yes';
$string['checkblocked'] = 'An extension that answers quiz questions was found';
$string['checkblockedhelp'] = 'Your answers up to now are saved. The time of the quiz goes on. To see the questions again:';
$string['checkfailed'] = 'The check could not be finished. Look at your internet connection and try again. If you have been signed out, sign in again.';
$string['checknojs'] = 'This quiz needs JavaScript. Switch it on in your browser and load the page again.';
$string['checkrunning'] = 'Your browser is being checked. The questions will appear in a few seconds.';
$string['checkstep1'] = 'Open the list of extensions in your browser.';
$string['checkstep2'] = 'Switch off Crowdly and every other extension that answers questions.';
$string['checkstep3'] = 'Come back to this page and check again.';
$string['checksummary'] = 'Go to the summary of the attempt';
$string['checktime'] = 'Length of the check';
$string['checktime_desc'] = 'How long the browser is watched before questions are shown, between 1 and 15 seconds.';
$string['checktitle'] = 'Checking your browser';
$string['descriptionblock'] = 'Your browser is checked before questions are shown. Switch off Crowdly and other extensions that answer questions.';
$string['descriptionrecord'] = 'Signs of Crowdly and other extensions that answer questions are recorded during this quiz.';
$string['elements'] = 'Elements on the page';
$string['elements_desc'] = 'For people who know CSS: selectors of elements that Crowdly adds to a page, one per line. An element that matches is removed and blocks the quiz. Leave this as it is if you are not sure.';
$string['eventextensiondetected'] = 'Sign of an answer extension found';
$string['extensions'] = 'IDs of extensions';
$string['extensions_desc'] = 'The quiz is blocked when a page loads something from one of these extensions. The list starts with Crowdly, the question scraper, and well-known AI assistants (Perplexity, MaxAI, HARPA, Compose AI). Remove a line if one of them is allowed in your quizzes.

How to add another one:

1. Search for the extension in the Chrome Web Store or on the Edge Add-ons page and open its page. You do not have to install it.
2. Look at the address of that page. The ID is the part with 32 letters at the end, for example **idipjdgkafkkbklacjonnhkammdpigol**.
3. Copy it into a line of its own here and save.

This works in Chrome, Edge, Brave, Opera and Vivaldi. For Firefox and Safari there is nothing to enter: they give each installation a random ID, so the plugin watches what the extension does instead. A wrong ID does no harm.';
$string['invalidtoken'] = 'The check of this page has expired. Load the page again.';
$string['mode'] = 'Crowdly and similar extensions';
$string['mode_help'] = 'Crowdly is a browser extension that collects quiz questions and fills in answers.

* Record only: signs of such an extension are written to the log. Learners can go on.
* Block: questions are sent only after the browser has been checked, and they disappear when the extension is found. Answers given so far are saved. Learners can go on after they have switched the extension off. The quiz cannot be taken in the Moodle App.

No web page can recognise every extension. For exams that count, also use Safe Exam Browser.';
$string['modeblock'] = 'Block';
$string['modeoff'] = 'Not checked';
$string['moderecord'] = 'Record only';
$string['pageblocked'] = 'An extension that answers quiz questions was found. Your answers are being saved.';
$string['pageoffline'] = 'An extension that answers quiz questions was found. There is no connection at the moment, so your answers cannot be saved yet. Keep this page open; it tries again by itself.';
$string['pluginname'] = 'Crowdly block';
$string['privacy:metadata:attemptid'] = 'The attempt.';
$string['privacy:metadata:blocked'] = 'Whether questions are held back.';
$string['privacy:metadata:detail'] = 'The name of the element, the extension, the page or the question.';
$string['privacy:metadata:hits'] = 'How often it was reported.';
$string['privacy:metadata:kind'] = 'What kind of sign was found.';
$string['privacy:metadata:log'] = 'Signs of answer extensions that were found during an attempt.';
$string['privacy:metadata:passuntil'] = 'Until when questions are sent without a new check.';
$string['privacy:metadata:quizid'] = 'The quiz.';
$string['privacy:metadata:state'] = 'Whether an attempt may see questions at the moment.';
$string['privacy:metadata:timechecked'] = 'When the last clean check took place.';
$string['privacy:metadata:timecreated'] = 'When it was found first.';
$string['privacy:metadata:timelast'] = 'When it was found last.';
$string['privacy:metadata:userid'] = 'The person who made the attempt.';
$string['probes'] = 'Files of the extension';
$string['probes_desc'] = 'Files that an extension makes public, for Chrome, Edge and other browsers based on Chromium. The quiz is blocked when a file on this list can be loaded, which shows that the extension is installed. One per line, as the ID of the extension, a slash, and the path of the file. The list starts with known writing and answer assistants (Monica, Sider, Merlin, QuillBot and Grammarly). Remove a line if that tool is allowed in your quizzes. Firefox and Safari give each installation a random address, so this does not work there.';
$string['retention'] = 'Keep findings for';
$string['retention_desc'] = 'Findings are deleted after this time. 0 keeps them as long as the attempt exists.';
$string['storage'] = 'Data in the browser';
$string['storage_desc'] = 'Beginnings of names, at least four characters, one per line. Data that an extension has left under the address of this site and whose name begins like this is deleted from the browser. Storage that belongs to the extension itself cannot be reached by a website.';
$string['taskcleanup'] = 'Delete old findings of the Crowdly block';
