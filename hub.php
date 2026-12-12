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
 * NCAAA hub: My tasks (faculty), Tracking board (Dean / Vice Dean / Quality), Assign tasks.
 *
 * @package    local_ncaaaforms
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_ncaaaforms\hub;
use local_ncaaaforms\workflow;

$tab = optional_param('tab', '', PARAM_ALPHA);
$hubcourse = hub::course();
if (!$hubcourse) {
    require_login();
    $PAGE->set_context(context_system::instance());
    $PAGE->set_url('/local/ncaaaforms/hub.php');
    if (has_capability('moodle/site:config', context_system::instance())) {
        redirect(new moodle_url('/local/ncaaaforms/hubsetup.php'));
    }
    throw new moodle_exception('nohub', 'local_ncaaaforms');
}
// Reviewers and approvers do not need to be enrolled in the hub course.
workflow::require_course_login($hubcourse);
$hubctx = context_course::instance($hubcourse->id);
$PAGE->set_url('/local/ncaaaforms/hub.php', $tab ? ['tab' => $tab] : []);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('hubtitle', 'local_ncaaaforms'));
$PAGE->set_heading(format_string($hubcourse->fullname));

$canboard = has_any_capability(
    ['local/ncaaaforms:review', 'local/ncaaaforms:approve', 'local/ncaaaforms:managetasks'],
    $hubctx
);
$canmanage = has_capability('local/ncaaaforms:managetasks', $hubctx);
if ($tab === '') {
    $tab = $canboard ? 'submissions' : 'mytasks';
}
if ((in_array($tab, ['board', 'submissions', 'plo', 'kpi']) && !$canboard) || ($tab === 'assign' && !$canmanage)) {
    $tab = 'mytasks';
}

$statuslabel = function (string $status, bool $overdue = false): string {
    $label = $status === 'notstarted' ? get_string('notstarted', 'local_ncaaaforms') :
        get_string('status_' . $status, 'local_ncaaaforms');
    $out = html_writer::span($label, 'badge ncf-status-' . $status);
    if ($overdue) {
        $out .= ' ' . html_writer::span(get_string('overdue', 'local_ncaaaforms'), 'badge badge-danger');
    }
    return $out;
};
$duefmt = function (int $t): string {
    return $t ? userdate($t, get_string('strftimedate', 'langconfig')) : '-';
};

