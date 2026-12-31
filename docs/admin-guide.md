# Guide for administrators

No technical knowledge is needed for the first two sections.

## Switch it on in a quiz

1. Open the quiz and choose **Settings**.
2. Open the section **Extra restrictions on attempts**.
3. Set **Crowdly and similar extensions** to **Block**, then save.

**Record only** writes findings to the log and never takes questions away. Use it for a week first if you want to know how often the signs
appear in your courses.

A preview by a teacher is never checked. To see what learners see, sign in as a test student.

## Add the ID of another extension

An ID is the name by which a browser knows an extension. Crowdly from the Chrome Web Store is in the list from the start. Add a line when
Crowdly appears under a new address in a store, or when you want to block a similar extension.

**Find the ID in the store.** You do not have to install anything.

1. Open the [Chrome Web Store](https://chromewebstore.google.com/) or the [Edge Add-ons](https://microsoftedge.microsoft.com/addons) page
   and search for the extension.
2. Open its page and look at the address at the top of the browser. The ID is the part with 32 letters at the end:

   `https://chromewebstore.google.com/detail/crowdly/`**`idipjdgkafkkbklacjonnhkammdpigol`**

3. Copy these 32 letters. If a question mark follows, leave it and everything after it out.

**Or find it on a computer that has the extension.**

1. Type `chrome://extensions` into the address bar of Chrome, or `edge://extensions` into that of Edge, and press Enter.
2. Switch on **Developer mode**. The switch is at the edge of the page.
3. Each extension now shows a line that begins with **ID**.

**Enter it in Moodle.**

1. Open *Site administration > Plugins > Activity modules > Quiz > Crowdly block*.
2. Go to **IDs of extensions**, click at the end of the last line, press Enter and paste the ID.
3. Save. It works from the next page of a quiz on.

| Question | Answer |
|:--|:--|
| Do IDs change? | Not with an update. A new ID appears only when the extension is published again as a new one. |
| What about Firefox and Safari? | Nothing to enter. They give every installation a random ID, so the plugin watches what an extension does. |
| Can I break something? | No. A line that is not an ID is ignored, and a wrong ID never matches. |
| How do I get the first list back? | The setting shows its default value below the field. Copy it in and save. |

## Other settings

| Setting | Meaning |
|:--|:--|
| Elements on the page | CSS selectors of what Crowdly adds to a page. A match blocks. For people who know CSS. |
| Data in the browser | Beginnings of names. Matching data under the address of your site is deleted from the browser. |
| Files of the extension | ID and path of a file that an extension makes public, for Chromium browsers. Starts with known AI writing and answer assistants (Monica, Sider, Merlin, QuillBot, Grammarly); remove a line to allow one. |
| Length of the check | Seconds before the first question appears, 3 at first. |
| Keep findings for | Findings are deleted after 180 days, or the time you set. |

## See what was found

Open the quiz, then **More > Logs** or *Reports > Logs* of the course, and look for **Sign of an answer extension found**. The entry names the
person, the attempt and the kind:

| Kind | Meaning | Blocks |
|:--|:--|:--|
| `extension`, `element`, `probe` | Something that belongs to a listed extension | yes |
| `bait` | A hidden question was answered that no person can reach | yes |
| `scripted` | An answer changed without a click or key press in its question | from the second question on |
| `fetched` | A script asked for a page of questions in the background | that request only |
| `offer`, `injected`, `foreign`, `storage` | An unknown button that offers answers, something else added to a question, a file of any extension, left-over data | no |

A finding is a hint, not proof of cheating. Many people have harmless extensions, and password managers and spelling tools add things to pages.

## Learners who need an extension

Assistive tools can fill in answers for a person. Give such learners a role with the capability *Take quizzes without the check for answer
extensions* (`quizaccess/antiai:exempt`) in the course or the quiz. No role has it at first.

## Block it on computers of your institution

On managed computers, IT staff can keep Crowdly from being installed at all. This is stronger than any web page. Chrome and Edge know the policy
`ExtensionInstallBlocklist`, which takes the ID from above. Firefox knows `ExtensionSettings`, which takes
`{71a7747e-7733-4548-8096-dc512a2337c7}` for Crowdly.
