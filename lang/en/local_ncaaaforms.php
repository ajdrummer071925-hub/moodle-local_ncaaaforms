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

$string['action_approve'] = 'Approve';
$string['action_endorse'] = 'Endorse and send for approval';
$string['action_return'] = 'Return for revision';
$string['allcycles'] = 'All cycles';
$string['allforms'] = 'All forms of this course';
$string['alltypes'] = 'All form types';
$string['approval_council'] = 'Council / Committee';
$string['approval_date'] = 'Date';
$string['approval_reference'] = 'Reference No.';
$string['approvalpending'] = 'Filled in automatically when the form is approved.';
$string['apr_closmet'] = '{$a->met} of {$a->n} at target';
$string['apr_needaction'] = 'Program Development Plan: add an action for {$a}, which is below its target.';
$string['apr_needfollowup'] = 'Follow-up of last year\'s plan: give the status of action {$a}.';
$string['assign_course'] = 'Course (short name or ID number)';
$string['assign_generate'] = '2. Create tasks for the teachers of a category';
$string['assign_generate_help'] = 'Creates one task for every editing teacher of every course in the chosen category (for faculty who are teachers in their courses). Existing identical tasks are skipped.';
$string['assign_one'] = '3. Add one task';
$string['assign_upload'] = '1. Upload a task list (CSV)';
$string['assign_upload_help'] = 'Columns: user (username or email), course (short name or ID number), form (Course Specification or Course Report), cycle (e.g. 2026-2027 First semester), duedate (YYYY-MM-DD or DD/MM/YYYY). Faculty do not need to be enrolled in the course: the task gives them access to that course\'s form and data. Existing identical tasks are skipped.';
$string['assign_user'] = 'Faculty (username or email)';
$string['assignedtome'] = 'Assigned to me';
$string['assigntasks'] = 'Assign tasks';
$string['author'] = 'Author';
$string['autoremind'] = 'Send automatic reminders';
$string['autoremind_desc'] = 'Each day, faculty with an unsubmitted task get a reminder before the due date, on the due date, and weekly while it is overdue.';
$string['awaitingyou'] = '{$a} form(s) waiting for your review or approval';
$string['col_no'] = 'No';
$string['comment'] = 'Comment';
$string['commentrequired'] = 'Please add a comment or a section note explaining what needs to be revised.';
$string['confirmdelete'] = 'Delete "{$a}" and its history? This cannot be undone.';
$string['confirmdeletetask'] = 'Delete this task? The form itself (if started) is kept.';
$string['coursepage'] = 'Course page';
$string['coursesiteach'] = 'Courses I teach';
$string['coursesiteach_help'] = 'Courses where you are an editing teacher appear here automatically.';
$string['csv_action'] = 'Action';
$string['csv_comment'] = 'Comment';
$string['csv_date'] = 'Date';
$string['csv_document'] = 'Document';
$string['csv_from'] = 'From';
$string['csv_nocourse'] = 'Line {$a->line}: course "{$a->value}" not found.';
$string['csv_noform'] = 'Line {$a->line}: form "{$a->value}" not recognised (use Course Specification or Course Report).';
$string['csv_nouser'] = 'Line {$a->line}: user "{$a->value}" not found.';
$string['csv_result'] = '{$a->created} task(s) created, {$a->skipped} already existed.';
$string['csv_to'] = 'To';
$string['csv_user'] = 'User';
$string['csv_version'] = 'Version';
$string['csvtemplate_example'] = 'teacher1,MED 201,Course Specification,2026-2027 Second semester,2027-01-31
teacher2@example.edu,MED 202,Course Report,2026-2027 First semester,2027-02-15';
$string['cycle'] = 'Cycle';
$string['dashboard'] = 'NCAAA Forms dashboard';
$string['defaultcollege'] = 'Default college';
$string['defaultsource'] = 'Default data source for new forms';
$string['defaultsource_auto'] = 'From Moodle';
$string['defaultsource_desc'] = 'Faculty can change it on each form (course details, gradebook and outcomes separately).';
$string['defaultsource_manual'] = 'Enter manually';
$string['defaultsource_smart'] = 'From Moodle when the course uses it, otherwise manual (recommended)';
$string['deleted'] = 'Form deleted.';
$string['deletetask'] = 'Delete task';
$string['domain_k'] = 'Knowledge and understanding';
$string['domain_s'] = 'Skills';
$string['domain_v'] = 'Values, Autonomy, and Responsibility';
$string['done_approve'] = 'The form has been approved.';
$string['done_endorse'] = 'The form has been endorsed and sent for approval.';
$string['done_return'] = 'The form has been returned to the author for revision.';
$string['downloadcsv'] = 'Download (CSV)';
$string['downloadtemplate'] = 'Download template';
$string['duedate'] = 'Due date';
$string['edit_intro'] = 'Most answers are drop-down menus and checkboxes. At the top, choose whether course details, gradebook data and outcomes come from Moodle or are entered manually. Save as a draft at any time; submit when every section is marked complete.';
$string['esc_body'] = 'Dear {$a->name},

These NCAAA form tasks are now {$a->days} days past their due date and have not been submitted:

{$a->list}

