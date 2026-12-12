<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * English strings.
 *
 * @package    local_ncaaaforms
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'NCAAA Forms';
$string['allcycles'] = 'All cycles';
$string['allforms'] = 'All forms of this course';
$string['assign_course'] = 'Course (short name or ID number)';
$string['assign_generate'] = '2. Create tasks for the teachers of a category';
$string['assign_generate_help'] = 'Creates one task for every editing teacher of every course in the chosen category (for faculty who are teachers in their courses). Existing identical tasks are skipped.';
$string['assign_one'] = '3. Add one task';
$string['assign_upload'] = '1. Upload a task list (CSV)';
$string['assign_upload_help'] = 'Columns: user (username or email), course (short name or ID number), form (Course Specification or Course Report), cycle (e.g. 2026-2027 First semester), duedate (YYYY-MM-DD or DD/MM/YYYY). Faculty do not need to be enrolled in the course: the task gives them access to that course\'s form and data. Existing identical tasks are skipped.';
$string['assign_user'] = 'Faculty (username or email)';
$string['assignedtome'] = 'Assigned to me';
$string['assigntasks'] = 'Assign tasks';
$string['confirmdeletetask'] = 'Delete this task? The form itself (if started) is kept.';
$string['coursesiteach'] = 'Courses I teach';
$string['coursesiteach_help'] = 'Courses where you are an editing teacher appear here automatically.';
$string['csv_nocourse'] = 'Line {$a->line}: course "{$a->value}" not found.';
$string['csv_noform'] = 'Line {$a->line}: form "{$a->value}" not recognised (use Course Specification or Course Report).';
$string['csv_nouser'] = 'Line {$a->line}: user "{$a->value}" not found.';
$string['csv_result'] = '{$a->created} task(s) created, {$a->skipped} already existed.';
$string['coursepage'] = 'Course page';
$string['cycle'] = 'Cycle';
$string['deletetask'] = 'Delete task';
$string['downloadcsv'] = 'Download (CSV)';
$string['downloadtemplate'] = 'Download template';
$string['duedate'] = 'Due date';
$string['faculty'] = 'Faculty';
$string['generate'] = 'Create tasks';
$string['generated'] = '{$a} task(s) created.';
$string['hubcourse'] = 'NCAAA hub course';
$string['hubcourse_desc'] = 'Short name (or ID) of the one course where all faculty find their NCAAA tasks and where the Dean / Vice Dean track and review them. In that course, give the reviewing roles local/ncaaaforms:review / approve / managetasks (Participants > Permissions); they then apply to every course form.';
$string['hubredirect'] = 'Open NCAAA Forms directly from the hub course';
$string['hubredirect_desc'] = 'When on, opening the NCAAA hub course takes everyone straight to the NCAAA Forms page (My tasks / Tracking board) instead of the course page. Teachers who can edit the course get a "Course page" button to reach the normal course page.';
$string['hubtitle'] = 'NCAAA Forms';
$string['includesubcats'] = 'Include sub-categories';
$string['messageprovider:reminder'] = 'Reminder about an NCAAA form task';
$string['mytasks'] = 'My tasks';
$string['ncaaaforms:managetasks'] = 'Assign NCAAA tasks, see the tracking board and send reminders';
$string['nohub'] = 'The NCAAA hub course is not configured. Set it in Site administration > Plugins > Local plugins > NCAAA Forms > Settings.';
$string['noassigned'] = 'No tasks have been assigned to you.';
$string['notasks'] = 'No tasks match.';
$string['noteaching'] = 'You are not an editing teacher in any course.';
$string['notstarted'] = 'Not started';
$string['overdue'] = 'Overdue';
$string['privacy:metadata:task'] = 'NCAAA form tasks assigned to users.';
$string['privacy:metadata:task:userid'] = 'The faculty member assigned the task.';
$string['privacy:metadata:task:duedate'] = 'The due date of the task.';
$string['remind'] = 'Remind';
$string['remind_body'] = 'Reminder: please complete and submit the {$a->form} for {$a->course} ({$a->cycle}).

Due date: {$a->due}