// Actions.
$action = optional_param('action', '', PARAM_ALPHA);
if ($action === 'template') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="ncaaa_tasks_template.csv"');
    echo "user,course,form,cycle,duedate\n";
    echo "drsara,MED-RES-202,Course Specification,2026-2027 Second semester,2027-01-31\n";
    echo "ahmed.hassan@example.edu,MED 201,Course Report,2026-2027 First semester,2027-02-15\n";
    exit;
}
if ($action && $action !== 'template') {
    require_sesskey();
    $back = new moodle_url('/local/ncaaaforms/hub.php', ['tab' => $tab]);
    switch ($action) {
        case 'upload':
            require_capability('local/ncaaaforms:managetasks', $hubctx);
            $content = '';
            if (!empty($_FILES['csvfile']['tmp_name']) && is_uploaded_file($_FILES['csvfile']['tmp_name'])) {
                $content = file_get_contents($_FILES['csvfile']['tmp_name']);
            }
            $content = trim($content) !== '' ? $content : optional_param('csvtext', '', PARAM_RAW);
            [$created, $skipped, $errors] = hub::import_csv($content);
            $msg = get_string('csv_result', 'local_ncaaaforms', (object)['created' => $created, 'skipped' => $skipped]);
            if ($errors) {
                $msg .= html_writer::alist(array_map('s', array_slice($errors, 0, 30)));
            }
            redirect($back, $msg, null, $errors ? \core\output\notification::NOTIFY_WARNING :
                \core\output\notification::NOTIFY_SUCCESS);
            break;
        case 'generate':
            require_capability('local/ncaaaforms:managetasks', $hubctx);
            $n = hub::generate(
                required_param('category', PARAM_INT),
                optional_param('subcats', 0, PARAM_BOOL),
                required_param('formtype', PARAM_ALPHA),
                trim(optional_param('cycle', '', PARAM_TEXT)),
                hub::parse_date(optional_param('duedate', '', PARAM_TEXT))
            );
            redirect($back, get_string('generated', 'local_ncaaaforms', $n), null, \core\output\notification::NOTIFY_SUCCESS);
            break;
        case 'addone':
            require_capability('local/ncaaaforms:managetasks', $hubctx);
            $line = "user,course,form,cycle,duedate\n" . implode(',', array_map(function ($v) {
                return '"' . str_replace('"', '""', $v) . '"';
            }, [optional_param('user', '', PARAM_TEXT), optional_param('course', '', PARAM_TEXT),
                optional_param('formtype', '', PARAM_ALPHA), optional_param('cycle', '', PARAM_TEXT),
                optional_param('duedate', '', PARAM_TEXT)]));
            [$created, $skipped, $errors] = hub::import_csv($line);
            redirect(
                $back,
                $errors ? implode(' ', $errors) : get_string(
                    'csv_result',
                    'local_ncaaaforms',
                    (object)['created' => $created, 'skipped' => $skipped]
                ),
                null,
                $errors ? \core\output\notification::NOTIFY_ERROR : \core\output\notification::NOTIFY_SUCCESS
            );
            break;
        case 'remind':
            require_capability('local/ncaaaforms:managetasks', $hubctx);
            $ids = optional_param_array('taskids', [], PARAM_INT);
            if ($one = optional_param('taskid', 0, PARAM_INT)) {
                $ids = [$one];
            }
            $n = 0;
            foreach ($ids as $id) {
                if (($t = $DB->get_record('local_ncaaaforms_task', ['id' => $id])) && hub::remind($t)) {
                    $n++;
                }
            }
            redirect($back, get_string('reminded', 'local_ncaaaforms', $n), null, \core\output\notification::NOTIFY_SUCCESS);
            break;
        case 'deletetask':
            require_capability('local/ncaaaforms:managetasks', $hubctx);
            $DB->delete_records('local_ncaaaforms_task', ['id' => required_param('taskid', PARAM_INT)]);
            redirect($back, get_string('taskdeleted', 'local_ncaaaforms'));
            break;
        case 'download':
            if (!$canboard) {
                throw new required_capability_exception($hubctx, 'local/ncaaaforms:review', 'nopermissions', '');
            }
            $rows = hub::board(['status' => optional_param('fstatus', '', PARAM_ALPHA),
                'formtype' => optional_param('fform', '', PARAM_ALPHA), 'cycle' => optional_param('fcycle', '', PARAM_TEXT)]);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="ncaaa_tracking_' . date('Ymd') . '.csv"');
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Faculty', 'Email', 'Course', 'Form', 'Cycle', 'Due date', 'Status', 'Overdue', 'Last update']);
            foreach ($rows as $r) {
                fputcsv($out, [fullname($r->task), $r->task->email, $r->task->shortname . ' - ' .
                    format_string($r->task->fullname, true, ['escape' => false]),
                    get_string('type_' . $r->task->formtype, 'local_ncaaaforms'), $r->task->cycle,
                    $r->task->duedate ? date('Y-m-d', $r->task->duedate) : '',
                    $r->status === 'notstarted' ? 'Not started' : get_string('status_' . $r->status, 'local_ncaaaforms'),
                    $r->overdue ? 'Yes' : '', $r->doc ? date('Y-m-d H:i', $r->doc->timemodified) : '']);
            }
            fclose($out);
            exit;
    }
}

// The PLO dashboard may send a CSV download, so it is built before any output.
$plohtml = $tab === 'plo' ? \local_ncaaaforms\plodash::render(new moodle_url('/local/ncaaaforms/hub.php', ['tab' => 'plo'])) : '';
$kpihtml = $tab === 'kpi' ? \local_ncaaaforms\kpi::render(new moodle_url('/local/ncaaaforms/hub.php', ['tab' => 'kpi'])) : '';