The faculty members have been reminded. You can follow them up from the Tracking board.';
$string['esc_subject'] = 'NCAAA: {$a->count} form task(s) are {$a->days} days overdue';
$string['escalateafter'] = 'Escalate to approvers after (days overdue)';
$string['escalateafter_desc'] = 'Approvers get one message listing the tasks that are this many days overdue. 0 turns escalation off.';
$string['ev_button'] = 'Evidence pack (ZIP)';
$string['ev_buttonhelp'] = 'Program Specification, Annual Program Report, Course Specifications and Course Reports as PDF, with PLO, KPI and approval-history data and an index page.';
$string['ev_folder_apr'] = 'Annual Program Report';
$string['ev_folder_data'] = 'Data';
$string['ev_folder_reports'] = 'Course Reports';
$string['ev_folder_spec'] = 'Program Specification';
$string['ev_folder_specs'] = 'Course Specifications';
$string['ev_missing_apr'] = 'No submitted or approved Annual Program Report for this year.';
$string['ev_missing_report'] = 'No Course Report for {$a}.';
$string['ev_missing_spec'] = 'No submitted or approved Program Specification.';
$string['ev_noprogram'] = 'This program has no approved Program Specification.';
$string['evi_approved'] = 'Approved';
$string['evi_document'] = 'Document';
$string['evi_generated'] = 'generated {$a}';
$string['evi_heading'] = 'NCAAA Accreditation Evidence';
$string['evi_missing'] = 'Not yet available';
$string['evi_status'] = 'Status';
$string['evi_title'] = 'NCAAA evidence - {$a}';
$string['export_version'] = 'Version {$a}';
$string['exportpdf'] = 'Download PDF';
$string['exportword'] = 'Download Word';
$string['f_1_0_knowledge_and_understanding'] = '1.0 Knowledge and understanding';
$string['f_1_credit_hours'] = '1. Credit hours';
$string['f_1_knowledge_and_understanding'] = '1 Knowledge and Understanding';
$string['f_1_learning_resources'] = '1. Learning Resources';
$string['f_1_link_to_the_quality_assurance_manual'] = '1. Link to the quality assurance manual';
$string['f_1_program_mission'] = '1. Program Mission';
$string['f_1_program_s_main_location'] = '1. Program\'s Main Location';
$string['f_1_student_admission_requirements'] = '1. Student Admission Requirements';
$string['f_2_0_skills'] = '2.0 Skills';
$string['f_2_branches_offering_the_program_if_any'] = '2. Branches Offering the Program (if any)';
$string['f_2_course_type_a'] = '2. Course type (A)';
$string['f_2_course_type_b'] = '2. Course type (B)';
$string['f_2_facilities_and_equipment'] = '2. Facilities and Equipment';
$string['f_2_guidance_and_orientation_programs_for'] = '2. Guidance and Orientation Programs for New Students';
$string['f_2_procedures_to_monitor_quality_of_cours'] = '2. Procedures to Monitor Quality of Courses Taught by other Departments';
$string['f_2_program_goals'] = '2. Program Goals';
$string['f_2_skills'] = '2 Skills';
$string['f_3_0_values_autonomy_and_responsibility'] = '3.0 Values, autonomy, and responsibility';
$string['f_3_level_year_at_which_this_course_is_off'] = '3. Level/year at which this course is offered';
$string['f_3_partnerships_with_other_parties_if_any'] = '3. Partnerships with other parties (if any) and the nature of each';
$string['f_3_procedures_to_ensure_a_healthy_and_saf'] = '3. Procedures to ensure a healthy and safe learning environment';
$string['f_3_procedures_used_to_ensure_the_consiste'] = '3. Procedures Used to Ensure the Consistency between Main Campus and Branches (including male and female sections)';
$string['f_3_program_learning_outcomes'] = '3. Program Learning Outcomes';
$string['f_3_student_counseling_services'] = '3. Student Counseling Services';
$string['f_3_values_autonomy_and_responsibility'] = '3 Values, autonomy, and responsibility';
$string['f_4_assessment_plan_for_program_learning_o'] = '4. Assessment Plan for Program Learning Outcomes (PLOs)';
$string['f_4_course_general_description'] = '4. Course General Description';
$string['f_4_professions_jobs_for_which_students_ar'] = '4. Professions/jobs for which students are qualified';
$string['f_4_special_support_low_achievers_disabled'] = '4. Special Support (low achievers, disabled, gifted, talented)';
$string['f_5_pre_requirements_for_this_course_if_an'] = '5. Pre-requirements for this course (if any)';
$string['f_5_program_evaluation_matrix'] = '5. Program Evaluation Matrix';
$string['f_5_relevant_occupational_professional_sec'] = '5. Relevant occupational/ Professional sectors';
$string['f_6_co_requisites_for_this_course_if_any'] = '6. Co-requisites for this course (if any)';
$string['f_6_major_tracks_pathways_if_any'] = '6. Major Tracks/Pathways (if any)';
$string['f_6_program_kpis_period_to_achieve_the_tar'] = '6. Program KPIs - period to achieve the target (years)';
$string['f_7_course_main_objective_s'] = '7. Course Main Objective(s)';
$string['f_7_exit_points_awarded_degree_if_any'] = '7. Exit Points/Awarded Degree (if any)';
$string['f_8_total_credit_hours'] = '8. Total credit hours';
$string['f_a_2_comment_on_student_grades'] = 'A. 2. Comment on Student Grades';
$string['f_a_2_teaching_mode_mark_all_that_apply'] = 'A. 2. Teaching mode (mark all that apply)';
$string['f_a_3_contact_hours_based_on_the_academic'] = 'A. 3. Contact Hours (based on the academic semester)';
$string['f_a_general_information_1_course_identific'] = 'A. General information - 1. Course Identification';
$string['f_a_program_identification_and_general_inf'] = 'A. Program Identification and General Information';
$string['f_a_program_statistics'] = 'A. Program Statistics';
$string['f_a_student_results_1_grade_distribution'] = 'A. Student Results - 1. Grade Distribution';
$string['f_academic_rank'] = 'Academic Rank';
$string['f_academic_year'] = 'Academic Year';
$string['f_actions'] = 'Actions';
$string['f_activity'] = 'Activity';
$string['f_actual'] = 'Actual (%)';
$string['f_actual2'] = 'Actual';
$string['f_actual_level'] = 'Actual Level (%)';
$string['f_add_an_action_for_each_clo_below_target'] = 'Add an action for each CLO below target';
$string['f_add_an_action_for_each_plo_below_target'] = 'Add an action for each PLO below target';
$string['f_additional_comment_optional'] = 'Additional comment (optional)';
$string['f_administrative_and_supportive_staff'] = 'Administrative and Supportive Staff';
$string['f_all_planned_topics_were_covered'] = 'All planned topics were covered';
$string['f_analysis'] = 'Analysis';
$string['f_annual_program_report'] = 'Annual Program Report';
$string['f_applies'] = 'Applies';
$string['f_area'] = 'Area';
$string['f_assessment_activities'] = 'Assessment Activities';
$string['f_assessment_areas_issues'] = 'Assessment Areas/Issues';
$string['f_assessment_methods'] = 'Assessment Methods';
$string['f_assessment_methods2'] = 'Assessment methods';
$string['f_assessment_methods_direct_and_indirect_f'] = 'Assessment methods (direct and indirect) for PLOs';
$string['f_assessment_timing_in_week_no'] = 'Assessment timing (in week no)';
$string['f_assessor'] = 'Assessor';
$string['f_assistant_professor'] = 'Assistant Professor';
$string['f_associate_professor'] = 'Associate Professor';
$string['f_b_2_recommendations'] = 'B. 2. Recommendations';
$string['f_b_course_learning_outcomes_1_clo_assessm'] = 'B. Course Learning Outcomes - 1. CLO Assessment Results';
$string['f_b_course_learning_outcomes_clos_teaching'] = 'B. Course Learning Outcomes (CLOs), Teaching Strategies and Assessment Methods';
$string['f_b_follow_up_of_the_previous_program_deve'] = 'B. Follow-up of the Previous Program Development Plan';
$string['f_b_mission_objectives_and_program_learnin'] = 'B. Mission, Objectives, and Program Learning Outcomes';
$string['f_benchmark'] = 'Benchmark';
$string['f_c_2_program_courses'] = 'C. 2. Program Courses';
$string['f_c_2_summary_of_course_results'] = 'C. 2. Summary of Course Results';
$string['f_c_3_course_specifications'] = 'C. 3. Course Specifications';
$string['f_c_3_program_key_performance_indicators'] = 'C. 3. Program Key Performance Indicators';
$string['f_c_4_evaluation_of_the_program_by_student'] = 'C. 4. Evaluation of the Program by Students and Stakeholders';
$string['f_c_4_program_learning_outcomes_mapping_ma'] = 'C. 4. Program Learning Outcomes Mapping Matrix';
$string['f_c_5_6_teaching_learning_and_assessment'] = 'C. 5-6. Teaching, Learning and Assessment';
$string['f_c_course_content'] = 'C. Course Content';
$string['f_c_curriculum_1_curriculum_structure'] = 'C. Curriculum - 1. Curriculum Structure';
$string['f_c_program_assessment_1_program_learning'] = 'C. Program Assessment - 1. Program Learning Outcomes Assessment';
$string['f_c_topics_not_covered'] = 'C. Topics not covered';
$string['f_capstone_course_project'] = 'Capstone Course/Project';
$string['f_choose_a_moodle_course_and_its_code_titl'] = 'Choose a Moodle course and its code, title, credit hours, level and pre-requisites are filled from its approved Course Specification.';
$string['f_choose_the_program_and_academic_year_on'] = 'Choose the program and academic year on the cover page to load its PLO results.';
$string['f_choose_the_program_and_academic_year_on2'] = 'Choose the program and academic year on the cover page to load the course results.';
$string['f_clo_s'] = 'CLO(s)';
$string['f_clos'] = 'CLOs';
$string['f_clos_are_loaded_from_the_course_specific'] = 'CLOs are loaded from the Course Specification when one exists; otherwise add them here. With Moodle Outcomes set to "From Moodle", the actual level of a CLO linked to an outcome is the % of students rated in the upper half of its scale (e.g. Achieved or Exceeded); otherwise type it.';
$string['f_code'] = 'Code';
$string['f_code_of_plos_aligned_with_the_program'] = 'Code of PLOs aligned with the program';
$string['f_college'] = 'College';
$string['f_college_requirements_elective'] = 'College Requirements - Elective';
$string['f_college_requirements_required'] = 'College Requirements - Required';
$string['f_comment'] = 'Comment';
$string['f_comment_on_assessment_results'] = 'Comment on Assessment Results';
$string['f_comment_on_the_program_statistics'] = 'Comment on the program statistics';
$string['f_comments'] = 'Comments';
$string['f_compensating_action'] = 'Compensating Action';
$string['f_contact_hours'] = 'Contact Hours';
$string['f_course'] = 'Course';
$string['f_course_code'] = 'Course Code';
$string['f_course_code_and_title'] = 'Course Code and Title';
$string['f_course_coordinator'] = 'Course Coordinator';
$string['f_course_counts_are_filled_in_from_moodle'] = 'Course counts are filled in from Moodle when the program and year are chosen; enter the student figures.';
$string['f_course_identification_cover_page'] = 'Course Identification (cover page)';
$string['f_course_instructor_s'] = 'Course Instructor(s)';
$string['f_course_learning_outcomes'] = 'Course Learning Outcomes';
$string['f_course_learning_outcomes_clos'] = 'Course Learning Outcomes (CLOs)';
$string['f_course_report'] = 'Course Report';
$string['f_course_reports_submitted_this_year'] = 'Course Reports submitted this year';
$string['f_course_specifications'] = 'Course Specifications';
$string['f_course_title'] = 'Course Title';
$string['f_course_title_and_code'] = 'Course Title and Code';
$string['f_courses'] = 'Courses';
$string['f_courses_in_the_program_plan'] = 'Courses in the program plan';
$string['f_credit_hours'] = 'Credit hours';
$string['f_credit_hours2'] = 'Credit Hours';
$string['f_curricular_and_extra_curricular_activiti'] = 'Curricular and extra-curricular activities (optional)';
$string['f_d_1_follow_up_of_the_previous_improvemen'] = 'D. 1. Follow-up of the Previous Improvement Plan';
$string['f_d_2_course_improvement_plan_if_any'] = 'D. 2. Course Improvement Plan (if any)';
$string['f_d_challenges_and_difficulties'] = 'D. Challenges and Difficulties';
$string['f_d_student_admission_and_support'] = 'D. Student Admission and Support';
$string['f_d_students_assessment_activities'] = 'D. Students Assessment Activities';
$string['f_department'] = 'Department';
$string['f_distance_learning'] = 'Distance learning';
$string['f_e_faculty_and_administrative_staff'] = 'E. Faculty and Administrative Staff';
$string['f_e_learning'] = 'E-learning';
$string['f_e_learning_resources_and_facilities'] = 'E. Learning Resources and Facilities';
$string['f_e_program_development_plan'] = 'E. Program Development Plan';
$string['f_each_plo_s_actual_level_is_the_average_o'] = 'Each PLO\'s actual level is the average of the CLOs aligned with it in this year\'s Course Reports (see PLO attainment in the NCAAA Hub). Comment on each result.';
$string['f_effectiveness_of_students_assessment'] = 'Effectiveness of students assessment';
$string['f_effectiveness_of_teaching'] = 'Effectiveness of teaching';
$string['f_electronic_materials'] = 'Electronic Materials';
$string['f_essential_references'] = 'Essential References';
$string['f_evaluation_areas_aspects'] = 'Evaluation Areas/Aspects';
$string['f_evaluation_methods'] = 'Evaluation Methods';
$string['f_evaluation_sources_references'] = 'Evaluation Sources/References';
$string['f_evaluation_time'] = 'Evaluation Time';
$string['f_evaluations_carried_out_this_year'] = 'Evaluations carried out this year';
$string['f_every_clo_below_its_target_needs_at_leas'] = 'Every CLO below its target needs at least one action here. Improvement plans should be discussed at the department council and included in the Annual Program Report.';
$string['f_every_plo_below_its_target_needs_at_leas'] = 'Every PLO below its target needs at least one action here.';
$string['f_evidence_effect'] = 'Evidence / effect';
$string['f_evidence_effect_on_results'] = 'Evidence / effect on results';
$string['f_exit_points_awarded_degree'] = 'Exit points/awarded degree';
$string['f_extent_of_their_impact_on_learning_outco'] = 'Extent of their Impact on Learning Outcomes';
$string['f_f'] = 'F';
$string['f_f_assessment_of_course_quality'] = 'F. Assessment of Course Quality';
$string['f_f_learning_resources_facilities_and_equi'] = 'F. Learning Resources, Facilities, and Equipment';
$string['f_f_report_approval'] = 'F. Report Approval';
$string['f_facilities_classrooms_laboratories_simul'] = 'Facilities (classrooms, laboratories, simulation rooms, etc.)';
$string['f_field'] = 'Field';
$string['f_field_training_internship'] = 'Field Training/ Internship';
$string['f_for_clo_s'] = 'For CLO(s)';
$string['f_for_plo_kpi'] = 'For PLO / KPI';
$string['f_from_moodle_enrolments_student_role_when'] = 'From Moodle enrolments (student role) when the gradebook comes from Moodle.';
$string['f_from_the_kpi_tracker_in_the_ncaaa_hub_wh'] = 'From the KPI tracker in the NCAAA Hub, where the actual values are entered each year.';
$string['f_from_this_year_s_course_reports'] = 'From this year\'s Course Reports.';
$string['f_g_program_quality_assurance'] = 'G. Program Quality Assurance';
$string['f_g_specification_approval'] = 'G. Specification Approval';
$string['f_h_specification_approval_data'] = 'H. Specification Approval Data';
$string['f_hybrid_e_learning'] = 'Hybrid - E-learning';
$string['f_hybrid_traditional_classroom'] = 'Hybrid - Traditional classroom';
$string['f_i_introduced_p_practiced_m_mastered'] = 'I = Introduced, P = Practiced, M = Mastered.';
$string['f_if_updated_the_previous_approved_version'] = 'If updated, the previous approved version stays available in the history.';
$string['f_import_all_courses_with_an_approved_cour'] = 'Import all courses with an approved Course Specification for this program';
$string['f_import_from_moodle_gradebook'] = 'Import from Moodle gradebook';
$string['f_import_topics_from_moodle_course_section'] = 'Import topics from Moodle course sections';
$string['f_including_particular_factors_if_any_affe'] = 'Including particular factors (if any) affecting the results.';
$string['f_institution'] = 'Institution';
$string['f_institution_requirements_elective'] = 'Institution Requirements - Elective';
$string['f_institution_requirements_required'] = 'Institution Requirements - Required';
$string['f_item'] = 'Item';
$string['f_knowledge_and_understanding'] = 'Knowledge and Understanding';
$string['f_kpi'] = 'KPI';
$string['f_kpis_code_kpi'] = 'KPIs Code | KPI';
$string['f_laboratory_studio'] = 'Laboratory/Studio';
$string['f_last_review_date'] = 'Last Review Date';
$string['f_last_revision_date'] = 'Last Revision Date';
$string['f_lecturer'] = 'Lecturer';
$string['f_lectures'] = 'Lectures';
$string['f_level'] = 'Level';
$string['f_links_to_the_approved_course_specificati'] = 'Links to the approved Course Specifications of this program are generated automatically.';
$string['f_list_of_topics'] = 'List of Topics';
$string['f_load_clos_from_the_course_specification'] = 'Load CLOs from the Course Specification';
$string['f_load_the_ncaaa_kpi_list'] = 'Load the NCAAA KPI list';
$string['f_location'] = 'Location';
$string['f_m'] = 'M';
$string['f_main_results_and_the_program_s_response'] = 'Main results and the program\'s response';
$string['f_major_track_pathway'] = 'Major track/pathway';
$string['f_measurement_methods'] = 'Measurement Methods';
$string['f_measurement_time'] = 'Measurement Time';
$string['f_mode_of_instruction'] = 'Mode of Instruction';
$string['f_moodle_course'] = 'Moodle course';
$string['f_needed_support'] = 'Needed Support';
$string['f_no_development_plan_from_last_year_s_ann'] = 'No development plan from last year\'s Annual Program Report was found.';
$string['f_no_improvement_plan_from_a_previous_cycl'] = 'No improvement plan from a previous cycle was found for this course.';
$string['f_no_kpis_were_found_for_this_program_and'] = 'No KPIs were found for this program and year in the KPI tracker.';
$string['f_no_of_courses'] = 'No. of courses';
$string['f_number'] = 'Number';
$string['f_number_of_section_s'] = 'Number of Section(s)';
$string['f_number_of_students_completed_the_course'] = 'Number of Students (Completed the Course)';
$string['f_number_of_students_starting_the_course'] = 'Number of Students (Starting the Course)';
$string['f_one_reference_per_line'] = 'One reference per line.';
$string['f_other'] = 'Other';
$string['f_other_challenges_and_how_they_were_handl'] = 'Other challenges and how they were handled';
$string['f_other_equipment_depending_on_the_nature'] = 'Other equipment (depending on the nature of the specialty)';
$string['f_other_learning_materials'] = 'Other Learning Materials';
$string['f_other_recommendation_optional'] = 'Other recommendation (optional)';
$string['f_others'] = 'Others';
$string['f_others_specify'] = 'Others (specify)';
$string['f_others_specify2'] = 'Others - specify';
$string['f_pass_rate'] = 'Pass rate (%)';
$string['f_percentage'] = 'Percentage';
$string['f_percentage_of_total_assessment_score'] = 'Percentage of Total Assessment Score';
$string['f_pick_from_the_course_teachers_or_type_a'] = 'Pick from the course teachers or type a name and press Enter.';
$string['f_pick_from_the_moodle_course_list_leave_e'] = 'Pick from the Moodle course list. Leave empty if none.';
$string['f_planned_actions'] = 'Planned actions';
$string['f_plo_assessment_plan_each_plo_assessed_at'] = 'PLO assessment plan (each PLO assessed at least twice)';
$string['f_plo_codes_come_from_the_approved_program'] = 'PLO codes come from the approved Program Specification of the selected program. CLO text can be picked from the course\'s Moodle Outcomes or typed.';
$string['f_pre_filled_from_the_moodle_course_summar'] = 'Pre-filled from the Moodle course summary when course details come from Moodle.';
$string['f_pre_requisite_courses'] = 'Pre-Requisite Courses';
$string['f_previous_cycle'] = 'Previous cycle';
$string['f_previous_recommendation'] = 'Previous recommendation';
$string['f_previous_year'] = 'Previous year';
$string['f_professions_jobs'] = 'Professions/jobs';
$string['f_professor'] = 'Professor';
$string['f_program'] = 'Program';
$string['f_program_code_as_per_saudi_university_ran'] = 'Program Code (as per Saudi university ranking)';
$string['f_program_coordinator'] = 'Program Coordinator';
$string['f_program_identification_cover_page'] = 'Program Identification (cover page)';
$string['f_program_learning_outcome'] = 'Program Learning Outcome';
$string['f_program_requirements_elective'] = 'Program Requirements - Elective';
$string['f_program_requirements_required'] = 'Program Requirements - Required';
$string['f_program_specification'] = 'Program Specification';
$string['f_program_specifications'] = 'Program Specifications';
$string['f_program_structure'] = 'Program Structure';
$string['f_qualification_level'] = 'Qualification Level';
$string['f_quality_of_learning_resources'] = 'Quality of learning resources';
$string['f_reason_for_not_covering_discrepancies'] = 'Reason for Not Covering/discrepancies';
$string['f_recommendations'] = 'Recommendations';
$string['f_related_plos_code'] = 'Related PLOs Code';
$string['f_reload_from_the_course_reports'] = 'Reload from the Course Reports';
$string['f_reload_from_the_kpi_tracker'] = 'Reload from the KPI tracker';
$string['f_reload_from_the_plo_dashboard'] = 'Reload from the PLO dashboard';
$string['f_reload_last_year_s_plan'] = 'Reload last year\'s plan';
$string['f_reload_the_course_counts'] = 'Reload the course counts';
$string['f_reload_the_previous_improvement_plan'] = 'Reload the previous improvement plan';
$string['f_report_approval'] = 'Report Approval';
$string['f_report_date'] = 'Report Date';
$string['f_required_or_elective'] = 'Required or Elective';
$string['f_residency_year'] = 'Residency year';
$string['f_responsibility'] = 'Responsibility';
$string['f_result'] = 'Result';
$string['f_select_all_that_apply'] = 'Select all that apply';
$string['f_semester'] = 'Semester';
$string['f_skills'] = 'Skills';
$string['f_special_requirements_skills'] = 'Special Requirements / Skills';
$string['f_specialty_general'] = 'Specialty - General';
$string['f_specialty_specific'] = 'Specialty - Specific';
$string['f_status'] = 'Status';
$string['f_students'] = 'Students';
$string['f_students_enrolled_in_the_program'] = 'Students enrolled in the program';
$string['f_students_who_completed_the_program_gradu'] = 'Students who completed the program (graduates)';
$string['f_students_who_started_the_program_first_y'] = 'Students who started the program (first year)';
$string['f_students_with_a_course_total_in_the_mood'] = 'Students with a course total in the Moodle gradebook (when from Moodle).';
$string['f_supportive_references'] = 'Supportive References';
$string['f_t'] = 'T';
$string['f_target'] = 'Target (%)';
$string['f_target2'] = 'Target';
$string['f_targeted_level'] = 'Targeted Level';
$string['f_targeted_level2'] = 'Targeted Level (%)';
$string['f_teaching_and_learning_strategies_applied'] = 'Teaching and learning strategies applied to achieve PLOs';
$string['f_teaching_assistant'] = 'Teaching Assistant';
$string['f_teaching_strategies'] = 'Teaching Strategies';
$string['f_technicians_and_laboratory_assistants'] = 'Technicians and Laboratory Assistants';
$string['f_technology_equipment_projector_smart_boa'] = 'Technology equipment (projector, smart board, software)';
$string['f_the_actions_of_last_year_s_annual_progra'] = 'The actions of last year\'s Annual Program Report are loaded here. Give the status of each one.';
$string['f_the_actions_planned_in_the_previous_cycl'] = 'The actions planned in the previous cycle\'s Course Report are loaded here. Give the status of each one and the evidence of its effect, so the course closes the quality loop.';
$string['f_the_extent_to_which_clos_have_been_achie'] = 'The extent to which CLOs have been achieved';
$string['f_timeline'] = 'Timeline';
$string['f_title'] = 'Title';
$string['f_topic'] = 'Topic';
$string['f_tp_153'] = 'TP-153';
$string['f_tp_154'] = 'TP-154';
$string['f_traditional_classroom'] = 'Traditional classroom';
$string['f_tutorial'] = 'Tutorial';
$string['f_type_of_requirements'] = 'Type of requirements';
$string['f_values_autonomy_and_responsibility'] = 'Values, Autonomy, and Responsibility';
$string['f_write_each_plo_once_here_course_specific'] = 'Write each PLO once here; course specifications then pick these codes from a drop-down.';
$string['faculty'] = 'Faculty';
$string['fe_actions'] = 'Actions';
$string['fe_additem'] = 'Add {$a} item';
$string['fe_addrow'] = 'Add row';
$string['fe_addvalue'] = 'Add "{$a}"';
$string['fe_applies'] = 'Applies';
$string['fe_approvalnote'] = 'Completed by the approver (council/committee, reference number and date) when the form is approved.';
$string['fe_att_and'] = ' and ';
$string['fe_att_evidence'] = 'Moodle evidence';
$string['fe_att_from'] = 'From Moodle: {$a->achieved} of {$a->students} students achieved this CLO, based on {$a->basis}.';
$string['fe_att_outcomes'] = '{$a} outcome rating item(s)';
$string['fe_att_questions'] = '{$a->n} quiz question(s) tagged CLO {$a->code}';
$string['fe_basisbanner'] = 'is where this form starts from. Answers copied from it are marked: change what is different, or click "Still correct".';
$string['fe_belowtarget'] = '{$a} – below target';
$string['fe_calcgrades'] = 'Calculate from the Moodle gradebook (course total)';
$string['fe_calcreplace'] = 'Replace the numbers with those calculated from the gradebook?';
$string['fe_calctitle'] = 'Calculate from the gradebook';
$string['fe_carrycount'] = '{$a->carried} to check · {$a->checked} checked · {$a->updated} updated';
$string['fe_change'] = 'Change since the previous cycle';
$string['fe_checkactivities'] = 'Check which activities assess each CLO';
$string['fe_checkedsame'] = 'Checked (same as {$a})';
$string['fe_choose'] = 'Choose...';
$string['fe_chooseortype'] = 'Choose from the list or type...';
$string['fe_clicktochoose'] = 'Click to choose...';
$string['fe_clicktochoosesearch'] = 'Click to choose or type to search...';
$string['fe_clocode'] = 'CLO {$a}';
$string['fe_complete'] = 'Complete';
$string['fe_copiedfrom'] = 'Copied from {$a}';
$string['fe_earliercycle'] = 'an earlier cycle';
$string['fe_fixitems'] = 'Please complete these items before submitting:';
$string['fe_fromcheck'] = 'From {$a} – please check';
$string['fe_frommoodle'] = 'From Moodle';
$string['fe_gradebook'] = 'Gradebook';
$string['fe_lettergrades'] = 'Students with a letter grade: {$a}.';
$string['fe_lettergradesof'] = 'Students with a letter grade: {$a->n} of {$a->started} starting the course.';
$string['fe_linked'] = 'Linked to Moodle outcome';
$string['fe_linkedtitle'] = 'The Course Report calculates the actual level of this CLO from this Moodle outcome.';
$string['fe_manual'] = 'Enter manually';
$string['fe_manualgrades'] = 'Entered manually: type the number of students for each grade.';
$string['fe_matrixempty'] = 'Add PLOs in section B and courses in section C.2 - the matrix is built automatically from them.';
$string['fe_moveup'] = 'Move up';
$string['fe_musttotal'] = '{$a->label} must total {$a->total} (currently {$a->now}).';
$string['fe_noclos'] = 'No CLOs - use the button above to load them.';
$string['fe_nogradebook'] = 'No gradebook data available.';
$string['fe_nogradeitems'] = 'This course has no gradebook items.';
$string['fe_nooptions'] = 'No options available';
$string['fe_nooutcomes'] = 'This course has no Moodle Outcomes.';
$string['fe_noprev'] = 'No Course Report from an earlier cycle yet: the "Previous cycle" column will fill in next year.';
$string['fe_nothing'] = 'Nothing was found in Moodle to import for this table.';
$string['fe_nothing_aprbelow'] = 'Every PLO below target already has an action.';
$string['fe_nothing_belowtarget'] = 'Every CLO below target already has an action.';
$string['fe_nothing_prevplan'] = 'No improvement plan was found in an earlier Course Report of this course.';
$string['fe_nothingtitle'] = 'Nothing to import';
$string['fe_notmet'] = '{$a} – not met';
$string['fe_openit'] = 'Open it';
$string['fe_optional'] = 'Optional';
$string['fe_pickcourse'] = 'Pick a course...';
$string['fe_prevnote'] = '"Previous cycle" compares each CLO with the Course Report for {$a->cycle} ({$a->status}).';
$string['fe_progress'] = '{$a}% of required items complete';
$string['fe_remove'] = 'Remove';
$string['fe_removerow'] = 'Remove row';
$string['fe_replace'] = 'Replace';
$string['fe_replacerows'] = 'Replace the rows already in this table?';
$string['fe_replacetitle'] = 'Replace the rows?';
$string['fe_required'] = 'Required';
$string['fe_requireditems'] = '{$a->done} of {$a->req} required items';
$string['fe_reviewernote'] = 'Reviewer note:';
$string['fe_sections'] = 'Form sections';
$string['fe_setupoutcomes'] = 'Set up CLO outcomes in this course from the Course Specification';
$string['fe_src_course'] = 'Course details & topics';
$string['fe_src_course_help'] = 'Course code, title, description and topics from the course sections.';
$string['fe_src_grades'] = 'Gradebook';
$string['fe_src_grades_help'] = 'Assessment activities and weights, student numbers and the grade distribution.';
$string['fe_src_outcomes'] = 'Moodle Outcomes';
$string['fe_src_outcomes_help'] = 'CLO text from Moodle Outcomes and CLO actual levels calculated from outcome grades.';
$string['fe_srchead'] = 'Where should the data come from?';
$string['fe_srchelp'] = 'Choose "Enter manually" for anything this course does not keep in Moodle.';
$string['fe_startblank'] = 'Start with a blank form instead';
$string['fe_stillcorrect'] = 'Still correct';
$string['fe_submit'] = 'Submit';
$string['fe_submitconfirm'] = 'Submit this form for review? You will not be able to edit it while it is under review.';
$string['fe_submittitle'] = 'Submit for review';
$string['fe_throughout'] = 'Throughout the semester';
$string['fe_tocheck'] = '{$a} to check';
$string['fe_typeenter'] = 'Type and press Enter...';
$string['fe_unchecked'] = '{$a} answer(s) copied from the previous version have not been checked yet.';
$string['fe_unlink'] = 'unlink';
$string['fe_updatedsince'] = 'Updated since {$a}';
$string['fe_useoutcome'] = 'Use a Moodle outcome';
$string['fe_useoutcomedots'] = 'Use a Moodle outcome...';
$string['fe_val_aprfollowup'] = 'Follow-up of last year\'s plan: give the status of action {$a}';
$string['fe_val_devplan'] = 'Program Development Plan: add an action for {$a} (below target)';
$string['fe_val_followup'] = 'Follow-up of the previous plan: give the status of action {$a}';
$string['fe_val_improvement'] = 'Course Improvement Plan: add an action for CLO {$a} (below target)';
$string['fe_val_table'] = 'table';
$string['fe_val_total'] = 'total must be {$a->total} (now {$a->now})';
$string['fe_week'] = 'Week {$a}';
$string['fo_assessment'] = 'Assessment';
$string['fo_assessment_quality'] = 'Assessment quality';
$string['fo_branch'] = 'Branch';
$string['fo_college'] = 'College';
$string['fo_course_quality'] = 'Course quality';
$string['fo_curriculum'] = 'Curriculum';
$string['fo_data_collection_for_kpis'] = 'Data collection for KPIs';
$string['fo_department'] = 'Department';
$string['fo_elective'] = 'Elective';
$string['fo_employer_survey'] = 'Employer survey';
$string['fo_external_reviewer'] = 'External reviewer';
$string['fo_faculty_development'] = 'Faculty development';
$string['fo_faculty_shortage_in_some_specialties'] = 'Faculty shortage in some specialties';
$string['fo_first_semester'] = 'First semester';
$string['fo_focus_groups'] = 'Focus groups';
$string['fo_full_academic_year'] = 'Full academic year';
$string['fo_graduate_survey'] = 'Graduate survey';
$string['fo_i'] = 'I';
$string['fo_implemented'] = 'Implemented';
$string['fo_in_progress'] = 'In progress';
$string['fo_infrastructure_and_facilities'] = 'Infrastructure and facilities';
$string['fo_institution'] = 'Institution';
$string['fo_kpi_performance'] = 'KPI performance';
$string['fo_learning_resources'] = 'Learning resources';
$string['fo_learning_resources_need_updating'] = 'Learning resources need updating';
$string['fo_limited_clinical_training_sites'] = 'Limited clinical training sites';
$string['fo_m'] = 'M';
$string['fo_main_campus'] = 'Main campus';
$string['fo_new'] = 'New';
$string['fo_next_academic_year'] = 'Next academic year';
$string['fo_none_this_year'] = 'None this year';
$string['fo_not_implemented'] = 'Not implemented';
$string['fo_others'] = 'Others';
$string['fo_p'] = 'P';
$string['fo_partially_implemented'] = 'Partially implemented';
$string['fo_plo_attainment'] = 'PLO attainment';
$string['fo_program'] = 'Program';
$string['fo_program_evaluation_survey'] = 'Program evaluation survey';
$string['fo_required'] = 'Required';
$string['fo_second_semester'] = 'Second semester';
$string['fo_student_course_evaluation_surveys'] = 'Student course evaluation surveys';
$string['fo_student_preparedness'] = 'Student preparedness';
$string['fo_student_support'] = 'Student support';
$string['fo_track'] = 'Track';
$string['fo_university'] = 'University';
$string['fo_updated'] = 'Updated';
$string['fo_yes_all_topics_were_covered'] = 'Yes, all topics were covered';
$string['formtype'] = 'Form type';
$string['gd_grades'] = 'Grades';
$string['gd_percentage'] = 'Percentage';
$string['gd_statuses'] = 'Status Distributions';
$string['gd_students'] = 'Number of Students';
$string['generate'] = 'Create tasks';
$string['generated'] = '{$a} task(s) created.';
$string['history'] = 'History';
$string['hs_assign'] = 'Assign tasks';
$string['hs_banner'] = 'The NCAAA Hub is not set up yet. It takes about two minutes.';
$string['hs_banner_go'] = 'Set it up now';
$string['hs_c_approvers'] = 'Approvers';
$string['hs_c_course'] = 'Hub course';
$string['hs_c_course_no'] = 'Not set up yet. Fill in part 1 below.';
$string['hs_c_cron'] = 'Moodle cron (needed for the automatic reminders)';
$string['hs_c_cron_last'] = 'Last ran {$a} ago.';
$string['hs_c_cron_never'] = 'Has not run recently. Ask your server administrator to schedule it.';
$string['hs_c_lists'] = 'Drop-down lists';
$string['hs_c_more'] = 'and {$a} more';
$string['hs_c_nobody'] = 'Nobody yet. Add them in part 2 below.';
$string['hs_c_outcomes'] = 'Moodle Outcomes (optional)';
$string['hs_c_outcomes_off'] = 'Off: only quiz evidence and typed results are used for CLOs.';
$string['hs_c_outcomes_on'] = 'On: teachers can rate CLOs on activities. Quiz evidence works either way.';
$string['hs_c_programs'] = '{$a} program(s) in the list of programs.';
$string['hs_c_reviewers'] = 'Reviewers';
$string['hs_c_spec'] = 'An approved Program Specification';
$string['hs_c_spec_n'] = '{$a} approved. Course Specifications take their PLOs from it, and the KPI tracker its KPIs.';
$string['hs_c_tasks'] = 'Tasks assigned to faculty';
$string['hs_c_tasks_n'] = '{$a} task(s). Faculty teaching a course also see its forms without a task.';
$string['hs_coursesummary'] = 'NCAAA Course Specifications, Course Reports, Program Specifications and Annual Program Reports: tasks, review and approval.';
$string['hs_defaultname'] = 'NCAAA Hub';
$string['hs_done_course'] = '"{$a}" is now the NCAAA Hub.';
$string['hs_done_created'] = 'Created the course "{$a}" and made it the NCAAA Hub.';
$string['hs_done_people'] = '{$a->role}: {$a->added} added, {$a->removed} removed.';
$string['hs_edit'] = 'Change';
$string['hs_existing'] = 'Course';
$string['hs_h_course'] = '1. The hub course';
$string['hs_h_options'] = '3. Options';
$string['hs_h_people'] = '2. Who reviews and approves';
$string['hs_i_course'] = 'Faculty do not need to be enrolled in it: they reach their forms through their tasks and the courses they teach.';
$string['hs_i_people'] = 'Search by name or email. Each person is enrolled in the hub with a ready-made NCAAA role. Remove someone to take the role away.';
$string['hs_intro'] = 'The NCAAA Hub is one Moodle course where faculty find their NCAAA forms and where reviewers and approvers follow, review and approve them. Fill in the three parts below and save: the plugin creates the course and the roles, and enrols the people for you.';
$string['hs_mode'] = 'Hub course';
$string['hs_mode_existing'] = 'Use a course I already have';
$string['hs_mode_keep'] = 'Keep the current hub: {$a}';
$string['hs_mode_new'] = 'Create a new course for me';
$string['hs_nobody'] = 'Nobody yet';
$string['hs_noprogramdocs'] = 'No Program Specification or Annual Program Report yet.';
$string['hs_open'] = 'Open';
$string['hs_openhub'] = 'Open the NCAAA Hub';
$string['hs_people_ncaaaapprover'] = 'Approvers (e.g. Dean)';
$string['hs_people_ncaaaapprover_help'] = 'Give the final approval, follow every task on the Tracking board, assign tasks and get the escalation messages.';
$string['hs_people_ncaaaprogram'] = 'Program coordinators';
$string['hs_people_ncaaaprogram_help'] = 'Write the Program Specification and the Annual Program Report, and enter the KPI values.';
$string['hs_people_ncaaareviewer'] = 'Reviewers (e.g. Vice Dean, Quality Unit)';
$string['hs_people_ncaaareviewer_help'] = 'Review submitted forms (endorse or return them), follow every task on the Tracking board, assign tasks and get the weekly summary.';
$string['hs_programdocs'] = 'Program documents';
$string['hs_ready'] = 'Ready to use: {$a->done} of {$a->all} done';
$string['hs_redirect_text'] = 'Opening the hub course goes straight to the NCAAA Hub';
$string['hs_remind_text'] = 'Remind faculty before and after due dates, and send the weekly summary and escalations';
$string['hs_save'] = 'Save the NCAAA Hub';
$string['hs_short'] = 'Hub set-up';
$string['hs_shortnametaken'] = 'A course already uses this short name. Choose another, or use that course instead.';
$string['hs_start'] = 'Start one';
$string['hs_title'] = 'Set up the NCAAA Hub';
$string['hs_view'] = 'View';
$string['hubcourse'] = 'NCAAA hub course';
$string['hubcourse_desc'] = 'Short name (or ID) of the one course where all faculty find their NCAAA tasks and where the Dean / Vice Dean track and review them. In that course, give the reviewing roles local/ncaaaforms:review / approve / managetasks (Participants > Permissions); they then apply to every course form.';
$string['hubredirect'] = 'Open NCAAA Forms directly from the hub course';
$string['hubredirect_desc'] = 'When on, opening the NCAAA hub course takes everyone straight to the NCAAA Forms page (My tasks / Tracking board) instead of the course page. Teachers who can edit the course get a "Course page" button to reach the normal course page.';
$string['hubtitle'] = 'NCAAA Forms';
$string['includesubcats'] = 'Include sub-categories';
$string['institution'] = 'Institution name';
$string['institution_desc'] = 'Shown on every form and export. Leave empty to use the site name.';
$string['invalidaction'] = 'This action is not available for this form in its current status.';
$string['invaliddata'] = 'The form data could not be read. Please try again.';
$string['invalidformtype'] = 'Unknown form type.';
$string['kpi_actual'] = 'Actual {$a}';
$string['kpi_analysis'] = 'Note';
$string['kpi_benchmark'] = 'Benchmark';
$string['kpi_intro'] = 'Enter each year\'s actual value of the program\'s KPIs (defined in its approved Program Specification). Moodle suggests values it can work out from the Course Reports. These values feed section C.3 of the Annual Program Report.';
$string['kpi_met'] = 'Met';
$string['kpi_nodefs'] = 'The approved Program Specification of this program has no KPIs yet (section on Key Performance Indicators).';
$string['kpi_notmet'] = 'Not met';
$string['kpi_previous'] = 'Previous year';
$string['kpi_saved'] = 'KPI values saved.';
$string['kpi_src_class'] = 'Average class size in {$a} Course Report(s)';
$string['kpi_src_completion'] = 'Students completing ÷ starting, {$a} Course Report(s)';
$string['kpi_src_p01'] = '{$a->met} of {$a->n} KPIs met';
$string['kpi_stat_entered'] = 'KPIs with a value for {$a}';
$string['kpi_stat_met'] = 'KPIs meeting their target';
$string['kpi_target'] = 'Target';
$string['kpi_title'] = 'KPI tracker';
$string['kpi_use'] = 'Use {$a}';
$string['kpicsv_analysis'] = 'Analysis';
$string['kpicsv_benchmark'] = 'Benchmark';
$string['kpicsv_code'] = 'KPI code';
$string['kpicsv_kpi'] = 'KPI';
$string['kpicsv_met'] = 'Met';
$string['kpicsv_notmet'] = 'Not met';
$string['kpicsv_previous'] = 'Previous year';
$string['kpicsv_status'] = 'Status';
$string['kpicsv_target'] = 'Target';
$string['letters'] = 'Letter grade boundaries';
$string['letters_desc'] = 'Used to calculate the Course Report grade distribution from the course total (percentage). Format: Letter=minimum %, separated by commas. The D boundary is used as the pass mark.';
$string['list_academicyears'] = 'Academic years';
$string['list_assessmentmethods'] = 'Assessment methods';
$string['list_assessmenttypes'] = 'Assessment activities';
$string['list_assessors'] = 'Course quality assessors';
$string['list_clocomments'] = 'Comments on CLO assessment results';
$string['list_clorecommendations'] = 'CLO recommendations';
$string['list_colleges'] = 'Colleges';
$string['list_compensatingactions'] = 'Compensating actions';
$string['list_councils'] = 'Approving councils / committees';
$string['list_counseling'] = 'Student counseling services';
$string['list_departments'] = 'Departments';
$string['list_electronicmaterials'] = 'Electronic materials';
$string['list_evalareas'] = 'Program evaluation areas';
$string['list_evalmethods'] = 'Program evaluation methods';
$string['list_evalsources'] = 'Program evaluation sources';
$string['list_evaltimes'] = 'Evaluation / measurement times';
$string['list_facilities'] = 'Facilities';
$string['list_gradecomments'] = 'Comments on student grades';
$string['list_impact'] = 'Extent of impact on learning outcomes';
$string['list_improvementactions'] = 'Improvement plan - actions';
$string['list_improvementrecs'] = 'Improvement plan - recommendations';
$string['list_kpimethods'] = 'KPI measurement methods';
$string['list_kpis'] = 'Program KPIs (Code | KPI)';
$string['list_learningresources'] = 'Program learning resources';
$string['list_levels'] = 'Levels / Years';
$string['list_locations'] = 'Program locations';
$string['list_monitoring'] = 'Procedures to monitor courses taught by other departments';
$string['list_neededsupport'] = 'Improvement plan - needed support';
$string['list_notcoveredreasons'] = 'Reasons for topics not covered';
$string['list_orientation'] = 'Guidance and orientation programs';
$string['list_otheractivities'] = 'Other contact activities (specify)';
$string['list_otherequipment'] = 'Other equipment';
$string['list_othermaterials'] = 'Other learning materials';
$string['list_professions'] = 'Professions / jobs';
$string['list_programfacilities'] = 'Program facilities and equipment';
$string['list_programs'] = 'Programs';
$string['list_qualificationlevels'] = 'Qualification levels';
$string['list_qualitymethods'] = 'Course quality assessment methods';
$string['list_safety'] = 'Healthy and safe learning environment procedures';
$string['list_sectors'] = 'Occupational / professional sectors';
$string['list_semesters'] = 'Semesters';
$string['list_specialsupport'] = 'Special support';
$string['list_teachingstrategies'] = 'Teaching strategies';
$string['list_technology'] = 'Technology equipment';
$string['listdefaults_academicyears'] = '2025-2026
2026-2027
2027-2028
2028-2029';
$string['listdefaults_assessmentmethods'] = 'MCQ written exam
Short answer questions (SAQ)
Modified essay questions (MEQ)
OSCE
OSPE
Practical / lab exam
Mini-CEX
DOPS
Case presentation
Oral exam / viva
Written assignment / report
Project
Oral presentation
Portfolio / logbook
Reflective writing
Online quiz
Peer assessment
Direct observation checklist
Progress test';
$string['listdefaults_assessmenttypes'] = 'Quiz
Midterm exam
Final exam
Written assignment
Group project
Oral presentation
OSCE
Practical exam
Lab report
Portfolio
Continuous assessment
Essay
Oral test';
$string['listdefaults_assessors'] = 'Students
Faculty
Program Leaders
Peer Reviewers
Course Coordinator
Quality Assurance Unit
External reviewers';
$string['listdefaults_clocomments'] = 'Target achieved
Target exceeded
Target partially achieved
Target not achieved - review teaching strategy
Target not achieved - review assessment items
Insufficient assessment data for this CLO';
$string['listdefaults_clorecommendations'] = 'Maintain current teaching and assessment strategies
Revise teaching strategies for CLOs not achieved
Add formative assessments for weak CLOs
Improve alignment of assessment items with CLOs
Review the exam blueprint
Increase practical / clinical exposure
Provide remedial sessions for low achievers
Update learning resources
Faculty development on assessment';
$string['listdefaults_colleges'] = 'College of Medicine and Health Sciences
College of Graduate Studies';
$string['listdefaults_compensatingactions'] = 'Covered through self-directed learning on Moodle
Make-up session scheduled
Recorded lecture provided
Will be covered in the next course
Assignment given
Integrated into another topic
No action required';
$string['listdefaults_councils'] = 'Department Council
Curriculum Committee
Quality Assurance Committee
College Council
Academic Council
University Council';
$string['listdefaults_counseling'] = 'Academic advising
Career counseling
Psychological counseling
Social support services
Mentorship program';
$string['listdefaults_departments'] = 'Anatomy
Physiology
Biochemistry
Microbiology, Immunology and Infectious Diseases
Pathology
Pharmacology and Therapeutics
Family and Community Medicine
Internal Medicine
Surgery
Pediatrics
Obstetrics and Gynecology
Psychiatry
Medical Education
Molecular Medicine
Nursing
E-Learning Unit';
$string['listdefaults_electronicmaterials'] = 'Moodle course page
Online library databases (e.g., ClinicalKey, UpToDate, PubMed)
Recorded lectures
E-books
Online videos and tutorials
Virtual patient cases
Online self-assessment quizzes';
$string['listdefaults_evalareas'] = 'Leadership
Effectiveness of teaching
Effectiveness of assessment
Learning resources
Student services
Partnerships
Graduates\' attributes';
$string['listdefaults_evalmethods'] = 'Surveys
Interviews
Focus groups
Site visits
Document review
KPI analysis';
$string['listdefaults_evalsources'] = 'Students
Graduates
Alumni
Faculty
Program leaders
Administrative staff
Employers
Independent reviewers';
$string['listdefaults_evaltimes'] = 'Beginning of each semester
End of each semester
End of the academic year
Every two years
Every program cycle';
$string['listdefaults_facilities'] = 'Lecture halls / classrooms
Tutorial rooms
Laboratories
Clinical skills lab
Simulation center
Library
Hospital / clinical training sites
Computer lab
Anatomy dissection hall / museum';
$string['listdefaults_gradecomments'] = 'Grade distribution is within the expected range
High proportion of A+/A grades
High failure rate compared with previous offerings
Results comparable to the previous offering
Results improved compared to the previous offering
Results declined compared to the previous offering
Low student attendance affected results
Exam difficulty level affected results
New teaching strategies had a positive effect
Changes in assessment methods affected results
Students\' prior preparation was insufficient';
$string['listdefaults_impact'] = 'None
Low
Medium
High';
$string['listdefaults_improvementactions'] = 'Introduce active learning sessions
Revise the exam blueprint
Add formative quizzes on Moodle
Update references
Conduct item analysis
Increase simulation sessions
Peer review of teaching
Provide remedial sessions';
$string['listdefaults_improvementrecs'] = 'Improve CLO attainment
Enhance student engagement
Update course content
Improve assessment quality
Strengthen clinical training
Improve learning resources
Reduce failure rate';
$string['listdefaults_kpimethods'] = 'Survey
Student information system data
HR records
Research office records
Exam results analysis
Operational plan review';
$string['listdefaults_kpis'] = 'KPI-P-01 | Percentage of achieved indicators of the program operational plan objectives
KPI-P-02 | Students\' evaluation of the quality of learning experience in the program
KPI-P-03 | Students\' evaluation of the quality of the courses
KPI-P-04 | Completion rate
KPI-P-05 | First-year students retention rate
KPI-P-06 | Students\' performance in the professional and/or national examinations
KPI-P-07 | Graduates\' employability and enrolment in postgraduate programs
KPI-P-08 | Average number of students in the class
KPI-P-09 | Employers\' evaluation of the program graduates\' proficiency
KPI-P-10 | Students\' satisfaction with the offered services
KPI-P-11 | Ratio of students to teaching staff
KPI-P-12 | Percentage of teaching staff distribution
KPI-P-13 | Proportion of teaching staff leaving the program
KPI-P-14 | Percentage of publications of faculty members
KPI-P-15 | Rate of published research per faculty member
KPI-P-16 | Citations rate in refereed journals per faculty member';
$string['listdefaults_learningresources'] = 'Textbooks and references
E-learning resources (Moodle)
Online library databases
Web-based resources
Simulation resources
Clinical training sites';
$string['listdefaults_levels'] = 'Year 1
Year 2
Year 3
Year 4
Year 5
Year 6';
$string['listdefaults_locations'] = 'Main campus, Manama, Kingdom of Bahrain';
$string['listdefaults_monitoring'] = 'Course specifications reviewed by program committee
Course reports reviewed each semester
Student course evaluation surveys
Coordination meetings with service departments
Peer review of teaching';
$string['listdefaults_neededsupport'] = 'E-Learning Unit support
Faculty development workshop
Additional teaching staff
Funding / budget
Equipment / facilities
IT support
Assessment Unit support
None';
$string['listdefaults_notcoveredreasons'] = 'Public holiday / university closure
Time constraints
Faculty unavailability
Covered in another course
Curriculum revision
Facility / equipment unavailable
Clinical site unavailable';
$string['listdefaults_orientation'] = 'New student orientation week
Program handbook
Academic advising
Moodle LMS orientation
Library orientation
Clinical skills lab orientation
Peer mentoring';
$string['listdefaults_otheractivities'] = 'Clinical skills sessions
Simulation sessions
Clinical rotation
Seminars
Self-directed learning sessions
Field visits';
$string['listdefaults_otherequipment'] = 'Simulation manikins
Microscopes
Laboratory equipment
Clinical skills models
Personal protective equipment
Medical training devices';
$string['listdefaults_othermaterials'] = 'Lecture handouts
Laboratory manuals
Clinical skills checklists
Anatomical models
Simulation scenarios
Journal articles';
$string['listdefaults_professions'] = 'Physician
General practitioner
Medical resident
Registered nurse
Nurse educator
Researcher
Medical educator
Public health specialist';
$string['listdefaults_programfacilities'] = 'Library
Laboratories
Classrooms
Clinical skills lab
Simulation center
Teaching hospitals
Computer labs';
$string['listdefaults_programs'] = 'Doctor of Medicine (MD)
Bachelor of Science in Nursing (BSN)';
$string['listdefaults_qualificationlevels'] = 'Level 6 - Bachelor
Level 7 - Master / Higher diploma
Level 8 - Doctorate';
$string['listdefaults_qualitymethods'] = 'Direct
Indirect';
$string['listdefaults_safety'] = 'Laboratory safety rules
Infection control policy
Fire and emergency evacuation plan
Personal protective equipment
Occupational health services
Safety training for students';
$string['listdefaults_sectors'] = 'Public hospitals
Private hospitals
Primary health care centers
Academic institutions
Research centers
Military health services
Ministry of Health';
$string['listdefaults_semesters'] = 'First semester
Second semester
Summer semester
Full academic year';
$string['listdefaults_specialsupport'] = 'Remedial sessions for low achievers
Early warning system
Accessibility accommodations
Enrichment activities for gifted students
Research opportunities for talented students';
$string['listdefaults_teachingstrategies'] = 'Interactive lectures
Small-group tutorials
Problem-based learning (PBL)
Team-based learning (TBL)
Case-based learning
Laboratory / practical sessions
Clinical skills lab training
Simulation-based learning
Bedside teaching
Clinical rotations
Flipped classroom
E-learning activities (Moodle)
Self-directed learning
Seminars and presentations
Group projects
Role play
Reflective practice
Field visits';
$string['listdefaults_technology'] = 'Data projector
Smart board
Computers / laptops
Moodle LMS
Video conferencing (MS Teams / Zoom)
Audience response system
Specialized software
Internet / Wi-Fi';
$string['listreset'] = 'The list has been reset to its default values.';
$string['listsaved'] = 'The list has been saved.';
$string['loading'] = 'Loading form...';
$string['log_approve'] = 'Approved';
$string['log_basedon'] = 'Based on version {$a}';
$string['log_create'] = 'Created';
$string['log_endorse'] = 'Endorsed';
$string['log_newversion'] = 'New version started';
$string['log_return'] = 'Returned for revision';
$string['log_submit'] = 'Submitted';
$string['log_withdraw'] = 'Withdrawn';
$string['loop_needaction'] = 'Course Improvement Plan: add an action for CLO {$a} (below target).';
$string['loop_needfollowup'] = 'Follow-up of the previous plan: give the status of action {$a}.';
$string['managelists'] = 'Manage drop-down lists';
$string['managelists_help'] = 'Every drop-down menu and checkbox group in the NCAAA forms is fed from these lists. Changes apply to new selections; values already saved in forms are kept.';
$string['matrix_coursecode'] = 'Course code & No.';
$string['matrix_legend'] = '* Introduced (I), Practiced (P), Mastered (M)';
$string['matrix_nomapping'] = 'No mapping yet.';
$string['matrixempty'] = 'No mapping yet.';
$string['messageprovider:escalation'] = 'NCAAA tasks that stay overdue';
$string['messageprovider:reminder'] = 'Reminder about an NCAAA form task';
$string['messageprovider:reviewneeded'] = 'NCAAA form waiting for your review or approval';
$string['messageprovider:statuschanged'] = 'Your NCAAA form was returned or approved';
$string['messageprovider:summary'] = 'Weekly NCAAA summary for reviewers and approvers';
$string['missingrequired'] = 'Your changes were saved, but the form was not submitted because these items are missing:';
$string['msg_body'] = '{$a->title}

