# Changes

## 1.7.1 (2026-12-30)

Changes from the Moodle Marketplace review.

* Security: programme forms can only be read by people with a plugin role; teachers see approved
  versions only.
* Security: the document a new version starts from is decided on the server and checked for access.
* Security: the academic year on the KPI tracker, PLO dashboard and evidence pack is validated and escaped.
* The form editor only lists courses the user can see, and only uses approved Course Specifications.
* Privacy API: task assignments and KPI values are now covered by export and deletion requests.
* Course backup, restore and duplication now include the course's forms (and, with user data, their
  history and tasks).
* All interface text is in the language file, including the form definitions (now in `forms/*.json`),
  default list values, PDF and Word exports, and the JavaScript form engine (loaded through `core/str`).
* Inline JavaScript moved to AMD modules; the document header, review panel, figures and evidence
  pack index use Mustache templates.

## 1.7.0 (2026-12-13)

* Ready for Moodle Marketplace: full GPL licence headers and COPYING.txt, Moodle coding standard,
  PHPDoc, JavaScript built with Moodle's build tools, CSS lint, unit tests.
* Tested on Moodle 4.2, 4.5 and 5.3, on PostgreSQL and MariaDB.
* The workflow history column `comment` is renamed to `logcomment` (a reserved word in some databases);
  existing history is kept by the upgrade.
* Confirmations use Moodle's own dialogs instead of browser pop-ups.
* Fix: automatic reminders record the run's date as the last reminder date.

## 1.6.0

* One-page NCAAA Hub set-up with ready-made roles and a readiness checklist.
* Program coordinators added in the hub can write the program forms and KPI values.

## 1.5.0

* CLO attainment from CLO-tagged quiz questions.
* Annual Program Report, KPI tracker, accreditation evidence pack, automatic reminders and escalation.

## 1.4.0

* Start from last year, Prepare course wizard, closing-the-loop checks, PLO attainment dashboard.
