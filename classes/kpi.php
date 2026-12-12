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
 * KPI tracker: actual values of a program's KPIs per academic year, against the targets in its Program Specification.
 *
 * @package    local_ncaaaforms
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ncaaaforms;

use html_writer;
use moodle_url;

/**
 * KPI tracker.
 */
class kpi {
    /** KPIs where a lower value is better. */
    public const LOWERBETTER = ['KPI-P-11', 'KPI-P-13'];

    /**
     * Can the user edit KPI values?
     *
     * @return bool
     */
    public static function can_edit(): bool {
        $sys = \context_system::instance();
        return hub::can('local/ncaaaforms:editprogram') || has_capability('local/ncaaaforms:managetasks', $sys)
            || hub::has_cap('local/ncaaaforms:managetasks');
    }

    /**
     * KPI code of a label such as "KPI-P-04 | Completion rate".
     *
     * @param string $label
     * @return string
     */
    public static function code(string $label): string {
        $parts = explode('|', $label, 2);
        return trim($parts[0]);
    }

    /**
     * KPIs and targets from the program's approved specification.
     *
     * @param string $program
     * @return array code => [code, kpi, target]
     */
    public static function definitions(string $program): array {
        $spec = plodash::programs()[$program] ?? null;
        $out = [];
        foreach ((array)($spec['kpis'] ?? []) as $row) {
            if (empty($row['kpi'])) {
                continue;
            }
            $code = self::code($row['kpi']);
            $out[$code] = ['code' => $code, 'kpi' => trim(explode('|', $row['kpi'], 2)[1] ?? $row['kpi']),
                'target' => (string)($row['target'] ?? '')];
        }
        return $out;
    }

    /**
     * Stored values of a program for a year.
     *
     * @param string $program
     * @param string $year
     * @return array code => record
     */
    public static function values(string $program, string $year): array {
        global $DB;
        $out = [];
        foreach ($DB->get_records('local_ncaaaforms_kpi', ['program' => $program, 'year' => $year]) as $r) {
            $out[$r->code] = $r;
        }
        return $out;
    }

    /**
     * Academic years: the configured list plus years that have values or reports.
     *
     * @return string[]
     */
    public static function years(): array {
        global $DB;
        $years = array_merge(
            lists::get('academicyears'),
            plodash::years(),
            $DB->get_fieldset_sql('SELECT DISTINCT year FROM {local_ncaaaforms_kpi}')
        );
        $years = array_values(array_unique(array_filter($years)));
        rsort($years);
        return $years;
    }

    /**
     * The year before ("2026-2027" -> "2025-2026").
     *
     * @param string $year
     * @return string
     */
    public static function previous_year(string $year): string {
        if (preg_match('/^(\d{4})\s*-\s*(\d{4})$/', $year, $m)) {
            return ($m[1] - 1) . '-' . ($m[2] - 1);
        }
        return '';
    }

    /**
     * Latest submitted-or-later Course Report of each course in a program for a year.
     *
     * @param string $program
     * @param string $year
     * @return array courseid => data (+ _status, _id)
     */
    public static function program_reports(string $program, string $year): array {
        global $DB;
        $out = [];
        $recs = $DB->get_records_select(
            'local_ncaaaforms_doc',
            "formtype = 'coursereport' AND status IN ('submitted', 'endorsed', 'approved')",
            [],
            'timemodified DESC'
        );
        foreach ($recs as $r) {
            $d = json_decode($r->data ?? '', true) ?: [];
            if (($d['program'] ?? '') !== $program || ($year !== '' && ($d['academic_year'] ?? '') !== $year)) {
                continue;
            }
            if (isset($out[$r->courseid]) && !($r->status === 'approved' && $out[$r->courseid]['_status'] !== 'approved')) {
                continue;
            }
            $out[$r->courseid] = $d + ['_status' => $r->status, '_id' => (int)$r->id];
        }
        return $out;
    }

    /**
     * Values Moodle can suggest for a year, with where they come from.
     *
     * @param string $program
     * @param string $year
     * @return array code => [value, source]
     */
    public static function suggestions(string $program, string $year): array {
        $reports = self::program_reports($program, $year);
        $out = [];
        $start = $done = $n = 0;
        foreach ($reports as $d) {
            if (($d['students_start'] ?? '') !== '') {
                $start += (int)$d['students_start'];
                $done += (int)($d['students_completed'] ?? 0);
                $n++;
            }
        }
        if ($n) {
            $out['KPI-P-08'] = [round($start / $n, 1), get_string('kpi_src_class', 'local_ncaaaforms', $n)];
            if ($start) {
                $out['KPI-P-04'] = [round($done / $start * 100, 1) . '%', get_string('kpi_src_completion', 'local_ncaaaforms', $n)];
            }
        }
        return $out;
    }