Status: {$a->status}
By: {$a->user}

{$a->comment}

Open the form: {$a->url}';
$string['msg_subject'] = 'NCAAA form {$a->status}: {$a->title}';
$string['mytasks'] = 'My tasks';
$string['ncaaaforms:approve'] = 'Approve NCAAA forms';
$string['ncaaaforms:edit'] = 'Create, edit and submit course NCAAA forms';
$string['ncaaaforms:editprogram'] = 'Create, edit and submit program specifications';
$string['ncaaaforms:managelists'] = 'Manage NCAAA form drop-down lists';
$string['ncaaaforms:managetasks'] = 'Assign NCAAA tasks, see the tracking board and send reminders';
$string['ncaaaforms:review'] = 'Review (endorse or return) NCAAA forms';
$string['ncaaaforms:view'] = 'View course NCAAA forms';
$string['new_coursereport'] = 'New Course Report (TP-154)';
$string['new_coursespec'] = 'New Course Specification (TP-153)';
$string['new_programreport'] = 'New Annual Program Report';
$string['new_programspec'] = 'New Program Specification';
$string['newversion'] = 'Start a new version';
$string['noassigned'] = 'No tasks have been assigned to you.';
$string['nodocs'] = 'No forms yet.';
$string['nohub'] = 'The NCAAA hub course is not configured. Set it in Site administration > Plugins > Local plugins > NCAAA Forms > Settings.';
$string['nospecs'] = 'No approved Course Specifications for this program yet.';
$string['notasks'] = 'No tasks match.';
$string['noteaching'] = 'You are not an editing teacher in any course.';
$string['noteditable'] = 'This form cannot be edited in its current status.';
$string['notstarted'] = 'Not started';
$string['oneperline'] = 'one item per line';
$string['overallcomment'] = 'Overall comment to the author';
$string['overdue'] = 'Overdue';
$string['pdf_approvedby'] = 'Approved by {$a}';
$string['pdf_approvedbyon'] = 'Approved by {$a->council} on {$a->date}';
$string['pdf_coversub_bachelor'] = '—  (Bachelor)';
$string['pdf_coversub_year'] = '—  Academic Year {$a}';
$string['pdf_notapproved'] = 'Not yet approved (status: {$a}).';
$string['pdf_statusline'] = 'Status: {$a->status}   |   Version {$a->version}';
$string['plo_approvedonly'] = 'Approved reports only';
$string['plo_card_courses'] = '{$a->met} of {$a->n} course(s) at target';
$string['plo_card_gaps'] = 'Expected but not assessed in: {$a}';
$string['plo_card_none'] = 'No CLO results yet';
$string['plo_expected'] = 'Level expected by the program mapping matrix';
$string['plo_g_k'] = 'Knowledge';
$string['plo_g_s'] = 'Skills';
$string['plo_g_v'] = 'Values';
$string['plo_gap'] = 'Gap';
$string['plo_gap_help'] = 'The mapping matrix expects this course to address this PLO (level {$a}), but no CLO in its Course Report is aligned with it.';
$string['plo_heatmap'] = 'Courses x PLOs';
$string['plo_intro'] = 'CLO results from the program\'s Course Reports, rolled up into its Program Learning Outcomes. Each cell is the average actual level of the course\'s CLOs aligned with that PLO; the small letter is the level the program\'s mapping matrix expects (I, P or M).';
$string['plo_latest'] = 'Latest report of each course';
$string['plo_leg_below'] = 'Below target';
$string['plo_leg_exp'] = 'I / P / M = level expected by the mapping matrix';
$string['plo_leg_gap'] = 'Expected but not assessed';
$string['plo_leg_met'] = 'At or above target';
$string['plo_leg_near'] = 'Within 10 points of target';
$string['plo_noprograms'] = 'No approved Program Specification yet. PLOs come from approved Program Specifications.';
$string['plo_noreport'] = 'No Course Report yet';
$string['plo_program'] = 'Program';
$string['plo_programavg'] = 'Program average';
$string['plo_show'] = 'Show';
$string['plo_stat_evidence'] = 'PLOs with evidence from Course Reports';
$string['plo_stat_met'] = 'PLOs at or above the {$a}% target';
$string['plo_stat_reports'] = 'Courses with a Course Report';
$string['plo_target'] = 'Target {$a}%';
$string['plo_title'] = 'PLO attainment';
$string['plo_year'] = 'Academic year';
$string['plocsv_average'] = 'Average across courses';
$string['plocsv_code'] = 'Course code';
$string['plocsv_cycle'] = 'Report cycle';
$string['plocsv_gap'] = 'GAP ({$a})';
$string['plocsv_noreport'] = 'No report';
$string['plocsv_program'] = 'Program';
$string['plocsv_title'] = 'Course title';
$string['pluginname'] = 'NCAAA Forms';
$string['print'] = 'Print / PDF';
$string['privacy:metadata:doc'] = 'NCAAA forms written by users.';
$string['privacy:metadata:doc:data'] = 'The content of the form.';
$string['privacy:metadata:doc:timemodified'] = 'When the form was last changed.';
$string['privacy:metadata:doc:userid'] = 'The author of the form.';
$string['privacy:metadata:doc:usermodified'] = 'The user who last changed the form.';
$string['privacy:metadata:kpi'] = 'KPI values entered for a program and year.';
$string['privacy:metadata:kpi:timemodified'] = 'When the values were last entered.';
$string['privacy:metadata:kpi:usermodified'] = 'The user who last entered the values.';
$string['privacy:metadata:log'] = 'Workflow actions taken on NCAAA forms.';
$string['privacy:metadata:log:action'] = 'The action taken.';
$string['privacy:metadata:log:logcomment'] = 'The comment given with the action.';
$string['privacy:metadata:log:timecreated'] = 'When the action was taken.';
$string['privacy:metadata:log:userid'] = 'The user who took the action.';
$string['privacy:metadata:task'] = 'NCAAA form tasks assigned to users.';
$string['privacy:metadata:task:createdby'] = 'The user who created the task.';
$string['privacy:metadata:task:cycle'] = 'The review cycle of the task.';
$string['privacy:metadata:task:duedate'] = 'The due date of the task.';
$string['privacy:metadata:task:formtype'] = 'The form the user was asked to fill in.';
$string['privacy:metadata:task:lastreminder'] = 'When the user was last reminded about the task.';
$string['privacy:metadata:task:timecreated'] = 'When the task was created.';
$string['privacy:metadata:task:userid'] = 'The faculty member assigned the task.';
$string['qthreshold'] = 'Quiz evidence: pass mark for a CLO (%)';
$string['qthreshold_desc'] = 'Quiz questions tagged "CLO 1.1", "CLO 2.3"... count as evidence for that CLO. A student achieves the CLO on a quiz when they score at least this % on its CLO questions (best finished attempt). Quiz evidence and CLO ratings are averaged per student.';
$string['rem_daysover'] = '{$a} day(s) overdue';
$string['remind'] = 'Remind';
$string['remind_body'] = 'Reminder: please complete and submit the {$a->form} for {$a->course} ({$a->cycle}).

