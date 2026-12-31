# Changelog

## 0.1.0
2027-01-01

First version.

- A setting for each quiz: not checked, record only, or block.
- Block: questions of the attempt and of the review are sent only after the browser has been checked, and not to scripts that ask for
  a page in the background. They disappear when an extension is found, and the answers given so far are saved.
- Signs: IDs of extensions, elements of Crowdly, buttons that offer answers, answers without a click or key press, and an answer in
  a hidden question that no person can reach.
- Data that Crowdly leaves under the address of the site is deleted from the browser.
- A script for "Additional HTML" for sites that cannot install plugins.
