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
 * Annual Program Report: the data it is assembled from (PLO attainment, course results, KPIs, last year's plan).
 *
 * @package    local_ncaaaforms
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ncaaaforms;

/**
 * Annual Program Report data.
 */
class apr {
    /**
     * Everything the report can load for one program and academic year.
     *
     * @param string $program
     * @param string $year
     * @return array
     */
    public static function data(string $program, string $year): array {
        $target = (float)(get_config('local_ncaaaforms', 'target') ?: 70);
        $dash = plodash::build($program, $year, false);
        $reports = kpi::program_reports($program, $year);

        // PLOs, with the assessment methods of the CLOs aligned with them.
        $methods = [];
        foreach ($reports as $d) {
            foreach ((array)($d['clo_results'] ?? []) as $rows) {
                foreach ((array)$rows as $row) {
                    $plos = is_array($row['plos'] ?? '') ? $row['plos'] : preg_split('/[\s,;\/]+/', (string)($row['plos'] ?? ''));
                    foreach ($plos as $p) {
                        $p = strtoupper(trim((string)$p));
                        foreach (preg_split('/\s*,\s*/', (string)($row['methods'] ?? '')) as $m) {
                            if ($p !== '' && trim($m) !== '') {
                                $methods[$p][trim($m)] = true;
                            }
                        }
                    }
                }
            }
        }
        $plos = [];
        foreach (($dash['plos'] ?? []) as $code => $p) {
            $s = $dash['summary'][$code];
            $plos[] = ['code' => $code, 'plo' => $p['text'], 'methods' => implode(', ', array_keys($methods[$code] ?? [])),
                'courses' => $s['courses'] ? get_string('plo_card_courses', 'local_ncaaaforms', (object)['met' => $s['met'],
                    'n' => $s['courses']]) : get_string('plo_card_none', 'local_ncaaaforms'),
                'target' => $target, 'actual' => $s['value'] === null ? '' : $s['value'], 'status' => '', 'comment' => ''];
        }

        // Course results.
        $courses = [];
        foreach (($dash['courses'] ?? []) as $c) {
            $d = $c['courseid'] ? ($reports[$c['courseid']] ?? null) : null;
            $row = ['code' => $c['code'], 'title' => $c['title'], 'report' => get_string('plo_noreport', 'local_ncaaaforms'),
                'students' => '', 'passrate' => '', 'clos' => '', 'comment' => ''];
            if ($d) {
                $row['report'] = get_string('status_' . $d['_status'], 'local_ncaaaforms');
                $row['students'] = (string)($d['students_start'] ?? '');
                $counts = $d['gradedist']['counts'] ?? [];
                $graded = (int)($counts['Pass'] ?? 0) + (int)($counts['Fail'] ?? 0);
                $row['passrate'] = $graded ? round(($counts['Pass'] ?? 0) / $graded * 100, 1) : '';
                $n = $ok = 0;
                foreach ((array)($d['clo_results'] ?? []) as $rows) {
                    foreach ((array)$rows as $r) {
                        if (($r['actual'] ?? '') === '') {
                            continue;
                        }
                        $n++;
                        $t = ($r['target'] ?? '') === '' ? $target : (float)$r['target'];
                        $ok += (float)$r['actual'] >= $t ? 1 : 0;
                    }
                }
                $row['clos'] = $n ? get_string('apr_closmet', 'local_ncaaaforms', (object)['met' => $ok, 'n' => $n]) : '';
            }
            $courses[] = $row;
        }

        // KPIs.
        $kpis = [];
        foreach (kpi::rows($program, $year) as $r) {
            $kpis[] = ['kpi' => $r['code'] . ' | ' . $r['kpi'], 'target' => $r['target'], 'actual' => $r['actual'],
                'previous' => $r['previous'], 'benchmark' => $r['benchmark'],
                'result' => $r['status'] === 'met' ? get_string('kpi_met', 'local_ncaaaforms') :
                    ($r['status'] === 'notmet' ? get_string('kpi_notmet', 'local_ncaaaforms') : ''),
                'analysis' => $r['note']];
        }

        // Last year's development plan.
        $plan = [];
        $prev = self::previous_report($program, kpi::previous_year($year));
        foreach ((array)($prev['devplan'] ?? []) as $r) {
            $plan[] = ['area' => (string)($r['area'] ?? ''), 'action' => (string)($r['actions'] ?? ''),
                'responsibility' => (string)($r['responsibility'] ?? ''), 'status' => '', 'evidence' => ''];
        }

        return [
            'plos' => $plos,
            'courses' => $courses,
            'kpis' => $kpis,
            'prevplan' => $plan,
            'stats' => ['courses' => count($dash['courses'] ?? []), 'reports' => count($reports)],
        ];
    }

    /**
     * Latest submitted-or-later Annual Program Report of a program for a year.
     *
     * @param string $program
     * @param string $year
     * @return array|null data
     */
    public static function previous_report(string $program, string $year): ?array {
        global $DB;
        if ($year === '') {
            return null;
        }
        $recs = $DB->get_records_select(
            'local_ncaaaforms_doc',
            "formtype = 'programreport' AND program = :p AND status IN ('submitted', 'endorsed', 'approved')",
            ['p' => $program],
            'timemodified DESC'
        );
        foreach ($recs as $r) {
            $d = json_decode($r->data ?? '', true) ?: [];
            if (($d['academic_year'] ?? '') === $year) {
                return $d;
            }
        }
        return null;
    }

    /**
     * Preloaded data for the form: every approved program for the configured and reported academic years.
     *
     * @return array program => year => data
     */
    public static function context(): array {
        $out = [];
        $years = array_slice(kpi::years(), 0, 6);
        foreach (array_keys(plodash::programs()) as $p) {
            foreach ($years as $y) {
                $out[$p][$y] = self::data($p, $y);
            }
        }
        return $out;
    }
}