    /**
     * Number in a value such as "80%", "1:12", "4.2 / 5".
     *
     * @param string $v
     * @return float|null
     */
    public static function number(string $v): ?float {
        $v = trim($v);
        if (preg_match('/^(\d+(?:\.\d+)?)\s*:\s*(\d+(?:\.\d+)?)$/', $v, $m)) {
            return (float)$m[2] > 0 ? (float)$m[1] / (float)$m[2] : null;
        }
        return preg_match('/-?\d+(?:\.\d+)?/', $v, $m) ? (float)$m[0] : null;
    }

    /**
     * Status of an actual value against its target: met, notmet or '' (cannot compare).
     *
     * @param string $code
     * @param string $target
     * @param string $actual
     * @return string
     */
    public static function status(string $code, string $target, string $actual): string {
        $t = self::number($target);
        $a = self::number($actual);
        if ($t === null || $a === null) {
            return '';
        }
        $lower = in_array($code, self::LOWERBETTER, true);
        return ($lower ? $a <= $t : $a >= $t) ? 'met' : 'notmet';
    }

    /**
     * Rows for a program and year: definitions, values, last year, status. Adds KPI-P-01 (share of KPIs met).
     *
     * @param string $program
     * @param string $year
     * @return array
     */
    public static function rows(string $program, string $year): array {
        $defs = self::definitions($program);
        $vals = self::values($program, $year);
        $prev = self::values($program, self::previous_year($year));
        $sugg = self::suggestions($program, $year);
        $rows = [];
        foreach ($defs as $code => $d) {
            $v = $vals[$code] ?? null;
            $target = $v && $v->target !== null && $v->target !== '' ? $v->target : $d['target'];
            $actual = $v ? (string)$v->actual : '';
            $rows[$code] = ['code' => $code, 'kpi' => $d['kpi'], 'target' => $target, 'actual' => $actual,
                'benchmark' => $v ? (string)$v->benchmark : '', 'note' => $v ? (string)$v->note : '',
                'previous' => isset($prev[$code]) ? (string)$prev[$code]->actual : '',
                'suggested' => $sugg[$code] ?? null, 'status' => self::status($code, $target, $actual)];
        }
        // KPI-P-01: share of the other indicators that met their target.
        if (isset($rows['KPI-P-01'])) {
            $assessed = $met = 0;
            foreach ($rows as $code => $r) {
                if ($code !== 'KPI-P-01' && $r['status'] !== '') {
                    $assessed++;
                    $met += $r['status'] === 'met' ? 1 : 0;
                }
            }
            if ($assessed) {
                $rows['KPI-P-01']['suggested'] = [round($met / $assessed * 100, 1) . '%',
                    get_string('kpi_src_p01', 'local_ncaaaforms', (object)['met' => $met, 'n' => $assessed])];
            }
        }
        return $rows;
    }

    /**
     * Save posted values.
     *
     * @param string $program
     * @param string $year
     * @param array $posted code => [actual, benchmark, note, target]
     */
    public static function save(string $program, string $year, array $posted): void {
        global $DB, $USER;
        $defs = self::definitions($program);
        foreach ($posted as $code => $p) {
            if (!isset($defs[$code])) {
                continue;
            }
            $rec = $DB->get_record('local_ncaaaforms_kpi', ['program' => $program, 'year' => $year, 'code' => $code]);
            $fields = ['kpi' => $defs[$code]['kpi'],
                'target' => \core_text::substr(trim((string)($p['target'] ?? $defs[$code]['target'])), 0, 50),
                'actual' => \core_text::substr(trim((string)($p['actual'] ?? '')), 0, 50),
                'benchmark' => \core_text::substr(trim((string)($p['benchmark'] ?? '')), 0, 50),
                'note' => trim((string)($p['note'] ?? '')), 'usermodified' => $USER->id, 'timemodified' => time()];
            if ($rec) {
                $DB->update_record('local_ncaaaforms_kpi', (object)(['id' => $rec->id] + $fields));
            } else if ($fields['actual'] !== '' || $fields['benchmark'] !== '' || $fields['note'] !== '') {
                $DB->insert_record('local_ncaaaforms_kpi', (object)(['program' => $program, 'year' => $year, 'code' => $code]
                    + $fields));
            }
        }
    }

    /**
     * CSV text of a year's KPIs.
     *
     * @param string $program
     * @param string $year
     * @return string
     */
    public static function csv(string $program, string $year): string {
        $f = fopen('php://temp', 'w+');
        fputcsv($f, ['KPI code', 'KPI', 'Target', 'Actual ' . $year, 'Previous year', 'Benchmark', 'Status', 'Analysis']);
        foreach (self::rows($program, $year) as $r) {
            fputcsv($f, [$r['code'], $r['kpi'], $r['target'], $r['actual'], $r['previous'], $r['benchmark'],
                $r['status'] === 'met' ? 'Met' : ($r['status'] === 'notmet' ? 'Not met' : ''), $r['note']]);
        }
        rewind($f);
        $csv = "\xEF\xBB\xBF" . stream_get_contents($f);
        fclose($f);
        return $csv;
    }

