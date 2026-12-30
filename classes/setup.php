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
 * "Prepare my course for NCAAA": turn the Course Specification's CLOs into Moodle Outcomes
 * and link them to the graded activities that assess them.
 *
 * @package    local_ncaaaforms
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ncaaaforms;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/gradelib.php');
require_once($CFG->libdir . '/grade/grade_outcome.php');
require_once($CFG->libdir . '/grade/grade_scale.php');
require_once($CFG->libdir . '/filelib.php');

/**
 * Course setup helper.
 */
class setup {
    /** Name of the rating scale created for CLOs. */
    public const SCALENAME = 'CLO attainment';
    /**
     * Items of the CLO attainment scale, lowest first, comma-separated.
     * The upper half (Achieved, Exceeded) counts as achieving a CLO.
     *
     * @return string
     */
    public static function scale_items(): string {
        return get_string('setup_scaleitems', 'local_ncaaaforms');
    }

    /** @var array per-course outcome cache */
    protected static $outcomes = [];

    /**
     * Can the user run the wizard in this course?
     *
     * @param \stdClass $course
     * @return bool
     */
    public static function can_setup(\stdClass $course): bool {
        $ctx = \context_course::instance($course->id);
        return has_capability('moodle/grade:manageoutcomes', $ctx) || has_capability('moodle/grade:manage', $ctx);
    }

    /**
     * Outcomes available in a course, cached.
     *
     * @param int $courseid
     * @return \grade_outcome[]
     */
    protected static function course_outcomes(int $courseid): array {
        if (!isset(self::$outcomes[$courseid])) {
            self::$outcomes[$courseid] = \grade_outcome::fetch_all_available($courseid) ?: [];
        }
        return self::$outcomes[$courseid];
    }

    /**
     * Find the Moodle outcome that stands for a CLO: short name "CLO 2.1 ..." or the same text.
     *
     * @param int $courseid
     * @param string $code
     * @param string $text
     * @return int|null
     */
    public static function match_outcome(int $courseid, string $code, string $text): ?int {
        $text = \core_text::strtolower(trim(preg_replace('/\s+/', ' ', $text)));
        foreach (self::course_outcomes($courseid) as $o) {
            if ($code !== '' && preg_match('/^CLO\s*' . preg_quote($code, '/') . '(?![0-9.])/i', trim($o->shortname))) {
                return (int)$o->id;
            }
        }
        if ($text !== '') {
            foreach (self::course_outcomes($courseid) as $o) {
                if (\core_text::strtolower(trim(preg_replace('/\s+/', ' ', $o->fullname))) === $text) {
                    return (int)$o->id;
                }
            }
        }
        return null;
    }

    /**
     * CLOs of the course's latest Course Specification.
     *
     * @param int $courseid
     * @return array [doc|null, rows]
     */
    public static function spec_clos(int $courseid): array {
        $spec = workflow::latest_doc('coursespec', $courseid);
        if (!$spec) {
            return [null, []];
        }
        $data = json_decode($spec->data ?? '', true) ?: [];
        $rows = [];
        foreach (['k', 's', 'v'] as $g) {
            foreach ((array)($data['clos'][$g] ?? []) as $row) {
                if (trim((string)($row['clo'] ?? '')) === '') {
                    continue;
                }
                $code = (string)($row['code'] ?? '');
                $plos = array_values(array_filter((array)($row['plos'] ?? [])));
                $oid = !empty($row['outcomeid']) && self::outcome_in_course($courseid, (int)$row['outcomeid']) ?
                    (int)$row['outcomeid'] : self::match_outcome($courseid, $code, (string)$row['clo']);
                $rows[] = ['group' => $g, 'code' => $code, 'clo' => trim((string)$row['clo']), 'plos' => $plos,
                    'methods' => implode(', ', (array)($row['methods'] ?? [])), 'outcomeid' => $oid];
            }
        }
        return [$spec, $rows];
    }

    /**
     * Is an outcome available in the course?
     *
     * @param int $courseid
     * @param int $oid
     * @return bool
     */
    protected static function outcome_in_course(int $courseid, int $oid): bool {
        foreach (self::course_outcomes($courseid) as $o) {
            if ((int)$o->id === $oid) {
                return true;
            }
        }
        return false;
    }

    /**
     * Graded activities of the course and the outcomes already linked to each.
     *
     * @param int $courseid
     * @return array key "mod:instance" => [name, modname, instance, cmid, links => [outcomeid => itemid],
     *     graded => [outcomeid => bool]]
     */
    public static function activities(int $courseid): array {
        global $DB;
        $modinfo = get_fast_modinfo($courseid);
        $items = \grade_item::fetch_all(['courseid' => $courseid, 'itemtype' => 'mod']) ?: [];
        $acts = [];
        foreach ($items as $it) {
            if (!empty($it->outcomeid) || (int)$it->itemnumber !== 0) {
                continue;
            }
            $cm = null;
            foreach ($modinfo->get_instances_of($it->itemmodule) as $c) {
                if ((int)$c->instance === (int)$it->iteminstance) {
                    $cm = $c;
                }
            }
            if (!$cm || $cm->deletioninprogress) {
                continue;
            }
            $acts[$it->itemmodule . ':' . $it->iteminstance] = ['name' => $cm->get_formatted_name(),
                'modname' => $it->itemmodule, 'instance' => (int)$it->iteminstance, 'cmid' => (int)$cm->id,
                'sortorder' => (int)$it->sortorder, 'links' => [], 'graded' => []];
        }
        foreach ($items as $it) {
            if (empty($it->outcomeid)) {
                continue;
            }
            $key = $it->itemmodule . ':' . $it->iteminstance;
            if (isset($acts[$key])) {
                $acts[$key]['links'][(int)$it->outcomeid] = (int)$it->id;
                $acts[$key]['graded'][(int)$it->outcomeid] = $DB->record_exists_select(
                    'grade_grades',
                    'itemid = :i AND finalgrade IS NOT NULL',
                    ['i' => $it->id]
                );
            }
        }
        uasort($acts, function ($a, $b) {
            return $a['sortorder'] <=> $b['sortorder'];
        });
        return $acts;
    }

