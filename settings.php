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
 * Admin settings.
 *
 * @package    local_ncaaaforms
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if (
    $hassiteconfig || has_any_capability(['local/ncaaaforms:review', 'local/ncaaaforms:approve',
        'local/ncaaaforms:editprogram', 'local/ncaaaforms:managelists'], context_system::instance())
) {
    $ADMIN->add('localplugins', new admin_category('local_ncaaaforms_cat', get_string('pluginname', 'local_ncaaaforms')));
    $ADMIN->add('local_ncaaaforms_cat', new admin_externalpage(
        'local_ncaaaforms_hubsetup',
        get_string('hs_title', 'local_ncaaaforms'),
        new moodle_url('/local/ncaaaforms/hubsetup.php'),
        'moodle/site:config'
    ));

    $ADMIN->add('local_ncaaaforms_cat', new admin_externalpage(
        'local_ncaaaforms_dashboard',
        get_string('dashboard', 'local_ncaaaforms'),
        new moodle_url('/local/ncaaaforms/index.php'),
        ['local/ncaaaforms:review', 'local/ncaaaforms:approve', 'local/ncaaaforms:editprogram']
    ));

    $ADMIN->add('local_ncaaaforms_cat', new admin_externalpage(
        'local_ncaaaforms_lists',
        get_string('managelists', 'local_ncaaaforms'),
        new moodle_url('/local/ncaaaforms/lists.php'),
        'local/ncaaaforms:managelists'
    ));

    $settings = new admin_settingpage('local_ncaaaforms', get_string('settings', 'local_ncaaaforms'));
    if ($ADMIN->fulltree) {
        $settings->add(new admin_setting_configtext(
            'local_ncaaaforms/institution',
            get_string('institution', 'local_ncaaaforms'),
            '',
            'Arabian Gulf University'
        ));
        $settings->add(new admin_setting_configtext(
            'local_ncaaaforms/college',
            get_string('defaultcollege', 'local_ncaaaforms'),
            '',
            'College of Medicine and Health Sciences'
        ));
        $settings->add(new admin_setting_configtext(
            'local_ncaaaforms/hubcourse',
            get_string('hubcourse', 'local_ncaaaforms'),
            get_string('hubcourse_desc', 'local_ncaaaforms'),
            '',
            PARAM_TEXT
        ));
        $settings->add(new admin_setting_configcheckbox(
            'local_ncaaaforms/hubredirect',
            get_string('hubredirect', 'local_ncaaaforms'),
            get_string('hubredirect_desc', 'local_ncaaaforms'),
            1
        ));
        $settings->add(new admin_setting_configselect(
            'local_ncaaaforms/defaultsource',
            get_string('defaultsource', 'local_ncaaaforms'),
            get_string('defaultsource_desc', 'local_ncaaaforms'),
            'smart',
            [
                'smart' => get_string('defaultsource_smart', 'local_ncaaaforms'),
                'auto' => get_string('defaultsource_auto', 'local_ncaaaforms'),
                'manual' => get_string('defaultsource_manual', 'local_ncaaaforms'),
            ]
        ));
        $settings->add(new admin_setting_configcheckbox(
            'local_ncaaaforms/twostage',
            get_string('twostage', 'local_ncaaaforms'),
            get_string('twostage_desc', 'local_ncaaaforms'),
            1
        ));
        $settings->add(new admin_setting_configtext(
            'local_ncaaaforms/target',
            get_string('target', 'local_ncaaaforms'),
            get_string('target_desc', 'local_ncaaaforms'),
            70,
            PARAM_FLOAT
        ));
        $settings->add(new admin_setting_configtext(
            'local_ncaaaforms/weeks',
            get_string('weeks', 'local_ncaaaforms'),
            '',
            18,
            PARAM_INT
        ));
        $settings->add(new admin_setting_configtextarea(
            'local_ncaaaforms/letters',
            get_string('letters', 'local_ncaaaforms'),
            get_string('letters_desc', 'local_ncaaaforms'),
            'A+=95,A=90,B+=85,B=80,C+=75,C=70,D+=65,D=60,F=0'
        ));
        $settings->add(new admin_setting_configtext(
            'local_ncaaaforms/qthreshold',
            get_string('qthreshold', 'local_ncaaaforms'),
            get_string('qthreshold_desc', 'local_ncaaaforms'),
            60,
            PARAM_FLOAT
        ));

        $settings->add(new admin_setting_heading('local_ncaaaforms/remindhead', get_string('remindhead', 'local_ncaaaforms'), ''));
        $settings->add(new admin_setting_configcheckbox(
            'local_ncaaaforms/autoremind',
            get_string('autoremind', 'local_ncaaaforms'),
            get_string('autoremind_desc', 'local_ncaaaforms'),
            1
        ));
        $settings->add(new admin_setting_configtext(
            'local_ncaaaforms/remindbefore',
            get_string('remindbefore', 'local_ncaaaforms'),
            '',
            7,
            PARAM_INT
        ));
        $settings->add(new admin_setting_configtext(
            'local_ncaaaforms/escalateafter',
            get_string('escalateafter', 'local_ncaaaforms'),
            get_string('escalateafter_desc', 'local_ncaaaforms'),
            7,
            PARAM_INT
        ));
        $days = ['-1' => get_string('summaryday_off', 'local_ncaaaforms')];
        foreach (['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'] as $i => $d) {
            $days[$i] = get_string($d, 'calendar');
        }
        $settings->add(new admin_setting_configselect(
            'local_ncaaaforms/summaryday',
            get_string('summaryday', 'local_ncaaaforms'),
            get_string('summaryday_desc', 'local_ncaaaforms'),
            0,
            $days
        ));
    }
    $ADMIN->add('local_ncaaaforms_cat', $settings);
    $settings = null; // Already added to the tree.
}