Open your NCAAA tasks: {$a->url}';
$string['remind_subject'] = 'Reminder: {$a->form} - {$a->course} (due {$a->due})';
$string['reminded'] = '{$a} reminder(s) sent.';
$string['reminderssent'] = 'Reminded {$a}';
$string['remindselected'] = 'Send reminder to selected';
$string['seeabove'] = 'see "Assigned to me"';
$string['start'] = 'Start';
$string['startfromapproved'] = 'Update (from approved v{$a})';
$string['taskdeleted'] = 'Task deleted.';
$string['trackingboard'] = 'Tracking board';
$string['action_approve'] = 'Approve';
$string['action_endorse'] = 'Endorse and send for approval';
$string['action_return'] = 'Return for revision';
$string['alltypes'] = 'All form types';
$string['approvalpending'] = 'Filled in automatically when the form is approved.';
$string['author'] = 'Author';
$string['comment'] = 'Comment';
$string['commentrequired'] = 'Please add a comment or a section note explaining what needs to be revised.';
$string['confirmdelete'] = 'Delete "{$a}" and its history? This cannot be undone.';
$string['dashboard'] = 'NCAAA Forms dashboard';
$string['defaultcollege'] = 'Default college';
$string['defaultsource'] = 'Default data source for new forms';
$string['defaultsource_auto'] = 'From Moodle';
$string['defaultsource_desc'] = 'Faculty can change it on each form (course details, gradebook and outcomes separately).';
$string['defaultsource_manual'] = 'Enter manually';
$string['defaultsource_smart'] = 'From Moodle when the course uses it, otherwise manual (recommended)';
$string['deleted'] = 'Form deleted.';
$string['done_approve'] = 'The form has been approved.';
$string['done_endorse'] = 'The form has been endorsed and sent for approval.';
$string['done_return'] = 'The form has been returned to the author for revision.';
$string['edit_intro'] = 'Most answers are drop-down menus and checkboxes. At the top, choose whether course details, gradebook data and outcomes come from Moodle or are entered manually. Save as a draft at any time; submit when every section is marked complete.';
$string['exportpdf'] = 'Download PDF';
$string['exportword'] = 'Download Word';
$string['formtype'] = 'Form type';
$string['history'] = 'History';
$string['institution'] = 'Institution name';
$string['invalidaction'] = 'This action is not available for this form in its current status.';
$string['invaliddata'] = 'The form data could not be read. Please try again.';
$string['invalidformtype'] = 'Unknown form type.';
$string['letters'] = 'Letter grade boundaries';
$string['letters_desc'] = 'Used to calculate the Course Report grade distribution from the course total (percentage). Format: Letter=minimum %, separated by commas. The D boundary is used as the pass mark.';
$string['listreset'] = 'The list has been reset to its default values.';
$string['listsaved'] = 'The list has been saved.';
$string['loading'] = 'Loading form...';
$string['log_approve'] = 'Approved';
$string['log_create'] = 'Created';
$string['log_endorse'] = 'Endorsed';
$string['log_newversion'] = 'New version started';
$string['log_return'] = 'Returned for revision';
$string['log_submit'] = 'Submitted';
$string['log_withdraw'] = 'Withdrawn';
$string['managelists'] = 'Manage drop-down lists';
$string['managelists_help'] = 'Every drop-down menu and checkbox group in the NCAAA forms is fed from these lists. Changes apply to new selections; values already saved in forms are kept.';
$string['matrixempty'] = 'No mapping yet.';
$string['missingrequired'] = 'Your changes were saved, but the form was not submitted because these items are missing:';
$string['msg_body'] = '{$a->title}

Status: {$a->status}
By: {$a->user}

{$a->comment}