Due date: {$a->due}

Open your NCAAA tasks: {$a->url}';
$string['remind_subject'] = 'Reminder: {$a->form} - {$a->course} (due {$a->due})';
$string['remindbefore'] = 'First reminder (days before the due date)';
$string['reminded'] = '{$a} reminder(s) sent.';
$string['reminderssent'] = 'Reminded {$a}';
$string['remindhead'] = 'Automatic reminders';
$string['remindselected'] = 'Send reminder to selected';
$string['resetdefaults'] = 'Reset to defaults';
$string['returnedwith'] = 'Returned for revision:';
$string['review'] = 'Review';
$string['reviewernote'] = 'Reviewer note';
$string['reviewernote_placeholder'] = 'Optional note for this section (shown to the author)';
$string['reviewpanel'] = 'Review this form';
$string['reviewpanel_help'] = 'You can add a note under any section below; notes are shown to the author on that section when the form is returned.';
$string['role_ncaaaapprover'] = 'NCAAA Approver';
$string['role_ncaaaapprover_desc'] = 'Approves NCAAA forms and manages tasks in the NCAAA Hub (created by NCAAA Forms).';
$string['role_ncaaaprogram'] = 'NCAAA Program Coordinator';
$string['role_ncaaaprogram_desc'] = 'Writes the Program Specification, the Annual Program Report and the KPI values (created by NCAAA Forms).';
$string['role_ncaaareviewer'] = 'NCAAA Reviewer';
$string['role_ncaaareviewer_desc'] = 'Reviews NCAAA forms in the NCAAA Hub (created by NCAAA Forms).';
$string['saveandsubmit'] = 'Submit for review';
$string['saved'] = 'Draft saved.';
$string['savedraft'] = 'Save draft';
$string['seeabove'] = 'see "Assigned to me"';
$string['settings'] = 'Settings';
$string['setup_activity'] = 'Graded activity';
$string['setup_apply'] = 'Create outcomes and save links';
$string['setup_clo'] = 'Course Learning Outcome';
$string['setup_closfrom'] = 'From {$a}.';
$string['setup_closhead'] = 'CLOs from the Course Specification';
$string['setup_code'] = 'Code';
$string['setup_done'] = 'Done: {$a->outcomes} outcome(s) created, {$a->linked} link(s) added, {$a->unlinked} removed.';
$string['setup_enableoutcomes'] = 'Enable outcomes now';
$string['setup_exists'] = 'Already in Moodle';
$string['setup_gridhead'] = 'Which activities assess which CLO?';
$string['setup_gridintro'] = 'Tick a box when the activity assesses the CLO. "Suggest" ticks boxes where the activity name matches the CLO\'s assessment methods (for example OSCE, exam, practical); check the suggestions before saving. Unticking removes the CLO from the activity unless students have already been rated on it.';
$string['setup_gridneedsoutcomes'] = 'Outcomes are not enabled on this site, so CLO ratings on activities are not available. You can still tag quiz questions with CLOs below.';
$string['setup_intro'] = 'Turn the CLOs of this course\'s Course Specification into Moodle Outcomes and link each one to the activities that assess it. Teachers then rate the CLOs when they grade, and the Course Report calculates every CLO\'s actual level automatically.';
$string['setup_kept'] = '{$a} link(s) were kept because students have already been rated on them.';
$string['setup_methods'] = 'Assessment methods';
$string['setup_moodleoutcome'] = 'Moodle outcome';
$string['setup_next1'] = 'When grading an assignment or quiz, give each linked CLO a rating (Not achieved, Partially achieved, Achieved, Exceeded) next to the grade.';
$string['setup_next2'] = 'Or rate the CLOs for the whole class in the Gradebook (Grader report)';
$string['setup_next3'] = 'Follow progress in the Outcomes report';
$string['setup_next4'] = 'At the end of the semester, start the Course Report: each CLO\'s actual level is the % of students who achieved it, from the CLO ratings and the CLO-tagged quiz questions together.';
$string['setup_nexthead'] = 'Next steps';
$string['setup_noactivities'] = 'This course has no graded activities yet. Add the assessments (quizzes, assignments, OSCE and so on) first.';
$string['setup_noquestions'] = 'This quiz has no fixed questions (random questions cannot be tagged here; tag them in the question bank).';
$string['setup_noquizzes'] = 'This course has no quizzes yet.';
$string['setup_nospec'] = 'This course has no Course Specification yet. Write one first: its CLOs are what this page sets up in Moodle.';
$string['setup_nquestions'] = '{$a} question(s)';
$string['setup_outcomedesc'] = 'Course Learning Outcome {$a->code}, aligned with PLO(s) {$a->plos}. Created from the NCAAA Course Specification.';
$string['setup_outcomesoff'] = 'Outcomes are switched off on this site (Site administration > General > Advanced features > Enable outcomes).';
$string['setup_pickquiz'] = 'Quiz';
$string['setup_qhead'] = 'CLOs in quiz questions';
$string['setup_qintro'] = 'Tag quiz questions with the CLO they assess. In the Course Report, a student achieves a CLO when they score at least {$a}% on its questions; this is combined with any CLO ratings. The tags are ordinary question tags ("CLO 1.1"), so they can also be added in the question bank.';
$string['setup_qtagged'] = 'CLO tags saved on {$a} question(s).';
$string['setup_question'] = 'Question';
$string['setup_rated'] = 'rated';
$string['setup_savetags'] = 'Save CLO tags';
$string['setup_scaledesc'] = 'Rating used for Course Learning Outcomes. Achieved and Exceeded count as achieving the CLO.';
$string['setup_scaleitems'] = 'Not achieved,Partially achieved,Achieved,Exceeded';
$string['setup_specnotapproved'] = 'The Course Specification is not approved yet (status: {$a}). You can still set up the CLOs now; run this page again if they change.';
$string['setup_step1'] = 'Check the CLOs taken from the Course Specification.';
$string['setup_step2'] = 'Tick which graded activities assess each CLO.';
$string['setup_step3'] = 'Rate the CLOs when grading. The Course Report does the rest.';
$string['setup_suggest'] = 'Suggest from assessment methods';
$string['setup_suggested'] = '{$a} box(es) ticked from the assessment methods.';
$string['setup_title'] = 'Prepare course for NCAAA';
$string['setup_unassessed'] = 'CLOs not assessed by any activity yet: {$a}';
$string['setup_willcreate'] = 'Will be created';
$string['start'] = 'Start';
$string['startfromapproved'] = 'Update (from approved v{$a})';
$string['status_approved'] = 'Approved';
$string['status_draft'] = 'Draft';
$string['status_endorsed'] = 'Endorsed - awaiting approval';
$string['status_returned'] = 'Returned for revision';
$string['status_submitted'] = 'Submitted - awaiting review';
$string['submissions'] = 'Submissions';
$string['submissions_help'] = 'Every NCAAA form submitted in Moodle, from any course, whether or not it was assigned as a task. Use "Awaiting review or approval" to see what needs action.';
$string['submitted'] = 'The form has been submitted for review.';
$string['sum_body'] = 'Dear {$a->name},