echo $OUTPUT->header();
$courselink = '';
if (has_capability('moodle/course:update', $hubctx)) {
    $courselink = html_writer::link(
        new moodle_url('/course/view.php', ['id' => $hubcourse->id, 'ncfcourse' => 1]),
        '<i class="fa fa-th-list" aria-hidden="true"></i> ' . get_string('coursepage', 'local_ncaaaforms'),
        ['class' => 'btn btn-outline-secondary btn-sm float-right']
    );
}
if (has_capability('moodle/site:config', context_system::instance())) {
    $courselink .= html_writer::link(
        new moodle_url('/local/ncaaaforms/hubsetup.php'),
        '<i class="fa fa-cog" aria-hidden="true"></i> ' . get_string('hs_short', 'local_ncaaaforms'),
        ['class' => 'btn btn-outline-secondary btn-sm float-right mr-2']
    );
}
echo $OUTPUT->heading($courselink . get_string('hubtitle', 'local_ncaaaforms'));

$tabs = [new tabobject(
    'mytasks',
    new moodle_url('/local/ncaaaforms/hub.php', ['tab' => 'mytasks']),
    get_string('mytasks', 'local_ncaaaforms')
)];
if ($canboard) {
    $awaiting = \local_ncaaaforms\doclist::count_awaiting_me();
    $tabs[] = new tabobject(
        'submissions',
        new moodle_url('/local/ncaaaforms/hub.php', ['tab' => 'submissions']),
        get_string('submissions', 'local_ncaaaforms') .
        ($awaiting ? ' ' . html_writer::span($awaiting, 'badge badge-warning', ['title' =>
        get_string('awaitingyou', 'local_ncaaaforms', $awaiting)]) : '')
    );
    $tabs[] = new tabobject(
        'board',
        new moodle_url('/local/ncaaaforms/hub.php', ['tab' => 'board']),
        get_string('trackingboard', 'local_ncaaaforms')
    );
    $tabs[] = new tabobject(
        'plo',
        new moodle_url('/local/ncaaaforms/hub.php', ['tab' => 'plo']),
        get_string('plo_title', 'local_ncaaaforms')
    );
    $tabs[] = new tabobject(
        'kpi',
        new moodle_url('/local/ncaaaforms/hub.php', ['tab' => 'kpi']),
        get_string('kpi_title', 'local_ncaaaforms')
    );
}
if ($canmanage) {
    $tabs[] = new tabobject(
        'assign',
        new moodle_url('/local/ncaaaforms/hub.php', ['tab' => 'assign']),
        get_string('assigntasks', 'local_ncaaaforms')
    );
}
echo $OUTPUT->tabtree($tabs, $tab);

/**
 * Action buttons for one course + form type for the current user.
 *
 * @param int $courseid
 * @param string $formtype
 * @param stdClass|null $doc current form
 * @return string
 */
function local_ncaaaforms_hub_buttons(int $courseid, string $formtype, ?stdClass $doc): string {
    $pdf = function ($d) {
        return html_writer::link(
            new moodle_url('/local/ncaaaforms/export.php', ['id' => $d->id, 'format' => 'pdf']),
            '<i class="fa fa-file-pdf-o" aria-hidden="true"></i><span class="sr-only">PDF</span>',
            ['class' => 'btn btn-sm btn-outline-danger ml-1', 'title' => get_string('exportpdf', 'local_ncaaaforms')]
        );
    };
    if ($doc && in_array($doc->status, ['draft', 'returned'])) {
        return html_writer::link(
            new moodle_url('/local/ncaaaforms/edit.php', ['id' => $doc->id]),
            get_string('continue'),
            ['class' => 'btn btn-sm btn-primary']
        ) . $pdf($doc);
    }
    if ($doc && $doc->status !== 'approved') {
        return html_writer::link(
            new moodle_url('/local/ncaaaforms/view.php', ['id' => $doc->id]),
            get_string('view'),
            ['class' => 'btn btn-sm btn-outline-primary']
        ) . $pdf($doc);
    }
    $out = '';
    if ($doc && $doc->status === 'approved') {
        $out .= html_writer::link(
            new moodle_url('/local/ncaaaforms/view.php', ['id' => $doc->id]),
            get_string('view'),
            ['class' => 'btn btn-sm btn-outline-primary mr-1']
        ) . $pdf($doc) . ' ';
    }
    $approvedspec = $formtype === 'coursespec' ? workflow::latest_doc('coursespec', $courseid) : null;
    if ($approvedspec && $approvedspec->status === 'approved') {
        $out .= html_writer::link(
            new moodle_url('/local/ncaaaforms/view.php', ['id' => $approvedspec->id,
            'action' => 'newversion', 'sesskey' => sesskey()]),
            get_string('startfromapproved', 'local_ncaaaforms', $approvedspec->docversion),
            ['class' => 'btn btn-sm btn-success']
        );
    } else {
        $out .= html_writer::link(
            new moodle_url('/local/ncaaaforms/edit.php', ['type' => $formtype, 'courseid' => $courseid]),
            get_string('start', 'local_ncaaaforms'),
            ['class' => 'btn btn-sm btn-success']
        );
    }
    return $out;
}

