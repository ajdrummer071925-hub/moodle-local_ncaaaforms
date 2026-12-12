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
 * Manage the option lists behind the drop-down menus and checkboxes.
 *
 * @package    local_ncaaaforms
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_ncaaaforms\lists;

admin_externalpage_setup('local_ncaaaforms_lists');
$context = context_system::instance();
require_capability('local/ncaaaforms:managelists', $context);

$defs = lists::definitions();
$current = optional_param('list', 'programs', PARAM_ALPHA);
if (!isset($defs[$current])) {
    $current = 'programs';
}
$url = new moodle_url('/local/ncaaaforms/lists.php', ['list' => $current]);

if (optional_param('reset', 0, PARAM_BOOL) && confirm_sesskey()) {
    lists::reset($current);
    redirect($url, get_string('listreset', 'local_ncaaaforms'), null, \core\output\notification::NOTIFY_SUCCESS);
}
if (data_submitted() && confirm_sesskey() && optional_param('save', 0, PARAM_BOOL)) {
    $raw = required_param('values', PARAM_TEXT);
    lists::set($current, preg_split('/\r\n|\r|\n/', $raw));
    redirect($url, get_string('listsaved', 'local_ncaaaforms'), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('managelists', 'local_ncaaaforms'));
echo html_writer::tag('p', get_string('managelists_help', 'local_ncaaaforms'), ['class' => 'text-muted']);

echo html_writer::start_div('row');
$nav = '';
foreach ($defs as $key => $def) {
    $nav .= html_writer::link(
        new moodle_url('/local/ncaaaforms/lists.php', ['list' => $key]),
        s($def[0]),
        ['class' => 'list-group-item list-group-item-action py-1' . ($key === $current ? ' active' : '')]
    );
}
echo html_writer::div(html_writer::div($nav, 'list-group small'), 'col-md-4 mb-3');

$form = html_writer::start_tag('form', ['method' => 'post', 'action' => $url->out(false)]);
$form .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
$form .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'save', 'value' => 1]);
$form .= html_writer::label(
    s($defs[$current][0]) . ' - ' . get_string('oneperline', 'local_ncaaaforms'),
    'ncf-values',
    false,
    ['class' => 'font-weight-bold']
);
$form .= html_writer::tag(
    'textarea',
    s(implode("\n", lists::get($current))),
    ['name' => 'values', 'id' => 'ncf-values', 'rows' => 18, 'class' => 'form-control mb-2']
);
$form .= html_writer::tag('button', get_string('savechanges'), ['type' => 'submit', 'class' => 'btn btn-primary mr-2']);
$form .= html_writer::link(
    new moodle_url($url, ['reset' => 1, 'sesskey' => sesskey()]),
    get_string('resetdefaults', 'local_ncaaaforms'),
    ['class' => 'btn btn-outline-secondary']
);
$form .= html_writer::end_tag('form');
echo html_writer::div($form, 'col-md-8');
echo html_writer::end_div();

echo $OUTPUT->footer();
