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
 * Closing the loop: previous cycles' CLO results and improvement plans, and the checks that tie them together.
 *
 * @package    local_ncaaaforms
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ncaaaforms;

/**
 * Closing-the-loop helper.
 */
class loop {
    /** Follow-up statuses for a previous action. */
    public const FOLLOWUP = ['Implemented', 'Partially implemented', 'In progress', 'Not implemented'];

    /**
     * Earlier course reports of a course (submitted or later), newest cycle first, approved before others.
     *
     * @param int $courseid
     * @param int $excludeid the report being edited
     * @return array
     */
    public static function previous_reports(int $courseid, int $excludeid = 0): array {
        global $DB;
        $recs = $DB->get_records_select(
            'local_ncaaaforms_doc',
            "formtype = 'coursereport' AND courseid = :c AND id <> :ex AND status IN ('submitted', 'endorsed', 'approved')",
            ['c' => $courseid, 'ex' => $excludeid],
            'timemodified DESC'
        );
        $target = (float)(get_config('local_ncaaaforms', 'target') ?: 70);
        $out = [];
        foreach ($recs as $r) {
            $d = json_decode($r->data ?? '', true) ?: [];
            $clos = [];
            foreach ((array)($d['clo_results'] ?? []) as $rows) {
                foreach ((array)$rows as $row) {
                    if (empty($row['code'])) {
                        continue;
                    }
                    $clos[$row['code']] = [
                        'clo' => (string)($row['clo'] ?? ''),
                        'actual' => ($row['actual'] ?? '') === '' ? null : (float)$row['actual'],
                        'target' => ($row['target'] ?? '') === '' ? $target : (float)$row['target'],
                    ];
                }
            }
            $plan = [];
            foreach ((array)($d['improvement'] ?? []) as $row) {
                $plan[] = [
                    'recommendation' => (string)($row['recommendation'] ?? ''),
                    'action' => implode('; ', (array)($row['action'] ?? [])),
                    'support' => implode('; ', (array)($row['support'] ?? [])),
                    'clos' => implode(', ', (array)($row['clos'] ?? [])),
                ];
            }
            $out[] = [
                'id' => (int)$r->id,
                'year' => (string)($d['academic_year'] ?? ''),
                'semester' => (string)($d['semester'] ?? ''),
                'cycle' => trim(($d['academic_year'] ?? '') . ', ' . ($d['semester'] ?? ''), ', '),
                'status' => $r->status,
                'statuslabel' => get_string('status_' . $r->status, 'local_ncaaaforms'),
                'url' => (new \moodle_url('/local/ncaaaforms/view.php', ['id' => $r->id]))->out(false),
                'clos' => (object)$clos,
                'plan' => $plan,
            ];
        }
        usort($out, function ($a, $b) {
            if ($a['year'] !== $b['year']) {
                return strcmp($b['year'], $a['year']);
            }
            return ($b['status'] === 'approved') <=> ($a['status'] === 'approved');
        });
        return $out;
    }

    /**
     * CLO codes below target in a report's data.
     *
     * @param array $data
     * @return string[]
     */
    public static function below_target(array $data): array {
        $default = (float)(get_config('local_ncaaaforms', 'target') ?: 70);
        $codes = [];
        foreach ((array)($data['clo_results'] ?? []) as $rows) {
            foreach ((array)$rows as $row) {
                $actual = $row['actual'] ?? '';
                if ($actual === '' || $actual === null || empty($row['code'])) {
                    continue;
                }
                $target = ($row['target'] ?? '') === '' ? $default : (float)$row['target'];
                if ((float)$actual < $target) {
                    $codes[] = (string)$row['code'];
                }
            }
        }
        return $codes;
    }

    /**
     * Extra problems that stop a Course Report being submitted.
     *
     * @param string $type
     * @param array $data
     * @return string[]
     */
    public static function submit_problems(string $type, array $data): array {
        if ($type === 'programreport') {
            return self::apr_problems($data);
        }
        if ($type !== 'coursereport') {
            return [];
        }
        $problems = [];
        $covered = [];
        foreach ((array)($data['improvement'] ?? []) as $row) {
            foreach ((array)($row['clos'] ?? []) as $c) {
                $covered[$c] = true;
            }
        }
        foreach (self::below_target($data) as $code) {
            if (empty($covered[$code])) {
                $problems[] = get_string('loop_needaction', 'local_ncaaaforms', $code);
            }
        }
        foreach ((array)($data['followup'] ?? []) as $i => $row) {
            if (trim((string)($row['status'] ?? '')) === '') {
                $problems[] = get_string('loop_needfollowup', 'local_ncaaaforms', $i + 1);
            }
        }
        return $problems;
    }

    /**
     * Annual Program Report: every PLO below target needs an action; last year's actions need a status.
     *
     * @param array $data
     * @return string[]
     */
    protected static function apr_problems(array $data): array {
        $default = (float)(get_config('local_ncaaaforms', 'target') ?: 70);
        $covered = [];
        foreach ((array)($data['devplan'] ?? []) as $row) {
            foreach ((array)($row['targets'] ?? []) as $c) {
                $covered[$c] = true;
            }
        }
        $problems = [];
        foreach ((array)($data['plo_results'] ?? []) as $row) {
            $actual = $row['actual'] ?? '';
            if ($actual === '' || $actual === null || empty($row['code'])) {
                continue;
            }
            $target = ($row['target'] ?? '') === '' ? $default : (float)$row['target'];
            if ((float)$actual < $target && empty($covered[$row['code']])) {
                $problems[] = get_string('apr_needaction', 'local_ncaaaforms', $row['code']);
            }
        }
        foreach ((array)($data['apr_followup'] ?? []) as $i => $row) {
            if (trim((string)($row['status'] ?? '')) === '') {
                $problems[] = get_string('apr_needfollowup', 'local_ncaaaforms', $i + 1);
            }
        }
        return $problems;
    }
}