if ($tab === 'plo') {
    echo $plohtml;
}
if ($tab === 'kpi') {
    echo $kpihtml;
}

if ($tab === 'submissions') {
    echo html_writer::tag('p', get_string('submissions_help', 'local_ncaaaforms'), ['class' => 'text-muted']);
    echo \local_ncaaaforms\doclist::render(
        new moodle_url('/local/ncaaaforms/hub.php', ['tab' => 'submissions']),
        0,
        optional_param('sstatus', 'toreview', PARAM_ALPHA),
        optional_param('stype', '', PARAM_ALPHA),
        'sstatus',
        'stype',
        true
    );
}

if ($tab === 'mytasks' && hub::can('local/ncaaaforms:editprogram')) {
    // Program coordinators: start and continue the program-level forms.
    $pbtns = '';
    foreach (['programspec', 'programreport'] as $ptype) {
        $pbtns .= html_writer::link(
            new moodle_url('/local/ncaaaforms/edit.php', ['type' => $ptype]),
            '<i class="fa fa-plus" aria-hidden="true"></i> ' . get_string('new_' . $ptype, 'local_ncaaaforms'),
            ['class' => 'btn btn-primary btn-sm mr-2 mb-2']
        );
    }
    [$insql, $inparams] = $DB->get_in_or_equal(['programspec', 'programreport']);
    $pdocs = $DB->get_records_select('local_ncaaaforms_doc', "formtype $insql", $inparams, 'timemodified DESC', '*', 0, 8);
    $plist = '';
    foreach ($pdocs as $d) {
        $target = workflow::can_edit($d) ? '/local/ncaaaforms/edit.php' : '/local/ncaaaforms/view.php';
        $plist .= html_writer::tag(
            'li',
            html_writer::link(new moodle_url($target, ['id' => $d->id]), s($d->title)) .
            ' <small class="text-muted">v' . $d->docversion . ' &middot; ' . userdate(
                $d->timemodified,
                get_string('strftimedatefullshort', 'langconfig')
            ) . '</small> ' .
            html_writer::span(get_string('status_' . $d->status, 'local_ncaaaforms'), 'badge ncf-status-' . $d->status),
            ['class' => 'list-group-item d-flex justify-content-between align-items-center']
        );
    }
    echo html_writer::div(
        html_writer::tag('h4', get_string('hs_programdocs', 'local_ncaaaforms')) . $pbtns .
        ($plist ? html_writer::tag('ul', $plist, ['class' => 'list-group']) :
            html_writer::div(get_string('hs_noprogramdocs', 'local_ncaaaforms'), 'text-muted')),
        'card card-body mb-4'
    );
}
if ($tab === 'mytasks') {
    // Assigned tasks.
    $tasks = hub::user_tasks($USER->id);
    echo $OUTPUT->heading(get_string('assignedtome', 'local_ncaaaforms'), 4);
    $assignedkeys = [];
    if (!$tasks) {
        echo html_writer::div(get_string('noassigned', 'local_ncaaaforms'), 'text-muted mb-3');
    } else {
        $t = new html_table();
        $t->attributes['class'] = 'generaltable ncf-list-table';
        $t->head = [get_string('course'), get_string('formtype', 'local_ncaaaforms'), get_string('cycle', 'local_ncaaaforms'),
            get_string('duedate', 'local_ncaaaforms'), get_string('status'), ''];
        foreach ($tasks as $task) {
            $assignedkeys[$task->courseid . '-' . $task->formtype] = true;
            $doc = hub::task_doc($task);
            $st = hub::task_status($task, $doc);
            $t->data[] = [
                s(($task->idnumber ?: $task->shortname) . ' - ' . format_string($task->fullname, true, ['escape' => false])),
                get_string('type_' . $task->formtype, 'local_ncaaaforms'),
                s($task->cycle),
                $duefmt((int)$task->duedate),
                $statuslabel($st, hub::overdue($task, $st)),
                local_ncaaaforms_hub_buttons((int)$task->courseid, $task->formtype, $doc),
            ];
        }
        echo html_writer::div(html_writer::table($t), 'table-responsive');
    }

    // Courses I teach (automatic).
    $taught = hub::taught_courses($USER->id);
    echo $OUTPUT->heading(get_string('coursesiteach', 'local_ncaaaforms'), 4);
    echo html_writer::tag('p', get_string('coursesiteach_help', 'local_ncaaaforms'), ['class' => 'small text-muted']);
    if (!$taught) {
        echo html_writer::div(get_string('noteaching', 'local_ncaaaforms'), 'text-muted mb-3');
    } else {
        $t = new html_table();
        $t->attributes['class'] = 'generaltable ncf-list-table';
        $t->head = [get_string('course'), get_string('type_coursespec', 'local_ncaaaforms'),
            get_string('type_coursereport', 'local_ncaaaforms'), ''];
        foreach ($taught as $c) {
            $cells = [s(($c->idnumber ?: $c->shortname) . ' - ' . format_string($c->fullname, true, ['escape' => false]))];
            foreach (hub::TASKTYPES as $ft) {
                $recs = $DB->get_records(
                    'local_ncaaaforms_doc',
                    ['courseid' => $c->id, 'formtype' => $ft],
                    'timemodified DESC',
                    '*',
                    0,
                    1
                );
                $doc = $recs ? reset($recs) : null;
                $cells[] = ($doc ? $statuslabel($doc->status) . ' ' : '') .
                    (isset($assignedkeys[$c->id . '-' . $ft]) ? html_writer::span(
                        get_string('seeabove', 'local_ncaaaforms'),
                        'small text-muted'
                    ) : local_ncaaaforms_hub_buttons((int)$c->id, $ft, $doc));
            }
            $cells[] = html_writer::link(
                new moodle_url('/local/ncaaaforms/index.php', ['courseid' => $c->id]),
                get_string('allforms', 'local_ncaaaforms'),
                ['class' => 'small']
            );
            $t->data[] = $cells;
        }
        echo html_writer::div(html_writer::table($t), 'table-responsive');
    }
}

