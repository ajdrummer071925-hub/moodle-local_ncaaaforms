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
 * Set up the NCAAA Hub on one page.
 *
 * @package    local_ncaaaforms
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_ncaaaforms\hub;
use local_ncaaaforms\hubsetup;

admin_externalpage_setup('local_ncaaaforms_hubsetup');
$url = new moodle_url('/local/ncaaaforms/hubsetup.php');
$p = 'local_ncaaaforms';

$hub = hub::course();
$form = new \local_ncaaaforms\form\hubsetup_form($url, ['hub' => $hub]);
$defaults = [
    'hubredirect' => get_config($p, 'hubredirect') === false ? 1 : (int)get_config($p, 'hubredirect'),
    'autoremind' => get_config($p, 'autoremind') === false ? 1 : (int)get_config($p, 'autoremind'),
];
foreach (array_keys(hubsetup::ROLES) as $short) {
    $defaults['people_' . $short] = array_keys(hubsetup::members($short));
}
$form->set_data($defaults);

if ($data = $form->get_data()) {
    $msgs = [];
    if ($data->mode === 'new') {
        $course = hubsetup::create_course(trim($data->fullname), trim($data->shortname), (int)$data->category);
        hubsetup::set_course($course->id);
        $msgs[] = get_string('hs_done_created', $p, format_string($course->fullname));
    } else if ($data->mode === 'existing') {
        hubsetup::set_course((int)$data->existing);
        $msgs[] = get_string('hs_done_course', $p, format_string(hub::course()->fullname));
    }
    set_config('hubredirect', (int)$data->hubredirect, $p);
    set_config('autoremind', (int)$data->autoremind, $p);
    if (hub::course()) {
        hubsetup::ensure_roles();
        foreach (array_keys(hubsetup::ROLES) as $short) {
            [$added, $removed] = hubsetup::set_members($short, (array)($data->{'people_' . $short} ?? []));
            if ($added || $removed) {
                $msgs[] = get_string('hs_done_people', $p, (object)['role' => get_string('role_' . $short, $p),
                    'added' => $added, 'removed' => $removed]);
            }
        }
    }
    redirect($url, implode(' ', $msgs) ?: get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('hs_title', $p));
echo html_writer::tag('p', get_string('hs_intro', $p), ['class' => 'lead']);
if ($hub) {
    echo html_writer::div(html_writer::link(
        new moodle_url('/local/ncaaaforms/hub.php'),
        '<i class="fa fa-arrow-right" aria-hidden="true"></i> ' . get_string('hs_openhub', $p),
        ['class' => 'btn btn-primary']
    ), 'mb-3');
}
echo hubsetup::render_checks();
$form->display();
echo $OUTPUT->footer();
