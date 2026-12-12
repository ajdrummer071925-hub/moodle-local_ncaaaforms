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
 * View, review and approve an NCAAA form.
 *
 * @package    local_ncaaaforms
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_ncaaaforms\workflow;
use local_ncaaaforms\renderview;
use local_ncaaaforms\lists;

$id = required_param('id', PARAM_INT);
$doc = workflow::get($id);
$context = workflow::context($doc);

if ($doc->courseid) {
    $course = get_course($doc->courseid);
    workflow::require_course_login($course);
    $PAGE->set_pagelayout('incourse');
    $PAGE->set_heading(format_string($course->fullname));
    $listurl = new moodle_url('/local/ncaaaforms/index.php', ['courseid' => $doc->courseid]);
} else {
    require_login();
    $PAGE->set_context($context);
    $PAGE->set_pagelayout('admin');
    $PAGE->set_heading(get_string('pluginname', 'local_ncaaaforms'));
    $listurl = new moodle_url('/local/ncaaaforms/index.php');
}
$PAGE->set_context($context);
$PAGE->set_url('/local/ncaaaforms/view.php', ['id' => $id]);
if (!workflow::can_view($doc)) {
    throw new required_capability_exception($context, 'local/ncaaaforms:view', 'nopermissions', '');
}

$reviewactions = workflow::review_actions($doc);
$isauthor = $doc->userid == $USER->id;

// Actions.
$action = optional_param('action', '', PARAM_ALPHA);
if ($action && confirm_sesskey()) {
    $comment = trim(optional_param('comment', '', PARAM_TEXT));
    $url = new moodle_url('/local/ncaaaforms/view.php', ['id' => $id]);
    switch ($action) {
        case 'endorse':
        case 'approve':
        case 'return':
            if (!in_array($action, $reviewactions)) {
                throw new moodle_exception('invalidaction', 'local_ncaaaforms');
            }
            $notes = optional_param_array('notes', [], PARAM_TEXT);
            $notes = array_filter(array_map('trim', $notes), 'strlen');
            if ($action === 'return' && $comment === '' && !$notes) {
                redirect(
                    $url,
                    get_string('commentrequired', 'local_ncaaaforms'),
                    null,
                    \core\output\notification::NOTIFY_ERROR
                );
            }
            $extra = ['reviewnotes' => $notes];
            if ($action === 'approve') {
                $extra['approval'] = [
                    'council' => optional_param('council', '', PARAM_TEXT),
                    'reference' => optional_param('reference', '', PARAM_TEXT),
                    'date' => optional_param('approvaldate', date('Y-m-d'), PARAM_TEXT),
                    'approvedby' => fullname($USER),
                ];
            }
            workflow::transition($doc, $action, $comment, $extra);
            redirect(
                $url,
                get_string('done_' . $action, 'local_ncaaaforms'),
                null,
                \core\output\notification::NOTIFY_SUCCESS
            );
            break;
        case 'withdraw':
            if (!$isauthor && !workflow::can_create($doc->formtype, $context)) {
                throw new moodle_exception('invalidaction', 'local_ncaaaforms');
            }
            workflow::transition($doc, 'withdraw', $comment);
            redirect(new moodle_url('/local/ncaaaforms/edit.php', ['id' => $id]));
            break;
        case 'newversion':
            if ($doc->status !== 'approved' || !workflow::can_create($doc->formtype, $context)) {
                throw new moodle_exception('invalidaction', 'local_ncaaaforms');
            }
            $new = workflow::new_version($doc);
            redirect(new moodle_url('/local/ncaaaforms/edit.php', ['id' => $new->id]));
            break;
        case 'delete':
            $candelete = ($doc->status === 'draft' && ($isauthor || workflow::can_create($doc->formtype, $context)))
                || has_capability('moodle/site:config', context_system::instance());
            if (!$candelete) {
                throw new moodle_exception('invalidaction', 'local_ncaaaforms');
            }
            if (!optional_param('confirm', 0, PARAM_BOOL)) {
                echo $OUTPUT->header();
                echo $OUTPUT->confirm(
                    get_string('confirmdelete', 'local_ncaaaforms', s($doc->title)),
                    new moodle_url($url, ['action' => 'delete', 'confirm' => 1, 'sesskey' => sesskey()]),
                    $url
                );
                echo $OUTPUT->footer();
                exit;
            }
            workflow::delete($doc);
            redirect($listurl, get_string('deleted', 'local_ncaaaforms'));
            break;
    }
}