Open the form: {$a->url}';
$string['msg_subject'] = 'NCAAA form {$a->status}: {$a->title}';
$string['messageprovider:reviewneeded'] = 'NCAAA form waiting for your review or approval';
$string['messageprovider:statuschanged'] = 'Your NCAAA form was returned or approved';
$string['ncaaaforms:approve'] = 'Approve NCAAA forms';
$string['ncaaaforms:edit'] = 'Create, edit and submit course NCAAA forms';
$string['ncaaaforms:editprogram'] = 'Create, edit and submit program specifications';
$string['ncaaaforms:managelists'] = 'Manage NCAAA form drop-down lists';
$string['ncaaaforms:review'] = 'Review (endorse or return) NCAAA forms';
$string['ncaaaforms:view'] = 'View course NCAAA forms';
$string['new_coursereport'] = 'New Course Report (TP-154)';
$string['new_coursespec'] = 'New Course Specification (TP-153)';
$string['new_programspec'] = 'New Program Specification';
$string['newversion'] = 'Start a new version';
$string['nodocs'] = 'No forms yet.';
$string['noteditable'] = 'This form cannot be edited in its current status.';
$string['nospecs'] = 'No approved Course Specifications for this program yet.';
$string['oneperline'] = 'one item per line';
$string['overallcomment'] = 'Overall comment to the author';
$string['print'] = 'Print / PDF';
$string['privacy:metadata:doc'] = 'NCAAA forms written by users.';
$string['privacy:metadata:doc:data'] = 'The content of the form.';
$string['privacy:metadata:doc:timemodified'] = 'When the form was last changed.';
$string['privacy:metadata:doc:userid'] = 'The author of the form.';
$string['privacy:metadata:log'] = 'Workflow actions taken on NCAAA forms.';
$string['privacy:metadata:log:action'] = 'The action taken.';
$string['privacy:metadata:log:logcomment'] = 'The comment given with the action.';
$string['privacy:metadata:log:timecreated'] = 'When the action was taken.';
$string['privacy:metadata:log:userid'] = 'The user who took the action.';
$string['resetdefaults'] = 'Reset to defaults';
$string['returnedwith'] = 'Returned for revision:';
$string['review'] = 'Review';
$string['reviewernote'] = 'Reviewer note';
$string['reviewernote_placeholder'] = 'Optional note for this section (shown to the author)';
$string['reviewpanel'] = 'Review this form';
$string['reviewpanel_help'] = 'You can add a note under any section below; notes are shown to the author on that section when the form is returned.';
$string['saveandsubmit'] = 'Submit for review';
$string['savedraft'] = 'Save draft';
$string['saved'] = 'Draft saved.';
$string['settings'] = 'Settings';
$string['status_approved'] = 'Approved';
$string['status_draft'] = 'Draft';
$string['status_endorsed'] = 'Endorsed - awaiting approval';
$string['status_returned'] = 'Returned for revision';
$string['status_submitted'] = 'Submitted - awaiting review';
$string['submitted'] = 'The form has been submitted for review.';
$string['target'] = 'Default CLO target level (%)';
$string['target_desc'] = 'Pre-filled as the targeted level for each CLO in the Course Report.';
$string['title'] = 'Title';
$string['twostage'] = 'Two-stage review';
$string['twostage_desc'] = 'When on, a reviewer (e.g. Head of Department) endorses a submitted form before an approver (e.g. Quality / Dean) approves it. When off, an approver approves submitted forms directly.';
$string['type_coursereport'] = 'Course Report';
$string['type_coursespec'] = 'Course Specification';
$string['type_programspec'] = 'Program Specification';
$string['weeks'] = 'Weeks in a semester';
$string['withdraw'] = 'Withdraw submission';
$string['submissions'] = 'Submissions';
$string['submissions_help'] = 'Every NCAAA form submitted in Moodle, from any course, whether or not it was assigned as a task. Use "Awaiting review or approval" to see what needs action.';
$string['awaitingyou'] = '{$a} form(s) waiting for your review or approval';
$string['toreview'] = 'Awaiting review or approval';

// Start from the previous version.
$string['loop_needaction'] = 'Course Improvement Plan: add an action for CLO {$a} (below target).';
$string['loop_needfollowup'] = 'Follow-up of the previous plan: give the status of action {$a}.';

