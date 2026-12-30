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
 * PLO attainment dashboard: CLO results from Course Reports rolled up into the program's PLOs.
 *
 * @package    local_ncaaaforms
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ncaaaforms;

use html_writer;
use moodle_url;

/**
 * PLO dashboard.
 */
class plodash {
    /**
     * Who may see the dashboard: reviewers, approvers and task managers (site-wide or in the hub).
     *
     * @return bool
     */
    public static function can_view(): bool {
        $sys = \context_system::instance();
        foreach (['review', 'approve', 'managetasks'] as $c) {
            if (has_capability('local/ncaaaforms:' . $c, $sys) || hub::has_cap('local/ncaaaforms:' . $c)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Latest approved Program Specification of each program.
     *
     * @return array program => data
     */
    public static function programs(): array {
        global $DB;
        $out = [];
        $specs = $DB->get_records(
            'local_ncaaaforms_doc',
            ['formtype' => 'programspec', 'status' => 'approved'],
            'docversion ASC, id ASC'
        );
        foreach ($specs as $r) {
            $d = json_decode($r->data ?? '', true) ?: [];
            if (!empty($d['program'])) {
                $out[$d['program']] = $d + ['_docid' => (int)$r->id];
            }
        }
        ksort($out);
        return $out;
    }

    /**
     * An academic year from the request: "2026-2027" style, or a year listed in the plugin, else ''.
     *
     * @param string $name request parameter name
     * @return string
     */
    public static function year_param(string $name = 'year'): string {
        return self::clean_year(optional_param($name, '', PARAM_TEXT));
    }

    /**
     * Keep an academic year only when it has the expected form or is a known year.
     *
     * @param string $year
     * @return string
     */
    public static function clean_year(string $year): string {
        $year = trim($year);
        if ($year === '') {
            return '';
        }
        if (preg_match('/^\d{4}\s*-\s*\d{4}$/', $year)) {
            return $year;
        }
        return in_array($year, lists::get('academicyears'), true) || in_array($year, self::years(), true) ? $year : '';
    }

    /**
     * Academic years found in Course Reports.
     *
     * @return string[]
     */
    public static function years(): array {
        global $DB;
        $years = [];
        foreach ($DB->get_records('local_ncaaaforms_doc', ['formtype' => 'coursereport'], '', 'id, data') as $r) {
            $d = json_decode($r->data ?? '', true) ?: [];
            if (!empty($d['academic_year'])) {
                $years[$d['academic_year']] = true;
            }
        }
        $years = array_keys($years);
        rsort($years);
        return $years;
    }

    /**
     * Split a PLO cell ("K1, S2" or an array) into codes.
     *
     * @param mixed $v
     * @return string[]
     */
    protected static function codes($v): array {
        $parts = is_array($v) ? $v : preg_split('/[\s,;\/]+/', (string)$v);
        return array_values(array_unique(array_filter(array_map(function ($c) {
            return strtoupper(trim((string)$c));
        }, $parts))));
    }

    /**
     * Build the roll-up.
     *
     * @param string $program
     * @param string $year '' = latest report of each course
     * @param bool $approvedonly
     * @return array|null
     */
    public static function build(string $program, string $year, bool $approvedonly): ?array {
        global $DB;
        $programs = self::programs();
        if (!isset($programs[$program])) {
            return null;
        }
        $pspec = $programs[$program];
        $target = (float)(get_config('local_ncaaaforms', 'target') ?: 70);

        // PLOs.
        $plos = [];
        $groups = ['k' => text::get('domain_k'), 's' => text::get('domain_s'), 'v' => text::get('domain_v')];
        foreach ($groups as $g => $glabel) {
            foreach ((array)($pspec['plos'][$g] ?? []) as $p) {
                if (!empty($p['code'])) {
                    $plos[strtoupper($p['code'])] = ['code' => strtoupper($p['code']), 'text' => (string)($p['text'] ?? ''),
                        'group' => $g, 'grouplabel' => $glabel];
                }
            }
        }

        // Courses in the program plan, and the levels the mapping matrix expects.
        $courses = [];
        $expected = [];
        foreach ((array)($pspec['courses'] ?? []) as $c) {
            $cid = (int)($c['courseid'] ?? 0);
            $key = $cid ?: 'code:' . ($c['code'] ?? '');
            $courses[$key] = ['courseid' => $cid, 'code' => (string)($c['code'] ?? ''), 'title' => (string)($c['title'] ?? ''),
                'level' => (string)($c['level'] ?? ''), 'report' => null];
            foreach ((array)($pspec['matrix'][$c['code'] ?? ''] ?? []) as $plo => $lvl) {
                if (trim((string)$lvl) !== '') {
                    $expected[$key][strtoupper($plo)] = (string)$lvl;
                }
            }
        }

        // Course Reports of the program.
        $statuses = $approvedonly ? ['approved'] : ['submitted', 'endorsed', 'approved'];
        [$in, $params] = $DB->get_in_or_equal($statuses, SQL_PARAMS_NAMED);
        $recs = $DB->get_records_select(
            'local_ncaaaforms_doc',
            "formtype = 'coursereport' AND status $in",
            $params,
            'timemodified DESC'
        );
        foreach ($recs as $r) {
            $d = json_decode($r->data ?? '', true) ?: [];
            if (($d['program'] ?? '') !== $program || ($year !== '' && ($d['academic_year'] ?? '') !== $year)) {
                continue;
            }
            $key = (int)$r->courseid;
            if (!isset($courses[$key])) {
                $course = $DB->get_record('course', ['id' => $r->courseid], 'id, shortname, idnumber, fullname');
                $courses[$key] = ['courseid' => $key, 'code' => $course ? ($course->idnumber ?: $course->shortname) : '',
                    'title' => $course ? format_string($course->fullname) : '', 'level' => '', 'report' => null];
            }
            $prev = $courses[$key]['report'];
            $better = !$prev || strcmp($d['academic_year'] ?? '', $prev['year']) > 0 ||
                (($d['academic_year'] ?? '') === $prev['year'] && $r->status === 'approved' && $prev['status'] !== 'approved');
            if (!$better) {
                continue;
            }
            $clos = [];
            foreach ((array)($d['clo_results'] ?? []) as $rows) {
                foreach ((array)$rows as $row) {
                    if (($row['actual'] ?? '') === '' || empty($row['code'])) {
                        continue;
                    }
                    $clos[] = ['code' => (string)$row['code'], 'clo' => (string)($row['clo'] ?? ''),
                        'actual' => (float)$row['actual'],
                        'target' => ($row['target'] ?? '') === '' ? $target : (float)$row['target'],
                        'plos' => self::codes($row['plos'] ?? '')];
                }
            }
            $courses[$key]['report'] = ['id' => (int)$r->id, 'status' => $r->status, 'year' => (string)($d['academic_year'] ?? ''),
                'semester' => (string)($d['semester'] ?? ''), 'clos' => $clos];
        }

        // Cells and PLO summaries.
        $cells = [];
        $summary = [];
        foreach ($plos as $code => $p) {
            $summary[$code] = ['values' => [], 'met' => 0, 'courses' => 0, 'gaps' => [], 'expected' => 0];
        }
        foreach ($courses as $key => $c) {
            foreach ($plos as $code => $p) {
                $exp = $expected[$key][$code] ?? '';
                $vals = [];
                $targets = [];
                $list = [];
                foreach (($c['report']['clos'] ?? []) as $clo) {
                    if (in_array($code, $clo['plos'], true)) {
                        $vals[] = $clo['actual'];
                        $targets[] = $clo['target'];
                        $list[] = 'CLO ' . $clo['code'] . ': ' . round($clo['actual'], 1) . '%';
                    }
                }
                $cell = ['expected' => $exp, 'value' => null, 'target' => $target, 'clos' => $list, 'state' => 'none'];
                if ($exp !== '') {
                    $summary[$code]['expected']++;
                }
                if ($vals) {
                    $cell['value'] = round(array_sum($vals) / count($vals), 1);
                    $cell['target'] = round(array_sum($targets) / count($targets), 1);
                    $cell['state'] = $cell['value'] >= $cell['target'] ? 'met' :
                        ($cell['value'] >= $cell['target'] - 10 ? 'near' : 'below');
                    $summary[$code]['values'][] = $cell['value'];
                    $summary[$code]['courses']++;
                    if ($cell['state'] === 'met') {
                        $summary[$code]['met']++;
                    }
                } else if ($exp !== '') {
                    $cell['state'] = $c['report'] ? 'gap' : 'noreport';
                    if ($c['report']) {
                        $summary[$code]['gaps'][] = $c['code'];
                    }
                }
                $cells[$key][$code] = $cell;
            }
        }
        foreach ($summary as $code => &$s) {
            $s['value'] = $s['values'] ? round(array_sum($s['values']) / count($s['values']), 1) : null;
            $s['state'] = $s['value'] === null ? 'none' : ($s['value'] >= $target ? 'met' :
                ($s['value'] >= $target - 10 ? 'near' : 'below'));
        }
        unset($s);
        uasort($courses, function ($a, $b) {
            return [$a['level'], $a['code']] <=> [$b['level'], $b['code']];
        });
        return ['program' => $program, 'programdocid' => $pspec['_docid'], 'year' => $year, 'target' => $target,
            'plos' => $plos, 'courses' => $courses, 'cells' => $cells, 'summary' => $summary];
    }

    /**
     * Send the roll-up as CSV.
     *
     * @param array $r
     */
    public static function csv(array $r): void {
        $name = clean_filename('PLO_attainment_' . $r['program'] . ($r['year'] ? '_' . $r['year'] : '') . '.csv');
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        echo self::csv_string($r);
        exit;
    }

    /**
     * The PLO attainment table as CSV text.
     *
     * @param array $r Result of build()
     * @return string
     */
    public static function csv_string(array $r): string {
        $f = fopen('php://temp', 'w+');
        fwrite($f, "\xEF\xBB\xBF");
        fputcsv($f, array_merge(
            [text::get('plocsv_code'), text::get('plocsv_title'), text::get('plocsv_cycle')],
            array_keys($r['plos'])
        ));
        foreach ($r['courses'] as $key => $c) {
            $row = [$c['code'], $c['title'], $c['report'] ? trim($c['report']['year'] . ' ' . $c['report']['semester']) :
                text::get('plocsv_noreport')];
            foreach ($r['plos'] as $code => $p) {
                $cell = $r['cells'][$key][$code];
                $row[] = $cell['value'] !== null ? $cell['value'] : ($cell['state'] === 'gap' ?
                    text::get('plocsv_gap', $cell['expected']) : '');
            }
            fputcsv($f, $row);
        }
        $avg = [text::get('plocsv_program'), text::get('plocsv_average'), ''];
        foreach ($r['summary'] as $s) {
            $avg[] = $s['value'] ?? '';
        }
        fputcsv($f, $avg);
        rewind($f);
        $csv = stream_get_contents($f);
        fclose($f);
        return $csv;
    }

    /**
     * Filters, PLO cards and the course x PLO heat map.
     *
     * @param moodle_url $baseurl
     * @return string
     */
    public static function render(moodle_url $baseurl): string {
        global $OUTPUT;
        $programs = self::programs();
        if (!$programs) {
            return $OUTPUT->notification(get_string('plo_noprograms', 'local_ncaaaforms'), 'info', false);
        }
        $program = optional_param('program', '', PARAM_RAW_TRIMMED);
        if (!isset($programs[$program])) {
            $program = array_key_first($programs);
        }
        $year = self::year_param();
        $approvedonly = optional_param('approvedonly', 0, PARAM_BOOL);
        $r = self::build($program, $year, $approvedonly);
        if (optional_param('download', '', PARAM_ALPHA) === 'csv') {
            self::csv($r);
        }
        $out = html_writer::tag('p', get_string('plo_intro', 'local_ncaaaforms'), ['class' => 'text-muted']);

        // Filters.
        $hidden = '';
        foreach ($baseurl->params() as $k => $v) {
            $hidden .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => $k, 'value' => $v]);
        }
        $popts = '';
        foreach (array_keys($programs) as $p) {
            $popts .= html_writer::tag('option', s($p), ['value' => $p] + ($p === $program ? ['selected' => 'selected'] : []));
        }
        $yopts = html_writer::tag('option', get_string('plo_latest', 'local_ncaaaforms'), ['value' => '']);
        foreach (self::years() as $y) {
            $yopts .= html_writer::tag('option', s($y), ['value' => $y] + ($y === $year ? ['selected' => 'selected'] : []));
        }
        $form = html_writer::tag(
            'form',
            $hidden .
            html_writer::tag('label', get_string('plo_program', 'local_ncaaaforms'), ['class' => 'mr-2 mb-0']) .
            html_writer::tag('select', $popts, ['name' => 'program', 'class' => 'custom-select mr-3 mb-2']) .
            html_writer::tag('label', get_string('plo_year', 'local_ncaaaforms'), ['class' => 'mr-2 mb-0']) .
            html_writer::tag('select', $yopts, ['name' => 'year', 'class' => 'custom-select mr-3 mb-2']) .
            html_writer::div(html_writer::empty_tag('input', ['type' => 'checkbox', 'name' => 'approvedonly', 'value' => 1,
                'id' => 'ncf-apponly', 'class' => 'custom-control-input'] + ($approvedonly ? ['checked' => 'checked'] : [])) .
                html_writer::tag(
                    'label',
                    get_string('plo_approvedonly', 'local_ncaaaforms'),
                    ['for' => 'ncf-apponly', 'class' => 'custom-control-label']
                ), 'custom-control custom-checkbox mr-3 mb-2') .
            html_writer::tag('button', get_string('plo_show', 'local_ncaaaforms'), ['type' => 'submit',
                'class' => 'btn btn-primary btn-sm mr-2 mb-2']) .
            html_writer::link(
                new moodle_url($baseurl, ['program' => $program, 'year' => $year,
                'approvedonly' => (int)$approvedonly, 'download' => 'csv']),
                '<i class="fa fa-download" aria-hidden="true"></i> CSV',
                ['class' => 'btn btn-outline-secondary btn-sm mb-2']
            ) .
            evidence::button($program, $year),
            ['method' => 'get', 'action' => $baseurl->out_omit_querystring(), 'class' => 'form-inline ncf-plofilters mb-3']
        );
        $out .= $form;

        $reported = count(array_filter($r['courses'], function ($c) {
            return !empty($c['report']);
        }));
        $met = count(array_filter($r['summary'], function ($s) {
            return $s['state'] === 'met';
        }));
        $withdata = count(array_filter($r['summary'], function ($s) {
            return $s['value'] !== null;
        }));
        $out .= $OUTPUT->render_from_template('local_ncaaaforms/stats', ['stats' => [
            ['num' => $met . ' / ' . count($r['plos']), 'label' => get_string('plo_stat_met', 'local_ncaaaforms', $r['target'])],
            ['num' => $withdata . ' / ' . count($r['plos']), 'label' => get_string('plo_stat_evidence', 'local_ncaaaforms')],
            ['num' => $reported . ' / ' . count($r['courses']), 'label' => get_string('plo_stat_reports', 'local_ncaaaforms')],
        ]]);

        // PLO cards.
        $cards = '';
        foreach ($r['plos'] as $code => $p) {
            $s = $r['summary'][$code];
            $val = $s['value'] === null ? '–' : $s['value'] . '%';
            $bar = $s['value'] === null ? '' : html_writer::div(
                html_writer::div('', 'ncf-plobar-fill ncf-' . $s['state'], ['style' => 'width:' . min(100, $s['value']) . '%']) .
                html_writer::div('', 'ncf-plobar-target', ['style' => 'left:' . $r['target'] . '%',
                'title' => get_string(
                    'plo_target',
                    'local_ncaaaforms',
                    $r['target']
                )]),
                'ncf-plobar'
            );
            $foot = $s['courses'] ? get_string('plo_card_courses', 'local_ncaaaforms', (object)['met' => $s['met'],
                'n' => $s['courses']]) : get_string('plo_card_none', 'local_ncaaaforms');
            if ($s['gaps']) {
                $foot .= html_writer::div('<i class="fa fa-exclamation-triangle" aria-hidden="true"></i> ' .
                    get_string('plo_card_gaps', 'local_ncaaaforms', implode(', ', $s['gaps'])), 'text-warning');
            }
            $cards .= html_writer::div(
                html_writer::div(html_writer::tag('span', s($code), ['class' => 'ncf-plocode']) .
                    html_writer::tag('span', $val, ['class' => 'ncf-ploval ncf-' . $s['state']]), 'ncf-plocardhead') .
                html_writer::div(s($p['text']), 'ncf-plotext', ['title' => $p['text']]) . $bar .
                html_writer::div($foot, 'ncf-plofoot small text-muted'),
                'ncf-plocard ncf-border-' . $s['state']
            );
        }
        $out .= html_writer::div($cards, 'ncf-plocards');

        // Heat map.
        $head1 = html_writer::tag('th', get_string('course'), ['rowspan' => 2]);
        $head2 = '';
        $groups = [];
        foreach ($r['plos'] as $p) {
            $groups[$p['group']] = ($groups[$p['group']] ?? 0) + 1;
        }
        $glabels = ['k' => get_string('plo_g_k', 'local_ncaaaforms'), 's' => get_string('plo_g_s', 'local_ncaaaforms'),
            'v' => get_string('plo_g_v', 'local_ncaaaforms')];
        foreach ($groups as $g => $n) {
            $head1 .= html_writer::tag('th', $glabels[$g], ['colspan' => $n, 'class' => 'text-center']);
        }
        foreach ($r['plos'] as $code => $p) {
            $head2 .= html_writer::tag('th', s($code), ['class' => 'text-center', 'title' => $p['text']]);
        }
        $body = '';
        foreach ($r['courses'] as $key => $c) {
            $name = html_writer::tag('strong', s($c['code'])) . ' ' . html_writer::span(s($c['title']), 'small');
            if ($c['report']) {
                $name = html_writer::link(new moodle_url('/local/ncaaaforms/view.php', ['id' => $c['report']['id']]), $name) .
                    html_writer::div(s(trim($c['report']['year'] . ', ' . $c['report']['semester'], ', ')) . ' · ' .
                        get_string('status_' . $c['report']['status'], 'local_ncaaaforms'), 'small text-muted');
            } else {
                $name .= html_writer::div(get_string('plo_noreport', 'local_ncaaaforms'), 'small text-muted');
            }
            $row = html_writer::tag('td', $name, ['class' => 'ncf-hmcourse']);
            foreach ($r['plos'] as $code => $p) {
                $cell = $r['cells'][$key][$code];
                $txt = $cell['value'] !== null ? $cell['value'] . '%' : ($cell['state'] === 'gap' ? get_string(
                    'plo_gap',
                    'local_ncaaaforms'
                ) : '');
                $title = $cell['clos'] ? implode("\n", $cell['clos']) : ($cell['state'] === 'gap' ?
                    get_string('plo_gap_help', 'local_ncaaaforms', $cell['expected']) : '');
                $exp = $cell['expected'] !== '' ? html_writer::tag('sup', s($cell['expected']), ['class' => 'ncf-hmexp',
                    'title' => get_string('plo_expected', 'local_ncaaaforms')]) : '';
                $row .= html_writer::tag('td', $txt . $exp, ['class' => 'text-center ncf-hm ncf-' . $cell['state'],
                    'title' => $title]);
            }
            $body .= html_writer::tag('tr', $row);
        }
        $avgrow = html_writer::tag('th', get_string('plo_programavg', 'local_ncaaaforms'));
        foreach ($r['summary'] as $s) {
            $avgrow .= html_writer::tag(
                'th',
                $s['value'] === null ? '' : $s['value'] . '%',
                ['class' => 'text-center ncf-hm ncf-' . $s['state']]
            );
        }
        $out .= $OUTPUT->heading(get_string('plo_heatmap', 'local_ncaaaforms'), 4, 'mt-4');
        $out .= html_writer::div(html_writer::tag(
            'table',
            html_writer::tag('thead', html_writer::tag('tr', $head1) . html_writer::tag('tr', $head2)) .
            html_writer::tag('tbody', $body) . html_writer::tag('tfoot', html_writer::tag('tr', $avgrow)),
            ['class' => 'table table-sm table-bordered ncf-heatmap']
        ), 'table-responsive');
        $out .= html_writer::div(
            self::legend('met', get_string('plo_leg_met', 'local_ncaaaforms')) .
            self::legend('near', get_string('plo_leg_near', 'local_ncaaaforms')) .
            self::legend('below', get_string('plo_leg_below', 'local_ncaaaforms')) .
            self::legend('gap', get_string('plo_leg_gap', 'local_ncaaaforms')) .
            html_writer::span(get_string('plo_leg_exp', 'local_ncaaaforms'), 'small text-muted ml-2'),
            'ncf-legend'
        );
        return $out;
    }

    /**
     * A legend swatch.
     *
     * @param string $state
     * @param string $label
     * @return string
     */
    protected static function legend(string $state, string $label): string {
        return html_writer::span(html_writer::span('', 'ncf-swatch ncf-' . $state) . s($label), 'mr-3 small');
    }
}
