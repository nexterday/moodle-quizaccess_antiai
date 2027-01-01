# Test plan

Tester: ______  Date: ______  Version: ______  Moodle: ______  Browser: ______

## Setup

- Moodle 4.5 to 5.3, one course with a teacher and a student.
- A quiz "Block test" with **Crowdly and similar extensions** set to **Block**, and a quiz "Record test" set to **Record only**, each with at least two questions on two pages.
- To act like an extension without installing one, the browser console is enough:
  - add an element: `document.body.append(Object.assign(document.createElement('div'), {id: 'crowdly-x'}))`
  - answer by script: `document.querySelector('.answer input').checked = true`
  - read a page in the background: `fetch(location.href).then(r => r.text()).then(t => console.log(t.length))`
  - leave data: `localStorage.setItem('crowdly-cache', '1')`

## Automatic tests

| What | Command from the Moodle root |
| --- | --- |
| Unit tests | `vendor/bin/phpunit --testsuite quizaccess_antiai_testsuite` |
| Browser tests | `vendor/bin/behat --config <behat.yml> --tags @quizaccess_antiai` |

## Short round

- [ ] TP-01 Student, "Block test": the start page announces the check; after a moment the first question appears.
- [ ] TP-02 With an element like Crowdly's added on a question page: the questions disappear, a notice shows, and after the reload the check is there again.
- [ ] TP-03 Answer every question by script: the page reports and returns to the check.
- [ ] TP-04 "Record test": the same actions never hide the questions; the data under the site's address is removed.
- [ ] TP-05 Teacher preview of "Block test": no check, questions at once.
- [ ] TP-06 The course log has **Sign of an answer extension found** with the student, the quiz and the kind.

## Details

- [ ] TP-10 Background fetch of a question page (`fetch(location.href)`): the answer is the check page, never the questions. Try on HTTP and HTTPS.
- [ ] TP-11 Review of a finished attempt with an element added: the review is held back until the browser is clean.
- [ ] TP-12 `reviewquestion.php` (a single question in a pop-up) with an element added: it leads back to the guarded review.
- [ ] TP-13 A learner with the capability *Take quizzes without the check for answer extensions*: never checked.
- [ ] TP-14 An ID added under *Site administration* is matched; a line that is not a valid ID is ignored.
- [ ] TP-15 Remove a probe line (for example Grammarly): that tool no longer blocks.
- [ ] TP-16 The network drops while a question page is open: the page keeps the answers and shows an offline notice, not a wrong block.
- [ ] TP-17 Backup and restore the course, or copy it: the setting and the mode are the same in the copy.
- [ ] TP-18 A quiz with a password: the password and the check are both required.
- [ ] TP-19 The Moodle App opens "Block test": the attempt is refused with a clear message.
- [ ] TP-20 Names with special characters ("A & B", `<b>x</b>`): the notices and the log show them correctly, never as raw HTML.

## Real test

On a running site with realistic data, before an exam:

1. 30 students in two groups, a quiz of 10 questions over 3 pages, on the browsers your students really use.
2. One student runs the real Crowdly extension (or a close stand-in). Confirm the questions never reach it and the attempt still works for the others.
3. One student has Grammarly: confirm the block, then remove the Grammarly line and confirm the quiz opens.
4. Watch the server log and the browser console for errors. Nobody loses more than a minute to a false block.
5. Driven in a real browser (0.1.0, headless Chromium, Moodle 5.3), all green:
   - a clean student opens the attempt and the question appears after the three-second check;
   - an extension that drops an element on the page is dismantled at once, the finding is logged, and in block mode the student is sent to the check and sees the "an extension was found, switch it off" screen with no question in the page;
   - an extension that injects itself on every page load keeps the student on that screen until it is switched off;
   - an extension that puts its element back the instant it is removed does not slow or freeze the page: the tab stays responsive and the student is still held at the check (the watcher removes at most once per frame and stops once the block is decided);
   - an extension that appears only after the questions have loaded is caught by the page watcher, which hides the questions and sends the student back to the check;
   - a background request for a quiz page is answered with the check page, not the questions.
6. No false blocks on ordinary questions (0.1.0, headless Chromium, Moodle 5.3, record mode so the watcher runs on the questions): a quiz of multiple choice, true/false, matching, short answer, numerical, essay and drag into text, answered the real way (clicks, typing, the rich text editor, a drag), produces no finding at all. A question that builds a shadow DOM inside itself (a drawing, drag and drop, LTI or H5P widget, here stood in for by injected web components that keep re-rendering) produces none either. The same attempt still logs a planted Crowdly element and an answer filled with no click or key press, so the checks that matter are untouched. Only the four certain signs (a known element, a known extension, the bait, a known file) ever hold a student back; everything else is written to the log for a person to read, never an automatic block.

## Figures

Version 0.1.0, Chromium, Moodle 5.3:

| Case | Block mode | Record mode |
| --- | --- | --- |
| No extension | questions after the check | questions at once |
| Crowdly element on the page | held back, logged | logged only |
| Answer by script | held back, logged | logged only |
| Background fetch | check page returned | questions returned |

## Tracing a problem

- A quiz will not open for anybody: is a probe line matching a resource of the theme or another plugin? Read the course log for the kind and detail.
- A real extension gets through on Firefox or Safari: those hide the ID, so only the behaviour checks apply; confirm an element or a scripted answer is actually produced.
- The check never ends: look at the browser console for a failed request to the plugin's web service.