if ($tab === 'board') {
    $fstatus = optional_param('fstatus', '', PARAM_ALPHA);
    $fform = optional_param('fform', '', PARAM_ALPHA);
    $fcycle = optional_param('fcycle', '', PARAM_TEXT);
    $all = hub::board(['formtype' => $fform, 'cycle' => $fcycle]);
    $rows = $fstatus ? hub::board(['status' => $fstatus, 'formtype' => $fform, 'cycle' => $fcycle]) : $all;

    // Summary chips.
    $counts = ['notstarted' => 0, 'draft' => 0, 'returned' => 0, 'submitted' => 0, 'endorsed' => 0, 'approved' => 0,
        'overdue' => 0];
    foreach ($all as $r) {
        $counts[$r->status] = ($counts[$r->status] ?? 0) + 1;
        if ($r->overdue) {
            $counts['overdue']++;
        }
    }
    $chips = html_writer::link(
        new moodle_url($PAGE->url, ['tab' => 'board', 'fform' => $fform, 'fcycle' => $fcycle]),
        get_string('all') . ' <b>' . count($all) . '</b>',
        ['class' => 'ncf-chipcount' . ($fstatus ? '' : ' active')]
    );
    foreach ($counts as $k => $n) {
        $label = $k === 'notstarted' ? get_string('notstarted', 'local_ncaaaforms') :
            ($k === 'overdue' ? get_string('overdue', 'local_ncaaaforms') : get_string('status_' . $k, 'local_ncaaaforms'));
        $chips .= html_writer::link(
            new moodle_url($PAGE->url, ['tab' => 'board', 'fstatus' => $k, 'fform' => $fform,
            'fcycle' => $fcycle]),
            s($label) . ' <b>' . $n . '</b>',
            ['class' => 'ncf-chipcount ncf-chip-' . $k . ($fstatus === $k ? ' active' : '')]
        );
    }
    echo html_writer::div($chips, 'ncf-chipbar mb-3');

    // Filters.
    $formopts = ['' => get_string('alltypes', 'local_ncaaaforms'),
        'coursespec' => get_string('type_coursespec', 'local_ncaaaforms'),
        'coursereport' => get_string('type_coursereport', 'local_ncaaaforms')];
    $cycleopts = ['' => get_string('allcycles', 'local_ncaaaforms')];
    foreach (hub::cycles() as $c) {
        $cycleopts[$c] = $c;
    }
    echo html_writer::start_tag('form', ['method' => 'get', 'class' => 'form-inline mb-2']);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'tab', 'value' => 'board']);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'fstatus', 'value' => $fstatus]);
    echo html_writer::select($formopts, 'fform', $fform, false, ['class' => 'custom-select mr-2 mb-1',
        'aria-label' => get_string('formtype', 'local_ncaaaforms')]);
    echo html_writer::select($cycleopts, 'fcycle', $fcycle, false, ['class' => 'custom-select mr-2 mb-1',
        'aria-label' => get_string('cycle', 'local_ncaaaforms')]);
    echo html_writer::tag('button', get_string('filter'), ['type' => 'submit', 'class' => 'btn btn-secondary mr-2 mb-1']);
    echo html_writer::link(
        new moodle_url('/local/ncaaaforms/hub.php', ['tab' => 'board', 'action' => 'download',
        'sesskey' => sesskey(), 'fstatus' => $fstatus, 'fform' => $fform, 'fcycle' => $fcycle]),
        '<i class="fa fa-download" aria-hidden="true"></i> ' . get_string('downloadcsv', 'local_ncaaaforms'),
        ['class' => 'btn btn-outline-secondary mb-1']
    );
    echo html_writer::end_tag('form');

    if (!$rows) {
        echo $OUTPUT->notification(get_string('notasks', 'local_ncaaaforms'), 'info', false);
    } else {
        echo html_writer::start_tag('form', ['method' => 'post', 'action' => (new moodle_url(
            '/local/ncaaaforms/hub.php',
            ['tab' => 'board']
        ))->out(false), 'id' => 'ncf-boardform']);
        echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
        $t = new html_table();
        $t->attributes['class'] = 'generaltable ncf-list-table';
        $t->head = [$canmanage ? html_writer::checkbox('selectall', 1, false, '', ['id' => 'ncf-selall',
            'aria-label' => get_string('selectall')]) : '', get_string('faculty', 'local_ncaaaforms'), get_string('course'),
            get_string('formtype', 'local_ncaaaforms'), get_string('cycle', 'local_ncaaaforms'),
            get_string('duedate', 'local_ncaaaforms'), get_string('status'), get_string('lastmodified'), ''];
        foreach ($rows as $r) {
            $task = $r->task;
            $acts = '';
            if ($r->doc) {
                $actions = workflow::review_actions($r->doc);
                $acts .= html_writer::link(
                    new moodle_url('/local/ncaaaforms/view.php', ['id' => $r->doc->id]),
                    $actions ? get_string('review', 'local_ncaaaforms') : get_string('view'),
                    ['class' => 'btn btn-sm ' . ($actions ? 'btn-warning' : 'btn-outline-primary') . ' mr-1 mb-1']
                );
                $acts .= html_writer::link(
                    new moodle_url('/local/ncaaaforms/export.php', ['id' => $r->doc->id,
                    'format' => 'pdf']),
                    '<i class="fa fa-file-pdf-o" aria-hidden="true"></i><span class="sr-only">PDF</span>',
                    ['class' => 'btn btn-sm btn-outline-danger mr-1 mb-1', 'title' => get_string('exportpdf', 'local_ncaaaforms')]
                );
            }
            if ($canmanage && !in_array($r->status, ['submitted', 'endorsed', 'approved'])) {
                $acts .= html_writer::link(
                    new moodle_url('/local/ncaaaforms/hub.php', ['tab' => 'board', 'action' => 'remind',
                    'taskid' => $task->id, 'sesskey' => sesskey()]),
                    '<i class="fa fa-bell" aria-hidden="true"></i> ' . get_string('remind', 'local_ncaaaforms'),
                    ['class' => 'btn btn-sm btn-outline-secondary mr-1 mb-1']
                );
            }
            if ($canmanage) {
                $acts .= html_writer::link(
                    new moodle_url('/local/ncaaaforms/hub.php', ['tab' => 'board',
                    'action' => 'deletetask', 'taskid' => $task->id, 'sesskey' => sesskey()]),
                    '<i class="fa fa-trash" aria-hidden="true"></i><span class="sr-only">' . get_string('delete') . '</span>',
                    ['class' => 'btn btn-sm btn-link text-danger mb-1', 'title' => get_string('deletetask', 'local_ncaaaforms'),
                    'onclick' => 'return confirm(' . json_encode(get_string(
                        'confirmdeletetask',
                        'local_ncaaaforms'
                    )) . ')']
                );
            }
            $last = $r->doc ? userdate($r->doc->timemodified, get_string('strftimedatetimeshort', 'langconfig')) : '-';
            if ($task->lastreminder) {
                $last .= html_writer::div(get_string(
                    'reminderssent',
                    'local_ncaaaforms',
                    userdate($task->lastreminder, get_string('strftimedatetimeshort', 'langconfig'))
                ), 'small text-muted');
            }
            $t->data[] = [
                $canmanage ? html_writer::checkbox('taskids[]', $task->id, false, '', ['class' => 'ncf-taskcb',
                    'aria-label' => fullname($task)]) : '',
                fullname($task),
                s(($task->idnumber ?: $task->shortname) . ' - ' . format_string($task->fullname, true, ['escape' => false])),
                get_string('type_' . $task->formtype, 'local_ncaaaforms'),
                s($task->cycle),
                $duefmt((int)$task->duedate),
                $statuslabel($r->status, $r->overdue),
                $last,
                $acts,
            ];
            if ($r->overdue) {
                $t->rowclasses[count($t->data) - 1] = 'ncf-overdue';
            }
        }
        echo html_writer::div(html_writer::table($t), 'table-responsive');
        if ($canmanage) {
            echo html_writer::tag(
                'button',
                '<i class="fa fa-bell" aria-hidden="true"></i> ' .
                get_string('remindselected', 'local_ncaaaforms'),
                ['type' => 'submit', 'name' => 'action', 'value' => 'remind', 'class' => 'btn btn-secondary']
            );
            $PAGE->requires->js_amd_inline("
                var all = document.getElementById('ncf-selall');
                if (all) { all.addEventListener('change', function() {
                    document.querySelectorAll('.ncf-taskcb').forEach(function(c) { c.checked = all.checked; });
                }); }");
        }
        echo html_writer::end_tag('form');
    }
}