$PAGE->set_title($doc->title);
$PAGE->navbar->add(get_string('pluginname', 'local_ncaaaforms'), $listurl);
$PAGE->navbar->add($doc->title);

echo $OUTPUT->header();

$author = $DB->get_record('user', ['id' => $doc->userid]);
echo html_writer::start_div('ncf-viewhead d-flex flex-wrap justify-content-between align-items-start mb-3 ncf-noprint');
echo html_writer::div(
    html_writer::tag('h2', s($doc->title) . ' <small class="text-muted">v' . $doc->docversion . '</small>', ['class' => 'h4']) .
    html_writer::span(get_string('status_' . $doc->status, 'local_ncaaaforms'), 'badge ncf-status-' . $doc->status . ' mr-2') .
    html_writer::span(
        get_string('author', 'local_ncaaaforms') . ': ' . ($author ? fullname($author) : '-') . ' &middot; ' .
        get_string('lastmodified') . ': ' . userdate($doc->timemodified),
        'small text-muted'
    )
);

// Toolbar.
$tb = '';
if (workflow::can_edit($doc)) {
    $tb .= html_writer::link(
        new moodle_url('/local/ncaaaforms/edit.php', ['id' => $id]),
        '<i class="fa fa-pencil" aria-hidden="true"></i> ' . get_string('edit'),
        ['class' => 'btn btn-primary mr-1 mb-1']
    );
}
if ($doc->status === 'submitted' && ($isauthor || workflow::can_create($doc->formtype, $context))) {
    $tb .= html_writer::link(
        new moodle_url($PAGE->url, ['action' => 'withdraw', 'sesskey' => sesskey()]),
        get_string('withdraw', 'local_ncaaaforms'),
        ['class' => 'btn btn-outline-secondary mr-1 mb-1']
    );
}
if ($doc->status === 'approved' && workflow::can_create($doc->formtype, $context)) {
    $tb .= html_writer::link(
        new moodle_url($PAGE->url, ['action' => 'newversion', 'sesskey' => sesskey()]),
        get_string('newversion', 'local_ncaaaforms'),
        ['class' => 'btn btn-outline-primary mr-1 mb-1']
    );
}
if (
    $doc->formtype === 'coursespec' && $doc->courseid && ($dcourse = $DB->get_record('course', ['id' => $doc->courseid]))
        && \local_ncaaaforms\setup::can_setup($dcourse)
) {
    $tb .= html_writer::link(
        new moodle_url('/local/ncaaaforms/setup.php', ['courseid' => $doc->courseid]),
        '<i class="fa fa-magic" aria-hidden="true"></i> ' . get_string('setup_title', 'local_ncaaaforms'),
        ['class' => 'btn btn-outline-primary mr-1 mb-1']
    );
}
$tb .= html_writer::link(
    new moodle_url('/local/ncaaaforms/export.php', ['id' => $id, 'format' => 'pdf']),
    '<i class="fa fa-file-pdf-o" aria-hidden="true"></i> ' . get_string('exportpdf', 'local_ncaaaforms'),
    ['class' => 'btn btn-outline-danger mr-1 mb-1']
);
$tb .= html_writer::link(
    new moodle_url('/local/ncaaaforms/export.php', ['id' => $id, 'format' => 'doc']),
    '<i class="fa fa-file-word-o" aria-hidden="true"></i> ' . get_string('exportword', 'local_ncaaaforms'),
    ['class' => 'btn btn-outline-secondary mr-1 mb-1']
);
$tb .= html_writer::tag(
    'button',
    '<i class="fa fa-print" aria-hidden="true"></i> ' . get_string('print', 'local_ncaaaforms'),
    ['type' => 'button', 'class' => 'btn btn-outline-secondary mr-1 mb-1', 'onclick' => 'window.print()']
);
if (
    ($doc->status === 'draft' && ($isauthor || workflow::can_create($doc->formtype, $context)))
        || has_capability('moodle/site:config', context_system::instance())
) {
    $tb .= html_writer::link(
        new moodle_url($PAGE->url, ['action' => 'delete', 'sesskey' => sesskey()]),
        get_string('delete'),
        ['class' => 'btn btn-outline-danger mb-1']
    );
}
echo html_writer::div($tb, 'text-right');
echo html_writer::end_div();