// Prepare my course for NCAAA.
$string['setup_title'] = 'Prepare course for NCAAA';
$string['setup_intro'] = 'Turn the CLOs of this course\'s Course Specification into Moodle Outcomes and link each one to the activities that assess it. Teachers then rate the CLOs when they grade, and the Course Report calculates every CLO\'s actual level automatically.';
$string['setup_step1'] = 'Check the CLOs taken from the Course Specification.';
$string['setup_step2'] = 'Tick which graded activities assess each CLO.';
$string['setup_step3'] = 'Rate the CLOs when grading. The Course Report does the rest.';
$string['setup_outcomesoff'] = 'Outcomes are switched off on this site (Site administration > General > Advanced features > Enable outcomes).';
$string['setup_enableoutcomes'] = 'Enable outcomes now';
$string['setup_nospec'] = 'This course has no Course Specification yet. Write one first: its CLOs are what this page sets up in Moodle.';
$string['setup_specnotapproved'] = 'The Course Specification is not approved yet (status: {$a}). You can still set up the CLOs now; run this page again if they change.';
$string['setup_closhead'] = 'CLOs from the Course Specification';
$string['setup_closfrom'] = 'From {$a}.';
$string['setup_code'] = 'Code';
$string['setup_clo'] = 'Course Learning Outcome';
$string['setup_methods'] = 'Assessment methods';
$string['setup_moodleoutcome'] = 'Moodle outcome';
$string['setup_exists'] = 'Already in Moodle';
$string['setup_willcreate'] = 'Will be created';
$string['setup_gridhead'] = 'Which activities assess which CLO?';
$string['setup_gridintro'] = 'Tick a box when the activity assesses the CLO. "Suggest" ticks boxes where the activity name matches the CLO\'s assessment methods (for example OSCE, exam, practical); check the suggestions before saving. Unticking removes the CLO from the activity unless students have already been rated on it.';
$string['setup_suggest'] = 'Suggest from assessment methods';
$string['setup_suggested'] = '{n} box(es) ticked from the assessment methods.';
$string['setup_activity'] = 'Graded activity';
$string['setup_rated'] = 'rated';
$string['setup_unassessed'] = 'Not assessed by any activity yet:';
$string['setup_apply'] = 'Create outcomes and save links';
$string['setup_noactivities'] = 'This course has no graded activities yet. Add the assessments (quizzes, assignments, OSCE and so on) first.';
$string['setup_done'] = 'Done: {$a->outcomes} outcome(s) created, {$a->linked} link(s) added, {$a->unlinked} removed.';
$string['setup_kept'] = '{$a} link(s) were kept because students have already been rated on them.';
$string['setup_nexthead'] = 'Next steps';
$string['setup_next1'] = 'When grading an assignment or quiz, give each linked CLO a rating (Not achieved, Partially achieved, Achieved, Exceeded) next to the grade.';
$string['setup_next2'] = 'Or rate the CLOs for the whole class in the Gradebook (Grader report)';
$string['setup_next3'] = 'Follow progress in the Outcomes report';
$string['setup_next4'] = 'At the end of the semester, start the Course Report: each CLO\'s actual level is the % of students who achieved it, from the CLO ratings and the CLO-tagged quiz questions together.';
$string['setup_scaledesc'] = 'Rating used for Course Learning Outcomes. Achieved and Exceeded count as achieving the CLO.';
$string['setup_outcomedesc'] = 'Course Learning Outcome {$a->code}, aligned with PLO(s) {$a->plos}. Created from the NCAAA Course Specification.';

// PLO attainment dashboard.
$string['plo_title'] = 'PLO attainment';
$string['plo_intro'] = 'CLO results from the program\'s Course Reports, rolled up into its Program Learning Outcomes. Each cell is the average actual level of the course\'s CLOs aligned with that PLO; the small letter is the level the program\'s mapping matrix expects (I, P or M).';
$string['plo_noprograms'] = 'No approved Program Specification yet. PLOs come from approved Program Specifications.';
$string['plo_program'] = 'Program';
$string['plo_year'] = 'Academic year';
$string['plo_latest'] = 'Latest report of each course';
$string['plo_approvedonly'] = 'Approved reports only';
$string['plo_show'] = 'Show';
$string['plo_stat_met'] = 'PLOs at or above the {$a}% target';
$string['plo_stat_evidence'] = 'PLOs with evidence from Course Reports';
$string['plo_stat_reports'] = 'Courses with a Course Report';
$string['plo_target'] = 'Target {$a}%';
$string['plo_card_courses'] = '{$a->met} of {$a->n} course(s) at target';
$string['plo_card_none'] = 'No CLO results yet';
$string['plo_card_gaps'] = 'Expected but not assessed in: {$a}';
$string['plo_heatmap'] = 'Courses x PLOs';
$string['plo_g_k'] = 'Knowledge';
$string['plo_g_s'] = 'Skills';
$string['plo_g_v'] = 'Values';
$string['plo_noreport'] = 'No Course Report yet';
$string['plo_gap'] = 'Gap';
$string['plo_gap_help'] = 'The mapping matrix expects this course to address this PLO (level {$a}), but no CLO in its Course Report is aligned with it.';
$string['plo_expected'] = 'Level expected by the program mapping matrix';
$string['plo_programavg'] = 'Program average';
$string['plo_leg_met'] = 'At or above target';
$string['plo_leg_near'] = 'Within 10 points of target';
$string['plo_leg_below'] = 'Below target';
$string['plo_leg_gap'] = 'Expected but not assessed';
$string['plo_leg_exp'] = 'I / P / M = level expected by the mapping matrix';

