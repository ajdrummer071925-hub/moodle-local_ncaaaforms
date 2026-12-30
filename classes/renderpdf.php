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
require_once($CFG->libdir . '/pdflib.php');

/**
 * PDF export laid out like the NCAAA Word templates (cover page, contents,
 * purple header bars, teal group rows, striped tables, approval block).
 *
 * @package    local_ncaaaforms
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class renderpdf {
    /** Template colours. */
    public const PURPLE = '#4C3D8E';
    /** Teal. */
    public const TEAL = '#52B5C2';
    /** Light stripe. */
    public const LIGHT = '#F2F2F2';
    /** Dark stripe. */
    public const DARK = '#D9D9D9';

    /** @var array form data */
    protected $data;
    /** @var \stdClass document */
    protected $doc;

    /**
     * Constructor.
     *
     * @param \stdClass $doc
     */
    public function __construct(\stdClass $doc) {
        $this->doc = $doc;
        $this->data = json_decode($doc->data ?? '', true) ?: [];
    }

    /**
     * Build the PDF and return its bytes.
     *
     * @return string
     */
    public function output(): string {
        $schema = schema::get($this->doc->formtype);
        $institution = moodledata::institution();

        $pdf = new pdfdoc('P', 'mm', 'A4', true, 'UTF-8');
        $pdf->formcode = $schema['code'];
        $pdf->institution = $institution;
        $pdf->status = get_string('status_' . $this->doc->status, 'local_ncaaaforms');
        $pdf->SetCreator(text::get('pluginname'));
        $pdf->SetAuthor($institution);
        $pdf->SetTitle($this->doc->title);
        $pdf->SetMargins(15, 22, 15);
        $pdf->SetHeaderMargin(8);
        $pdf->SetFooterMargin(10);
        $pdf->SetAutoPageBreak(true, 18);
        $pdf->SetFont('freesans', '', 9.5);
        $pdf->setCellHeightRatio(1.35);

        // Cover page.
        $pdf->iscover = true;
        $pdf->AddPage();
        $this->cover($pdf, $schema, $institution);
        $pdf->iscover = false;

        // Body. The cover page already carries the identification fields, so that section is skipped.
        $pdf->AddPage();
        foreach ($schema['sections'] as $section) {
            if ($section['key'] === 'info') {
                continue;
            }
            $units = $this->section($section);
            foreach ($units as $i => $unit) {
                $this->place($pdf, $unit, $i === 0 ? $section['title'] : null);
            }
            $this->gap($pdf, 5);
        }

        // Table of contents on page 2, like the template.
        $pdf->addTOCPage();
        $pdf->SetFont('freesans', 'B', 13);
        $pdf->SetTextColor(76, 61, 142);
        $pdf->MultiCell(0, 0, text::get('ui_table_of_contents'), 0, 'L', false, 1);
        $pdf->Ln(3);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetFont('freesans', '', 10);
        $pdf->addTOC(2, 'freesans', '.', text::get('ui_table_of_contents'), 'B', [76, 61, 142]);
        $pdf->endTOCPage();

        return $pdf->Output('', 'S');
    }

    /**
     * Cover page.
     *
     * @param pdfdoc $pdf
     * @param array $schema
     * @param string $institution
     */
    protected function cover(pdfdoc $pdf, array $schema, string $institution): void {
        $d = $this->data;
        // Identification rows.
        $rows = [];
        if ($this->doc->formtype === 'programreport') {
            $rows = [
                [text::get('ui_program_name'), $d['program'] ?? ''],
                [text::get('f_academic_year'), $d['academic_year'] ?? ''],
                [text::get('f_department'), $d['department'] ?? ''],
                [text::get('f_college'), $d['college'] ?? ''],
                [text::get('f_institution'), $d['institution'] ?? $institution],
                [text::get('f_program_coordinator'), $d['coordinator'] ?? ''],
                [text::get('f_report_date'), $this->date($d['report_date'] ?? '')],
            ];
        } else if ($this->doc->formtype === 'programspec') {
            $rows = [
                [text::get('ui_program_name'), $d['program'] ?? ''],
                [text::get('f_qualification_level'), $d['qualification_level'] ?? ''],
                [text::get('f_department'), $d['department'] ?? ''],
                [text::get('f_college'), $d['college'] ?? ''],
                [text::get('f_institution'), $d['institution'] ?? $institution],
                [text::get('f_program_specification'), $d['spec_status'] ?? ''],
                [text::get('f_last_review_date'), $this->date($d['review_date'] ?? '')],
            ];
        } else {
            $rows = [
                [text::get('f_course_code_and_title'), $d['course_title'] ?? ''],
                [text::get('f_program'), $d['program'] ?? ''],
                [text::get('f_department'), $d['department'] ?? ''],
                [text::get('f_college'), $d['college'] ?? ''],
                [text::get('f_institution'), $d['institution'] ?? $institution],
            ];
            if ($this->doc->formtype === 'coursereport') {
                $rows[] = [text::get('f_academic_year'), $d['academic_year'] ?? ''];
                $rows[] = [text::get('f_semester'), $d['semester'] ?? ''];
                $rows[] = [text::get('ui_course_instructor'), $this->plain($d['instructors'] ?? '')];
                $rows[] = [text::get('f_course_coordinator'), $d['coordinator'] ?? ''];
                $rows[] = [text::get('f_location'), $d['location'] ?? ''];
                $rows[] = [text::get('f_number_of_section_s'), $d['sections'] ?? ''];
                $rows[] = [text::get('f_number_of_students_starting_the_course'), $d['students_start'] ?? ''];
                $rows[] = [text::get('f_number_of_students_completed_the_course'), $d['students_completed'] ?? ''];
                $rows[] = [text::get('f_report_date'), $this->date($d['report_date'] ?? '')];
            } else {
                $rows[] = [text::get('ui_version'), 'v' . (int)$this->doc->docversion];
                $rows[] = [text::get('f_last_revision_date'), $this->date($d['revision_date'] ?? '')];
            }
        }
        // The cover adapts to the number of identification rows so it always fits on one page.
        $n = count($rows);
        $block = $n > 9 ? 62 : ($n > 7 ? 85 : 105);
        $pad = $n > 9 ? 3 : 5;
        $fontsize = $n > 9 ? 9.5 : 11;

        // Purple block.
        $pdf->SetFillColor(76, 61, 142);
        $pdf->Rect(15, 20, 180, $block, 'F');
        // Form code tag.
        $pdf->SetFillColor(82, 181, 194);
        $pdf->Rect(160, 20, 28, 24, 'F');
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('freesans', 'B', 11);
        $pdf->SetXY(160, 25);
        $pdf->Cell(28, 6, date('Y', $this->doc->timemodified ?: time()), 0, 2, 'C');
        $pdf->SetFont('freesans', 'B', 9);
        $tags = ['programspec' => text::get('f_program'), 'programreport' => text::get('ui_apr_tag')];
        $tag = $tags[$this->doc->formtype] ?? $schema['code'];
        $pdf->Cell(28, 6, $tag, 0, 0, 'C');
        // Title.
        $pdf->SetFont('freesans', '', 24);
        $pdf->SetXY(28, 20 + $block - 37);
        $title = ['programspec' => text::get('f_program_specification'), 'coursespec' => text::get('type_coursespec'),
            'coursereport' => text::get('f_course_report'),
            'programreport' => text::get('f_annual_program_report')][$this->doc->formtype];
        $pdf->Cell(150, 10, $title, 0, 2, 'L');
        $pdf->SetFont('freesans', '', 13);
        $pdf->SetTextColor(242, 162, 60);
        $sub = $this->doc->formtype === 'programreport' ?
            text::get('pdf_coversub_year', $this->data['academic_year'] ?? '') : text::get('pdf_coversub_bachelor');
        $pdf->Cell(150, 8, $sub, 0, 0, 'L');

        // Identification box.
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetXY(15, 20 + $block + 8);
        $pdf->SetFont('freesans', '', $fontsize);
        $html = '<table cellpadding="' . $pad . '" cellspacing="0" style="border:1px solid ' . self::PURPLE . ';">';
        foreach ($rows as $i => $r) {
            $html .= '<tr style="background-color:' . ($i % 2 ? self::LIGHT : '#FFFFFF') . ';">' .
                '<td width="38%" style="color:' . self::PURPLE . ';border-bottom:0.5px solid ' . self::PURPLE . ';">' .
                s($r[0]) . ':</td><td width="62%" style="color:' . self::TEAL . ';border-bottom:0.5px solid ' .
                self::PURPLE . ';"><b>' . s((string)$r[1]) . '</b></td></tr>';
        }
        $html .= '</table>';
        $pdf->writeHTML($html, true, false, true, false, '');

        // Status line.
        $pdf->Ln(4);
        $pdf->SetFont('freesans', '', 8);
        $pdf->SetTextColor(110, 110, 110);
        $status = get_string('status_' . $this->doc->status, 'local_ncaaaforms');
        $approval = json_decode($this->doc->approval ?? '', true) ?: [];
        $line = text::get('pdf_statusline', (object)['status' => $status, 'version' => (int)$this->doc->docversion]);
        if ($this->doc->status === 'approved' && !empty($approval['council'])) {
            $line .= '   |   ' . (!empty($approval['date']) ?
                text::get('pdf_approvedbyon', (object)['council' => $approval['council'],
                    'date' => $this->date($approval['date'])]) :
                text::get('pdf_approvedby', $approval['council']));
        }
        $pdf->MultiCell(0, 0, $line, 0, 'L');
    }

    /**
     * Render a section into layout units. Each unit is kept on one page when it fits;
     * the first unit includes the section heading so a heading is never left alone at a page bottom.
     *
     * @param array $section
     * @return string[] HTML units
     */
    protected function section(array $section): array {
        $heading = '<h3 style="color:' . self::PURPLE . ';font-size:12pt;">' . s($section['title']) . '</h3>';
        $units = [];
        foreach ($section['fields'] as $f) {
            if (!empty($f['showif']) && !schema::showif($f['showif'], $this->data)) {
                continue;
            }
            $v = $this->data[$f['key']] ?? null;
            switch ($f['type']) {
                case 'table':
                    $label = !empty($f['label']) ? '<p style="color:' . self::TEAL . ';font-weight:bold;">' .
                        s($f['label']) . '</p>' : '';
                    $units[] = $label . $this->table($f, $v);
                    break;
                case 'gradedist':
                    $units[] = $this->gradedist($f, $v);
                    break;
                case 'matrix':
                    $units[] = $this->matrix($f);
                    break;
                case 'approval':
                    $units[] = $this->approval();
                    break;
                case 'speclinks':
                    $units[] = $this->speclinks();
                    break;
                default:
                    $label = $f['viewlabel'] ?? $f['label'] ?? '';
                    $units[] = '<table cellpadding="3" cellspacing="1">' .
                        '<tr nobr="true"><td style="background-color:' . self::PURPLE . ';color:#FFFFFF;font-weight:bold;">' .
                        s($label) . '</td></tr><tr><td style="background-color:' . self::LIGHT . ';">' .
                        $this->fieldvalue($f, $v) . '</td></tr></table>';
            }
        }
        if (!$units) {
            $units[] = '';
        }
        $units[0] = $heading . $units[0];
        return $units;
    }

    /**
     * Place a unit with automatic spacing: measure it first, start a new page when it would be split
     * but fits on a fresh page, otherwise let it flow (table headers repeat, rows are never split).
     *
     * @param pdfdoc $pdf
     * @param string $html
     * @param string|null $bookmark section title for the table of contents
     */
    protected function place(pdfdoc $pdf, string $html, ?string $bookmark): void {
        $top = $pdf->getMargins()['top'];
        $usable = $pdf->getPageHeight() - $top - $pdf->getBreakMargin();
        $height = $this->measure($html);
        $attop = $pdf->GetY() <= $top + 1;
        $remaining = $pdf->getPageHeight() - $pdf->getBreakMargin() - $pdf->GetY();
        if (!$attop && $height > $remaining) {
            if ($height <= $usable) {
                // Fits on one page: move the whole block to the next page instead of splitting it.
                $pdf->AddPage();
            } else if ($remaining < 45) {
                // Taller than a page: let it flow, but don't start it with a sliver at the bottom.
                $pdf->AddPage();
            }
        }
        if ($bookmark !== null) {
            $pdf->Bookmark($bookmark, 0, 0, '', 'B', [76, 61, 142]);
        }
        $pdf->writeHTML($html, false, false, true, false, '');
        $this->gap($pdf, 1.5);
    }

    /** @var pdfdoc|null scratch document used for measuring */
    protected $scratch = null;

    /**
     * Height (mm) of a block when written at the top of a fresh page; more than a page if it overflows.
     *
     * @param string $html
     * @return float
     */
    protected function measure(string $html): float {
        if (!$this->scratch) {
            $this->scratch = new pdfdoc('P', 'mm', 'A4', true, 'UTF-8');
            $this->scratch->SetMargins(15, 22, 15);
            $this->scratch->SetAutoPageBreak(true, 18);
            $this->scratch->SetFont('freesans', '', 9.5);
            $this->scratch->setCellHeightRatio(1.35);
        }
        $p = $this->scratch;
        $p->AddPage();
        $page = $p->getPage();
        $y = $p->GetY();
        $p->writeHTML($html, false, false, true, false, '');
        $usable = $p->getPageHeight() - 22 - $p->getBreakMargin();
        if ($p->getPage() !== $page) {
            return $usable * ($p->getPage() - $page) + ($p->GetY() - 22);
        }
        return $p->GetY() - $y;
    }

    /**
     * Vertical space between blocks, skipped at the top of a page.
     *
     * @param pdfdoc $pdf
     * @param float $mm
     */
    protected function gap(pdfdoc $pdf, float $mm): void {
        if ($pdf->GetY() > $pdf->getMargins()['top'] + 1) {
            $pdf->Ln($mm);
        }
    }

    /**
     * Format a simple field value; checkbox groups are shown as ticked boxes like the template.
     *
     * @param array $f
     * @param mixed $v
     * @return string
     */
    protected function fieldvalue(array $f, $v): string {
        if (in_array($f['type'], ['checks', 'radio'])) {
            $opts = $this->options($f['options'] ?? []);
            $selected = is_array($v) ? $v : ($v === null || $v === '' ? [] : [$v]);
            if ($opts && count($opts) <= 8) {
                $parts = [];
                foreach ($opts as $value => $label) {
                    $parts[] = self::box(in_array((string)$value, array_map('strval', $selected), true)) . '&nbsp;' . s($label);
                }
                return implode('&nbsp;&nbsp;&nbsp;&nbsp;', $parts);
            }
            if (!$selected) {
                return '&nbsp;';
            }
            return implode('<br/>', array_map(function ($x) use ($f) {
                return self::box(true) . '&nbsp;' . s(schema::option_label($f, (string)$x));
            }, $selected));
        }
        if ($f['type'] === 'date') {
            return s($this->date((string)$v));
        }
        if (is_array($v)) {
            return $v ? implode('<br/>', array_map(function ($x) use ($f) {
                return '&bull;&nbsp;' . s(is_string($x) ? schema::option_label($f, $x) : $x);
            }, $v)) : '&nbsp;';
        }
        $v = schema::option_label($f, trim((string)$v));
        return $v === '' ? '&nbsp;' : nl2br(s($v));
    }

    /**
     * Checkbox glyph like the Word template (FreeSerif ballot boxes).
     *
     * @param bool $on
     * @return string
     */
    protected static function box(bool $on): string {
        return '<span style="font-family:freeserif;font-size:11pt;color:' . ($on ? self::PURPLE : '#444444') . ';">' .
            ($on ? '&#9746;' : '&#9744;') . '</span>';
    }

    /**
     * Literal options of a field.
     *
     * @param mixed $src
     * @return string[]
     */
    protected function options($src): array {
        $out = [];
        if (is_array($src)) {
            foreach ($src as $o) {
                if (is_array($o) && isset($o['value'])) {
                    $out[(string)$o['value']] = (string)($o['label'] ?? $o['value']);
                } else if (is_string($o) && !preg_match('/^(list|moodle|plos|spec|report|apr):/', $o)) {
                    $out[$o] = $o;
                }
            }
        } else if (is_string($src) && strpos($src, 'list:') === 0) {
            foreach (lists::get(substr($src, 5)) as $o) {
                $out[$o] = $o;
            }
        }
        return $out;
    }

    /**
     * Cell text.
     *
     * @param array $c column
     * @param mixed $cell
     * @return string
     */
    protected function cell(array $c, $cell): string {
        if ($c['type'] === 'checkbox') {
            return self::box((bool)$cell);
        }
        if ($c['type'] === 'pct') {
            return ($cell === '' || $cell === null) ? '' : s($cell) . '%';
        }
        if ($c['type'] === 'status') {
            if ($cell === '' || $cell === null) {
                return '';
            }
            $col = $cell === 'Achieved' ? '#2C6C46' : '#B02A37';
            return '<span style="color:' . $col . ';font-weight:bold;">' . s(text::value((string)$cell)) . '</span>';
        }
        if (is_array($cell)) {
            return implode('<br/>', array_map(function ($x) use ($c) {
                return s(is_string($x) ? schema::option_label($c, $x) : $x);
            }, array_filter($cell, function ($x) {
                return $x !== '' && $x !== null;
            })));
        }
        if (is_bool($cell)) {
            return self::box($cell);
        }
        $txt = nl2br(s(schema::option_label($c, (string)$cell)));
        if ($txt !== '' && !empty($c['suffix'])) {
            $txt .= s($c['suffix']);
        }
        return $txt;
    }

    /**
     * Table field.
     *
     * @param array $f
     * @param mixed $v
     * @return string
     */
    protected function table(array $f, $v): string {
        $cols = array_values(array_filter($f['columns'], function ($c) {
            return empty($c['hideinview']);
        }));
        $mode = $f['mode'] ?? 'repeat';
        $lead = $mode === 'grouped' ? 0 : ($mode === 'fixed' ? 28 : 6);
        $widths = $this->widths($cols, 100 - $lead);
        $th = 'style="background-color:' . self::PURPLE . ';color:#FFFFFF;font-weight:bold;text-align:center;"';
        $head = '<thead><tr>';
        if ($mode === 'fixed') {
            $head .= '<td width="' . $lead . '%" ' . $th . '>' . s($f['rowheader'] ?? '') . '</td>';
        } else if ($mode === 'repeat') {
            $head .= '<td width="' . $lead . '%" ' . $th . '>' . s(text::get('col_no')) . '</td>';
        }
        foreach ($cols as $i => $c) {
            $head .= '<td width="' . $widths[$i] . '%" ' . $th . '>' . s($c['label']) . '</td>';
        }
        $head .= '</tr></thead>';
        $body = '';
        $totals = [];
        $n = 0;
        $row = function (array $r, string $first) use ($cols, $widths, &$totals, &$n) {
            $bg = ($n++ % 2) ? self::DARK : self::LIGHT;
            $tr = '<tr nobr="true" style="background-color:' . $bg . ';">' . $first;
            foreach ($cols as $i => $c) {
                $cell = $r[$c['key']] ?? '';
                if (!empty($c['total']) && is_numeric($cell)) {
                    $totals[$c['key']] = ($totals[$c['key']] ?? 0) + (float)$cell;
                }
                $align = in_array($c['type'], ['number', 'pct', 'sum', 'code', 'checkbox', 'status']) ? 'center' : 'left';
                $tr .= '<td width="' . $widths[$i] . '%" style="text-align:' . $align . ';">' . $this->cell($c, $cell) . '</td>';
            }
            return $tr . '</tr>';
        };
        if ($mode === 'grouped') {
            foreach ($f['groups'] as $g) {
                $code = rtrim($g['prefix'], '.');
                $body .= '<tr nobr="true" style="background-color:' . self::TEAL . ';color:#FFFFFF;font-weight:bold;">' .
                    '<td width="100%" colspan="' . count($cols) . '">' .
                    s($g['label']) . '</td></tr>';
                foreach ((array)($v[$g['key']] ?? []) as $r) {
                    $body .= $row((array)$r, '');
                }
                if (empty($v[$g['key']])) {
                    $body .= '<tr style="background-color:' . self::LIGHT . ';"><td width="100%" style="color:#777;">-</td></tr>';
                }
            }
        } else if ($mode === 'fixed') {
            foreach ($f['rows'] as $i => $r) {
                $body .= $row((array)(($v ?? [])[$i] ?? []), '<td width="' . $lead . '%" style="font-weight:bold;">' .
                    s($r['label']) . '</td>');
            }
        } else {
            $i = 0;
            foreach ((array)$v as $r) {
                $i++;
                $body .= $row((array)$r, '<td width="' . $lead . '%" style="text-align:center;">' . $i . '.</td>');
            }
            if ($i === 0) {
                $body .= '<tr style="background-color:' . self::LIGHT . ';"><td width="100%">-</td></tr>';
            }
        }
        if (!empty($f['totalrow']) && $mode !== 'grouped') {
            $tt = 'style="background-color:' . self::TEAL . ';color:#FFFFFF;font-weight:bold;text-align:center;"';
            $tr = '<tr nobr="true"><td width="' . $lead . '%" ' . $tt . '>' . s(text::get('total')) . '</td>';
            foreach ($cols as $i => $c) {
                $val = '';
                if (!empty($c['total']) && isset($totals[$c['key']])) {
                    $val = round($totals[$c['key']], 2) . ($c['suffix'] ?? '');
                } else if ($c['type'] === 'pct' && !empty($totals[$c['pctof']])) {
                    $val = '100%';
                }
                $tr .= '<td width="' . $widths[$i] . '%" ' . $tt . '>' . s($val) . '</td>';
            }
            $body .= $tr . '</tr>';
        }
        return '<table cellpadding="3" cellspacing="1">' . $head . '<tbody>' . $body . '</tbody></table>';
    }

    /**
     * Column widths (percent).
     *
     * @param array $cols
     * @param float $avail
     * @return array
     */
    protected function widths(array $cols, float $avail): array {
        $fixed = 0;
        $free = 0;
        $w = [];
        foreach ($cols as $i => $c) {
            if (!empty($c['width']) && substr($c['width'], -1) === '%') {
                $w[$i] = (float)$c['width'] * $avail / 100;
                $fixed += $w[$i];
            } else if (in_array($c['type'], ['code', 'checkbox', 'pct', 'number', 'sum', 'status'])) {
                $cap = ['code' => 7, 'checkbox' => 8, 'status' => 11][$c['type']] ?? (count($cols) > 5 ? 9 : 12);
                $w[$i] = min($cap, $avail / max(1, count($cols)));
                $fixed += $w[$i];
            } else {
                $w[$i] = null;
                $free++;
            }
        }
        foreach ($w as $i => $x) {
            if ($x === null) {
                $w[$i] = max(8, ($avail - $fixed) / max(1, $free));
            }
        }
        $sum = array_sum($w);
        foreach ($w as $i => $x) {
            $w[$i] = round($x * $avail / $sum, 2);
        }
        return $w;
    }

    /**
     * Grade distribution table.
     *
     * @param array $f
     * @param mixed $v
     * @return string
     */
    protected function gradedist(array $f, $v): string {
        $counts = (array)($v['counts'] ?? []);
        $base = (float)($this->data['students_start'] ?? 0);
        if ($base <= 0) {
            foreach ($f['grades'] as $g) {
                $base += (float)($counts[$g] ?? 0);
            }
        }
        $all = array_merge($f['grades'], $f['statuses']);
        $w = round(86 / count($all), 2);
        $th = 'style="background-color:' . self::PURPLE . ';color:#FFFFFF;font-weight:bold;text-align:center;font-size:7pt;"';
        $h1 = '<tr><td width="16%" ' . $th . ' rowspan="2"></td><td width="' . ($w * count($f['grades'])) . '%" ' . $th .
            ' colspan="' . count($f['grades']) . '">' . s(text::get('gd_grades')) . '</td><td width="' .
            ($w * count($f['statuses'])) . '%" ' . $th .
            ' colspan="' . count($f['statuses']) . '">' . s(text::get('gd_statuses')) . '</td></tr>';
        $h2 = '<tr>';
        $r1 = '<tr style="background-color:' . self::LIGHT
            . ';"><td width="14%" style="font-weight:bold;font-size:8pt;">' . s(text::get('gd_students')) . '</td>';
        $r2 = '<tr style="background-color:' . self::DARK
            . ';"><td width="14%" style="font-weight:bold;font-size:8pt;">' . s(text::get('gd_percentage')) . '</td>';
        foreach ($all as $k) {
            // Long status names wrap at their first space to fit the narrow columns.
            $label = preg_replace('/ /', '<br/>', s(text::value((string)$k)), 1);
            $h2 .= '<td width="' . $w . '%" ' . $th . '>' . $label . '</td>';
            $n = $counts[$k] ?? '';
            $r1 .= '<td width="' . $w . '%" style="text-align:center;">' . s($n) . '</td>';
            $r2 .= '<td width="' . $w . '%" style="text-align:center;font-size:7pt;">' .
                (($n !== '' && $base > 0) ? round((float)$n / $base * 100, 1) . '%' : '') . '</td>';
        }
        return '<table cellpadding="3" cellspacing="1">' . $h1 . $h2 . '</tr>' . $r1 . '</tr>' . $r2 . '</tr></table>';
    }

    /**
     * PLO mapping matrix.
     *
     * @param array $f
     * @return string
     */
    protected function matrix(array $f): string {
        $groups = ['k' => text::get('domain_k'), 's' => text::get('domain_s'), 'v' => text::get('domain_v')];
        $plos = (array)($this->data[$f['colsfrom']] ?? []);
        $bygroup = [];
        $cols = [];
        foreach ($groups as $g => $label) {
            foreach ((array)($plos[$g] ?? []) as $p) {
                if (!empty($p['code'])) {
                    $bygroup[$g][] = $p['code'];
                    $cols[] = $p['code'];
                }
            }
        }
        $rows = array_filter((array)($this->data[$f['rowsfrom']] ?? []), function ($r) {
            return !empty($r['code']) || !empty($r['title']);
        });
        if (!$cols || !$rows) {
            return '<p style="color:#777;">' . s(text::get('matrix_nomapping')) . '</p>';
        }
        $w = round(80 / count($cols), 2);
        $th = 'style="background-color:' . self::PURPLE . ';color:#FFFFFF;font-weight:bold;text-align:center;"';
        $h1 = '<tr><td width="20%" rowspan="2" ' . $th . '>' . s(text::get('matrix_coursecode')) . '</td>';
        $h2 = '<tr>';
        foreach ($bygroup as $g => $codes) {
            $h1 .= '<td width="' . ($w * count($codes)) . '%" colspan="' . count($codes) . '" ' . $th . '>' .
                s($groups[$g]) . '</td>';
            foreach ($codes as $c) {
                $h2 .= '<td width="' . $w . '%" ' . $th . '>' . s($c) . '</td>';
            }
        }
        $matrix = (array)($this->data[$f['key']] ?? []);
        $body = '';
        $n = 0;
        foreach ($rows as $r) {
            $rk = trim(($r['code'] ?? '') . ' ' . ($r['title'] ?? ''));
            $mk = ($r['code'] ?? '') !== '' ? $r['code'] : $rk;
            $body .= '<tr nobr="true" style="background-color:' . ($n++ % 2 ? self::DARK : self::LIGHT) . ';"><td width="20%">' .
                s($rk) .
                '</td>';
            foreach ($cols as $c) {
                $body .= '<td width="' . $w . '%" style="text-align:center;font-weight:bold;">' . s($matrix[$mk][$c] ?? '') .
                    '</td>';
            }
            $body .= '</tr>';
        }
        return '<table cellpadding="3" cellspacing="1"><thead>' . $h1 . '</tr>' . $h2 . '</tr></thead>' . $body . '</table>' .
            '<p style="font-size:8pt;color:#555;">' . s(text::get('matrix_legend')) . '</p>';
    }

    /**
     * Approval block.
     *
     * @return string
     */
    protected function approval(): string {
        $a = json_decode($this->doc->approval ?? '', true) ?: [];
        $rows = [
            [text::get('approval_council'), $a['council'] ?? ''],
            [text::get('approval_reference'), $a['reference'] ?? ''],
            [text::get('approval_date'), $this->date($a['date'] ?? '')],
        ];
        $html = '<table cellpadding="6" cellspacing="1">';
        foreach ($rows as $r) {
            $html .= '<tr><td width="35%" style="background-color:' . self::PURPLE . ';color:#FFFFFF;font-weight:bold;">' .
                s(\core_text::strtoupper($r[0])) . '</td><td width="65%" style="background-color:' . self::LIGHT . ';">' .
                s($r[1]) . '&nbsp;</td></tr>';
        }
        $html .= '</table>';
        if ($this->doc->status !== 'approved') {
            $html .= '<p style="font-size:8pt;color:#777;">' .
                s(text::get('pdf_notapproved', get_string('status_' . $this->doc->status, 'local_ncaaaforms'))) . '</p>';
        }
        return $html;
    }

    /**
     * Approved course specifications of the program.
     *
     * @return string
     */
    protected function speclinks(): string {
        global $DB;
        $program = $this->data['program'] ?? '';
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
            $items[] = '&bull;&nbsp;<a href="' . $url->out(false) . '">' . s($r->title) . ' (v' . $r->docversion . ')</a>';
        }
        return '<p>' . ($items ? implode('<br/>', $items) : s(text::get('nospecs'))) . '</p>';
    }

    /**
     * Plain text of a value.
     *
     * @param mixed $v
     * @return string
     */
    protected function plain($v): string {
        return is_array($v) ? implode(', ', $v) : (string)$v;
    }

    /**
     * Format an ISO date.
     *
     * @param string $v
     * @return string
     */
    protected function date(string $v): string {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
            return userdate(strtotime($v), get_string('strftimedate', 'langconfig'));
        }
        return $v;
    }
}
