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
 * Fill in an NCAAA form.
 *
 * @package    local_ncaaaforms
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_ncaaaforms\workflow;
use local_ncaaaforms\schema;
use local_ncaaaforms\moodledata;

$id = optional_param('id', 0, PARAM_INT);

if ($id) {
    $doc = workflow::get($id);
    $type = $doc->formtype;
    $courseid = (int)$doc->courseid;
} else {
    $type = required_param('type', PARAM_ALPHA);
    if (!in_array($type, schema::TYPES)) {
        throw new moodle_exception('invalidformtype', 'local_ncaaaforms');
    }
    $courseid = schema::is_course_form($type) ? required_param('courseid', PARAM_INT) : 0;
    $doc = (object)['id' => 0, 'formtype' => $type, 'courseid' => $courseid, 'status' => 'draft', 'data' => '',
        'reviewnotes' => '', 'docversion' => 0, 'title' => ''];
}
$fresh = optional_param('fresh', 0, PARAM_BOOL);

$course = null;
if ($courseid) {
    $course = get_course($courseid);
    workflow::require_course_login($course);
    $context = context_course::instance($courseid);
    $PAGE->set_pagelayout('incourse');
    $PAGE->set_heading(format_string($course->fullname));
} else {
    require_login();
    $context = context_system::instance();
    $PAGE->set_context($context);
    $PAGE->set_pagelayout('admin');
    $PAGE->set_heading(get_string('pluginname', 'local_ncaaaforms'));
}
$PAGE->set_context($context);
$PAGE->set_url('/local/ncaaaforms/edit.php', $id ? ['id' => $id] : array_filter(['type' => $type, 'courseid' => $courseid]));

if ($id ? !workflow::can_edit($doc) : !workflow::can_create($type, $context)) {
    if ($id && workflow::can_view($doc)) {
        redirect(
            new moodle_url('/local/ncaaaforms/view.php', ['id' => $id]),
            get_string('noteditable', 'local_ncaaaforms'),
            null,
            \core\output\notification::NOTIFY_WARNING
        );
    }
    throw new required_capability_exception(
        $context,
        schema::is_program_form($type) ? 'local/ncaaaforms:editprogram' : 'local/ncaaaforms:edit',
        'nopermissions',
        ''
    );
}

$schema = schema::get($type);
$errors = [];
$postdata = null;

if (data_submitted() && confirm_sesskey()) {
    $action = required_param('action', PARAM_ALPHA);
    $json = required_param('data', PARAM_RAW);
    $postdata = json_decode($json, true);
    if (!is_array($postdata)) {
        $errors[] = get_string('invaliddata', 'local_ncaaaforms');
    } else {
        // The basis document is decided on the server, never taken from the browser.
        $basis = \local_ncaaaforms\carry::trusted_basis($doc, $postdata);
        unset($postdata['_basis']);
        if ($basis) {
            $postdata['_basis'] = $basis;
        }
        if ($action === 'submit') {
            $errors = array_merge(
                schema::missing_required($schema, $postdata),
                \local_ncaaaforms\loop::submit_problems($type, $postdata)
            );
        }
        // Always save, so nothing typed is lost even when validation fails.
        $doc = workflow::save($doc, $postdata);
        if (!$errors && $action === 'submit') {
            workflow::transition($doc, 'submit');
            redirect(
                new moodle_url('/local/ncaaaforms/view.php', ['id' => $doc->id]),
                get_string('submitted', 'local_ncaaaforms'),
                null,
                \core\output\notification::NOTIFY_SUCCESS
            );
        }
        if (!$errors) {
            redirect(
                new moodle_url('/local/ncaaaforms/edit.php', ['id' => $doc->id]),
                get_string('saved', 'local_ncaaaforms'),
                null,
                \core\output\notification::NOTIFY_SUCCESS
            );
        }
    }
}