// Version 1.5.
$string['type_programreport'] = 'Annual Program Report';
$string['new_programreport'] = 'New Annual Program Report';
$string['messageprovider:summary'] = 'Weekly NCAAA summary for reviewers and approvers';
$string['messageprovider:escalation'] = 'NCAAA tasks that stay overdue';
$string['privacy:metadata:kpi'] = 'KPI values entered for a program and year.';
$string['privacy:metadata:kpi:usermodified'] = 'The user who last entered the values.';
$string['privacy:metadata:kpi:timemodified'] = 'When the values were last entered.';

// CLO evidence from quizzes.
$string['qthreshold'] = 'Quiz evidence: pass mark for a CLO (%)';
$string['qthreshold_desc'] = 'Quiz questions tagged "CLO 1.1", "CLO 2.3"... count as evidence for that CLO. A student achieves the CLO on a quiz when they score at least this % on its CLO questions (best finished attempt). Quiz evidence and CLO ratings are averaged per student.';
$string['setup_qhead'] = 'CLOs in quiz questions';
$string['setup_qintro'] = 'Tag quiz questions with the CLO they assess. In the Course Report, a student achieves a CLO when they score at least {$a}% on its questions; this is combined with any CLO ratings. The tags are ordinary question tags ("CLO 1.1"), so they can also be added in the question bank.';
$string['setup_noquizzes'] = 'This course has no quizzes yet.';
$string['setup_nquestions'] = '{$a} question(s)';
$string['setup_pickquiz'] = 'Quiz';
$string['setup_noquestions'] = 'This quiz has no fixed questions (random questions cannot be tagged here; tag them in the question bank).';
$string['setup_question'] = 'Question';
$string['setup_savetags'] = 'Save CLO tags';
$string['setup_qtagged'] = 'CLO tags saved on {$a} question(s).';
$string['setup_gridneedsoutcomes'] = 'Outcomes are not enabled on this site, so CLO ratings on activities are not available. You can still tag quiz questions with CLOs below.';

// Annual Program Report.
$string['apr_closmet'] = '{$a->met} of {$a->n} at target';
$string['apr_needaction'] = 'Program Development Plan: add an action for {$a}, which is below its target.';
$string['apr_needfollowup'] = 'Follow-up of last year\'s plan: give the status of action {$a}.';

// KPI tracker.
$string['kpi_title'] = 'KPI tracker';
$string['kpi_intro'] = 'Enter each year\'s actual value of the program\'s KPIs (defined in its approved Program Specification). Moodle suggests values it can work out from the Course Reports. These values feed section C.3 of the Annual Program Report.';
$string['kpi_nodefs'] = 'The approved Program Specification of this program has no KPIs yet (section on Key Performance Indicators).';
$string['kpi_saved'] = 'KPI values saved.';
$string['kpi_target'] = 'Target';
$string['kpi_actual'] = 'Actual {$a}';
$string['kpi_previous'] = 'Previous year';
$string['kpi_benchmark'] = 'Benchmark';
$string['kpi_analysis'] = 'Note';
$string['kpi_use'] = 'Use {$a}';
$string['kpi_met'] = 'Met';
$string['kpi_notmet'] = 'Not met';
$string['kpi_stat_met'] = 'KPIs meeting their target';
$string['kpi_stat_entered'] = 'KPIs with a value for {$a}';
$string['kpi_src_class'] = 'Average class size in {$a} Course Report(s)';
$string['kpi_src_completion'] = 'Students completing ÷ starting, {$a} Course Report(s)';
$string['kpi_src_p01'] = '{$a->met} of {$a->n} KPIs met';