    /**
     * The CLO rating scale: an existing course or site scale with this name, or a new course scale.
     *
     * @param int $courseid
     * @return int scale id
     */
    protected static function scale(int $courseid): int {
        global $DB, $USER;
        $id = $DB->get_field_select(
            'scale',
            'MIN(id)',
            'name = :n AND (courseid = :c OR courseid = 0)',
            ['n' => self::SCALENAME, 'c' => $courseid]
        );
        if ($id) {
            return (int)$id;
        }
        $scale = new \grade_scale(['courseid' => $courseid, 'userid' => $USER->id, 'name' => self::SCALENAME,
            'scale' => self::scale_items(), 'description' => get_string('setup_scaledesc', 'local_ncaaaforms'),
            'descriptionformat' => FORMAT_HTML]);
        return (int)$scale->insert();
    }

    /**
     * Create missing outcomes and link/unlink them to activities.
     *
     * @param \stdClass $course
     * @param array $clos rows from spec_clos()
     * @param array $want key "mod:instance" => [code => true]
     * @return array counts: outcomes, linked, unlinked, kept (unlinking refused because ratings exist)
     */
    public static function apply(\stdClass $course, array $clos, array $want): array {
        global $USER;
        $res = ['outcomes' => 0, 'linked' => 0, 'unlinked' => 0, 'kept' => 0];
        $scaleid = 0;
        $oids = [];
        foreach ($clos as $row) {
            $oid = $row['outcomeid'];
            if (!$oid) {
                $scaleid = $scaleid ?: self::scale($course->id);
                $short = 'CLO ' . $row['code'] . ($row['plos'] ? ' (' . implode(', ', $row['plos']) . ')' : '');
                $o = new \grade_outcome(['courseid' => $course->id, 'shortname' => \core_text::substr($short, 0, 255),
                    'fullname' => $row['clo'], 'scaleid' => $scaleid, 'usermodified' => $USER->id,
                    'description' => get_string(
                        'setup_outcomedesc',
                        'local_ncaaaforms',
                        (object)['code' => $row['code'], 'plos' => implode(', ', $row['plos']) ?: '-']
                    ),
                    'descriptionformat' => FORMAT_HTML]);
                $oid = (int)$o->insert();
                $res['outcomes']++;
            }
            $o = \grade_outcome::fetch(['id' => $oid]);
            if ($o) {
                $o->use_in($course->id);
            }
            $oids[$row['code']] = $oid;
        }
        self::$outcomes = [];

        foreach (self::activities($course->id) as $key => $act) {
            foreach ($oids as $code => $oid) {
                $on = !empty($want[$key][$code]);
                $has = isset($act['links'][$oid]);
                if ($on && !$has) {
                    self::link($course->id, $act, $oid);
                    $res['linked']++;
                } else if (!$on && $has) {
                    if (!empty($act['graded'][$oid])) {
                        $res['kept']++;
                        continue;
                    }
                    $item = \grade_item::fetch(['id' => $act['links'][$oid]]);
                    if ($item) {
                        $item->delete('local_ncaaaforms');
                        $res['unlinked']++;
                    }
                }
            }
        }
        grade_regrade_final_grades($course->id);
        return $res;
    }

    /**
     * Add an outcome to an activity (the same grade item Moodle creates from the activity settings).
     *
     * @param int $courseid
     * @param array $act
     * @param int $oid
     */
    protected static function link(int $courseid, array $act, int $oid): void {
        global $DB;
        $outcome = \grade_outcome::fetch(['id' => $oid]);
        $max = (int)$DB->get_field_sql(
            'SELECT MAX(itemnumber) FROM {grade_items}
            WHERE courseid = :c AND itemtype = :t AND itemmodule = :m AND iteminstance = :i',
            ['c' => $courseid, 't' => 'mod', 'm' => $act['modname'], 'i' => $act['instance']]
        );
        $main = \grade_item::fetch(['courseid' => $courseid, 'itemtype' => 'mod', 'itemmodule' => $act['modname'],
            'iteminstance' => $act['instance'], 'itemnumber' => 0]);
        $item = new \grade_item(['courseid' => $courseid, 'itemtype' => 'mod', 'itemmodule' => $act['modname'],
            'iteminstance' => $act['instance'], 'itemnumber' => max(1000, $max + 1), 'itemname' => $outcome->fullname,
            'outcomeid' => $oid, 'gradetype' => GRADE_TYPE_SCALE, 'scaleid' => $outcome->scaleid,
            'aggregationcoef' => 0, 'aggregationcoef2' => 0, 'weightoverride' => 1]);
        $item->insert('local_ncaaaforms');
        if ($main && $main->categoryid) {
            $item->set_parent($main->categoryid);
            $item->move_after_sortorder($main->get_sortorder());
        }
    }
}
