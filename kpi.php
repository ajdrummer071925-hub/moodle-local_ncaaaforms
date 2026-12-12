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
 * KPI tracker (outside the hub).
 *
 * @package    local_ncaaaforms
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

require_login();
$context = context_system::instance();
if (!\local_ncaaaforms\plodash::can_view()) {
    throw new required_capability_exception($context, 'local/ncaaaforms:review', 'nopermissions', '');
}
$url = new moodle_url('/local/ncaaaforms/kpi.php');
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('report');
$PAGE->set_title(get_string('kpi_title', 'local_ncaaaforms'));
$PAGE->set_heading(get_string('pluginname', 'local_ncaaaforms'));
$PAGE->navbar->add(get_string('pluginname', 'local_ncaaaforms'), new moodle_url('/local/ncaaaforms/index.php'));
$PAGE->navbar->add(get_string('kpi_title', 'local_ncaaaforms'));

$html = \local_ncaaaforms\kpi::render($url); // May save and redirect, or send a CSV.
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('kpi_title', 'local_ncaaaforms'));
echo $html;
echo $OUTPUT->footer();
