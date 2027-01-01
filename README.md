# Block Crowdly and other answer extensions in Moodle quizzes

> **What AI scrapers it blocks**
>
> - **Crowdly**, the question scraper it was built against: its page elements are removed and the questions are held back, so it has nothing to copy or auto-answer.
> - **Known AI answer and writing assistants, blocked by default:** Grammarly, QuillBot, Monica, Sider, Merlin, Perplexity, MaxAI, HARPA and Compose AI. Each is a single line an administrator can remove if a course allows it.
> - **Any extension caught in the act:** a panel offering to answer, an answer filled in without a click, a hidden decoy question a script touches, a page fetched in the background, or data an extension leaves under your site's address (which is deleted).
>
> It works in Chrome, Edge, Brave, Opera, Vivaldi, Firefox and Safari. It cannot reach an extension's own files or storage, only what it places on the quiz page and under your site's address.


A Moodle quiz access rule that keeps browser extensions like Crowdly, Grammarly, QuillBot, Monica, Sider, Merlin, Perplexity, MaxAI, HARPA and Compose AI from reading your quiz questions and filling in the answers.

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/overview-dark.svg"><img src="docs/images/overview-light.svg" width="100%" alt="Without the plugin, answer extensions such as Crowdly, Grammarly and an AI solver read the question on the quiz page and fill in an answer. With the plugin, Moodle sends no questions to a browser where any of them is found, so there is nothing to read or answer."></picture>

Crowdly and similar extensions (sometimes called a Moodle quiz solver, an AI answer bot, or a question scraper) run inside a student's
browser. They copy the questions of a quiz to a shared database and fill in answers on the student's behalf. This plugin is for teachers
and administrators who want those extensions to stop working during a quiz. You turn it on per quiz, under the quiz's attempt settings. The component name is `quizaccess_antiai`.

> **It cannot guarantee a clean browser, and it is not a lockdown browser.** It runs inside a normal web page, so it can raise the cost and
> report, but a determined student can get around it. For exams that really count, use it together with Safe Exam Browser. Experimental.
> Use at your own risk.

## What happens when ...

Four cases from a real attempt. A box with lines is a question on the student's screen; the small box beside it is the extension. The numbers
and names are examples.

### ... a student opens the quiz with the extension on?

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-start-dark.svg"><img src="docs/images/scene-start-light.svg" width="100%" alt="Three steps. A student opens the quiz with Crowdly switched on, and the page shows a short check instead of the questions. The extension is found, so Moodle keeps the questions back. The student switches the extension off, checks again, and the first question appears."></picture>

**Student:** switches the extension off and checks again. **Teacher:** nothing to do. The questions were never sent to that browser.

### ... a script asks for the other pages in the background?

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-fetch-dark.svg"><img src="docs/images/scene-fetch-light.svg" width="100%" alt="Three steps. The student is on page one, and a script quietly asks Moodle for pages two, three and four. Moodle sees from the request that a script is asking, not a person. It answers with the check page, which holds no question."></picture>

**Student:** sees nothing; their own page works. **The scraper:** gets a page without questions, so it cannot read the whole quiz at once.

### ... the extension is switched on in the middle?

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-during-dark.svg"><img src="docs/images/scene-during-light.svg" width="100%" alt="Three steps. A student answers two questions by hand, each with a click. Then an extension is switched on and answers appear without a click, so the questions disappear. The two answers given by hand are saved, and the quiz goes on once the extension is off."></picture>

**Student:** the answers given so far are kept. **Teacher:** finds the moment in the log, as a hint, never as proof.

### ... the student reaches the review afterwards?

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-review-dark.svg"><img src="docs/images/scene-review-light.svg" width="100%" alt="Three steps. The finished attempt shows a review with the right answers, which are the most valuable to a question collection. The same check runs before the review. Without the extension, the student reads the review as usual."></picture>

**Student:** reads the review once the extension is off. The right answers are worth the most to a collection, so the review is guarded too.

## What it cannot do

- It cannot reach the extension itself. An extension keeps its own data and code in a place the browser hides from every web page, so the
  plugin can neither read nor delete it. It only removes what the extension leaves on the quiz page and under your site's address.
- An extension that reads the page in the very first instant, before the check runs, can still see that one page.
- It cannot see a second computer, a phone beside the screen, or a person in the room.
- The quiz cannot be taken in the Moodle App while blocking is on, because the app loads questions in a way no page check can guard.
- The review of a finished attempt can still be opened in the Moodle App, where no check runs.
- For strict isolation of the whole computer, use Safe Exam Browser.

