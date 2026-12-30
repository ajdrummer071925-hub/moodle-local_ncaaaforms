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

use html_writer;

/**
 * Read-only rendering of a document in the NCAAA layout (screen, print and Word export).
 *
 * @package    local_ncaaaforms
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class renderview {
    /**
     * Render a document.
     *
     * @param \stdClass $doc
     * @param bool $reviewinputs show per-section note inputs for reviewers
     * @return string HTML
     */
    public static function render(\stdClass $doc, bool $reviewinputs = false): string {
        $schema = schema::get($doc->formtype);
        $data = json_decode($doc->data ?? '', true) ?: [];
        $notes = json_decode($doc->reviewnotes ?? '', true) ?: [];
        $out = html_writer::start_div('ncf-doc');
        $out .= html_writer::tag(
            'h2',
            s($schema['title']) . ' <small>(' . s($schema['code']) . ')</small>',
            ['class' => 'ncf-doc-title']
        );
        foreach ($schema['sections'] as $section) {
            $out .= html_writer::start_div('ncf-doc-section', ['id' => 'sec-' . $section['key']]);
            $out .= html_writer::tag('h3', s($section['title']));
            if (!$reviewinputs && !empty($notes[$section['key']])) {
                $out .= html_writer::div(html_writer::tag('strong', get_string('reviewernote', 'local_ncaaaforms') . ': ') .
                    nl2br(s($notes[$section['key']])), 'alert alert-warning ncf-noprint');
            }
            $simple = [];
            $flush = function () use (&$simple, &$out) {
                if ($simple) {
                    $out .= html_writer::tag('table', implode('', $simple), ['class' => 'ncf-table ncf-kv']);
                    $simple = [];
                }
            };
            foreach ($section['fields'] as $f) {
                if (!empty($f['showif']) && !schema::showif($f['showif'], $data)) {
                    continue;
                }
                $v = $data[$f['key']] ?? null;
                switch ($f['type']) {
                    case 'table':
                        $flush();
                        if (!empty($f['label'])) {
                            $out .= html_writer::tag('p', s($f['label']), ['class' => 'ncf-label']);
                        }
                        $out .= self::table($f, $v);
                        break;
                    case 'gradedist':
                        $flush();
                        $out .= self::gradedist($f, $v, $data);
                        break;
                    case 'matrix':
                        $flush();
                        $out .= self::matrix($f, $data);
                        break;
                    case 'approval':
                        $flush();
                        $out .= self::approval($doc);
                        break;
                    case 'speclinks':
                        $flush();
                        $out .= self::speclinks($data['program'] ?? '');
                        break;
                    default:
                        $simple[] = html_writer::tag('tr', html_writer::tag('th', s($f['viewlabel'] ?? $f['label'] ?? '')) .
                            html_writer::tag('td', self::value(self::labelled($f, $v))));
                }
            }
            $flush();
            if ($reviewinputs && $section['key'] !== 'g' && $section['key'] !== 'h' && $section['key'] !== 'approval') {
                $out .= html_writer::start_div('ncf-reviewnote ncf-noprint');
                $out .= html_writer::label(
                    get_string('reviewernote', 'local_ncaaaforms'),
                    'note-' . $section['key'],
                    false,
                    ['class' => 'small font-weight-bold']
                );
                $out .= html_writer::tag('textarea', s($notes[$section['key']] ?? ''), [
                    'name' => 'notes[' . $section['key'] . ']', 'id' => 'note-' . $section['key'],
                    'class' => 'form-control form-control-sm', 'rows' => 2, 'form' => 'ncf-reviewform',
                    'placeholder' => get_string('reviewernote_placeholder', 'local_ncaaaforms'),
                ]);
                $out .= html_writer::end_div();
            }
            $out .= html_writer::end_div();
        }
        $out .= html_writer::end_div();
        return $out;
    }

    /**
     * Format a simple value.
     *
     * @param mixed $v
     * @return string
     */
    public static function value($v): string {
        if (is_array($v)) {
            $v = array_filter($v, function ($x) {
                return $x !== '' && $x !== null;
            });
            if (!$v) {
                return '';
            }
            if (count($v) > 1) {
                return html_writer::alist(array_map('s', $v), ['class' => 'ncf-list']);
            }
            return s(reset($v));
        }
        if (is_bool($v)) {
            return $v ? '&#9745;' : '&#9744;';
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$v)) {
            return userdate(strtotime($v), get_string('strftimedate', 'langconfig'));
        }
        return nl2br(s((string)$v));
    }

    /**
     * Stored value(s) with the labels of fixed options and fixed values.
     *
     * @param array $f field or column definition
     * @param mixed $v
     * @return mixed
     */
    protected static function labelled(array $f, $v) {
        $one = function ($x) use ($f) {
            return is_string($x) ? text::value(schema::option_label($f, $x)) : $x;
        };
        return is_array($v) ? array_map($one, $v) : $one($v);
    }

    /**
     * Render a table field.
     *
     * @param array $f
     * @param mixed $v
     * @return string
     */
    protected static function table(array $f, $v): string {
        $cols = array_values(array_filter($f['columns'], function ($c) {
            return empty($c['hideinview']);
        }));
        $mode = $f['mode'] ?? 'repeat';
        $head = '';
        if ($mode === 'fixed') {
            $head .= html_writer::tag('th', s($f['rowheader'] ?? ''));
        } else if ($mode === 'repeat') {
            $head .= html_writer::tag('th', text::get('col_no'), ['class' => 'ncf-no']);
        }
        foreach ($cols as $c) {
            $head .= html_writer::tag('th', s($c['label']));
        }
        $body = '';
        $totals = [];
        $rowout = function (array $row, string $first) use ($cols, &$totals) {
            $tr = $first;
            foreach ($cols as $c) {
                $cell = $row[$c['key']] ?? '';
                if ($c['type'] === 'checkbox') {
                    $txt = $cell ? '&#9745;' : '&#9744;';
                } else if ($c['type'] === 'pct') {
                    $txt = ($cell === '' || $cell === null) ? '' : s($cell) . '%';
                } else if ($c['type'] === 'status') {
                    $cls = $cell === 'Achieved' ? 'ncf-ok' : ($cell === '' ? '' : 'ncf-bad');
                    $txt = html_writer::span(s(text::value((string)$cell)), $cls);
                } else {
                    $txt = self::value(self::labelled($c, $cell));
                    if ($txt !== '' && !empty($c['suffix'])) {
                        $txt .= s($c['suffix']);
                    }
                }
                if (!empty($c['total']) && is_numeric($cell)) {
                    $totals[$c['key']] = ($totals[$c['key']] ?? 0) + (float)$cell;
                }
                $tr .= html_writer::tag('td', $txt);
            }
            return html_writer::tag('tr', $tr);
        };
        if ($mode === 'grouped') {
            foreach ($f['groups'] as $g) {
                $body .= html_writer::tag('tr', html_writer::tag(
                    'td',
                    s($g['label']),
                    ['colspan' => count($cols), 'class' => 'ncf-group']
                ));
                foreach ((array)($v[$g['key']] ?? []) as $row) {
                    $body .= $rowout((array)$row, '');
                }
            }
        } else if ($mode === 'fixed') {
            foreach ($f['rows'] as $i => $r) {
                $row = (array)(($v ?? [])[$i] ?? []);
                $body .= $rowout($row, html_writer::tag('th', s($r['label'])));
            }
        } else {
            $i = 0;
            foreach ((array)$v as $row) {
                $i++;
                $body .= $rowout((array)$row, html_writer::tag('td', $i . '.', ['class' => 'ncf-no']));
            }
            if ($i === 0) {
                $body .= html_writer::tag('tr', html_writer::tag('td', '-', ['colspan' => count($cols) + 1]));
            }
        }
        if (!empty($f['totalrow']) && $mode !== 'grouped') {
            $tr = html_writer::tag('th', text::get('total'));
            foreach ($cols as $c) {
                if (!empty($c['total'])) {
                    $tr .= html_writer::tag('th', isset($totals[$c['key']]) ? s(round($totals[$c['key']], 2)) .
                        ($c['suffix'] ?? '') : '');
                } else if ($c['type'] === 'pct') {
                    $tr .= html_writer::tag('th', isset($totals[$c['pctof']]) && $totals[$c['pctof']] > 0 ? '100%' : '');
                } else {
                    $tr .= html_writer::tag('th', '');
                }
            }
            $body .= html_writer::tag('tr', $tr, ['class' => 'ncf-total']);
        }
        return html_writer::tag('table', html_writer::tag('thead', html_writer::tag('tr', $head)) .
            html_writer::tag('tbody', $body), ['class' => 'ncf-table']);
    }

    /**
     * Grade distribution table.
     *
     * @param array $f
     * @param mixed $v
     * @param array $data
     * @return string
     */
    protected static function gradedist(array $f, $v, array $data): string {
        $counts = (array)($v['counts'] ?? []);
        $base = (float)($data['students_start'] ?? 0);
        if ($base <= 0) {
            foreach ($f['grades'] as $g) {
                $base += (float)($counts[$g] ?? 0);
            }
        }
        $all = array_merge($f['grades'], $f['statuses']);
        $h1 = html_writer::tag('th', '', ['rowspan' => 2]) .
            html_writer::tag('th', text::get('gd_grades'), ['colspan' => count($f['grades'])]) .
            html_writer::tag('th', text::get('gd_statuses'), ['colspan' => count($f['statuses'])]);
        $h2 = '';
        $r1 = html_writer::tag('th', text::get('gd_students'));
        $r2 = html_writer::tag('th', text::get('gd_percentage'));
        foreach ($all as $k) {
            $h2 .= html_writer::tag('th', s(text::value((string)$k)));
            $n = $counts[$k] ?? '';
            $r1 .= html_writer::tag('td', s($n));
            $r2 .= html_writer::tag('td', ($n !== '' && $base > 0) ? round((float)$n / $base * 100, 1) . '%' : '');
        }
        return html_writer::tag(
            'table',
            html_writer::tag('thead', html_writer::tag('tr', $h1) . html_writer::tag('tr', $h2)) .
            html_writer::tag('tbody', html_writer::tag('tr', $r1) . html_writer::tag('tr', $r2)),
            ['class' => 'ncf-table ncf-gradedist']
        );
    }

    /**
     * PLO mapping matrix.
     *
     * @param array $f
     * @param array $data
     * @return string
     */
    protected static function matrix(array $f, array $data): string {
        $groups = ['k' => text::get('domain_k'), 's' => text::get('domain_s'), 'v' => text::get('domain_v')];
        $plos = (array)($data[$f['colsfrom']] ?? []);
        $cols = [];
        $h1 = html_writer::tag('th', s(text::get('matrix_coursecode')), ['rowspan' => 2]);
        $h2 = '';
        foreach ($groups as $g => $label) {
            $codes = [];
            foreach ((array)($plos[$g] ?? []) as $p) {
                if (!empty($p['code'])) {
                    $codes[] = $p['code'];
                }
            }
            if (!$codes) {
                continue;
            }
            $h1 .= html_writer::tag('th', s($label), ['colspan' => count($codes)]);
            foreach ($codes as $c) {
                $h2 .= html_writer::tag('th', s($c));
                $cols[] = $c;
            }
        }
        $matrix = (array)($data[$f['key']] ?? []);
        $body = '';
        foreach ((array)($data[$f['rowsfrom']] ?? []) as $row) {
            $rk = trim(($row['code'] ?? '') . ' ' . ($row['title'] ?? ''));
            if ($rk === '') {
                continue;
            }
            $mk = ($row['code'] ?? '') !== '' ? $row['code'] : $rk;
            $tr = html_writer::tag('th', s($rk));
            foreach ($cols as $c) {
                $tr .= html_writer::tag('td', s($matrix[$mk][$c] ?? ''), ['class' => 'text-center']);
            }
            $body .= html_writer::tag('tr', $tr);
        }
        if (!$cols || $body === '') {
            return html_writer::div(get_string('matrixempty', 'local_ncaaaforms'), 'text-muted');
        }
        return html_writer::tag('table', html_writer::tag('thead', html_writer::tag('tr', $h1) . html_writer::tag('tr', $h2)) .
            html_writer::tag('tbody', $body), ['class' => 'ncf-table ncf-matrix']);
    }

    /**
     * Approval block.
     *
     * @param \stdClass $doc
     * @return string
     */
    protected static function approval(\stdClass $doc): string {
        $a = json_decode($doc->approval ?? '', true) ?: [];
        $rows = [
            [text::get('approval_council'), s($a['council'] ?? '')],
            [text::get('approval_reference'), s($a['reference'] ?? '')],
            [text::get('approval_date'), !empty($a['date']) ? self::value($a['date']) : ''],
        ];
        $html = '';
        foreach ($rows as $r) {
            $html .= html_writer::tag('tr', html_writer::tag('th', s($r[0])) . html_writer::tag('td', $r[1]));
        }
        $note = $doc->status === 'approved' ? '' :
            html_writer::div(get_string('approvalpending', 'local_ncaaaforms'), 'text-muted small ncf-noprint');
        return html_writer::tag('table', $html, ['class' => 'ncf-table ncf-kv']) . $note;
    }

    /**
     * Links to approved course specifications of a program.
     *
     * @param string $program
     * @return string
     */
    protected static function speclinks(string $program): string {
        global $DB;
        if ($program === '') {
            return '';
        }
        $recs = $DB->get_records('local_ncaaaforms_doc', ['formtype' => 'coursespec', 'program' => $program,
            'status' => 'approved'], 'title ASC, docversion DESC');
        $items = [];
        $seen = [];
        foreach ($recs as $r) {
            if (isset($seen[$r->courseid])) {
                continue;
            }
            $seen[$r->courseid] = true;
            $url = new \moodle_url('/local/ncaaaforms/view.php', ['id' => $r->id]);
            $items[] = html_writer::link($url, s($r->title) . ' (v' . $r->docversion . ')');
        }
        return $items ? html_writer::alist($items) : html_writer::div(get_string('nospecs', 'local_ncaaaforms'), 'text-muted');
    }
}
