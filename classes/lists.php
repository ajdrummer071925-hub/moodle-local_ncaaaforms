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
 * Admin-managed option lists feeding the drop-down menus and checkboxes.
 *
 * @package    local_ncaaaforms
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class lists {
    /** @var array|null request cache */
    protected static $cache = null;

    /**
     * List definitions: key => [title, default values].
     *
     * @return array
     */
    public static function definitions(): array {
        return [
            'programs' => ['Programs', [
                'Doctor of Medicine (MD)',
                'Bachelor of Science in Nursing (BSN)',
            ]],
            'departments' => ['Departments', [
                'Anatomy', 'Physiology', 'Biochemistry', 'Microbiology, Immunology and Infectious Diseases',
                'Pathology', 'Pharmacology and Therapeutics', 'Family and Community Medicine',
                'Internal Medicine', 'Surgery', 'Pediatrics', 'Obstetrics and Gynecology', 'Psychiatry',
                'Medical Education', 'Molecular Medicine', 'Nursing', 'E-Learning Unit',
            ]],
            'colleges' => ['Colleges', [
                'College of Medicine and Health Sciences',
                'College of Graduate Studies',
            ]],
            'levels' => ['Levels / Years', [
                'Year 1', 'Year 2', 'Year 3', 'Year 4', 'Year 5', 'Year 6',
            ]],
            'academicyears' => ['Academic years', [
                '2025-2026', '2026-2027', '2027-2028', '2028-2029',
            ]],
            'semesters' => ['Semesters', [
                'First semester', 'Second semester', 'Summer semester', 'Full academic year',
            ]],
            'otheractivities' => ['Other contact activities (specify)', [
                'Clinical skills sessions', 'Simulation sessions', 'Clinical rotation', 'Seminars',
                'Self-directed learning sessions', 'Field visits',
            ]],
            'teachingstrategies' => ['Teaching strategies', [
                'Interactive lectures', 'Small-group tutorials', 'Problem-based learning (PBL)',
                'Team-based learning (TBL)', 'Case-based learning', 'Laboratory / practical sessions',
                'Clinical skills lab training', 'Simulation-based learning', 'Bedside teaching',
                'Clinical rotations', 'Flipped classroom', 'E-learning activities (Moodle)',
                'Self-directed learning', 'Seminars and presentations', 'Group projects', 'Role play',
                'Reflective practice', 'Field visits',
            ]],
            'assessmentmethods' => ['Assessment methods', [
                'MCQ written exam', 'Short answer questions (SAQ)', 'Modified essay questions (MEQ)',
                'OSCE', 'OSPE', 'Practical / lab exam', 'Mini-CEX', 'DOPS', 'Case presentation',
                'Oral exam / viva', 'Written assignment / report', 'Project', 'Oral presentation',
                'Portfolio / logbook', 'Reflective writing', 'Online quiz', 'Peer assessment',
                'Direct observation checklist', 'Progress test',
            ]],
            'assessmenttypes' => ['Assessment activities', [
                'Quiz', 'Midterm exam', 'Final exam', 'Written assignment', 'Group project',
                'Oral presentation', 'OSCE', 'Practical exam', 'Lab report', 'Portfolio',
                'Continuous assessment', 'Essay', 'Oral test',
            ]],
            'electronicmaterials' => ['Electronic materials', [
                'AGU Moodle course page', 'Online library databases (e.g., ClinicalKey, UpToDate, PubMed)',
                'Recorded lectures', 'E-books', 'Online videos and tutorials', 'Virtual patient cases',
                'Online self-assessment quizzes',
            ]],
            'othermaterials' => ['Other learning materials', [
                'Lecture handouts', 'Laboratory manuals', 'Clinical skills checklists', 'Anatomical models',
                'Simulation scenarios', 'Journal articles',
            ]],
            'facilities' => ['Facilities', [
                'Lecture halls / classrooms', 'Tutorial rooms', 'Laboratories', 'Clinical skills lab',
                'Simulation center', 'Library', 'Hospital / clinical training sites', 'Computer lab',
                'Anatomy dissection hall / museum',
            ]],
            'technology' => ['Technology equipment', [
                'Data projector', 'Smart board', 'Computers / laptops', 'Moodle LMS',
                'Video conferencing (MS Teams / Zoom)', 'Audience response system', 'Specialized software',
                'Internet / Wi-Fi',
            ]],
            'otherequipment' => ['Other equipment', [
                'Simulation manikins', 'Microscopes', 'Laboratory equipment', 'Clinical skills models',
                'Personal protective equipment', 'Medical training devices',
            ]],
            'assessors' => ['Course quality assessors', [
                'Students', 'Faculty', 'Program Leaders', 'Peer Reviewers', 'Course Coordinator',
                'Quality Assurance Unit', 'External reviewers',
            ]],
            'qualitymethods' => ['Course quality assessment methods', ['Direct', 'Indirect']],
            'gradecomments' => ['Comments on student grades', [
                'Grade distribution is within the expected range',
                'High proportion of A+/A grades',
                'High failure rate compared with previous offerings',
                'Results comparable to the previous offering',
                'Results improved compared to the previous offering',
                'Results declined compared to the previous offering',
                'Low student attendance affected results',
                'Exam difficulty level affected results',
                'New teaching strategies had a positive effect',
                'Changes in assessment methods affected results',
                'Students\' prior preparation was insufficient',
            ]],
            'clocomments' => ['Comments on CLO assessment results', [
                'Target achieved', 'Target exceeded', 'Target partially achieved',
                'Target not achieved - review teaching strategy',
                'Target not achieved - review assessment items',
                'Insufficient assessment data for this CLO',
            ]],
            'clorecommendations' => ['CLO recommendations', [
                'Maintain current teaching and assessment strategies',
                'Revise teaching strategies for CLOs not achieved',
                'Add formative assessments for weak CLOs',
                'Improve alignment of assessment items with CLOs',
                'Review the exam blueprint',
                'Increase practical / clinical exposure',
                'Provide remedial sessions for low achievers',
                'Update learning resources',
                'Faculty development on assessment',
            ]],
            'notcoveredreasons' => ['Reasons for topics not covered', [
                'Public holiday / university closure', 'Time constraints', 'Faculty unavailability',
                'Covered in another course', 'Curriculum revision', 'Facility / equipment unavailable',
                'Clinical site unavailable',
            ]],
            'impact' => ['Extent of impact on learning outcomes', ['None', 'Low', 'Medium', 'High']],
            'compensatingactions' => ['Compensating actions', [
                'Covered through self-directed learning on Moodle', 'Make-up session scheduled',
                'Recorded lecture provided', 'Will be covered in the next course', 'Assignment given',
                'Integrated into another topic', 'No action required',
            ]],
            'improvementrecs' => ['Improvement plan - recommendations', [
                'Improve CLO attainment', 'Enhance student engagement', 'Update course content',
                'Improve assessment quality', 'Strengthen clinical training', 'Improve learning resources',
                'Reduce failure rate',
            ]],
            'improvementactions' => ['Improvement plan - actions', [
                'Introduce active learning sessions', 'Revise the exam blueprint', 'Add formative quizzes on Moodle',
                'Update references', 'Conduct item analysis', 'Increase simulation sessions',
                'Peer review of teaching', 'Provide remedial sessions',
            ]],
            'neededsupport' => ['Improvement plan - needed support', [
                'E-Learning Unit support', 'Faculty development workshop', 'Additional teaching staff',
                'Funding / budget', 'Equipment / facilities', 'IT support', 'Assessment Unit support', 'None',
            ]],
            'qualificationlevels' => ['Qualification levels', [
                'Level 6 - Bachelor', 'Level 7 - Master / Higher diploma', 'Level 8 - Doctorate',
            ]],
            'locations' => ['Program locations', ['Main campus, Manama, Kingdom of Bahrain']],
            'professions' => ['Professions / jobs', [
                'Physician', 'General practitioner', 'Medical resident', 'Registered nurse', 'Nurse educator',
                'Researcher', 'Medical educator', 'Public health specialist',
            ]],
            'sectors' => ['Occupational / professional sectors', [
                'Public hospitals', 'Private hospitals', 'Primary health care centers', 'Academic institutions',
                'Research centers', 'Military health services', 'Ministry of Health',
            ]],
            'orientation' => ['Guidance and orientation programs', [
                'New student orientation week', 'Program handbook', 'Academic advising', 'Moodle LMS orientation',
                'Library orientation', 'Clinical skills lab orientation', 'Peer mentoring',
            ]],
            'counseling' => ['Student counseling services', [
                'Academic advising', 'Career counseling', 'Psychological counseling', 'Social support services',
                'Mentorship program',
            ]],
            'specialsupport' => ['Special support', [
                'Remedial sessions for low achievers', 'Early warning system', 'Accessibility accommodations',
                'Enrichment activities for gifted students', 'Research opportunities for talented students',
            ]],
            'learningresources' => ['Program learning resources', [
                'Textbooks and references', 'E-learning resources (Moodle)', 'Online library databases',
                'Web-based resources', 'Simulation resources', 'Clinical training sites',
            ]],
            'programfacilities' => ['Program facilities and equipment', [
                'Library', 'Laboratories', 'Classrooms', 'Clinical skills lab', 'Simulation center',
                'Teaching hospitals', 'Computer labs',
            ]],
            'safety' => ['Healthy and safe learning environment procedures', [
                'Laboratory safety rules', 'Infection control policy', 'Fire and emergency evacuation plan',
                'Personal protective equipment', 'Occupational health services', 'Safety training for students',
            ]],
            'monitoring' => ['Procedures to monitor courses taught by other departments', [
                'Course specifications reviewed by program committee', 'Course reports reviewed each semester',
                'Student course evaluation surveys', 'Coordination meetings with service departments',
                'Peer review of teaching',
            ]],
            'evalareas' => ['Program evaluation areas', [
                'Leadership', 'Effectiveness of teaching', 'Effectiveness of assessment', 'Learning resources',
                'Student services', 'Partnerships', 'Graduates\' attributes',
            ]],
            'evalsources' => ['Program evaluation sources', [
                'Students', 'Graduates', 'Alumni', 'Faculty', 'Program leaders', 'Administrative staff',
                'Employers', 'Independent reviewers',
            ]],
            'evalmethods' => ['Program evaluation methods', [
                'Surveys', 'Interviews', 'Focus groups', 'Site visits', 'Document review', 'KPI analysis',
            ]],
            'evaltimes' => ['Evaluation / measurement times', [
                'Beginning of each semester', 'End of each semester', 'End of the academic year',
                'Every two years', 'Every program cycle',
            ]],
            'kpis' => ['Program KPIs (Code | KPI)', [
                'KPI-P-01 | Percentage of achieved indicators of the program operational plan objectives',
                'KPI-P-02 | Students\' evaluation of the quality of learning experience in the program',
                'KPI-P-03 | Students\' evaluation of the quality of the courses',
                'KPI-P-04 | Completion rate',
                'KPI-P-05 | First-year students retention rate',
                'KPI-P-06 | Students\' performance in the professional and/or national examinations',
                'KPI-P-07 | Graduates\' employability and enrolment in postgraduate programs',
                'KPI-P-08 | Average number of students in the class',
                'KPI-P-09 | Employers\' evaluation of the program graduates\' proficiency',
                'KPI-P-10 | Students\' satisfaction with the offered services',
                'KPI-P-11 | Ratio of students to teaching staff',
                'KPI-P-12 | Percentage of teaching staff distribution',
                'KPI-P-13 | Proportion of teaching staff leaving the program',
                'KPI-P-14 | Percentage of publications of faculty members',
                'KPI-P-15 | Rate of published research per faculty member',
                'KPI-P-16 | Citations rate in refereed journals per faculty member',
            ]],
            'kpimethods' => ['KPI measurement methods', [
                'Survey', 'Student information system data', 'HR records', 'Research office records',
                'Exam results analysis', 'Operational plan review',
            ]],
            'councils' => ['Approving councils / committees', [
                'Department Council', 'Curriculum Committee', 'Quality Assurance Committee', 'College Council',
                'Academic Council', 'University Council',
            ]],
        ];
    }

    /**
     * Get one list.
     *
     * @param string $key
     * @return string[]
     */
    public static function get(string $key): array {
        $all = self::get_all();
        return $all[$key] ?? [];
    }

    /**
     * Get every list, keyed by list key.
     *
     * @return array
     */
    public static function get_all(): array {
        global $DB;
        if (self::$cache !== null) {
            return self::$cache;
        }
        $out = [];
        foreach (self::definitions() as $key => $def) {
            $out[$key] = [];
        }
        $records = $DB->get_records('local_ncaaaforms_list', null, 'listkey, sortorder, id', 'id, listkey, value');
        foreach ($records as $r) {
            $out[$r->listkey][] = $r->value;
        }
        // Lists added by a later plugin version that have never been saved fall back to their defaults.
        foreach (self::definitions() as $key => $def) {
            if (empty($out[$key])) {
                $out[$key] = $def[1];
            }
        }
        self::$cache = $out;
        return $out;
    }

    /**
     * Replace a list.
     *
     * @param string $key
     * @param string[] $values
     */
    public static function set(string $key, array $values): void {
        global $DB;
        $DB->delete_records('local_ncaaaforms_list', ['listkey' => $key]);
        $i = 0;
        $seen = [];
        foreach ($values as $v) {
            $v = trim(\core_text::substr(trim($v), 0, 1333));
            if ($v === '' || isset($seen[$v])) {
                continue;
            }
            $seen[$v] = true;
            $DB->insert_record('local_ncaaaforms_list', (object)['listkey' => $key, 'value' => $v, 'sortorder' => $i++]);
        }
        self::$cache = null;
    }

    /**
     * Reset a list to its defaults.
     *
     * @param string $key
     */
    public static function reset(string $key): void {
        $defs = self::definitions();
        if (isset($defs[$key])) {
            self::set($key, $defs[$key][1]);
        }
    }
}