$data = $postdata ?? (json_decode($doc->data ?? '', true) ?: []);
$isnew = empty($doc->id) || empty($data);
// A new form starts from the previous version of the same form (unless the user chose to start blank).
if (!$doc->id && !$postdata && !$fresh && ($basisdoc = \local_ncaaaforms\carry::basis_for($type, $courseid))) {
    $data = \local_ncaaaforms\carry::carry_data($type, json_decode($basisdoc->data ?? '', true) ?: []);
    $data['_basis'] = ['docid' => (int)$basisdoc->id];
}
$config = [
    'schema' => $schema,
    'data' => $data ?: new stdClass(),
    'ctx' => moodledata::build($type, $course, (int)$doc->id),
    'isnew' => $isnew,
    'notes' => json_decode($doc->reviewnotes ?? '', true) ?: new stdClass(),
    'basis' => \local_ncaaaforms\carry::basis_config($type, $data, $doc),
    'freshurl' => (!$doc->id && !empty($data['_basis'])) ?
        (new moodle_url('/local/ncaaaforms/edit.php', array_filter(['type' => $type, 'courseid' => $courseid,
            'fresh' => 1])))->out(false) : '',
];

$title = $schema['title'] . ($doc->id ? ' (v' . $doc->docversion . ')' : '');
$PAGE->set_title($title);
if ($courseid) {
    $PAGE->navbar->add(
        get_string('pluginname', 'local_ncaaaforms'),
        new moodle_url('/local/ncaaaforms/index.php', ['courseid' => $courseid])
    );
} else {
    $PAGE->navbar->add(get_string('pluginname', 'local_ncaaaforms'), new moodle_url('/local/ncaaaforms/index.php'));
}
$PAGE->navbar->add($title);
$PAGE->requires->js_call_amd('local_ncaaaforms/formengine', 'init');

echo $OUTPUT->header();
echo $OUTPUT->heading(s($title) . ' ' . html_writer::span(
    get_string('status_' . $doc->status, 'local_ncaaaforms'),
    'badge ncf-status-' . $doc->status
));
echo html_writer::tag('p', get_string('edit_intro', 'local_ncaaaforms'), ['class' => 'text-muted']);

if ($errors) {
    echo $OUTPUT->notification(
        get_string('missingrequired', 'local_ncaaaforms') . html_writer::alist(array_map('s', $errors)),
        'error',
        false
    );
}
if ($doc->status === 'returned') {
    $last = $DB->get_records('local_ncaaaforms_log', ['docid' => $doc->id, 'action' => 'return'], 'timecreated DESC', '*', 0, 1);
    if ($last && ($l = reset($last)) && trim((string)$l->logcomment) !== '') {
        echo $OUTPUT->notification(html_writer::tag('strong', get_string('returnedwith', 'local_ncaaaforms')) . ' ' .
            nl2br(s($l->logcomment)), 'warning', false);
    }
}

echo html_writer::tag(
    'script',
    json_encode($config, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP),
    ['type' => 'application/json', 'id' => 'ncf-config']
);

echo html_writer::start_tag('form', ['method' => 'post', 'id' => 'ncf-form', 'action' => $PAGE->url->out(false)]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'data', 'id' => 'ncf-data', 'value' => '']);
echo html_writer::div('', 'alert alert-danger', ['id' => 'ncf-errors', 'style' => 'display:none', 'role' => 'alert']);
echo html_writer::div(
    html_writer::div('', 'spinner-border text-secondary') . ' ' . get_string('loading', 'local_ncaaaforms'),
    'ncf-loading',
    ['id' => 'ncf-root']
);

$cancel = $doc->id ? new moodle_url('/local/ncaaaforms/view.php', ['id' => $doc->id]) :
    new moodle_url('/local/ncaaaforms/index.php', array_filter(['courseid' => $courseid]));
echo html_writer::div(
    html_writer::tag(
        'button',
        '<i class="fa fa-floppy-o" aria-hidden="true"></i> ' . get_string('savedraft', 'local_ncaaaforms'),
        ['type' => 'submit', 'name' => 'action', 'value' => 'save', 'class' => 'btn btn-secondary mr-2']
    ) .
    html_writer::tag(
        'button',
        '<i class="fa fa-paper-plane" aria-hidden="true"></i> ' .
        get_string('saveandsubmit', 'local_ncaaaforms'),
        ['type' => 'submit', 'name' => 'action', 'value' => 'submit', 'class' => 'btn btn-primary mr-2']
    ) .
    html_writer::link($cancel, get_string('cancel'), ['class' => 'btn btn-link']),
    'ncf-actions'
);
echo html_writer::end_tag('form');

echo $OUTPUT->footer();