// Evidence pack.
$string['ev_button'] = 'Evidence pack (ZIP)';
$string['ev_buttonhelp'] = 'Program Specification, Annual Program Report, Course Specifications and Course Reports as PDF, with PLO, KPI and approval-history data and an index page.';
$string['ev_missing_spec'] = 'No submitted or approved Program Specification.';
$string['ev_missing_apr'] = 'No submitted or approved Annual Program Report for this year.';
$string['ev_missing_report'] = 'No Course Report for {$a}.';
$string['ev_noprogram'] = 'This program has no approved Program Specification.';

// Reminders.
$string['task_sendreminders'] = 'Send NCAAA reminders, escalations and weekly summary';
$string['remindhead'] = 'Automatic reminders';
$string['autoremind'] = 'Send automatic reminders';
$string['autoremind_desc'] = 'Each day, faculty with an unsubmitted task get a reminder before the due date, on the due date, and weekly while it is overdue.';
$string['remindbefore'] = 'First reminder (days before the due date)';
$string['escalateafter'] = 'Escalate to approvers after (days overdue)';
$string['escalateafter_desc'] = 'Approvers get one message listing the tasks that are this many days overdue. 0 turns escalation off.';
$string['summaryday'] = 'Weekly summary for reviewers and approvers';
$string['summaryday_desc'] = 'Reviewers and approvers get a summary of forms waiting for them and overdue tasks on this day.';
$string['summaryday_off'] = 'Do not send';
$string['rem_daysover'] = '{$a} day(s) overdue';
$string['esc_subject'] = 'NCAAA: {$a->count} form task(s) are {$a->days} days overdue';
$string['esc_body'] = 'Dear {$a->name},

These NCAAA form tasks are now {$a->days} days past their due date and have not been submitted:

{$a->list}

The faculty members have been reminded. You can follow them up from the Tracking board.';
$string['sum_subject'] = 'NCAAA weekly summary: {$a->submitted} to review, {$a->endorsed} to approve, {$a->overdue} overdue';
$string['sum_body'] = 'Dear {$a->name},

NCAAA forms this week:
- Waiting for review: {$a->submitted}
- Endorsed, waiting for approval: {$a->endorsed}
- Approved in the last 7 days: {$a->approved}
- Overdue tasks: {$a->overdue}

Overdue tasks:
{$a->list}';
$string['sum_nooverdue'] = 'None - every task is on time.';

