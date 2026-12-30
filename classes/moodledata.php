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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/gradelib.php');
require_once($CFG->dirroot . '/grade/lib.php');

/**
 * Collects Moodle data used to pre-fill forms and populate the drop-down menus.
 *
 * @package    local_ncaaaforms
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class moodledata {
    /**
     * The institution name shown on the forms: the plugin setting, or the site's full name when it is empty.
     *
     * @return string
     */
    public static function institution(): string {
        global $SITE;
        $name = trim((string)get_config('local_ncaaaforms', 'institution'));
        return $name !== '' ? $name : format_string($SITE->fullname);
    }

    /**
     * Build the JS context for the form engine.
     *
     * @param string $formtype
     * @param \stdClass|null $course
     * @param int $docid The document being edited, 0 for a new one
     * @return array
     */
    public static function build(string $formtype, ?\stdClass $course, int $docid = 0): array {
        $ctx = [
            'lists' => lists::get_all(),
            'weeks' => (int)(get_config('local_ncaaaforms', 'weeks') ?: 18),
            'target' => (float)(get_config('local_ncaaaforms', 'target') ?: 70),
            'auto' => [
                'today' => date('Y-m-d'),
                'institution' => self::institution(),
                'college' => (string)get_config('local_ncaaaforms', 'college'),
            ],
            'courses' => self::courses(),
            'plos' => self::program_plos(),
            'teachers' => [],
            'sections' => [],
            'gradeitems' => [],
            'outcomes' => [],
            'gradedist' => null,
            'attainment' => new \stdClass(),
            'cloatt' => new \stdClass(),
            'spec' => null,
            'available' => ['course' => true, 'grades' => true, 'outcomes' => true],
            'defaultsource' => get_config('local_ncaaaforms', 'defaultsource') ?: 'smart',
            'reports' => [],
            'followupstatuses' => loop::FOLLOWUP,
            'setupurl' => '',
        ];
        if (!$course) {
            if ($formtype === 'programreport') {
                $ctx['apr'] = apr::context();
            }
            return $ctx;
        }
        $context = \context_course::instance($course->id);
        $code = $course->idnumber !== '' ? $course->idnumber : $course->shortname;
        $ctx['auto']['coursecodetitle'] = $code . ' - ' . format_string(
            $course->fullname,
            true,
            ['context' => $context, 'escape' => false]
        );
        // Drop inline emphasis first: html_to_text() would turn italics into _underscores_ and bold into CAPITALS.
        $summary = format_text($course->summary ?? '', $course->summaryformat ?? FORMAT_HTML, ['context' => $context]);
        $summary = preg_replace('~</?(em|i|strong|b|u|span|mark|small)\b[^>]*>~i', '', $summary);
        $ctx['auto']['coursesummary'] = trim(html_to_text($summary, 0, false));

        // Teachers.
        $teachers = get_enrolled_users($context, 'moodle/grade:viewall', 0, 'u.*', 'u.lastname, u.firstname');
        foreach ($teachers as $t) {
            $ctx['teachers'][] = fullname($t);
        }

        // Sections.
        $modinfo = get_fast_modinfo($course);
        foreach ($modinfo->get_section_info_all() as $section) {
            if ($section->section == 0) {
                continue;
            }
            if (!empty($section->component)) {
                continue; // Delegated sections (subsections) in 4.5.
            }
            $ctx['sections'][] = get_section_name($course, $section);
        }

        // Gradebook.
        try {
            if (function_exists('grade_regrade_final_grades_if_required')) {
                grade_regrade_final_grades_if_required($course);
            }
        } catch (\Throwable $e) {
            debugging('local_ncaaaforms regrade: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
        $ctx['gradeitems'] = self::grade_items($course->id);
        foreach (\grade_outcome::fetch_all_available($course->id) as $o) {
            $ctx['outcomes'][] = ['id' => (int)$o->id, 'label' => format_string($o->fullname, true, ['escape' => false])];
        }

        $ctx['available']['grades'] = !empty($ctx['gradeitems']);
        $ctx['available']['outcomes'] = !empty($ctx['outcomes']);
        $students = self::student_ids($context);
        $ctx['auto']['studentcount'] = count($students);
        [$dist, $completed] = self::grade_distribution($course->id, $students);
        $ctx['gradedist'] = $dist;
        $ctx['auto']['completedcount'] = $completed;
        $ctx['attainment'] = (object)self::outcome_attainment($course->id, $students);

        if ($formtype === 'coursereport') {
            $ctx['reports'] = loop::previous_reports($course->id, $docid);
        }
        if (setup::can_setup($course)) {
            $ctx['setupurl'] = (new \moodle_url('/local/ncaaaforms/setup.php', ['courseid' => $course->id]))->out(false);
        }

        // Latest approved (or latest) course specification of this course.
        $spec = workflow::latest_doc('coursespec', $course->id);
        if ($spec && !workflow::can_view($spec)) {
            $spec = null;
        }
        if ($spec) {
            $sdata = json_decode($spec->data ?? '', true) ?: [];
            $ctx['auto']['specprogram'] = $sdata['program'] ?? '';
            $ctx['auto']['specdepartment'] = $sdata['department'] ?? '';
            $clos = ['k' => [], 's' => [], 'v' => []];
            foreach (($sdata['clos'] ?? []) as $g => $rows) {
                foreach ((array)$rows as $i => $row) {
                    $clos[$g][] = [
                        'code' => $row['code'] ?? '',
                        'clo' => $row['clo'] ?? '',
                        'outcomeid' => $row['outcomeid'] ?? setup::match_outcome(
                            $course->id,
                            (string)($row['code'] ?? ''),
                            (string)($row['clo'] ?? '')
                        ),
                        'plos' => implode(', ', (array)($row['plos'] ?? [])),
                        'methods' => implode(', ', (array)($row['methods'] ?? [])),
                    ];
                }
            }
            $topics = [];
            foreach (($sdata['topics'] ?? []) as $row) {
                if (!empty($row['topic'])) {
                    $topics[] = $row['topic'];
                }
            }
            $ctx['spec'] = ['id' => (int)$spec->id, 'status' => $spec->status, 'docversion' => (int)$spec->docversion,
                'clos' => $clos, 'topics' => $topics];
        }

        // CLO actual levels from outcome ratings and CLO-tagged quiz questions.
        $map = [];
        foreach (($ctx['spec']['clos'] ?? []) as $rows) {
            foreach ($rows as $row) {
                if ($row['code'] !== '') {
                    $map[(string)$row['code']] = $row['outcomeid'] ? (int)$row['outcomeid'] : null;
                }
            }
        }
        $ctx['cloatt'] = (object)cloevidence::attainment($course->id, $students, $map);
        if ((array)$ctx['cloatt']) {
            $ctx['available']['outcomes'] = true;
        }
        return $ctx;
    }

    /**
     * Courses the user may see, with information from their approved course specification.
     *
     * Hidden courses are left out unless the user can view hidden courses there. Only approved
     * specifications are used: drafts and submitted versions are not shared with other forms.
     *
     * @return array
     */
    protected static function courses(): array {
        global $DB;
        $specs = [];
        $records = $DB->get_records(
            'local_ncaaaforms_doc',
            ['formtype' => 'coursespec', 'status' => 'approved'],
            'docversion ASC, id ASC',
            'id, courseid, data'
        );
        foreach ($records as $r) {
            // The highest approved version wins.
            $d = json_decode($r->data ?? '', true) ?: [];
            $specs[$r->courseid] = [
                'status' => 'approved',
                'program' => $d['program'] ?? '',
                'credits' => $d['credit_hours'] ?? '',
                'level' => $d['level'] ?? '',
                'reqel' => $d['course_type_b'] ?? '',
                'prereq' => implode(', ', (array)($d['prerequisites'] ?? [])),
                'type' => self::requirement_type((array)($d['course_type_a'] ?? [])),
            ];
        }
        $out = [];
        $ctxfields = \context_helper::get_preload_record_columns_sql('ctx');
        $courses = $DB->get_records_sql(
            "SELECT c.id, c.shortname, c.fullname, c.idnumber, c.visible, $ctxfields
               FROM {course} c
               JOIN {context} ctx ON ctx.instanceid = c.id AND ctx.contextlevel = :lvl
              WHERE c.id <> :site
           ORDER BY c.shortname",
            ['site' => SITEID, 'lvl' => CONTEXT_COURSE]
        );
        foreach ($courses as $c) {
            \context_helper::preload_from_record($c);
            $context = \context_course::instance($c->id);
            if (!$c->visible && !has_capability('moodle/course:viewhiddencourses', $context)) {
                continue;
            }
            $code = $c->idnumber !== '' ? $c->idnumber : $c->shortname;
            $title = format_string($c->fullname, true, ['context' => $context, 'escape' => false]);
            $out[] = ['id' => (int)$c->id, 'code' => $code, 'title' => $title, 'label' => $code . ' - ' . $title,
                'spec' => $specs[$c->id] ?? null];
        }
        return $out;
    }

    /**
     * Map the Course type (A) ticks to the program "type of requirements".
     *
     * @param array $types
     * @return string
     */
    protected static function requirement_type(array $types): string {
        if (in_array('University', $types)) {
            return 'Institution';
        }
        if (in_array('College', $types)) {
            return 'College';
        }
        return $types ? 'Program' : '';
    }

    /**
     * PLOs per program, from the latest approved program specification (otherwise the latest one the user may view).
     *
     * @return array program => [k => [[code,text]], s => ..., v => ...]
     */
    protected static function program_plos(): array {
        global $DB;
        $out = [];
        $status = [];
        $records = $DB->get_records(
            'local_ncaaaforms_doc',
            ['formtype' => 'programspec'],
            'docversion ASC, id ASC',
            'id, program, status, userid, formtype, data'
        );
        foreach ($records as $r) {
            $p = (string)$r->program;
            if ($p === '' || (isset($status[$p]) && $status[$p] === 'approved' && $r->status !== 'approved')) {
                continue;
            }
            if ($r->status !== 'approved' && !workflow::can_view_program_form($r)) {
                continue; // Unapproved PLOs only for people who may see the draft.
            }
            $d = json_decode($r->data ?? '', true) ?: [];
            $plos = ['k' => [], 's' => [], 'v' => []];
            foreach (($d['plos'] ?? []) as $g => $rows) {
                foreach ((array)$rows as $row) {
                    if (!empty($row['code'])) {
                        $plos[$g][] = ['code' => $row['code'], 'text' => (string)($row['text'] ?? '')];
                    }
                }
            }
            $out[$p] = $plos;
            $status[$p] = $r->status;
        }
        return $out;
    }

    /**
     * Students = users holding a student-archetype role in the course.
     *
     * @param \context_course $context
     * @return int[]
     */
    protected static function student_ids(\context_course $context): array {
        global $DB;
        $roles = array_keys(get_archetype_roles('student'));
        if (!$roles) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal($roles, SQL_PARAMS_NAMED);
        $params['ctx'] = $context->id;
        return $DB->get_fieldset_sql("SELECT DISTINCT ra.userid FROM {role_assignments} ra
                                       WHERE ra.contextid = :ctx AND ra.roleid $insql", $params);
    }

    /**
     * Graded activities with their weight in the course total.
     *
     * @param int $courseid
     * @return array
     */
    protected static function grade_items(int $courseid): array {
        $items = \grade_item::fetch_all(['courseid' => $courseid]) ?: [];
        $usable = [];
        $sumcoef2 = 0;
        $summax = 0;
        foreach ($items as $item) {
            if (
                in_array($item->itemtype, ['course', 'category']) || !empty($item->outcomeid)
                    || $item->gradetype == GRADE_TYPE_NONE || $item->gradetype == GRADE_TYPE_TEXT
            ) {
                continue;
            }
            $usable[] = $item;
            $sumcoef2 += (float)$item->aggregationcoef2;
            $summax += (float)$item->grademax;
        }
        usort($usable, function ($a, $b) {
            return $a->sortorder <=> $b->sortorder;
        });
        $out = [];
        foreach ($usable as $item) {
            if ($sumcoef2 > 0) {
                $weight = (float)$item->aggregationcoef2 * 100;
            } else {
                $weight = $summax > 0 ? (float)$item->grademax / $summax * 100 : 0;
            }
            $out[] = ['name' => format_string($item->get_name(), true, ['escape' => false]), 'weight' => round($weight, 1)];
        }
        return $out;
    }

    /**
     * Letter boundaries from the plugin settings.
     *
     * @return array letter => min percentage, highest first
     */
    public static function letter_boundaries(): array {
        $raw = get_config('local_ncaaaforms', 'letters') ?: 'A+=95,A=90,B+=85,B=80,C+=75,C=70,D+=65,D=60,F=0';
        $out = [];
        foreach (preg_split('/[,\n]+/', $raw) as $pair) {
            if (strpos($pair, '=') === false) {
                continue;
            }
            [$l, $v] = array_map('trim', explode('=', $pair, 2));
            $out[$l] = (float)$v;
        }
        arsort($out);
        return $out;
    }

    /**
     * Grade distribution from the course total.
     *
     * @param int $courseid
     * @param int[] $students
     * @return array [distribution, number completed]
     */
    protected static function grade_distribution(int $courseid, array $students): array {
        $letters = self::letter_boundaries();
        $counts = [];
        foreach (
            ['A+', 'A', 'B+', 'B', 'C+', 'C', 'D+', 'D', 'F', 'Denied Entry', 'In Progress', 'Incomplete',
                    'Pass', 'Fail', 'Withdrawn'] as $k
        ) {
            $counts[$k] = 0;
        }
        $completed = 0;
        $courseitem = \grade_item::fetch_course_item($courseid);
        $grades = ($courseitem && $students) ? \grade_grade::fetch_users_grades($courseitem, $students, false) : [];
        $passmark = $letters['D'] ?? 60;
        foreach ($students as $uid) {
            $g = $grades[$uid] ?? null;
            if (!$g || $g->finalgrade === null) {
                $counts['In Progress']++;
                continue;
            }
            $range = (float)$courseitem->grademax - (float)$courseitem->grademin;
            $pct = $range > 0 ? ((float)$g->finalgrade - (float)$courseitem->grademin) / $range * 100 : 0;
            $completed++;
            foreach ($letters as $l => $min) {
                if ($pct >= $min - 0.00001) {
                    if (isset($counts[$l])) {
                        $counts[$l]++;
                    }
                    break;
                }
            }
            $counts[$pct >= $passmark ? 'Pass' : 'Fail']++;
        }
        return [['counts' => $counts], $completed];
    }

    /**
     * CLO attainment per Moodle outcome: the percentage of graded students whose outcome grade is in the
     * upper half of the outcome's scale (e.g. "Achieved" or "Exceeded" on a 4-level scale), across every
     * activity that assesses the outcome (each student's ratings are averaged first).
     *
     * @param int $courseid
     * @param int[] $students
     * @return array outcomeid => percentage
     */
    protected static function outcome_attainment(int $courseid, array $students): array {
        $items = \grade_item::fetch_all(['courseid' => $courseid]) ?: [];
        $peruser = [];
        foreach ($items as $item) {
            if (empty($item->outcomeid) || !$students) {
                continue;
            }
            $range = (float)$item->grademax - (float)$item->grademin;
            if ($range <= 0) {
                continue;
            }
            foreach (\grade_grade::fetch_users_grades($item, $students, false) as $g) {
                if ($g->finalgrade === null) {
                    continue;
                }
                $oid = (int)$item->outcomeid;
                $peruser[$oid][$g->userid][] = ((float)$g->finalgrade - (float)$item->grademin) / $range;
            }
        }
        $out = [];
        foreach ($peruser as $oid => $users) {
            $achieved = 0;
            foreach ($users as $vals) {
                if (array_sum($vals) / count($vals) >= 0.5 - 0.00001) {
                    $achieved++;
                }
            }
            $out[$oid] = round($achieved / count($users) * 100, 1);
        }
        return $out;
    }
}
