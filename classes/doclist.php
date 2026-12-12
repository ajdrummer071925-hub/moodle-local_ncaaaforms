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
 * List of submitted forms with status/type filters, used by the dashboard and the hub.
 *
 * @package    local_ncaaaforms
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ncaaaforms;

use html_table;
use html_writer;
use moodle_url;
use single_select;

/**
 * Renders the forms list.
 */
class doclist {
    /**
     * Forms the current user may see.
     *
     * @param int $courseid 0 for all courses and programs
     * @param string $status status filter or ''
     * @param string $type form type filter or ''
     * @return \stdClass[]
     */
    public static function docs(int $courseid = 0, string $status = '', string $type = ''): array {
        global $DB;
        $params = [];
        $where = [];
        if ($courseid) {
            $where[] = 'd.courseid = :courseid';
            $params['courseid'] = $courseid;
        }
        if ($status === 'toreview') {
            $where[] = "d.status IN ('submitted', 'endorsed')";
        } else if ($status && in_array($status, workflow::STATUSES)) {
            $where[] = 'd.status = :status';
            $params['status'] = $status;
        }
        if ($type && in_array($type, schema::TYPES)) {
            $where[] = 'd.formtype = :formtype';
            $params['formtype'] = $type;
        }
        $sql = "SELECT d.id, d.formtype, d.courseid, d.program, d.title, d.docversion, d.status, d.userid, d.timemodified,
                       d.timesubmitted, c.shortname
                  FROM {local_ncaaaforms_doc} d
             LEFT JOIN {course} c ON c.id = d.courseid " .
            ($where ? ' WHERE ' . implode(' AND ', $where) : '') .
            " ORDER BY d.timemodified DESC";
        $rows = [];
        foreach ($DB->get_records_sql($sql, $params) as $d) {
            if (workflow::can_view($d)) {
                $rows[] = $d;
            }
        }
        return $rows;
    }

    /**
     * Number of forms waiting for an action (endorse/approve) by the current user.
     *
     * @return int
     */
    public static function count_awaiting_me(): int {
        $n = 0;
        foreach (self::docs(0, 'toreview') as $d) {
            if (workflow::review_actions($d)) {
                $n++;
            }
        }
        return $n;
    }

    /**
     * Filters plus table.
     *
     * @param moodle_url $baseurl page URL (without the filter parameters)
     * @param int $courseid 0 for all
     * @param string $status current status filter
     * @param string $type current type filter
     * @param string $sparam name of the status URL parameter
     * @param string $tparam name of the type URL parameter
     * @param bool $showcourse add a course column
     * @return string
     */
    public static function render(
        moodle_url $baseurl,
        int $courseid,
        string $status,
        string $type,
        string $sparam = 'status',
        string $tparam = 'type',
        bool $showcourse = false
    ): string {
        global $DB, $OUTPUT;
        $out = '';
        $status = $status === 'all' ? '' : $status;

        // Status chips.
        $base = new moodle_url($baseurl, array_filter([$tparam => $type]));
        $chips = [html_writer::link(
            new moodle_url($base, [$sparam => 'all']),
            get_string('all'),
            ['class' => 'btn btn-sm ' . ($status ? 'btn-light' : 'btn-secondary')]
        )];
        $chips[] = html_writer::link(
            new moodle_url($base, [$sparam => 'toreview']),
            get_string('toreview', 'local_ncaaaforms'),
            ['class' => 'btn btn-sm ' . ($status === 'toreview' ? 'btn-secondary' : 'btn-light')]
        );
        foreach (workflow::STATUSES as $s) {
            $chips[] = html_writer::link(
                new moodle_url($base, [$sparam => $s]),
                get_string('status_' . $s, 'local_ncaaaforms'),
                ['class' => 'btn btn-sm ' . ($status === $s ? 'btn-secondary' : 'btn-light')]
            );
        }
        $typeselect = ['' => get_string('alltypes', 'local_ncaaaforms')];
        foreach (schema::TYPES as $t) {
            $typeselect[$t] = get_string('type_' . $t, 'local_ncaaaforms');
        }
        $single = new single_select(
            new moodle_url($baseurl, array_filter([$sparam => $status])),
            $tparam,
            $typeselect,
            $type,
            null
        );
        $single->set_label(get_string('formtype', 'local_ncaaaforms'), ['class' => 'sr-only']);
        $out .= html_writer::div(html_writer::div(implode(' ', $chips), 'btn-group flex-wrap mr-3 mb-2') .
            $OUTPUT->render($single), 'd-flex flex-wrap align-items-center mb-2');

        $rows = self::docs($courseid, $status, $type);
        if (!$rows) {
            return $out . $OUTPUT->notification(get_string('nodocs', 'local_ncaaaforms'), 'info', false);
        }
        $userids = array_unique(array_map(function ($d) {
            return $d->userid;
        }, $rows));
        $users = $DB->get_records_list('user', 'id', $userids);

        $table = new html_table();
        $table->attributes['class'] = 'generaltable ncf-list-table';
        $table->head = [get_string('formtype', 'local_ncaaaforms')];
        if ($showcourse) {
            $table->head[] = get_string('course');
        }
        array_push(
            $table->head,
            get_string('title', 'local_ncaaaforms'),
            get_string('version'),
            get_string('status'),
            get_string('author', 'local_ncaaaforms'),
            get_string('lastmodified'),
            ''
        );
        foreach ($rows as $d) {
            $view = new moodle_url('/local/ncaaaforms/view.php', ['id' => $d->id]);
            $actions = html_writer::link($view, get_string('view'), ['class' => 'btn btn-sm btn-outline-primary mr-1']);
            $actions .= html_writer::link(
                new moodle_url('/local/ncaaaforms/export.php', ['id' => $d->id, 'format' => 'pdf']),
                '<i class="fa fa-file-pdf-o" aria-hidden="true"></i><span class="sr-only">' .
                get_string('exportpdf', 'local_ncaaaforms') . '</span>',
                ['class' => 'btn btn-sm btn-outline-danger mr-1', 'title' => get_string('exportpdf', 'local_ncaaaforms')]
            );
            if (workflow::review_actions($d)) {
                $actions .= html_writer::link(
                    $view,
                    get_string('review', 'local_ncaaaforms'),
                    ['class' => 'btn btn-sm btn-warning']
                );
            } else if (workflow::can_edit($d)) {
                $actions .= html_writer::link(
                    new moodle_url('/local/ncaaaforms/edit.php', ['id' => $d->id]),
                    get_string('edit'),
                    ['class' => 'btn btn-sm btn-primary']
                );
            }
            $cells = [get_string('type_' . $d->formtype, 'local_ncaaaforms')];
            if ($showcourse) {
                $cells[] = $d->courseid ? s($d->shortname) : s($d->program ?? '');
            }
            array_push(
                $cells,
                html_writer::link($view, s($d->title)),
                'v' . $d->docversion,
                html_writer::span(get_string('status_' . $d->status, 'local_ncaaaforms'), 'badge ncf-status-' . $d->status),
                isset($users[$d->userid]) ? fullname($users[$d->userid]) : '',
                userdate($d->timemodified, get_string('strftimedatetimeshort', 'langconfig')),
                $actions
            );
            $table->data[] = $cells;
        }
        return $out . html_writer::div(html_writer::table($table), 'table-responsive');
    }
}