// Review panel.
if ($reviewactions) {
    echo html_writer::start_div('card ncf-reviewpanel mb-3 ncf-noprint');
    echo html_writer::div(get_string('reviewpanel', 'local_ncaaaforms'), 'card-header font-weight-bold');
    echo html_writer::start_div('card-body');
    echo html_writer::tag('p', get_string('reviewpanel_help', 'local_ncaaaforms'), ['class' => 'small text-muted']);
    echo html_writer::start_tag('form', ['method' => 'post', 'id' => 'ncf-reviewform', 'action' => $PAGE->url->out(false)]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    echo html_writer::label(
        get_string('overallcomment', 'local_ncaaaforms'),
        'ncf-comment',
        false,
        ['class' => 'font-weight-bold']
    );
    echo html_writer::tag('textarea', '', ['name' => 'comment', 'id' => 'ncf-comment', 'class' => 'form-control mb-2',
        'rows' => 3]);
    if (in_array('approve', $reviewactions)) {
        $councils = ['' => get_string('choosedots')];
        foreach (lists::get('councils') as $c) {
            $councils[$c] = $c;
        }
        echo html_writer::start_div('form-row');
        echo html_writer::div(
            html_writer::label('Council / Committee', 'ncf-council') .
            html_writer::select($councils, 'council', '', false, ['id' => 'ncf-council', 'class' => 'custom-select']),
            'col-md-5 mb-2'
        );
        echo html_writer::div(
            html_writer::label('Reference No.', 'ncf-ref') .
            html_writer::empty_tag('input', ['type' => 'text', 'name' => 'reference', 'id' => 'ncf-ref',
                'class' => 'form-control']),
            'col-md-4 mb-2'
        );
        echo html_writer::div(html_writer::label(get_string('date'), 'ncf-date') .
            html_writer::empty_tag('input', ['type' => 'date', 'name' => 'approvaldate', 'id' => 'ncf-date',
                'class' => 'form-control', 'value' => date('Y-m-d')]), 'col-md-3 mb-2');
        echo html_writer::end_div();
    }
    $btns = '';
    foreach ($reviewactions as $a) {
        $cls = ['approve' => 'btn-success', 'endorse' => 'btn-primary', 'return' => 'btn-warning'][$a];
        $btns .= html_writer::tag(
            'button',
            get_string('action_' . $a, 'local_ncaaaforms'),
            ['type' => 'submit', 'name' => 'action', 'value' => $a, 'class' => 'btn ' . $cls . ' mr-2']
        );
    }
    echo html_writer::div($btns, 'mt-2');
    echo html_writer::end_tag('form');
    echo html_writer::end_div();
    echo html_writer::end_div();
}

echo renderview::render($doc, !empty($reviewactions));

// History.
$logs = $DB->get_records('local_ncaaaforms_log', ['docid' => $id], 'timecreated ASC, id ASC');
if ($logs) {
    $uids = array_unique(array_map(function ($l) {
        return $l->userid;
    }, $logs));
    $lusers = $DB->get_records_list('user', 'id', $uids);
    $t = new html_table();
    $t->attributes['class'] = 'generaltable table-sm';
    $t->head = [get_string('date'), get_string('user'), get_string('action'), get_string('status'),
        get_string('comment', 'local_ncaaaforms')];
    foreach ($logs as $l) {
        $t->data[] = [
            userdate($l->timecreated, get_string('strftimedatetimeshort', 'langconfig')),
            isset($lusers[$l->userid]) ? fullname($lusers[$l->userid]) : '',
            get_string('log_' . $l->action, 'local_ncaaaforms'),
            $l->tostatus ? get_string('status_' . $l->tostatus, 'local_ncaaaforms') : '',
            nl2br(s($l->logcomment)),
        ];
    }
    echo html_writer::div(
        $OUTPUT->heading(get_string('history', 'local_ncaaaforms'), 4) . html_writer::table($t),
        'ncf-history ncf-noprint mt-4'
    );
}

echo $OUTPUT->footer();
