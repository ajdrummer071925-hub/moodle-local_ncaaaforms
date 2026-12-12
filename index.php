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
 * List of NCAAA forms for a course, or the site-wide dashboard.
 *
 * @package    local_ncaaaforms
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_ncaaaforms\workflow;

$courseid = optional_param('courseid', 0, PARAM_INT);
$filter = optional_param('status', '', PARAM_ALPHA);
$typefilter = optional_param('type', '', PARAM_ALPHA);

$syscontext = context_system::instance();
if ($courseid && \local_ncaaaforms\hub::is_hub($courseid)) {
    redirect(new moodle_url('/local/ncaaaforms/hub.php'));
}
if ($courseid) {
    $course = get_course($courseid);
    workflow::require_course_login($course);
    $context = context_course::instance($course->id);
    if (
        !has_any_capability(['local/ncaaaforms:view', 'local/ncaaaforms:edit', 'local/ncaaaforms:review',
            'local/ncaaaforms:approve'], $context) && !\local_ncaaaforms\hub::has_any_task($courseid)
    ) {
        require_capability('local/ncaaaforms:view', $context);
    }
    $PAGE->set_url('/local/ncaaaforms/index.php', ['courseid' => $courseid]);
    $PAGE->set_context($context);
    $PAGE->set_pagelayout('incourse');
    $PAGE->set_heading(format_string($course->fullname));
} else {
    require_login();
    $context = $syscontext;
    $PAGE->set_url('/local/ncaaaforms/index.php');
    $PAGE->set_context($context);
    $PAGE->set_pagelayout('admin');
    $PAGE->set_heading(get_string('pluginname', 'local_ncaaaforms'));
}
$PAGE->set_title(get_string('pluginname', 'local_ncaaaforms'));

echo $OUTPUT->header();
if ($courseid) {
    echo $OUTPUT->heading(get_string('pluginname', 'local_ncaaaforms'));
}
if (!\local_ncaaaforms\hub::course() && has_capability('moodle/site:config', $syscontext)) {
    echo $OUTPUT->notification(get_string('hs_banner', 'local_ncaaaforms') . ' ' .
        html_writer::link(
            new moodle_url('/local/ncaaaforms/hubsetup.php'),
            get_string('hs_banner_go', 'local_ncaaaforms'),
            ['class' => 'btn btn-primary btn-sm ml-2']
        ), \core\output\notification::NOTIFY_INFO, false);
}

// Create buttons.
$buttons = '';
if ($courseid) {
    foreach (['coursespec', 'coursereport'] as $type) {
        if (workflow::can_create($type, $context)) {
            $buttons .= html_writer::link(
                new moodle_url('/local/ncaaaforms/edit.php', ['type' => $type, 'courseid' => $courseid]),
                '<i class="fa fa-plus" aria-hidden="true"></i> ' . get_string('new_' . $type, 'local_ncaaaforms'),
                ['class' => 'btn btn-primary mr-2 mb-2']
            );
        }
    }
} else if (workflow::can_create('programspec', $syscontext)) {
    foreach (['programspec', 'programreport'] as $ptype) {
        $buttons .= html_writer::link(
            new moodle_url('/local/ncaaaforms/edit.php', ['type' => $ptype]),
            '<i class="fa fa-plus" aria-hidden="true"></i> ' . get_string('new_' . $ptype, 'local_ncaaaforms'),
            ['class' => 'btn btn-primary mr-2 mb-2']
        );
    }
}
if ($courseid && \local_ncaaaforms\setup::can_setup(get_course($courseid))) {
    $buttons .= html_writer::link(
        new moodle_url('/local/ncaaaforms/setup.php', ['courseid' => $courseid]),
        '<i class="fa fa-magic" aria-hidden="true"></i> ' . get_string('setup_title', 'local_ncaaaforms'),
        ['class' => 'btn btn-outline-primary mr-2 mb-2']
    );
}
if (!$courseid && \local_ncaaaforms\plodash::can_view()) {
    $buttons .= html_writer::link(
        new moodle_url('/local/ncaaaforms/plo.php'),
        '<i class="fa fa-bar-chart" aria-hidden="true"></i> ' . get_string('plo_title', 'local_ncaaaforms'),
        ['class' => 'btn btn-outline-primary mr-2 mb-2']
    );
}
if (has_capability('local/ncaaaforms:managelists', $syscontext)) {
    $buttons .= html_writer::link(
        new moodle_url('/local/ncaaaforms/lists.php'),
        get_string('managelists', 'local_ncaaaforms'),
        ['class' => 'btn btn-outline-secondary mr-2 mb-2']
    );
}
if (
    $courseid && (has_any_capability(['local/ncaaaforms:review', 'local/ncaaaforms:approve'], $syscontext) ||
        \local_ncaaaforms\hub::can('local/ncaaaforms:editprogram'))
) {
    $buttons .= html_writer::link(
        new moodle_url('/local/ncaaaforms/index.php'),
        get_string('dashboard', 'local_ncaaaforms'),
        ['class' => 'btn btn-outline-secondary mr-2 mb-2']
    );
}
echo html_writer::div($buttons, 'mb-3');

echo \local_ncaaaforms\doclist::render(
    new moodle_url('/local/ncaaaforms/index.php', array_filter(['courseid' => $courseid])),
    $courseid,
    $filter,
    $typefilter,
    'status',
    'type',
    !$courseid
);

echo $OUTPUT->footer();