## How it recognises an extension

It does not rely on one trick, because an extension can be renamed or updated. It watches for several things at once, all editable by an
administrator:

- the IDs of known extensions (Crowdly's is set from the start), and anything on the page loaded from one of them;
- well-known AI writing and answer assistants, blocked by default and removable by an administrator if a course allows them: Grammarly, QuillBot, Monica, Sider, Merlin, Perplexity, MaxAI, HARPA and Compose AI;
- elements that Crowdly adds to the page;
- a button or panel that offers to answer questions;
- an answer that appears without a click or key press in its question;
- a hidden decoy question that no person can see or reach, but a script answers;
- a request for a quiz page made by a script in the background instead of by a person.

In Chrome, Edge, Brave, Opera and Vivaldi an extension can be matched by its ID. Firefox and Safari give each installation a random ID, so
there the plugin relies on what the extension does to the page. A silent extension that only reads and never writes leaves no trace for any
web page to find; that is a limit of the browser, not of the plugin.

![The plugin settings in Moodle, under Site administration, Plugins, Activity modules, Quiz, Crowdly block. The "IDs of extensions" box lists Crowdly and the AI assistants Perplexity, MaxAI, HARPA and Compose AI, each on its own line and removable, with a plain-English explanation and the default values below it.](docs/images/settings.png)

Everything on this page is editable, and nothing here is required reading: the defaults block Crowdly and the listed assistants out of the box.

## Set it up

1. Copy a [release](https://github.com/nexterday/moodle-quizaccess_antiai/releases) into `mod/quiz/accessrule/antiai`
   (from Moodle 5.1: `public/mod/quiz/accessrule/antiai`).
2. Open *Site administration > Notifications* and finish the upgrade.
3. In a quiz, open *Settings > Extra restrictions on attempts* and set **Crowdly and similar extensions** to **Block**.
4. Sign in as a test student and open the quiz to see what a learner sees. A teacher's preview is never checked.

The [guide for administrators](docs/admin-guide.md) shows, step by step and without jargon, where the setting is and how to add the ID of
another extension. A [script version](docs/standalone.md) is available for sites that cannot install a plugin.

| You want to | Page |
|:--|:--|
| Turn it on and add extension IDs | [Guide for administrators](docs/admin-guide.md) |
| Use it without installing a plugin | [Script for Additional HTML](docs/standalone.md) |
| Try it before an exam | [Test plan](docs/TEST_PLAN.md) |
| Get help, or report a problem | [Support](SUPPORT.md), [security policy](SECURITY.md) |
| Follow or join the work | [Changes](CHANGELOG.md), [contributing](CONTRIBUTING.md) |

## Quality

Version 0.1.0 was tested on Moodle 4.5 to 5.3. The numbers are from a real, green run of that version.

| What | How much |
|:--|:--|
| Unit tests | 21 tests, 85 checks, on Moodle 4.5, 5.0, 5.1, 5.2 and 5.3, with PostgreSQL or MariaDB |
| Browser tests | 4 scenarios in Chrome on the same versions, with an imitation extension |

Not yet tested: the real Crowdly extension, Firefox and Safari with real extensions, phones, tablets and screen readers. The numbers do not
replace a trial on your own site. The [test plan](docs/TEST_PLAN.md) describes how to repeat these tests and how to run a real exam trial.

## Privacy

The plugin stores one setting per quiz, and per attempt which signs were found, with the person, the quiz and times. It stores no keystrokes
and no answer texts. Findings are deleted after 180 days. No other server receives anything. See the [privacy details](docs/admin-guide.md#see-what-was-found).

## Colophon

| Checks on `main` | Current release | Moodle | Licence |
|:--|:--|:--|:--|
| [![Result of the latest checks](https://img.shields.io/github/actions/workflow/status/nexterday/moodle-quizaccess_antiai/ci.yml?branch=main&style=flat-square&label=&color=57534c)](https://github.com/nexterday/moodle-quizaccess_antiai/actions/workflows/ci.yml) | [![Latest release](https://img.shields.io/github/v/release/nexterday/moodle-quizaccess_antiai?include_prereleases&style=flat-square&label=&color=57534c)](https://github.com/nexterday/moodle-quizaccess_antiai/releases) | 4.5 to 5.3 | [GNU GPL v3 or later](LICENSE) |

Copyright 2027 [Nexterday](https://github.com/nexterday). Provided without warranty. Use at your own risk.
