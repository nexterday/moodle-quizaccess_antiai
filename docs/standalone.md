# Script for Additional HTML

For sites where no plugin can be installed. If you can install the plugin, use the plugin: it is the stronger one. Never use both.

| | Plugin | Script |
|:--|:--|:--|
| Questions stay on the server until the check has passed | yes | no, they are in the page and only out of sight |
| Requests of scripts in the background are refused | yes | no |
| Crowdly's elements are found and removed, the questions hidden | yes | yes |
| Answers by a script are noticed | yes | yes |
| Setting for each quiz | yes | no, it works in all quizzes |
| Teachers are left out | yes | no |
| Log | yes | no |

An extension that reads the page at once still sees the questions with the script version.

## Install

1. Open [`standalone/antiai.html`](../standalone/antiai.html), and copy everything in it.
2. In Moodle, open *Site administration > Appearance > Additional HTML*.
3. Paste it into **Within HEAD**. This is the best place, because the check then starts before the questions appear.
   **Before BODY is closed** works too, but the questions are visible for a moment.
4. Save, then open a quiz as a test student. A blue note appears for three seconds, then the questions.

The script does nothing outside of the pages of a quiz attempt and its review.

## Change it

The settings are at the top of the script: `EXTENSIONS`, `ELEMENTS`, `STORAGE`, the length of the check, and the three texts, which you can translate.
To add an ID, put it in quotation marks and separate it with a comma:

```js
var EXTENSIONS = ['idipjdgkafkkbklacjonnhkammdpigol', 'put-the-next-id-here'];
```

How to find an ID is in the [guide for administrators](admin-guide.md#add-the-id-of-another-extension).

## Update or remove

To update, replace the whole block with the new version. To remove it, delete the block from *Additional HTML* and save. Nothing else
stays behind.

If a quiz does not work any more, delete the block first, then look for the reason. Copy the script again without changes, because a missing
quotation mark stops it.
