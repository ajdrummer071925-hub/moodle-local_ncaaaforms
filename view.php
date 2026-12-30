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

$PAGE->requires->js_call_amd('local_ncaaaforms/view', 'init');
echo $OUTPUT->header();

$author = $DB->get_record('user', ['id' => $doc->userid]);

// Header and toolbar.
$buttons = [];
$button = function (string $label, ?moodle_url $url, string $class, string $icon = '', string $action = '') use (&$buttons) {
    $buttons[] = ['label' => $label, 'url' => $url ? $url->out(false) : '', 'class' => $class, 'icon' => $icon,
        'action' => $action, 'islink' => (bool)$url];
};
if (workflow::can_edit($doc)) {
    $button(get_string('edit'), new moodle_url('/local/ncaaaforms/edit.php', ['id' => $id]), 'btn-primary', 'fa-pencil');
}
if ($doc->status === 'submitted' && ($isauthor || workflow::can_create($doc->formtype, $context))) {
    $button(get_string('withdraw', 'local_ncaaaforms'), new moodle_url($PAGE->url, ['action' => 'withdraw',
        'sesskey' => sesskey()]), 'btn-outline-secondary');
}
if ($doc->status === 'approved' && workflow::can_create($doc->formtype, $context)) {
    $button(get_string('newversion', 'local_ncaaaforms'), new moodle_url($PAGE->url, ['action' => 'newversion',
        'sesskey' => sesskey()]), 'btn-outline-primary');
}
if (
    $doc->formtype === 'coursespec' && $doc->courseid && ($dcourse = $DB->get_record('course', ['id' => $doc->courseid]))
        && \local_ncaaaforms\setup::can_setup($dcourse)
) {
    $button(get_string('setup_title', 'local_ncaaaforms'), new moodle_url(
        '/local/ncaaaforms/setup.php',
        ['courseid' => $doc->courseid]
    ), 'btn-outline-primary', 'fa-magic');
}
$button(get_string('exportpdf', 'local_ncaaaforms'), new moodle_url(
    '/local/ncaaaforms/export.php',
    ['id' => $id, 'format' => 'pdf']
), 'btn-outline-danger', 'fa-file-pdf-o');
$button(get_string('exportword', 'local_ncaaaforms'), new moodle_url(
    '/local/ncaaaforms/export.php',
    ['id' => $id, 'format' => 'doc']
), 'btn-outline-secondary', 'fa-file-word-o');
$button(get_string('print', 'local_ncaaaforms'), null, 'btn-outline-secondary', 'fa-print', 'ncf-print');
if (
    ($doc->status === 'draft' && ($isauthor || workflow::can_create($doc->formtype, $context)))
        || has_capability('moodle/site:config', context_system::instance())
) {
    $button(
        get_string('delete'),
        new moodle_url($PAGE->url, ['action' => 'delete', 'sesskey' => sesskey()]),
        'btn-outline-danger'
    );
}
echo $OUTPUT->render_from_template('local_ncaaaforms/doc_header', [
    'title' => $doc->title,
    'version' => (int)$doc->docversion,
    'status' => $doc->status,
    'statuslabel' => get_string('status_' . $doc->status, 'local_ncaaaforms'),
    'author' => $author ? fullname($author) : '-',
    'modified' => userdate($doc->timemodified),
    'buttons' => $buttons,
]);

// Review panel.
if ($reviewactions) {
    $councils = array_map(function ($c) {
        return ['value' => $c];
    }, lists::get('councils'));
    echo $OUTPUT->render_from_template('local_ncaaaforms/review_panel', [
        'actionurl' => $PAGE->url->out(false),
        'sesskey' => sesskey(),
        'canapprove' => in_array('approve', $reviewactions),
        'councils' => $councils,
        'today' => date('Y-m-d'),
        'actions' => array_map(function ($a) {
            return ['action' => $a, 'label' => get_string('action_' . $a, 'local_ncaaaforms'),
                'class' => ['approve' => 'btn-success', 'endorse' => 'btn-primary', 'return' => 'btn-warning'][$a]];
        }, $reviewactions),
    ]);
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
