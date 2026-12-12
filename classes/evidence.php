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
use moodle_url;

/**
 * Accreditation evidence pack: one ZIP with everything a program needs for an NCAAA visit.
 *
 * @package    local_ncaaaforms
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class evidence {
    /** Status order: approved documents are preferred over ones still in review. */
    public const RANK = ['approved' => 3, 'endorsed' => 2, 'submitted' => 1];

    /**
     * Link to download the pack.
     *
     * @param string $program
     * @param string $year
     * @return string
     */
    public static function button(string $program, string $year): string {
        if ($program === '' || !plodash::can_view()) {
            return '';
        }
        return html_writer::link(
            new moodle_url('/local/ncaaaforms/evidence.php', ['program' => $program, 'year' => $year]),
            '<i class="fa fa-file-archive-o" aria-hidden="true"></i> ' . get_string('ev_button', 'local_ncaaaforms'),
            ['class' => 'btn btn-outline-primary btn-sm mb-2 ml-2', 'title' => get_string('ev_buttonhelp', 'local_ncaaaforms')]
        );
    }

    /**
     * Best document of a kind: approved first, then the most recent.
     *
     * @param array $recs
     * @return \stdClass|null
     */
    protected static function best(array $recs): ?\stdClass {
        $best = null;
        foreach ($recs as $r) {
            if (!isset(self::RANK[$r->status])) {
                continue;
            }
            if (
                !$best || self::RANK[$r->status] > self::RANK[$best->status] ||
                    (self::RANK[$r->status] === self::RANK[$best->status] && $r->timemodified > $best->timemodified)
            ) {
                $best = $r;
            }
        }
        return $best;
    }

    /**
     * Documents that go in the pack.
     *
     * @param string $program
     * @param string $year Academic year, '' for the latest of everything
     * @return array [programspec, programreport, coursespecs[], coursereports[]]
     */
    public static function documents(string $program, string $year): array {
        global $DB;
        $spec = self::best($DB->get_records('local_ncaaaforms_doc', ['formtype' => 'programspec', 'program' => $program]));
        $aprs = array_filter(
            $DB->get_records('local_ncaaaforms_doc', ['formtype' => 'programreport', 'program' => $program]),
            function ($r) use ($year) {
                $d = json_decode($r->data ?? '', true) ?: [];
                return $year === '' || ($d['academic_year'] ?? '') === $year;
            }
        );
        $apr = self::best($aprs);

        // Courses: those in the program plan plus any with a Course Report for the program.
        $courseids = [];
        $pspec = plodash::programs()[$program] ?? [];
        foreach ((array)($pspec['courses'] ?? []) as $c) {
            if (!empty($c['courseid'])) {
                $courseids[(int)$c['courseid']] = true;
            }
        }
        $reports = [];
        foreach ($DB->get_records('local_ncaaaforms_doc', ['formtype' => 'coursereport']) as $r) {
            $d = json_decode($r->data ?? '', true) ?: [];
            if (($d['program'] ?? '') !== $program || ($year !== '' && ($d['academic_year'] ?? '') !== $year)) {
                continue;
            }
            $reports[$r->courseid][] = $r;
            $courseids[(int)$r->courseid] = true;
        }
        $specs = [];
        $creports = [];
        foreach (array_keys($courseids) as $cid) {
            $s = self::best($DB->get_records('local_ncaaaforms_doc', ['formtype' => 'coursespec', 'courseid' => $cid]));
            if ($s) {
                $specs[$cid] = $s;
            }
            if (!empty($reports[$cid]) && ($b = self::best($reports[$cid]))) {
                $creports[$cid] = $b;
            }
        }
        return [$spec, $apr, $specs, $creports];
    }

    /**
     * Build the ZIP file.
     *
     * @param string $program
     * @param string $year
     * @return array [path of the zip, file name]
     */
    public static function build(string $program, string $year): array {
        global $DB, $CFG;
        require_once($CFG->libdir . '/filelib.php');
        \core_php_time_limit::raise(600);
        raise_memory_limit(MEMORY_HUGE);

        [$spec, $apr, $specs, $reports] = self::documents($program, $year);
        $dir = make_request_directory();
        $files = [];
        $index = [];
        $add = function (string $folder, \stdClass $doc) use (&$files, &$index, $dir) {
            $name = clean_filename($doc->title . ' v' . $doc->docversion) . '.pdf';
            $path = $dir . '/' . md5($folder . $name) . '.pdf';
            file_put_contents($path, (new renderpdf($doc))->output());
            $files[$folder . '/' . $name] = $path;
            $index[$folder][] = [$folder . '/' . $name, $doc->title, ucfirst($doc->status),
                $doc->timeapproved ? userdate($doc->timeapproved, get_string('strftimedate', 'langconfig')) : ''];
        };
        if ($spec) {
            $add('1 Program Specification', $spec);
        }
        if ($apr) {
            $add('2 Annual Program Report', $apr);
        }
        foreach ($specs as $d) {
            $add('3 Course Specifications', $d);
        }
        foreach ($reports as $d) {
            $add('4 Course Reports', $d);
        }

        // Data.
        $data = [];
        if ($r = plodash::build($program, $year, false)) {
            $data['5 Data/PLO_attainment.csv'] = plodash::csv_string($r);
        }
        if ($year !== '') {
            $data['5 Data/KPIs.csv'] = kpi::csv($program, $year);
        }
        $docs = array_filter(array_merge([$spec, $apr], array_values($specs), array_values($reports)));
        $data['5 Data/Approval_history.csv'] = self::history($docs);
        foreach ($data as $name => $content) {
            $path = $dir . '/' . md5($name) . '.csv';
            file_put_contents($path, $content);
            $files[$name] = $path;
            $index['5 Data'][] = [$name, basename($name), '', ''];
        }

        $missing = [];
        if (!$spec) {
            $missing[] = get_string('ev_missing_spec', 'local_ncaaaforms');
        }
        if (!$apr) {
            $missing[] = get_string('ev_missing_apr', 'local_ncaaaforms');
        }
        $pspec = plodash::programs()[$program] ?? [];
        foreach ((array)($pspec['courses'] ?? []) as $c) {
            $cid = (int)($c['courseid'] ?? 0);
            if ($cid && empty($reports[$cid])) {
                $missing[] = get_string('ev_missing_report', 'local_ncaaaforms', $c['code'] ?? $cid);
            }
        }
        $indexpath = $dir . '/index.html';
        file_put_contents($indexpath, self::index_html($program, $year, $index, $missing));
        $files['index.html'] = $indexpath;

        $zipname = clean_filename('NCAAA_Evidence_' . $program . ($year !== '' ? '_' . $year : '')) . '.zip';
        $zippath = $dir . '/' . md5($zipname) . '.zip';
        $packer = get_file_packer('application/zip');
        $packer->archive_to_pathname($files, $zippath);
        return [$zippath, $zipname];
    }

    /**
     * Workflow history of the documents, as CSV.
     *
     * @param \stdClass[] $docs
     * @return string
     */
    public static function history(array $docs): string {
        global $DB;
        $f = fopen('php://temp', 'w+');
        fwrite($f, "\xEF\xBB\xBF");
        fputcsv($f, ['Document', 'Version', 'Date', 'User', 'Action', 'From', 'To', 'Comment']);
        foreach ($docs as $doc) {
            $logs = $DB->get_records('local_ncaaaforms_log', ['docid' => $doc->id], 'timecreated ASC, id ASC');
            foreach ($logs as $l) {
                $u = \core_user::get_user($l->userid);
                fputcsv($f, [$doc->title, $doc->docversion, date('Y-m-d H:i', $l->timecreated), $u ? fullname($u) : '',
                    $l->action, $l->fromstatus, $l->tostatus, $l->logcomment]);
            }
        }
        rewind($f);
        $csv = stream_get_contents($f);
        fclose($f);
        return $csv;
    }

    /**
     * The index page of the pack.
     *
     * @param string $program
     * @param string $year
     * @param array $index folder => rows
     * @param string[] $missing
     * @return string
     */
    protected static function index_html(string $program, string $year, array $index, array $missing): string {
        $inst = get_config('local_ncaaaforms', 'institution') ?: 'Arabian Gulf University';
        $h = '<!DOCTYPE html><html><head><meta charset="utf-8"><title>NCAAA evidence - ' . s($program) . '</title><style>' .
            'body{font-family:Arial,sans-serif;margin:32px;color:#1d2b30}h1{color:#003A48;margin-bottom:4px}' .
            'h2{color:#2C6C46;border-bottom:2px solid #C2A97E;padding-bottom:4px;margin-top:28px}' .
            'table{border-collapse:collapse;width:100%}td,th{border:1px solid #ccd;padding:6px 8px;text-align:left}' .
            'th{background:#eef3f4}.miss{background:#fff4e5;border-left:4px solid #c27c0e;padding:10px 14px}' .
            '.sub{color:#5a6b70}</style></head><body>';
        $h .= '<h1>NCAAA Accreditation Evidence</h1><div class="sub">' . s($inst) . ' &middot; ' . s($program) .
            ($year !== '' ? ' &middot; ' . s($year) : '') . ' &middot; generated ' . date('j F Y, H:i') . '</div>';
        if ($missing) {
            $h .= '<h2>Not yet available</h2><div class="miss"><ul><li>' . implode('</li><li>', array_map('s', $missing)) .
                '</li></ul></div>';
        }
        ksort($index);
        foreach ($index as $folder => $rows) {
            $h .= '<h2>' . s(preg_replace('/^\d+ /', '', $folder)) . '</h2><table><tr><th>Document</th><th>Status</th>' .
                '<th>Approved</th></tr>';
            foreach ($rows as $r) {
                $h .= '<tr><td><a href="' . s(implode('/', array_map('rawurlencode', explode('/', $r[0])))) . '">' . s($r[1]) .
                    '</a></td><td>' . s($r[2]) . '</td><td>' . s($r[3]) . '</td></tr>';
            }
            $h .= '</table>';
        }
        return $h . '</body></html>';
    }
}