NCAAA forms this week:
- Waiting for review: {$a->submitted}
- Endorsed, waiting for approval: {$a->endorsed}
- Approved in the last 7 days: {$a->approved}
- Overdue tasks: {$a->overdue}

Overdue tasks:
{$a->list}';
$string['sum_nooverdue'] = 'None - every task is on time.';
$string['sum_subject'] = 'NCAAA weekly summary: {$a->submitted} to review, {$a->endorsed} to approve, {$a->overdue} overdue';
$string['summaryday'] = 'Weekly summary for reviewers and approvers';
$string['summaryday_desc'] = 'Reviewers and approvers get a summary of forms waiting for them and overdue tasks on this day.';
$string['summaryday_off'] = 'Do not send';
$string['target'] = 'Default CLO target level (%)';
$string['target_desc'] = 'Pre-filled as the targeted level for each CLO in the Course Report.';
$string['task_sendreminders'] = 'Send NCAAA reminders, escalations and weekly summary';
$string['taskdeleted'] = 'Task deleted.';
$string['title'] = 'Title';
$string['toreview'] = 'Awaiting review or approval';
$string['total'] = 'Total';
$string['trackcsv_course'] = 'Course';
$string['trackcsv_cycle'] = 'Cycle';
$string['trackcsv_duedate'] = 'Due date';
$string['trackcsv_email'] = 'Email';
$string['trackcsv_faculty'] = 'Faculty';
$string['trackcsv_form'] = 'Form';
$string['trackcsv_lastupdate'] = 'Last update';
$string['trackcsv_notstarted'] = 'Not started';
$string['trackcsv_overdue'] = 'Overdue';
$string['trackcsv_status'] = 'Status';
$string['trackingboard'] = 'Tracking board';
$string['twostage'] = 'Two-stage review';
$string['twostage_desc'] = 'When on, a reviewer (e.g. Head of Department) endorses a submitted form before an approver (e.g. Quality / Dean) approves it. When off, an approver approves submitted forms directly.';
$string['type_coursereport'] = 'Course Report';
$string['type_coursespec'] = 'Course Specification';
$string['type_programreport'] = 'Annual Program Report';
$string['type_programspec'] = 'Program Specification';
$string['ui_apr_tag'] = 'APR';
$string['ui_course_instructor'] = 'Course Instructor';
$string['ui_program_name'] = 'Program Name';
$string['ui_table_of_contents'] = 'Table of Contents';
$string['ui_version'] = 'Version';
$string['val_achieved'] = 'Achieved';
$string['val_deniedentry'] = 'Denied Entry';
$string['val_fail'] = 'Fail';
$string['val_implemented'] = 'Implemented';
$string['val_incomplete'] = 'Incomplete';
$string['val_inprogress'] = 'In Progress';
$string['val_inprogress2'] = 'In progress';
$string['val_notachieved'] = 'Not achieved';
$string['val_notimplemented'] = 'Not implemented';
$string['val_partiallyimplemented'] = 'Partially implemented';
$string['val_pass'] = 'Pass';
$string['val_withdrawn'] = 'Withdrawn';
$string['weeks'] = 'Weeks in a semester';
$string['withdraw'] = 'Withdraw submission';