if ($tab === 'assign') {
    $cycles = [];
    foreach (\local_ncaaaforms\lists::get('academicyears') as $y) {
        foreach (\local_ncaaaforms\lists::get('semesters') as $s) {
            $cycles[] = $y . ' ' . $s;
        }
    }
    $datalist = html_writer::tag('datalist', implode('', array_map(function ($c) {
        return html_writer::tag('option', '', ['value' => $c]);
    }, $cycles)), ['id' => 'ncf-cycles']);
    echo $datalist;
    $formopts = ['coursespec' => get_string('type_coursespec', 'local_ncaaaforms') . ' (TP-153)',
        'coursereport' => get_string('type_coursereport', 'local_ncaaaforms') . ' (TP-154)'];
    $field = function (string $label, string $control, string $cls = 'col-md-3') {
        return html_writer::div(
            html_writer::tag('label', $label, ['class' => 'small font-weight-bold mb-1 d-block']) . $control,
            $cls . ' mb-2'
        );
    };
    $hidden = html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    $url = (new moodle_url('/local/ncaaaforms/hub.php', ['tab' => 'assign']))->out(false);

    // 1. Upload list.
    echo html_writer::start_div('card mb-3');
    echo html_writer::div(get_string('assign_upload', 'local_ncaaaforms'), 'card-header font-weight-bold');
    echo html_writer::start_div('card-body');
    echo html_writer::tag('p', get_string('assign_upload_help', 'local_ncaaaforms'), ['class' => 'small text-muted']);
    echo html_writer::start_tag('form', ['method' => 'post', 'action' => $url, 'enctype' => 'multipart/form-data']);
    echo $hidden . html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'action', 'value' => 'upload']);
    echo html_writer::empty_tag('input', ['type' => 'file', 'name' => 'csvfile', 'accept' => '.csv,text/csv',
        'class' => 'form-control-file mb-2', 'aria-label' => 'CSV']);
    echo html_writer::tag('button', get_string('upload'), ['type' => 'submit', 'class' => 'btn btn-primary mr-2']);
    echo html_writer::link(
        new moodle_url('/local/ncaaaforms/hub.php', ['action' => 'template']),
        get_string('downloadtemplate', 'local_ncaaaforms'),
        ['class' => 'btn btn-link']
    );
    echo html_writer::end_tag('form');
    echo html_writer::end_div() . html_writer::end_div();

    // 2. Generate from course teachers.
    $cats = core_course_category::make_categories_list();
    echo html_writer::start_div('card mb-3');
    echo html_writer::div(get_string('assign_generate', 'local_ncaaaforms'), 'card-header font-weight-bold');
    echo html_writer::start_div('card-body');
    echo html_writer::tag('p', get_string('assign_generate_help', 'local_ncaaaforms'), ['class' => 'small text-muted']);
    echo html_writer::start_tag('form', ['method' => 'post', 'action' => $url]);
    echo $hidden . html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'action', 'value' => 'generate']);
    echo html_writer::start_div('form-row');
    echo $field(get_string('category'), html_writer::select($cats, 'category', '', false, ['class' => 'custom-select']) .
        html_writer::div(
            html_writer::checkbox('subcats', 1, true, ' ' . get_string('includesubcats', 'local_ncaaaforms')),
            'small mt-1'
        ), 'col-md-4');
    echo $field(get_string('formtype', 'local_ncaaaforms'), html_writer::select(
        $formopts,
        'formtype',
        '',
        false,
        ['class' => 'custom-select']
    ));
    echo $field(get_string('cycle', 'local_ncaaaforms'), html_writer::empty_tag('input', ['type' => 'text', 'name' => 'cycle',
        'list' => 'ncf-cycles', 'class' => 'form-control']), 'col-md-3');
    echo $field(get_string('duedate', 'local_ncaaaforms'), html_writer::empty_tag('input', ['type' => 'date',
        'name' => 'duedate', 'class' => 'form-control']), 'col-md-2');
    echo html_writer::end_div();
    echo html_writer::tag('button', get_string('generate', 'local_ncaaaforms'), ['type' => 'submit',
        'class' => 'btn btn-primary']);
    echo html_writer::end_tag('form');
    echo html_writer::end_div() . html_writer::end_div();

    // 3. Add one.
    echo html_writer::start_div('card mb-3');
    echo html_writer::div(get_string('assign_one', 'local_ncaaaforms'), 'card-header font-weight-bold');
    echo html_writer::start_div('card-body');
    echo html_writer::start_tag('form', ['method' => 'post', 'action' => $url]);
    echo $hidden . html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'action', 'value' => 'addone']);
    echo html_writer::start_div('form-row');
    echo $field(get_string('assign_user', 'local_ncaaaforms'), html_writer::empty_tag('input', ['type' => 'text',
        'name' => 'user', 'class' => 'form-control', 'required' => 'required']));
    echo $field(get_string('assign_course', 'local_ncaaaforms'), html_writer::empty_tag('input', ['type' => 'text',
        'name' => 'course', 'class' => 'form-control', 'required' => 'required']), 'col-md-2');
    echo $field(get_string('formtype', 'local_ncaaaforms'), html_writer::select(
        $formopts,
        'formtype',
        '',
        false,
        ['class' => 'custom-select']
    ), 'col-md-2');
    echo $field(get_string('cycle', 'local_ncaaaforms'), html_writer::empty_tag('input', ['type' => 'text', 'name' => 'cycle',
        'list' => 'ncf-cycles', 'class' => 'form-control']), 'col-md-3');
    echo $field(get_string('duedate', 'local_ncaaaforms'), html_writer::empty_tag('input', ['type' => 'date',
        'name' => 'duedate', 'class' => 'form-control']), 'col-md-2');
    echo html_writer::end_div();
    echo html_writer::tag('button', get_string('add'), ['type' => 'submit', 'class' => 'btn btn-primary']);
    echo html_writer::end_tag('form');
    echo html_writer::end_div() . html_writer::end_div();
}

echo $OUTPUT->footer();
