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

namespace local_ncaaaforms;

/**
 * Form definitions mirroring the NCAAA templates.
 *
 * Field types: text, textarea, number, date, select, radio, checks (checkbox group),
 * multi (searchable drop-down with chips), combo (drop-down that also accepts typing),
 * table, gradedist, matrix, approval, speclinks.
 *
 * Table modes: fixed (fixed rows from the template), repeat (add/remove rows),
 * grouped (CLO / PLO domains, each with add/remove rows).
 *
 * Column types: text, textarea, number, select, multi, combo, checkbox, code (auto numbering),
 * pct (auto percentage), sum (auto sum of other columns), status (auto achieved / not achieved),
 * readonly, coursepick.
 *
 * Option sources: list:<key>, moodle:courses, moodle:teachers, moodle:sections, moodle:gradeitems,
 * moodle:outcomes, plos:<domain>, spec:topics, weeks, range:<from>:<to>, or a literal array.
 *
 * @package    local_ncaaaforms
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class schema {
    /** Form types. */
    public const TYPES = ['programspec', 'coursespec', 'coursereport', 'programreport'];

    /**
     * Get a form definition.
     *
     * @param string $type
     * @return array
     */
    public static function get(string $type): array {
        switch ($type) {
            case 'coursespec':
                return self::coursespec();
            case 'coursereport':
                return self::coursereport();
            case 'programspec':
                return self::programspec();
            case 'programreport':
                return self::programreport();
        }
        throw new \coding_exception('Unknown form type ' . $type);
    }

    /**
     * Whether a form type belongs to a course.
     *
     * @param string $type
     * @return bool
     */
    public static function is_course_form(string $type): bool {
        return !self::is_program_form($type);
    }

    /**
     * Whether a form type belongs to a program (not a course).
     *
     * @param string $type
     * @return bool
     */
    public static function is_program_form(string $type): bool {
        return in_array($type, ['programspec', 'programreport'], true);
    }

    /**
     * Course Specifications (TP-153).
     *
     * @return array
     */
    protected static function coursespec(): array {
        return [
            'title' => 'Course Specifications',
            'code' => 'TP-153',
            'sources' => ['course', 'grades', 'outcomes'],
            'sections' => [
                [
                    'key' => 'info', 'title' => 'Course Identification (cover page)',
                    'fields' => [
                        ['key' => 'course_title', 'label' => 'Course Code and Title', 'type' => 'text',
                            'auto' => 'coursecodetitle', 'source' => 'course', 'required' => true],
                        ['key' => 'program', 'label' => 'Program', 'type' => 'select', 'options' => 'list:programs',
                            'required' => true, 'width' => 'half'],
                        ['key' => 'department', 'label' => 'Department', 'type' => 'select',
                            'options' => 'list:departments', 'required' => true, 'width' => 'half'],
                        ['key' => 'college', 'label' => 'College', 'type' => 'select', 'options' => 'list:colleges',
                            'auto' => 'college', 'required' => true, 'width' => 'half'],
                        ['key' => 'institution', 'label' => 'Institution', 'type' => 'text', 'auto' => 'institution',
                            'readonly' => true, 'width' => 'half'],
                        ['key' => 'revision_date', 'label' => 'Last Revision Date', 'type' => 'date', 'auto' => 'today',
                            'required' => true, 'width' => 'half'],
                    ],
                ],
                [
                    'key' => 'a1', 'title' => 'A. General information - 1. Course Identification',
                    'dependson' => ['course_type_a'],
                    'fields' => [
                        ['key' => 'credit_hours', 'label' => '1. Credit hours', 'type' => 'select',
                            'options' => 'range:1:20', 'required' => true, 'width' => 'half'],
                        ['key' => 'level', 'label' => '3. Level/year at which this course is offered', 'type' => 'select',
                            'options' => 'list:levels', 'required' => true, 'width' => 'half'],
                        ['key' => 'course_type_a', 'label' => '2. Course type (A)', 'type' => 'checks',
                            'options' => ['University', 'College', 'Department', 'Track', 'Others'], 'required' => true],
                        ['key' => 'course_type_a_other', 'label' => 'Others - specify', 'type' => 'text',
                            'showif' => ['field' => 'course_type_a', 'has' => 'Others']],
                        ['key' => 'course_type_b', 'label' => '2. Course type (B)', 'type' => 'radio',
                            'options' => ['Required', 'Elective'], 'required' => true],
                        ['key' => 'description', 'label' => '4. Course General Description', 'type' => 'textarea',
                            'auto' => 'coursesummary', 'source' => 'course', 'required' => true,
                            'help' => 'Pre-filled from the Moodle course summary when course details come from Moodle.'],
                        ['key' => 'prerequisites', 'label' => '5. Pre-requirements for this course (if any)',
                            'type' => 'multi', 'options' => 'moodle:courses', 'width' => 'half',
                            'help' => 'Pick from the Moodle course list. Leave empty if none.'],
                        ['key' => 'corequisites', 'label' => '6. Co-requisites for this course (if any)',
                            'type' => 'multi', 'options' => 'moodle:courses', 'width' => 'half'],
                        ['key' => 'objectives', 'label' => '7. Course Main Objective(s)', 'type' => 'textarea',
                            'required' => true],
                    ],
                ],
                [
                    'key' => 'a2', 'title' => 'A. 2. Teaching mode (mark all that apply)',
                    'fields' => [
                        ['key' => 'teaching_mode', 'type' => 'table', 'mode' => 'fixed', 'rowheader' => 'Mode of Instruction',
                            'required' => true, 'totalrow' => true,
                            'rows' => [
                                ['label' => 'Traditional classroom'], ['label' => 'E-learning'],
                                ['label' => 'Hybrid - Traditional classroom'], ['label' => 'Hybrid - E-learning'],
                                ['label' => 'Distance learning'],
                            ],
                            'columns' => [
                                ['key' => 'used', 'label' => 'Applies', 'type' => 'checkbox'],
                                ['key' => 'hours', 'label' => 'Contact Hours', 'type' => 'number', 'total' => true,
                                    'enabledby' => 'used'],
                                ['key' => 'percent', 'label' => 'Percentage', 'type' => 'pct', 'pctof' => 'hours'],
                            ]],
                    ],
                ],
                [
                    'key' => 'a3', 'title' => 'A. 3. Contact Hours (based on the academic semester)',
                    'fields' => [
                        ['key' => 'contact_hours', 'type' => 'table', 'mode' => 'fixed', 'rowheader' => 'Activity',
                            'required' => true, 'totalrow' => true,
                            'rows' => [
                                ['label' => 'Lectures'], ['label' => 'Laboratory/Studio'], ['label' => 'Field'],
                                ['label' => 'Tutorial'], ['label' => 'Others (specify)'],
                            ],
                            'columns' => [
                                ['key' => 'hours', 'label' => 'Contact Hours', 'type' => 'number', 'total' => true],
                            ]],
                        ['key' => 'contact_others', 'label' => 'Others - specify', 'type' => 'multi',
                            'options' => 'list:otheractivities', 'allowcustom' => true],
                    ],
                ],
                [
                    'key' => 'b', 'title' => 'B. Course Learning Outcomes (CLOs), Teaching Strategies and Assessment Methods',
                    'dependson' => ['program'],
                    'note' => 'PLO codes come from the approved Program Specification of the selected program. ' .
                        'CLO text can be picked from the course\'s Moodle Outcomes or typed.',
                    'fields' => [
                        ['key' => 'clos', 'type' => 'table', 'mode' => 'grouped', 'required' => true,
                            'groups' => [
                                ['key' => 'k', 'label' => '1.0 Knowledge and understanding', 'prefix' => '1.'],
                                ['key' => 's', 'label' => '2.0 Skills', 'prefix' => '2.'],
                                ['key' => 'v', 'label' => '3.0 Values, autonomy, and responsibility', 'prefix' => '3.'],
                            ],
                            'columns' => [
                                ['key' => 'code', 'label' => 'Code', 'type' => 'code', 'width' => '60px'],
                                ['key' => 'clo', 'label' => 'Course Learning Outcomes', 'type' => 'combo',
                                    'multiline' => true, 'options' => 'moodle:outcomes', 'width' => '28%'],
                                ['key' => 'plos', 'label' => 'Code of PLOs aligned with the program', 'type' => 'multi',
                                    'options' => 'plos:group', 'chipvalue' => true],
                                ['key' => 'strategies', 'label' => 'Teaching Strategies', 'type' => 'multi',
                                    'options' => 'list:teachingstrategies'],
                                ['key' => 'methods', 'label' => 'Assessment Methods', 'type' => 'multi',
                                    'options' => 'list:assessmentmethods'],
                            ]],
                    ],
                ],
                [
                    'key' => 'c', 'title' => 'C. Course Content',
                    'fields' => [
                        ['key' => 'topics', 'type' => 'table', 'mode' => 'repeat', 'required' => true, 'totalrow' => true,
                            'import' => [['source' => 'course', 'label' => 'Import topics from Moodle course sections',
                                'importer' => 'sections']],
                            'autoimport' => 'sections', 'source' => 'course',
                            'columns' => [
                                ['key' => 'topic', 'label' => 'List of Topics', 'type' => 'combo',
                                    'options' => 'moodle:sections', 'width' => '70%'],
                                ['key' => 'hours', 'label' => 'Contact Hours', 'type' => 'number', 'total' => true],
                            ]],
                    ],
                ],
                [
                    'key' => 'd', 'title' => 'D. Students Assessment Activities',
                    'fields' => [
                        ['key' => 'assessments', 'type' => 'table', 'mode' => 'repeat', 'required' => true,
                            'totalrow' => true, 'musttotal' => ['percent' => 100],
                            'import' => [['source' => 'grades', 'label' => 'Import from Moodle gradebook',
                                'importer' => 'gradeitems']],
                            'autoimport' => 'gradeitems', 'source' => 'grades',
                            'columns' => [
                                ['key' => 'activity', 'label' => 'Assessment Activities', 'type' => 'combo',
                                    'options' => ['list:assessmenttypes', 'moodle:gradeitems'], 'width' => '50%'],
                                ['key' => 'week', 'label' => 'Assessment timing (in week no)', 'type' => 'select',
                                    'options' => 'weeks'],
                                ['key' => 'percent', 'label' => 'Percentage of Total Assessment Score', 'type' => 'number',
                                    'total' => true, 'suffix' => '%'],
                            ]],
                    ],
                ],
                [
                    'key' => 'e', 'title' => 'E. Learning Resources and Facilities',
                    'fields' => [
                        ['key' => 'ref_essential', 'label' => 'Essential References', 'type' => 'textarea', 'required' => true,
                            'help' => 'One reference per line.'],
                        ['key' => 'ref_supportive', 'label' => 'Supportive References', 'type' => 'textarea'],
                        ['key' => 'ref_electronic', 'label' => 'Electronic Materials', 'type' => 'checks',
                            'options' => 'list:electronicmaterials'],
                        ['key' => 'ref_other', 'label' => 'Other Learning Materials', 'type' => 'checks',
                            'options' => 'list:othermaterials'],
                        ['key' => 'fac_facilities', 'label' => 'Facilities (classrooms, laboratories, simulation rooms, etc.)',
                            'type' => 'checks', 'options' => 'list:facilities', 'required' => true],
                        ['key' => 'fac_technology', 'label' => 'Technology equipment (projector, smart board, software)',
                            'type' => 'checks', 'options' => 'list:technology'],
                        ['key' => 'fac_other', 'label' => 'Other equipment (depending on the nature of the specialty)',
                            'type' => 'checks', 'options' => 'list:otherequipment'],
                    ],
                ],
                [
                    'key' => 'f', 'title' => 'F. Assessment of Course Quality',
                    'fields' => [
                        ['key' => 'quality', 'type' => 'table', 'mode' => 'fixed', 'rowheader' => 'Assessment Areas/Issues',
                            'rows' => [
                                ['label' => 'Effectiveness of teaching',
                                    'defaults' => ['assessor' => ['Students', 'Peer Reviewers'], 'method' => ['Indirect']]],
                                ['label' => 'Effectiveness of students assessment',
                                    'defaults' => ['assessor' => ['Faculty', 'Program Leaders'], 'method' => ['Direct']]],
                                ['label' => 'Quality of learning resources',
                                    'defaults' => ['assessor' => ['Students', 'Faculty'], 'method' => ['Indirect']]],
                                ['label' => 'The extent to which CLOs have been achieved',
                                    'defaults' => ['assessor' => ['Faculty'], 'method' => ['Direct']]],
                                ['label' => 'Other'],
                            ],
                            'columns' => [
                                ['key' => 'assessor', 'label' => 'Assessor', 'type' => 'multi', 'options' => 'list:assessors'],
                                ['key' => 'method', 'label' => 'Assessment Methods', 'type' => 'multi',
                                    'options' => 'list:qualitymethods'],
                            ]],
                    ],
                ],
                [
                    'key' => 'g', 'title' => 'G. Specification Approval',
                    'fields' => [['key' => 'approval', 'type' => 'approval']],
                ],
            ],
        ];
    }

    /**
     * Course Report (TP-154).
     *
     * @return array
     */
    protected static function coursereport(): array {
        return [
            'title' => 'Course Report',
            'code' => 'TP-154',
            'sources' => ['course', 'grades', 'outcomes'],
            'sections' => [
                [
                    'key' => 'info', 'title' => 'Course Identification (cover page)',
                    'fields' => [
                        ['key' => 'course_title', 'label' => 'Course Title and Code', 'type' => 'text',
                            'auto' => 'coursecodetitle', 'source' => 'course', 'required' => true],
                        ['key' => 'department', 'label' => 'Department', 'type' => 'select', 'options' => 'list:departments',
                            'auto' => 'specdepartment', 'required' => true, 'width' => 'half'],
                        ['key' => 'program', 'label' => 'Program', 'type' => 'select', 'options' => 'list:programs',
                            'auto' => 'specprogram', 'required' => true, 'width' => 'half'],
                        ['key' => 'college', 'label' => 'College', 'type' => 'select', 'options' => 'list:colleges',
                            'auto' => 'college', 'required' => true, 'width' => 'half'],
                        ['key' => 'institution', 'label' => 'Institution', 'type' => 'text', 'auto' => 'institution',
                            'readonly' => true, 'width' => 'half'],
                        ['key' => 'academic_year', 'label' => 'Academic Year', 'type' => 'select',
                            'options' => 'list:academicyears', 'required' => true, 'width' => 'half'],
                        ['key' => 'semester', 'label' => 'Semester', 'type' => 'select', 'options' => 'list:semesters',
                            'required' => true, 'width' => 'half'],
                        ['key' => 'instructors', 'label' => 'Course Instructor(s)', 'type' => 'multi',
                            'options' => 'moodle:teachers', 'allowcustom' => true, 'required' => true, 'width' => 'half',
                            'help' => 'Pick from the course teachers or type a name and press Enter.'],
                        ['key' => 'coordinator', 'label' => 'Course Coordinator', 'type' => 'combo',
                            'options' => 'moodle:teachers', 'required' => true, 'width' => 'half'],
                        ['key' => 'location', 'label' => 'Location', 'type' => 'radio',
                            'options' => ['Main campus', 'Branch'], 'default' => 'Main campus', 'width' => 'half'],
                        ['key' => 'sections', 'label' => 'Number of Section(s)', 'type' => 'select',
                            'options' => 'range:1:20', 'default' => '1', 'width' => 'half'],
                        ['key' => 'students_start', 'label' => 'Number of Students (Starting the Course)',
                            'type' => 'number', 'auto' => 'studentcount', 'source' => 'grades', 'required' => true,
                            'width' => 'half',
                            'help' => 'From Moodle enrolments (student role) when the gradebook comes from Moodle.'],
                        ['key' => 'students_completed', 'label' => 'Number of Students (Completed the Course)',
                            'type' => 'number', 'auto' => 'completedcount', 'source' => 'grades', 'required' => true,
                            'width' => 'half',
                            'help' => 'Students with a course total in the Moodle gradebook (when from Moodle).'],
                        ['key' => 'report_date', 'label' => 'Report Date', 'type' => 'date', 'auto' => 'today',
                            'required' => true, 'width' => 'half'],
                    ],
                ],
                [
                    'key' => 'a1', 'title' => 'A. Student Results - 1. Grade Distribution',
                    'dependson' => ['students_start'],
                    'fields' => [
                        ['key' => 'gradedist', 'type' => 'gradedist', 'required' => true, 'source' => 'grades',
                            'grades' => ['A+', 'A', 'B+', 'B', 'C+', 'C', 'D+', 'D', 'F'],
                            'statuses' => ['Denied Entry', 'In Progress', 'Incomplete', 'Pass', 'Fail', 'Withdrawn']],
                    ],
                ],
                [
                    'key' => 'a2', 'title' => 'A. 2. Comment on Student Grades',
                    'note' => 'Including particular factors (if any) affecting the results.',
                    'fields' => [
                        ['key' => 'grade_comments', 'label' => 'Select all that apply', 'viewlabel' => 'Comments',
                            'type' => 'checks',
                            'options' => 'list:gradecomments', 'required' => true],
                        ['key' => 'grade_comment_other', 'label' => 'Additional comment (optional)', 'type' => 'textarea'],
                    ],
                ],
                [
                    'key' => 'b1', 'title' => 'B. Course Learning Outcomes - 1. CLO Assessment Results',
                    'dependson' => ['academic_year', 'semester'],
                    'note' => 'CLOs are loaded from the Course Specification when one exists; otherwise add them here. ' .
                        'With Moodle Outcomes set to "From Moodle", the actual level of a CLO linked to an outcome is the % ' .
                        'of students rated in the upper half of its scale (e.g. Achieved or Exceeded); otherwise type it.',
                    'fields' => [
                        ['key' => 'clo_results', 'type' => 'table', 'mode' => 'grouped', 'required' => true,
                            'import' => [['source' => 'specclos', 'label' => 'Load CLOs from the Course Specification']],
                            'autoimport' => 'specclos',
                            'groups' => [
                                ['key' => 'k', 'label' => '1 Knowledge and Understanding', 'prefix' => '1.'],
                                ['key' => 's', 'label' => '2 Skills', 'prefix' => '2.'],
                                ['key' => 'v', 'label' => '3 Values, autonomy, and responsibility', 'prefix' => '3.'],
                            ],
                            'columns' => [
                                ['key' => 'code', 'label' => 'Code', 'type' => 'code', 'width' => '50px'],
                                ['key' => 'clo', 'label' => 'Course Learning Outcomes (CLOs)', 'type' => 'textarea',
                                    'width' => '24%'],
                                ['key' => 'plos', 'label' => 'Related PLOs Code', 'type' => 'text'],
                                ['key' => 'methods', 'label' => 'Assessment Methods', 'type' => 'text'],
                                ['key' => 'target', 'label' => 'Targeted Level (%)', 'type' => 'number',
                                    'defaultctx' => 'target'],
                                ['key' => 'actual', 'label' => 'Actual Level (%)', 'type' => 'number'],
                                ['key' => 'prev', 'label' => 'Previous cycle', 'type' => 'prev', 'hideinview' => true],
                                ['key' => 'status', 'label' => 'Result', 'type' => 'status'],
                                ['key' => 'comment', 'label' => 'Comment on Assessment Results', 'type' => 'select',
                                    'options' => 'list:clocomments'],
                            ]],
                    ],
                ],
                [
                    'key' => 'b2', 'title' => 'B. 2. Recommendations',
                    'fields' => [
                        ['key' => 'recommendations', 'label' => 'Select all that apply',
                            'viewlabel' => 'Recommendations', 'type' => 'checks',
                            'options' => 'list:clorecommendations', 'required' => true],
                        ['key' => 'recommendations_other', 'label' => 'Other recommendation (optional)', 'type' => 'textarea'],
                    ],
                ],
                [
                    'key' => 'c', 'title' => 'C. Topics not covered',
                    'fields' => [
                        ['key' => 'notcovered_none', 'label' => 'All planned topics were covered', 'type' => 'checks',
                            'options' => ['Yes, all topics were covered']],
                        ['key' => 'notcovered', 'type' => 'table', 'mode' => 'repeat',
                            'showif' => ['field' => 'notcovered_none', 'empty' => true],
                            'columns' => [
                                ['key' => 'topic', 'label' => 'Topic', 'type' => 'combo', 'options' => 'spec:topics',
                                    'width' => '30%'],
                                ['key' => 'reason', 'label' => 'Reason for Not Covering/discrepancies', 'type' => 'select',
                                    'options' => 'list:notcoveredreasons'],
                                ['key' => 'impact', 'label' => 'Extent of their Impact on Learning Outcomes',
                                    'type' => 'select', 'options' => 'list:impact'],
                                ['key' => 'action', 'label' => 'Compensating Action', 'type' => 'select',
                                    'options' => 'list:compensatingactions'],
                            ]],
                    ],
                    'dependson' => ['notcovered_none'],
                ],
                [
                    'key' => 'loop', 'title' => 'D. 1. Follow-up of the Previous Improvement Plan',
                    'note' => 'The actions planned in the previous cycle\'s Course Report are loaded here. Give the status ' .
                        'of each one and the evidence of its effect, so the course closes the quality loop.',
                    'fields' => [
                        ['key' => 'followup', 'type' => 'table', 'mode' => 'repeat', 'noadd' => true,
                            'emptytext' => 'No improvement plan from a previous cycle was found for this course.',
                            'import' => [['source' => 'prevplan', 'label' => 'Reload the previous improvement plan']],
                            'autoimport' => 'prevplan',
                            'columns' => [
                                ['key' => 'clos', 'label' => 'CLO(s)', 'type' => 'readonly', 'width' => '70px'],
                                ['key' => 'recommendation', 'label' => 'Previous recommendation', 'type' => 'readonly'],
                                ['key' => 'action', 'label' => 'Planned actions', 'type' => 'readonly'],
                                ['key' => 'status', 'label' => 'Status', 'type' => 'select',
                                    'options' => ['Implemented', 'Partially implemented', 'In progress', 'Not implemented']],
                                ['key' => 'evidence', 'label' => 'Evidence / effect on results', 'type' => 'textarea'],
                            ]],
                    ],
                ],
                [
                    'key' => 'd', 'title' => 'D. 2. Course Improvement Plan (if any)',
                    'note' => 'Every CLO below its target needs at least one action here. Improvement plans should be ' .
                        'discussed at the department council and included in the Annual Program Report.',
                    'dependson' => ['clo_results'],
                    'fields' => [
                        ['key' => 'improvement', 'type' => 'table', 'mode' => 'repeat',
                            'import' => [['source' => 'belowtarget', 'label' => 'Add an action for each CLO below target']],
                            'columns' => [
                                ['key' => 'clos', 'label' => 'For CLO(s)', 'type' => 'multi', 'options' => 'report:clos',
                                    'width' => '120px'],
                                ['key' => 'recommendation', 'label' => 'Recommendations', 'type' => 'select',
                                    'options' => 'list:improvementrecs'],
                                ['key' => 'action', 'label' => 'Actions', 'type' => 'multi',
                                    'options' => 'list:improvementactions'],
                                ['key' => 'support', 'label' => 'Needed Support', 'type' => 'multi',
                                    'options' => 'list:neededsupport'],
                            ]],
                    ],
                ],
                [
                    'key' => 'approval', 'title' => 'Report Approval',
                    'fields' => [['key' => 'approval', 'type' => 'approval']],
                ],
            ],
        ];
    }

    /**
     * Annual Program Report, assembled from the PLO dashboard, the Course Reports and the KPI tracker.
     *
     * @return array
     */
    protected static function programreport(): array {
        $years = ['program', 'academic_year'];
        return [
            'title' => 'Annual Program Report',
            'code' => 'Annual Program Report',
            'sections' => [
                [
                    'key' => 'info', 'title' => 'Program Identification (cover page)',
                    'fields' => [
                        ['key' => 'program', 'label' => 'Program', 'type' => 'select', 'options' => 'list:programs',
                            'required' => true, 'width' => 'half'],
                        ['key' => 'academic_year', 'label' => 'Academic Year', 'type' => 'select',
                            'options' => 'list:academicyears', 'required' => true, 'width' => 'half'],
                        ['key' => 'department', 'label' => 'Department', 'type' => 'select', 'options' => 'list:departments',
                            'required' => true, 'width' => 'half'],
                        ['key' => 'college', 'label' => 'College', 'type' => 'select', 'options' => 'list:colleges',
                            'auto' => 'college', 'required' => true, 'width' => 'half'],
                        ['key' => 'institution', 'label' => 'Institution', 'type' => 'text', 'auto' => 'institution',
                            'readonly' => true, 'width' => 'half'],
                        ['key' => 'coordinator', 'label' => 'Program Coordinator', 'type' => 'text', 'width' => 'half'],
                        ['key' => 'report_date', 'label' => 'Report Date', 'type' => 'date', 'auto' => 'today',
                            'required' => true, 'width' => 'half'],
                    ],
                ],
                [
                    'key' => 'a', 'title' => 'A. Program Statistics', 'dependson' => $years,
                    'note' => 'Course counts are filled in from Moodle when the program and year are chosen; ' .
                        'enter the student figures.',
                    'fields' => [
                        ['key' => 'stats', 'type' => 'table', 'mode' => 'fixed', 'rowheader' => 'Item',
                            'autoload' => 'aprstats', 'autoimport' => 'aprstats',
                            'import' => [['source' => 'aprstats', 'label' => 'Reload the course counts']],
                            'rows' => [
                                ['label' => 'Students enrolled in the program'],
                                ['label' => 'Students who started the program (first year)'],
                                ['label' => 'Students who completed the program (graduates)'],
                                ['label' => 'Courses in the program plan'],
                                ['label' => 'Course Reports submitted this year'],
                            ],
                            'columns' => [
                                ['key' => 'value', 'label' => 'Number', 'type' => 'number'],
                                ['key' => 'note', 'label' => 'Comment', 'type' => 'text'],
                            ]],
                        ['key' => 'stats_comment', 'label' => 'Comment on the program statistics', 'type' => 'textarea'],
                    ],
                ],
                [
                    'key' => 'b', 'title' => 'B. Follow-up of the Previous Program Development Plan', 'dependson' => $years,
                    'note' => 'The actions of last year\'s Annual Program Report are loaded here. Give the status of each one.',
                    'fields' => [
                        ['key' => 'apr_followup', 'type' => 'table', 'mode' => 'repeat', 'noadd' => true,
                            'autoload' => 'prevprogplan', 'autoimport' => 'prevprogplan',
                            'emptytext' => 'No development plan from last year\'s Annual Program Report was found.',
                            'import' => [['source' => 'prevprogplan', 'label' => 'Reload last year\'s plan']],
                            'columns' => [
                                ['key' => 'area', 'label' => 'Area', 'type' => 'readonly'],
                                ['key' => 'action', 'label' => 'Planned actions', 'type' => 'readonly'],
                                ['key' => 'responsibility', 'label' => 'Responsibility', 'type' => 'readonly'],
                                ['key' => 'status', 'label' => 'Status', 'type' => 'select',
                                    'options' => ['Implemented', 'Partially implemented', 'In progress', 'Not implemented']],
                                ['key' => 'evidence', 'label' => 'Evidence / effect', 'type' => 'textarea'],
                            ]],
                    ],
                ],
                [
                    'key' => 'c1', 'title' => 'C. Program Assessment - 1. Program Learning Outcomes Assessment',
                    'dependson' => $years,
                    'note' => 'Each PLO\'s actual level is the average of the CLOs aligned with it ' .
                        'in this year\'s Course Reports ' .
                        '(see PLO attainment in the NCAAA Hub). Comment on each result.',
                    'fields' => [
                        ['key' => 'plo_results', 'type' => 'table', 'mode' => 'repeat', 'noadd' => true, 'required' => true,
                            'autoload' => 'aprplos', 'autoimport' => 'aprplos',
                            'emptytext' => 'Choose the program and academic year on the cover page to load its PLO results.',
                            'import' => [['source' => 'aprplos', 'label' => 'Reload from the PLO dashboard']],
                            'columns' => [
                                ['key' => 'code', 'label' => 'Code', 'type' => 'readonly', 'width' => '60px'],
                                ['key' => 'plo', 'label' => 'Program Learning Outcome', 'type' => 'readonly', 'width' => '24%'],
                                ['key' => 'methods', 'label' => 'Assessment methods', 'type' => 'readonly', 'width' => '13%'],
                                ['key' => 'courses', 'label' => 'Courses', 'type' => 'readonly', 'width' => '10%'],
                                ['key' => 'target', 'label' => 'Target (%)', 'type' => 'number', 'width' => '78px'],
                                ['key' => 'actual', 'label' => 'Actual (%)', 'type' => 'number', 'width' => '78px'],
                                ['key' => 'status', 'label' => 'Result', 'type' => 'status', 'width' => '96px'],
                                ['key' => 'comment', 'label' => 'Analysis', 'type' => 'select', 'options' => 'list:clocomments'],
                            ]],
                    ],
                ],
                [
                    'key' => 'c2', 'title' => 'C. 2. Summary of Course Results', 'dependson' => $years,
                    'note' => 'From this year\'s Course Reports.',
                    'fields' => [
                        ['key' => 'course_results', 'type' => 'table', 'mode' => 'repeat', 'noadd' => true,
                            'autoload' => 'aprcourses', 'autoimport' => 'aprcourses',
                            'emptytext' => 'Choose the program and academic year on the cover page to load the course results.',
                            'import' => [['source' => 'aprcourses', 'label' => 'Reload from the Course Reports']],
                            'columns' => [
                                ['key' => 'code', 'label' => 'Course', 'type' => 'readonly'],
                                ['key' => 'title', 'label' => 'Title', 'type' => 'readonly'],
                                ['key' => 'report', 'label' => 'Course Report', 'type' => 'readonly'],
                                ['key' => 'students', 'label' => 'Students', 'type' => 'readonly'],
                                ['key' => 'passrate', 'label' => 'Pass rate (%)', 'type' => 'readonly'],
                                ['key' => 'clos', 'label' => 'CLOs', 'type' => 'readonly'],
                                ['key' => 'comment', 'label' => 'Comment', 'type' => 'text'],
                            ]],
                    ],
                ],
                [
                    'key' => 'c3', 'title' => 'C. 3. Program Key Performance Indicators', 'dependson' => $years,
                    'note' => 'From the KPI tracker in the NCAAA Hub, where the actual values are entered each year.',
                    'fields' => [
                        ['key' => 'kpi_results', 'type' => 'table', 'mode' => 'repeat', 'noadd' => true,
                            'autoload' => 'aprkpis', 'autoimport' => 'aprkpis',
                            'emptytext' => 'No KPIs were found for this program and year in the KPI tracker.',
                            'import' => [['source' => 'aprkpis', 'label' => 'Reload from the KPI tracker']],
                            'columns' => [
                                ['key' => 'kpi', 'label' => 'KPI', 'type' => 'readonly', 'width' => '32%'],
                                ['key' => 'target', 'label' => 'Target', 'type' => 'readonly'],
                                ['key' => 'actual', 'label' => 'Actual', 'type' => 'readonly'],
                                ['key' => 'previous', 'label' => 'Previous year', 'type' => 'readonly'],
                                ['key' => 'benchmark', 'label' => 'Benchmark', 'type' => 'readonly'],
                                ['key' => 'result', 'label' => 'Result', 'type' => 'readonly'],
                                ['key' => 'analysis', 'label' => 'Analysis', 'type' => 'textarea'],
                            ]],
                    ],
                ],
                [
                    'key' => 'c4', 'title' => 'C. 4. Evaluation of the Program by Students and Stakeholders',
                    'fields' => [
                        ['key' => 'eval_methods', 'label' => 'Evaluations carried out this year', 'type' => 'checks',
                            'options' => ['Student course evaluation surveys', 'Program evaluation survey', 'Graduate survey',
                                'Employer survey', 'Focus groups', 'External reviewer']],
                        ['key' => 'evaluation', 'label' => 'Main results and the program\'s response', 'type' => 'textarea'],
                    ],
                ],
                [
                    'key' => 'd', 'title' => 'D. Challenges and Difficulties',
                    'fields' => [
                        ['key' => 'challenges', 'label' => 'Select all that apply', 'type' => 'checks',
                            'options' => ['Faculty shortage in some specialties', 'Limited clinical training sites',
                                'Learning resources need updating', 'Student preparedness', 'Assessment quality',
                                'Data collection for KPIs', 'Infrastructure and facilities', 'None this year']],
                        ['key' => 'challenges_other', 'label' => 'Other challenges and how they were handled',
                            'type' => 'textarea'],
                    ],
                ],
                [
                    'key' => 'e', 'title' => 'E. Program Development Plan', 'dependson' => ['plo_results', 'kpi_results'],
                    'note' => 'Every PLO below its target needs at least one action here.',
                    'fields' => [
                        ['key' => 'devplan', 'type' => 'table', 'mode' => 'repeat',
                            'import' => [['source' => 'aprbelow', 'label' => 'Add an action for each PLO below target']],
                            'columns' => [
                                ['key' => 'targets', 'label' => 'For PLO / KPI', 'type' => 'multi', 'options' => 'apr:targets',
                                    'width' => '130px'],
                                ['key' => 'area', 'label' => 'Area', 'type' => 'select',
                                    'options' => ['PLO attainment', 'Course quality', 'Assessment', 'Curriculum',
                                        'Student support', 'Faculty development', 'Learning resources', 'KPI performance']],
                                ['key' => 'actions', 'label' => 'Actions', 'type' => 'textarea'],
                                ['key' => 'responsibility', 'label' => 'Responsibility', 'type' => 'text'],
                                ['key' => 'timeline', 'label' => 'Timeline', 'type' => 'select',
                                    'options' => ['First semester', 'Second semester', 'Full academic year', 'Next academic year']],
                            ]],
                    ],
                ],
                [
                    'key' => 'approval', 'title' => 'F. Report Approval',
                    'fields' => [
                        ['key' => 'approval', 'type' => 'approval'],
                    ],
                ],
            ],
        ];
    }

    /**
     * Program Specifications.
     *
     * @return array
     */
    protected static function programspec(): array {
        $ranks = ['Professor', 'Associate Professor', 'Assistant Professor', 'Lecturer', 'Teaching Assistant',
            'Technicians and Laboratory Assistants', 'Administrative and Supportive Staff', 'Others (specify)'];
        return [
            'title' => 'Program Specifications',
            'code' => 'Program Specification',
            'sections' => [
                [
                    'key' => 'info', 'title' => 'Program Identification (cover page)',
                    'fields' => [
                        ['key' => 'program', 'label' => 'Program', 'type' => 'select', 'options' => 'list:programs',
                            'required' => true, 'width' => 'half'],
                        ['key' => 'program_code', 'label' => 'Program Code (as per Saudi university ranking)',
                            'type' => 'text', 'width' => 'half'],
                        ['key' => 'qualification_level', 'label' => 'Qualification Level', 'type' => 'select',
                            'options' => 'list:qualificationlevels', 'required' => true, 'width' => 'half'],
                        ['key' => 'department', 'label' => 'Department', 'type' => 'select', 'options' => 'list:departments',
                            'required' => true, 'width' => 'half'],
                        ['key' => 'college', 'label' => 'College', 'type' => 'select', 'options' => 'list:colleges',
                            'auto' => 'college', 'required' => true, 'width' => 'half'],
                        ['key' => 'institution', 'label' => 'Institution', 'type' => 'text', 'auto' => 'institution',
                            'readonly' => true, 'width' => 'half'],
                        ['key' => 'spec_status', 'label' => 'Program Specification', 'type' => 'radio',
                            'options' => ['New', 'Updated'], 'required' => true, 'width' => 'half',
                            'help' => 'If updated, the previous approved version stays available in the history.'],
                        ['key' => 'review_date', 'label' => 'Last Review Date', 'type' => 'date', 'auto' => 'today',
                            'required' => true, 'width' => 'half'],
                    ],
                ],
                [
                    'key' => 'a', 'title' => 'A. Program Identification and General Information',
                    'fields' => [
                        ['key' => 'main_location', 'label' => '1. Program\'s Main Location', 'type' => 'select',
                            'options' => 'list:locations', 'required' => true],
                        ['key' => 'branches', 'label' => '2. Branches Offering the Program (if any)', 'type' => 'multi',
                            'options' => 'list:locations', 'allowcustom' => true],
                        ['key' => 'partnerships', 'label' => '3. Partnerships with other parties (if any) and the nature of each',
                            'type' => 'textarea'],
                        ['key' => 'professions', 'label' => '4. Professions/jobs for which students are qualified',
                            'type' => 'multi', 'options' => 'list:professions', 'allowcustom' => true, 'required' => true],
                        ['key' => 'sectors', 'label' => '5. Relevant occupational/ Professional sectors', 'type' => 'multi',
                            'options' => 'list:sectors', 'allowcustom' => true, 'required' => true],
                        ['key' => 'tracks', 'label' => '6. Major Tracks/Pathways (if any)', 'type' => 'table',
                            'mode' => 'repeat',
                            'columns' => [
                                ['key' => 'track', 'label' => 'Major track/pathway', 'type' => 'text'],
                                ['key' => 'credits', 'label' => 'Credit hours', 'type' => 'number'],
                                ['key' => 'professions', 'label' => 'Professions/jobs', 'type' => 'multi',
                                    'options' => 'list:professions', 'allowcustom' => true],
                            ]],
                        ['key' => 'exitpoints', 'label' => '7. Exit Points/Awarded Degree (if any)', 'type' => 'table',
                            'mode' => 'repeat',
                            'columns' => [
                                ['key' => 'exitpoint', 'label' => 'Exit points/awarded degree', 'type' => 'text'],
                                ['key' => 'credits', 'label' => 'Credit hours', 'type' => 'number'],
                            ]],
                        ['key' => 'total_credits', 'label' => '8. Total credit hours', 'type' => 'number', 'required' => true,
                            'width' => 'half'],
                    ],
                ],
                [
                    'key' => 'b', 'title' => 'B. Mission, Objectives, and Program Learning Outcomes',
                    'fields' => [
                        ['key' => 'mission', 'label' => '1. Program Mission', 'type' => 'textarea', 'required' => true],
                        ['key' => 'goals', 'label' => '2. Program Goals', 'type' => 'textarea', 'required' => true],
                        ['key' => 'plos', 'label' => '3. Program Learning Outcomes', 'type' => 'table', 'mode' => 'grouped',
                            'required' => true,
                            'help' => 'Write each PLO once here; course specifications then pick these codes from a drop-down.',
                            'groups' => [
                                ['key' => 'k', 'label' => 'Knowledge and Understanding', 'prefix' => 'K'],
                                ['key' => 's', 'label' => 'Skills', 'prefix' => 'S'],
                                ['key' => 'v', 'label' => 'Values, Autonomy, and Responsibility', 'prefix' => 'V'],
                            ],
                            'columns' => [
                                ['key' => 'code', 'label' => 'Code', 'type' => 'code', 'width' => '60px'],
                                ['key' => 'text', 'label' => 'Program Learning Outcome', 'type' => 'textarea'],
                            ]],
                    ],
                ],
                [
                    'key' => 'c1', 'title' => 'C. Curriculum - 1. Curriculum Structure',
                    'fields' => [
                        ['key' => 'structure', 'type' => 'table', 'mode' => 'fixed', 'rowheader' => 'Program Structure',
                            'totalrow' => true, 'required' => true,
                            'rows' => [
                                ['label' => 'Institution Requirements - Required'],
                                ['label' => 'Institution Requirements - Elective'],
                                ['label' => 'College Requirements - Required'],
                                ['label' => 'College Requirements - Elective'],
                                ['label' => 'Program Requirements - Required'],
                                ['label' => 'Program Requirements - Elective'],
                                ['label' => 'Capstone Course/Project'],
                                ['label' => 'Field Training/ Internship'],
                                ['label' => 'Residency year'],
                                ['label' => 'Others'],
                            ],
                            'columns' => [
                                ['key' => 'courses', 'label' => 'No. of courses', 'type' => 'number', 'total' => true],
                                ['key' => 'credits', 'label' => 'Credit Hours', 'type' => 'number', 'total' => true],
                                ['key' => 'percent', 'label' => 'Percentage', 'type' => 'pct', 'pctof' => 'credits'],
                            ]],
                    ],
                ],
                [
                    'key' => 'c2', 'title' => 'C. 2. Program Courses',
                    'note' => 'Choose a Moodle course and its code, title, credit hours, level and pre-requisites are ' .
                        'filled from its approved Course Specification.',
                    'fields' => [
                        ['key' => 'courses', 'type' => 'table', 'mode' => 'repeat', 'required' => true,
                            'import' => [['source' => 'speccourses',
                                'label' => 'Import all courses with an approved Course Specification for this program']],
                            'columns' => [
                                ['key' => 'level', 'label' => 'Level', 'type' => 'select', 'options' => 'list:levels'],
                                ['key' => 'courseid', 'label' => 'Moodle course', 'type' => 'coursepick',
                                    'hideinview' => true, 'width' => '20%'],
                                ['key' => 'code', 'label' => 'Course Code', 'type' => 'text'],
                                ['key' => 'title', 'label' => 'Course Title', 'type' => 'text'],
                                ['key' => 'reqel', 'label' => 'Required or Elective', 'type' => 'select',
                                    'options' => ['Required', 'Elective']],
                                ['key' => 'prereq', 'label' => 'Pre-Requisite Courses', 'type' => 'text'],
                                ['key' => 'credits', 'label' => 'Credit Hours', 'type' => 'number', 'total' => true],
                                ['key' => 'type', 'label' => 'Type of requirements', 'type' => 'select',
                                    'options' => ['Institution', 'College', 'Program']],
                            ], 'totalrow' => true],
                    ],
                ],
                [
                    'key' => 'c3', 'title' => 'C. 3. Course Specifications',
                    'note' => 'Links to the approved Course Specifications of this program are generated automatically.',
                    'fields' => [['key' => 'speclinks', 'type' => 'speclinks']],
                ],
                [
                    'key' => 'c4', 'title' => 'C. 4. Program Learning Outcomes Mapping Matrix',
                    'note' => 'I = Introduced, P = Practiced, M = Mastered.',
                    'dependson' => ['courses', 'plos'],
                    'fields' => [['key' => 'matrix', 'type' => 'matrix', 'rowsfrom' => 'courses', 'colsfrom' => 'plos',
                        'options' => ['I', 'P', 'M']]],
                ],
                [
                    'key' => 'c5', 'title' => 'C. 5-6. Teaching, Learning and Assessment',
                    'fields' => [
                        ['key' => 'strategies', 'label' => 'Teaching and learning strategies applied to achieve PLOs',
                            'type' => 'checks', 'options' => 'list:teachingstrategies', 'required' => true],
                        ['key' => 'strategies_note', 'label' => 'Curricular and extra-curricular activities (optional)',
                            'type' => 'textarea'],
                        ['key' => 'assessment', 'label' => 'Assessment methods (direct and indirect) for PLOs',
                            'type' => 'checks', 'options' => 'list:assessmentmethods', 'required' => true],
                        ['key' => 'assessment_plan', 'label' => 'PLO assessment plan (each PLO assessed at least twice)',
                            'type' => 'textarea'],
                    ],
                ],
                [
                    'key' => 'd', 'title' => 'D. Student Admission and Support',
                    'fields' => [
                        ['key' => 'admission', 'label' => '1. Student Admission Requirements', 'type' => 'textarea',
                            'required' => true],
                        ['key' => 'orientation', 'label' => '2. Guidance and Orientation Programs for New Students',
                            'type' => 'checks', 'options' => 'list:orientation'],
                        ['key' => 'counseling', 'label' => '3. Student Counseling Services', 'type' => 'checks',
                            'options' => 'list:counseling'],
                        ['key' => 'special', 'label' => '4. Special Support (low achievers, disabled, gifted, talented)',
                            'type' => 'checks', 'options' => 'list:specialsupport'],
                    ],
                ],
                [
                    'key' => 'e', 'title' => 'E. Faculty and Administrative Staff',
                    'fields' => [
                        ['key' => 'staff', 'type' => 'table', 'mode' => 'fixed', 'rowheader' => 'Academic Rank',
                            'totalrow' => true,
                            'rows' => array_map(function ($r) {
                                return ['label' => $r];
                            }, $ranks),
                            'columns' => [
                                ['key' => 'general', 'label' => 'Specialty - General', 'type' => 'text'],
                                ['key' => 'specific', 'label' => 'Specialty - Specific', 'type' => 'text'],
                                ['key' => 'special', 'label' => 'Special Requirements / Skills', 'type' => 'text'],
                                ['key' => 'm', 'label' => 'M', 'type' => 'number', 'total' => true],
                                ['key' => 'f', 'label' => 'F', 'type' => 'number', 'total' => true],
                                ['key' => 't', 'label' => 'T', 'type' => 'sum', 'sumof' => ['m', 'f'], 'total' => true],
                            ]],
                    ],
                ],
                [
                    'key' => 'f', 'title' => 'F. Learning Resources, Facilities, and Equipment',
                    'fields' => [
                        ['key' => 'resources', 'label' => '1. Learning Resources', 'type' => 'checks',
                            'options' => 'list:learningresources', 'required' => true],
                        ['key' => 'facilities', 'label' => '2. Facilities and Equipment', 'type' => 'checks',
                            'options' => 'list:programfacilities', 'required' => true],
                        ['key' => 'safety', 'label' => '3. Procedures to ensure a healthy and safe learning environment',
                            'type' => 'checks', 'options' => 'list:safety'],
                    ],
                ],
                [
                    'key' => 'g', 'title' => 'G. Program Quality Assurance',
                    'fields' => [
                        ['key' => 'qa_link', 'label' => '1. Link to the quality assurance manual', 'type' => 'text'],
                        ['key' => 'qa_monitor',
                            'label' => '2. Procedures to Monitor Quality of Courses Taught by other Departments',
                            'type' => 'checks', 'options' => 'list:monitoring'],
                        ['key' => 'qa_consistency', 'label' => '3. Procedures Used to Ensure the Consistency between ' .
                            'Main Campus and Branches (including male and female sections)', 'type' => 'textarea'],
                        ['key' => 'qa_plan', 'label' => '4. Assessment Plan for Program Learning Outcomes (PLOs)',
                            'type' => 'textarea'],
                        ['key' => 'evaluation', 'label' => '5. Program Evaluation Matrix', 'type' => 'table', 'mode' => 'repeat',
                            'columns' => [
                                ['key' => 'area', 'label' => 'Evaluation Areas/Aspects', 'type' => 'select',
                                    'options' => 'list:evalareas'],
                                ['key' => 'sources', 'label' => 'Evaluation Sources/References', 'type' => 'multi',
                                    'options' => 'list:evalsources'],
                                ['key' => 'methods', 'label' => 'Evaluation Methods', 'type' => 'multi',
                                    'options' => 'list:evalmethods'],
                                ['key' => 'time', 'label' => 'Evaluation Time', 'type' => 'select', 'options' => 'list:evaltimes'],
                            ]],
                        ['key' => 'kpi_period', 'label' => '6. Program KPIs - period to achieve the target (years)',
                            'type' => 'select', 'options' => 'range:1:6', 'width' => 'half'],
                        ['key' => 'kpis', 'type' => 'table', 'mode' => 'repeat', 'autoimport' => 'kpis',
                            'import' => [['source' => 'kpis', 'label' => 'Load the NCAAA KPI list']],
                            'columns' => [
                                ['key' => 'kpi', 'label' => 'KPIs Code | KPI', 'type' => 'select', 'options' => 'list:kpis',
                                    'width' => '40%'],
                                ['key' => 'target', 'label' => 'Targeted Level', 'type' => 'text'],
                                ['key' => 'method', 'label' => 'Measurement Methods', 'type' => 'select',
                                    'options' => 'list:kpimethods'],
                                ['key' => 'time', 'label' => 'Measurement Time', 'type' => 'select', 'options' => 'list:evaltimes'],
                            ]],
                    ],
                ],
                [
                    'key' => 'h', 'title' => 'H. Specification Approval Data',
                    'fields' => [['key' => 'approval', 'type' => 'approval']],
                ],
            ],
        ];
    }

    /**
     * Server-side check of required fields.
     *
     * @param array $schema
     * @param array $data
     * @return string[] labels of missing items
     */
    public static function missing_required(array $schema, array $data): array {
        $missing = [];
        foreach ($schema['sections'] as $section) {
            foreach ($section['fields'] as $f) {
                if (empty($f['required'])) {
                    continue;
                }
                if (!empty($f['showif']) && !self::showif($f['showif'], $data)) {
                    continue;
                }
                if (!self::filled($data[$f['key']] ?? null, $f)) {
                    $missing[] = $section['title'] . ': ' . ($f['label'] ?? $section['title']);
                }
            }
        }
        return $missing;
    }

    /**
     * Evaluate a showif rule.
     *
     * @param array $rule
     * @param array $data
     * @return bool
     */
    public static function showif(array $rule, array $data): bool {
        $v = $data[$rule['field']] ?? null;
        if (!empty($rule['empty'])) {
            return empty($v);
        }
        if (isset($rule['has'])) {
            return is_array($v) && in_array($rule['has'], $v);
        }
        return !empty($v);
    }

    /**
     * Whether a value counts as filled.
     *
     * @param mixed $v
     * @param array $f field definition
     * @return bool
     */
    public static function filled($v, array $f): bool {
        if ($v === null || $v === '' || $v === []) {
            return false;
        }
        if (($f['type'] ?? '') === 'table') {
            $rows = [];
            if (($f['mode'] ?? '') === 'grouped') {
                foreach ((array)$v as $g) {
                    $rows = array_merge($rows, (array)$g);
                }
            } else {
                $rows = (array)$v;
            }
            foreach ($rows as $row) {
                foreach ((array)$row as $k => $cell) {
                    if ($k === 'code' || $k === '_label' || $k === 'percent' || $k === 'status') {
                        continue;
                    }
                    if ($cell !== '' && $cell !== null && $cell !== [] && $cell !== false) {
                        return true;
                    }
                }
            }
            return false;
        }
        if (($f['type'] ?? '') === 'gradedist') {
            foreach ((array)($v['counts'] ?? []) as $c) {
                if ($c !== '' && $c !== null) {
                    return true;
                }
            }
            return false;
        }
        return true;
    }
}