    /**
     * Program and year chosen from the request (defaults: first program, current academic year).
     *
     * @return array [program, year, programs]
     */
    public static function choice(): array {
        $programs = plodash::programs();
        $program = optional_param('program', '', PARAM_RAW_TRIMMED);
        if (!isset($programs[$program])) {
            $program = (string)array_key_first($programs);
        }
        $year = optional_param('year', '', PARAM_RAW_TRIMMED);
        if ($year === '') {
            $y = (int)date('Y');
            $year = ((int)date('n') >= 8 ? $y : $y - 1) . '-' . ((int)date('n') >= 8 ? $y + 1 : $y);
        }
        return [$program, $year, $programs];
    }

    /**
     * Program / year picker.
     *
     * @param moodle_url $baseurl
     * @param string $program
     * @param string $year
     * @param array $programs
     * @param string $extra extra HTML inside the form
     * @return string
     */
    public static function picker(moodle_url $baseurl, string $program, string $year, array $programs, string $extra = ''): string {
        $hidden = '';
        foreach ($baseurl->params() as $k => $v) {
            $hidden .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => $k, 'value' => $v]);
        }
        $popts = '';
        foreach (array_keys($programs) as $p) {
            $popts .= html_writer::tag('option', s($p), ['value' => $p] + ($p === $program ? ['selected' => 'selected'] : []));
        }
        $yopts = '';
        foreach (array_unique(array_merge([$year], self::years())) as $y) {
            $yopts .= html_writer::tag('option', s($y), ['value' => $y] + ($y === $year ? ['selected' => 'selected'] : []));
        }
        return html_writer::tag(
            'form',
            $hidden .
            html_writer::tag('label', get_string('plo_program', 'local_ncaaaforms'), ['class' => 'mr-2 mb-0']) .
            html_writer::tag('select', $popts, ['name' => 'program', 'class' => 'custom-select mr-3 mb-2']) .
            html_writer::tag('label', get_string('plo_year', 'local_ncaaaforms'), ['class' => 'mr-2 mb-0']) .
            html_writer::tag('select', $yopts, ['name' => 'year', 'class' => 'custom-select mr-3 mb-2']) .
            html_writer::tag('button', get_string('plo_show', 'local_ncaaaforms'), ['type' => 'submit',
                'class' => 'btn btn-primary btn-sm mr-2 mb-2']) . $extra,
            ['method' => 'get', 'action' => $baseurl->out_omit_querystring(), 'class' => 'form-inline ncf-plofilters mb-3']
        );
    }

    /**
     * The tracker page body.
     *
     * @param moodle_url $baseurl
     * @return string
     */
    public static function render(moodle_url $baseurl): string {
        global $OUTPUT;
        [$program, $year, $programs] = self::choice();
        if (!$programs) {
            return $OUTPUT->notification(get_string('plo_noprograms', 'local_ncaaaforms'), 'info', false);
        }
        $edit = self::can_edit();
        if ($edit && optional_param('savekpis', 0, PARAM_BOOL) && confirm_sesskey()) {
            $posted = data_submitted();
            self::save($program, $year, json_decode(json_encode($posted->kpi ?? []), true) ?: []);
            redirect(
                new moodle_url($baseurl, ['program' => $program, 'year' => $year]),
                get_string('kpi_saved', 'local_ncaaaforms'),
                null,
                \core\output\notification::NOTIFY_SUCCESS
            );
        }
        if (optional_param('download', '', PARAM_ALPHA) === 'csv') {
            $name = clean_filename('KPIs_' . $program . '_' . $year . '.csv');
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $name . '"');
            echo self::csv($program, $year);
            exit;
        }
        $rows = self::rows($program, $year);
        $out = html_writer::tag('p', get_string('kpi_intro', 'local_ncaaaforms'), ['class' => 'text-muted']);
        $out .= self::picker($baseurl, $program, $year, $programs, html_writer::link(
            new moodle_url(
                $baseurl,
                ['program' => $program, 'year' => $year, 'download' => 'csv']
            ),
            '<i class="fa fa-download" aria-hidden="true"></i> CSV',
            ['class' => 'btn btn-outline-secondary btn-sm mb-2']
        ) .
            evidence::button($program, $year));
        if (!$rows) {
            return $out . $OUTPUT->notification(get_string('kpi_nodefs', 'local_ncaaaforms'), 'info', false);
        }
        $met = count(array_filter($rows, function ($r) {
            return $r['status'] === 'met';
        }));
        $assessed = count(array_filter($rows, function ($r) {
            return $r['status'] !== '';
        }));
        $out .= html_writer::div(
            html_writer::div(html_writer::div($met . ' / ' . $assessed, 'ncf-statnum') .
                html_writer::div(get_string('kpi_stat_met', 'local_ncaaaforms'), 'ncf-statlabel'), 'ncf-stat') .
            html_writer::div(html_writer::div($assessed . ' / ' . count($rows), 'ncf-statnum') .
                html_writer::div(get_string('kpi_stat_entered', 'local_ncaaaforms', $year), 'ncf-statlabel'), 'ncf-stat'),
            'ncf-plostats'
        );

        $prevyear = self::previous_year($year);
        $head = '';
        foreach (
            ['KPI', get_string('kpi_target', 'local_ncaaaforms'), $prevyear ?: get_string('kpi_previous', 'local_ncaaaforms'),
                get_string('kpi_actual', 'local_ncaaaforms', $year), get_string('kpi_benchmark', 'local_ncaaaforms'),
                get_string('status'), get_string('kpi_analysis', 'local_ncaaaforms')] as $h
        ) {
            $head .= html_writer::tag('th', s($h));
        }
        $body = '';
        foreach ($rows as $code => $r) {
            $name = 'kpi[' . $code . ']';
            $inp = function ($field, $val, $w = '7rem') use ($name, $edit) {
                return $edit ? html_writer::empty_tag('input', ['type' => 'text', 'name' => $name . '[' . $field . ']',
                    'value' => $val, 'class' => 'form-control form-control-sm ncf-kpi-' . $field, 'style' => 'width:' . $w])
                    : s($val);
            };
            $actual = $inp('actual', $r['actual']);
            if ($r['suggested'] && $edit) {
                $actual .= html_writer::tag(
                    'button',
                    get_string('kpi_use', 'local_ncaaaforms', $r['suggested'][0]),
                    ['type' => 'button', 'class' => 'btn btn-link btn-sm p-0 ncf-kpi-suggest', 'data-value' => $r['suggested'][0],
                    'title' => $r['suggested'][1]]
                );
            }
            $trend = '';
            $pn = self::number($r['previous']);
            $an = self::number($r['actual']);
            if ($pn !== null && $an !== null && $pn != $an) {
                $up = $an > $pn;
                $good = in_array($code, self::LOWERBETTER, true) ? !$up : $up;
                $trend = html_writer::span($up ? ' ▲' : ' ▼', $good ? 'text-success' : 'text-danger');
            }
            $badge = $r['status'] === 'met' ? html_writer::span(get_string('kpi_met', 'local_ncaaaforms'), 'badge badge-success') :
                ($r['status'] === 'notmet' ? html_writer::span(get_string('kpi_notmet', 'local_ncaaaforms'), 'badge badge-danger') :
                html_writer::span('–', 'text-muted'));
            $body .= html_writer::tag(
                'tr',
                html_writer::tag('td', html_writer::tag('strong', s($code)) . html_writer::div(s($r['kpi']), 'small')) .
                html_writer::tag('td', $inp('target', $r['target'], '6rem')) .
                html_writer::tag('td', s($r['previous'] !== '' ? $r['previous'] : '–'), ['class' => 'text-muted']) .
                html_writer::tag('td', $actual . $trend) .
                html_writer::tag('td', $inp('benchmark', $r['benchmark'], '6rem')) .
                html_writer::tag('td', $badge) .
                html_writer::tag('td', $edit ? html_writer::tag('textarea', s($r['note']), ['name' => $name . '[note]', 'rows' => 1,
                'class' => 'form-control form-control-sm']) : s($r['note']))
            );
        }
        $table = html_writer::div(html_writer::tag('table', html_writer::tag('thead', html_writer::tag('tr', $head)) .
            html_writer::tag('tbody', $body), ['class' => 'table table-sm table-bordered ncf-kpitable']), 'table-responsive');
        if ($edit) {
            $table = html_writer::tag(
                'form',
                html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey',
                'value' => sesskey()]) . html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'savekpis', 'value' => 1]) .
                html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'program', 'value' => $program]) .
                html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'year', 'value' => $year]) . $table .
                html_writer::tag('button', get_string('savechanges'), ['type' => 'submit', 'class' => 'btn btn-primary']),
                ['method' => 'post', 'action' => (new moodle_url($baseurl, ['program' => $program, 'year' => $year]))->out(false)]
            );
        }
        $out .= $table;
        return $out . html_writer::script('document.querySelectorAll(".ncf-kpi-suggest").forEach(function(b){' .
            'b.addEventListener("click",function(){var i=b.closest("td").querySelector("input");' .
            'i.value=b.getAttribute("data-value");' .
            'i.focus();});});');
    }
}