// Version 1.6: hub set-up.
$string['hs_title'] = 'Set up the NCAAA Hub';
$string['hs_short'] = 'Hub set-up';
$string['hs_intro'] = 'The NCAAA Hub is one Moodle course where faculty find their NCAAA forms and where reviewers and approvers follow, review and approve them. Fill in the three parts below and save: the plugin creates the course and the roles, and enrols the people for you.';
$string['hs_openhub'] = 'Open the NCAAA Hub';
$string['hs_ready'] = 'Ready to use: {$a->done} of {$a->all} done';
$string['hs_open'] = 'Open';
$string['hs_edit'] = 'Change';
$string['hs_start'] = 'Start one';
$string['hs_assign'] = 'Assign tasks';
$string['hs_view'] = 'View';
$string['hs_c_course'] = 'Hub course';
$string['hs_c_course_no'] = 'Not set up yet. Fill in part 1 below.';
$string['hs_c_reviewers'] = 'Reviewers';
$string['hs_c_approvers'] = 'Approvers';
$string['hs_c_nobody'] = 'Nobody yet. Add them in part 2 below.';
$string['hs_c_more'] = 'and {$a} more';
$string['hs_c_lists'] = 'Drop-down lists';
$string['hs_c_programs'] = '{$a} program(s) in the list of programs.';
$string['hs_c_spec'] = 'An approved Program Specification';
$string['hs_c_spec_n'] = '{$a} approved. Course Specifications take their PLOs from it, and the KPI tracker its KPIs.';
$string['hs_c_tasks'] = 'Tasks assigned to faculty';
$string['hs_c_tasks_n'] = '{$a} task(s). Faculty teaching a course also see its forms without a task.';
$string['hs_c_cron'] = 'Moodle cron (needed for the automatic reminders)';
$string['hs_c_cron_last'] = 'Last ran {$a} ago.';
$string['hs_c_cron_never'] = 'Has not run recently. Ask your server administrator to schedule it.';
$string['hs_c_outcomes'] = 'Moodle Outcomes (optional)';
$string['hs_c_outcomes_on'] = 'On: teachers can rate CLOs on activities. Quiz evidence works either way.';
$string['hs_c_outcomes_off'] = 'Off: only quiz evidence and typed results are used for CLOs.';
$string['hs_h_course'] = '1. The hub course';
$string['hs_i_course'] = 'Faculty do not need to be enrolled in it: they reach their forms through their tasks and the courses they teach.';
$string['hs_mode'] = 'Hub course';
$string['hs_mode_keep'] = 'Keep the current hub: {$a}';
$string['hs_mode_new'] = 'Create a new course for me';
$string['hs_mode_existing'] = 'Use a course I already have';
$string['hs_existing'] = 'Course';
$string['hs_shortnametaken'] = 'A course already uses this short name. Choose another, or use that course instead.';
$string['hs_coursesummary'] = 'NCAAA Course Specifications, Course Reports, Program Specifications and Annual Program Reports: tasks, review and approval.';
$string['hs_h_people'] = '2. Who reviews and approves';
$string['hs_i_people'] = 'Search by name or email. Each person is enrolled in the hub with a ready-made NCAAA role. Remove someone to take the role away.';
$string['hs_people_ncaaaapprover'] = 'Approvers (e.g. Dean)';
$string['hs_people_ncaaaapprover_help'] = 'Give the final approval, follow every task on the Tracking board, assign tasks and get the escalation messages.';
$string['hs_people_ncaaareviewer'] = 'Reviewers (e.g. Vice Dean, Quality Unit)';
$string['hs_people_ncaaareviewer_help'] = 'Review submitted forms (endorse or return them), follow every task on the Tracking board, assign tasks and get the weekly summary.';
$string['hs_people_ncaaaprogram'] = 'Program coordinators';
$string['hs_people_ncaaaprogram_help'] = 'Write the Program Specification and the Annual Program Report, and enter the KPI values.';
$string['hs_nobody'] = 'Nobody yet';
$string['hs_h_options'] = '3. Options';
$string['hs_redirect_text'] = 'Opening the hub course goes straight to the NCAAA Hub';
$string['hs_remind_text'] = 'Remind faculty before and after due dates, and send the weekly summary and escalations';
$string['hs_save'] = 'Save the NCAAA Hub';
$string['hs_done_created'] = 'Created the course "{$a}" and made it the NCAAA Hub.';
$string['hs_done_course'] = '"{$a}" is now the NCAAA Hub.';
$string['hs_done_people'] = '{$a->role}: {$a->added} added, {$a->removed} removed.';
$string['hs_banner'] = 'The NCAAA Hub is not set up yet. It takes about two minutes.';
$string['hs_banner_go'] = 'Set it up now';
$string['hs_programdocs'] = 'Program documents';
$string['hs_noprogramdocs'] = 'No Program Specification or Annual Program Report yet.';
$string['role_ncaaareviewer'] = 'NCAAA Reviewer';
$string['role_ncaaareviewer_desc'] = 'Reviews NCAAA forms in the NCAAA Hub (created by NCAAA Forms).';
$string['role_ncaaaapprover'] = 'NCAAA Approver';
$string['role_ncaaaapprover_desc'] = 'Approves NCAAA forms and manages tasks in the NCAAA Hub (created by NCAAA Forms).';
$string['role_ncaaaprogram'] = 'NCAAA Program Coordinator';
$string['role_ncaaaprogram_desc'] = 'Writes the Program Specification, the Annual Program Report and the KPI values (created by NCAAA Forms).';
