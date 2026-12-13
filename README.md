# NCAAA Forms (local_ncaaaforms)

NCAAA Forms brings the NCAAA quality documents into Moodle. Faculty fill in the **Program Specification**, **Course
Specification (TP-153)**, **Course Report (TP-154)** and **Annual Program Report** on screen, mostly pre-filled from
Moodle, and submit them for review and approval in one NCAAA Hub course. Each form exports to PDF or Word in the
NCAAA layout.

Developed by Anthony Josh B. Martinez.

## Main features

* Forms filled from Moodle: course details, topics, assessments, gradebook results and Moodle Outcomes.
* CLO attainment calculated from Outcome ratings and from CLO-tagged quiz questions.
* Closing the loop: every CLO or PLO below target needs an action; next year's report follows it up.
* Prepare course wizard: CLOs become Moodle Outcomes, linked to the activities that assess them.
* PLO attainment dashboard, KPI tracker and an Annual Program Report that assembles itself.
* Review and approval workflow with notes per section and a full history.
* NCAAA Hub: My tasks, Submissions, Tracking board, task assignment, automatic reminders and escalation.
* One-click accreditation evidence pack (ZIP of all PDFs, data and approval history).
* One-page hub set-up with ready-made roles and a readiness checklist.

## Video tutorials

All videos are in the [NCAAA Forms for Moodle playlist](https://www.youtube.com/playlist?list=PLZzVXHxYRdLk).

* [Feature tour](https://youtu.be/3-jLvVkpa8w) (3 min)
* [Tutorial 1: Program Specification](https://youtu.be/EvdSUetOa3Y)
* [Tutorial 2: Course Specification (TP-153)](https://youtu.be/2PhO-yqCl_s)
* [Tutorial 3: Course Report (TP-154)](https://youtu.be/oeIfpTf6yzM)
* [Tutorial 4: Review and approval](https://youtu.be/TxwdYVPl7pM)
* [Tutorial 5: Install and set up the plugin](https://youtu.be/q21LjaSkkHQ)

## Requirements

* Moodle 4.2 or later. Tested automatically on every version from 4.2 to 5.3 (4.2, 4.3, 4.4, 4.5, 5.0, 5.1, 5.2 and 5.3).
* PostgreSQL or MySQL / MariaDB. Tested on PostgreSQL 16 and MariaDB 10.11.
* Moodle cron, for the automatic reminders.
* Optional: Moodle Outcomes enabled, for CLO ratings on activities (quiz evidence works without it).

## Installation

1. Site administration > Plugins > Install plugins > upload the ZIP file (or unzip it into `local/ncaaaforms`).
2. Complete the upgrade on the Notifications page. Keep the defaults on the New settings page.
3. Site administration > Plugins > Local plugins > NCAAA Forms > **Set up the NCAAA Hub**: create the hub course,
   add the Approvers, Reviewers and Program Coordinators, and save. The page's checklist shows what is left.
4. **Manage drop-down lists**: enter your programs, departments, colleges and academic years.
5. **Settings**: check the institution and college names, the default CLO target and the review stages.

## Privacy

The plugin stores the forms people write, the workflow history, KPI values and task assignments. It implements the
Moodle privacy API for export and deletion. It sends no data outside Moodle.

## Support and bug reports

Report issues at: https://github.com/ajdrummer071925-hub/moodle-local_ncaaaforms/issues

## License

GNU GPL v3 or later. See COPYING.txt.

## Who does what

| Capability | Default | Typical role | Where to assign |
|---|---|---|---|
| `local/ncaaaforms:view` | Teacher, Editing teacher, Manager | Course team | Course |
| `local/ncaaaforms:edit` | Editing teacher, Manager | Course coordinator | Course |
| `local/ncaaaforms:review` | Manager | Head of Department | Course category |
| `local/ncaaaforms:approve` | Manager | Quality Unit / Vice Dean | Category or system |
| `local/ncaaaforms:editprogram` | Manager | Program Director | System |
| `local/ncaaaforms:managelists` | Manager | E-Learning Unit | System |

Create a "Head of Department" role with `review` + `view`, and assign it on the department's course category: that
person can then review every course in the category without being enrolled.

## Workflow

Draft → Submitted → (Endorsed by reviewer, when two-stage review is on) → Approved.
A reviewer or approver can **Return for revision** with an overall comment and per-section notes; the author sees
each note on the relevant section. An approved form is locked; **Start a new version** copies it into a new draft.
Notifications go to reviewers/approvers on submission and to the author on return/approval.

## What is filled in automatically

* Course code and title, course description (course summary), institution, college, dates.
* Teachers (drop-down), number of students (student role), number who completed (course total in gradebook).
* Course content topics from course section names; assessment activities and weights from the gradebook.
* Grade distribution (A+ … F, Pass/Fail, In progress) from the course total using the configured boundaries.
* CLO text from Moodle Outcomes; PLO codes from the approved Program Specification of the selected program.
* Course Report CLOs from the approved Course Specification, with the **actual level** calculated from
  Moodle Outcome grades when a CLO is linked to an outcome.
* Program Specification courses (code, title, credit hours, level, prerequisites) from approved Course
  Specifications; PLO mapping matrix built from the PLOs × courses; links to approved Course Specifications.

Totals, percentages, T = M + F, and "Achieved / Not achieved" are calculated live. Assessment percentages must
total 100% before submission.

## Output

Each form can be downloaded as a **PDF** laid out like the NCAAA template (cover page, contents, automatic
page-break handling) or as a Word document, or printed from the
browser.

## NCAAA hub course (one place for all NCAAA work)

**Easiest: Site administration > Plugins > Local plugins > NCAAA Forms > Set up the NCAAA Hub.** On one page, create
the hub course (or pick an existing one), add the Approvers, Reviewers and Program Coordinators by name, and save. The
plugin creates the NCAAA Approver / NCAAA Reviewer / NCAAA Program Coordinator roles and enrols the people for you. A
checklist on the same page shows what is still missing (lists, an approved Program Specification, tasks, cron).

(Manual alternative: set **Settings > NCAAA hub course** to the short name of your NCAAA course.) In that course,
"NCAAA Forms" opens:

* **My tasks** (faculty): forms assigned to them, plus the courses they teach as editing teacher (automatic).
  Assigned faculty do not need to be enrolled in the course: the task lets them open that course's form, and the form
  is still filled from that course's Moodle data.
* **Tracking board** (Dean / Vice Dean / Quality): every task with status, due date and overdue flag; review,
  PDF, reminders (single or bulk) and CSV download.
* **Assign tasks**: upload a CSV (`user,course,form,cycle,duedate`), create tasks for all editing teachers of a
  category, or add one task.

If you set the hub up manually, allow in the hub course only (Participants > Permissions), for the reviewing roles:
`local/ncaaaforms:review` (e.g. Vice Dean), `local/ncaaaforms:approve` and `local/ncaaaforms:managetasks` (e.g. Dean).
Capabilities held in the hub course apply to every course form.

## New in 1.5

- **CLO evidence from quizzes.** Tag quiz questions "CLO 1.1", "CLO 2.3"... (in *Prepare course for NCAAA*, section 3, or in the question bank). In the Course Report a student achieves a CLO when they score at least the pass mark (Settings: *Quiz evidence: pass mark*, default 60%) on its questions, best finished attempt. Quiz evidence and CLO ratings are averaged per student; hover over an actual level to see what it is based on.
- **Annual Program Report.** A new program-level form (*New Annual Program Report* on the NCAAA Forms page, for users with `editprogram`). Choosing the program and year loads: course counts, last year's development plan to follow up, PLO results, a summary of the Course Reports, and the KPIs. Submit checks that every PLO below target has an action and every action of last year has a status. Same review and approval workflow and PDF export as the other forms.
- **KPI tracker** (Hub tab *KPI tracker*, or `/local/ncaaaforms/kpi.php`). The KPIs and targets come from the approved Program Specification. Enter each year's actual values; Moodle suggests the completion rate and class size from the Course Reports. Shows the previous year, met / not met, and feeds section C.3 of the Annual Program Report.
- **Evidence pack.** *Evidence pack (ZIP)* on the PLO attainment and KPI tabs: Program Specification, Annual Program Report, Course Specifications and Course Reports as PDF, PLO and KPI CSVs, the approval history and an index page listing anything still missing.
- **Automatic reminders** (scheduled task *Send NCAAA reminders...*, daily 07:00). Faculty with an unsubmitted task are reminded 7 days before the due date, on the due date and weekly while overdue; approvers get one escalation after 7 days overdue; reviewers and approvers get a weekly summary on Sunday. All configurable under *Automatic reminders* in the plugin settings; users can turn the messages off in their notification preferences.

## New in 1.6

- **Set up the NCAAA Hub** (one page, site administrators): create or choose the hub course, add the people by name
  into ready-made roles (no permission overrides), set the options, and follow a readiness checklist. Admins are sent
  there from the NCAAA Forms page and the hub link until the hub exists, and the hub has a *Hub set-up* button.
- **Program coordinators** added in the hub can write the Program Specification, the Annual Program Report and the KPI
  values; their *My tasks* tab has a *Program documents* panel with the buttons and their latest documents.
