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
 * Library callbacks.
 *
 * @package    local_ncaaaforms
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Add "NCAAA Forms" to the course navigation (course "More" menu in Moodle 4.x).
 *
 * @param navigation_node $navigation
 * @param stdClass $course
 * @param context_course $context
 */
function local_ncaaaforms_extend_navigation_course(navigation_node $navigation, stdClass $course, context_course $context) {
    if (\local_ncaaaforms\hub::is_hub((int)$course->id)) {
        // In the hub course everyone enrolled gets the NCAAA hub page.
        if (is_enrolled($context, null, '', true) || has_capability('moodle/course:view', $context)) {
            $navigation->add(
                get_string('hubtitle', 'local_ncaaaforms'),
                new moodle_url('/local/ncaaaforms/hub.php'),
                navigation_node::TYPE_CUSTOM,
                null,
                'local_ncaaaforms',
                new pix_icon('i/report', '')
            );
        }
        return;
    }
    if (
        has_any_capability(['local/ncaaaforms:view', 'local/ncaaaforms:edit', 'local/ncaaaforms:review',
            'local/ncaaaforms:approve'], $context)
    ) {
        $navigation->add(
            get_string('pluginname', 'local_ncaaaforms'),
            new moodle_url('/local/ncaaaforms/index.php', ['courseid' => $course->id]),
            navigation_node::TYPE_CUSTOM,
            null,
            'local_ncaaaforms',
            new pix_icon('i/report', '')
        );
    }
}

/**
 * Open the NCAAA Forms page instead of the course page when the NCAAA hub course is opened.
 *
 * Teachers who can edit the hub course reach the normal course page with the "Course page" button
 * on the NCAAA Forms page (it adds ncfcourse=1).
 *
 * @param stdClass|int|null $courseorid
 * @param bool $autologinguest
 * @param cm_info|stdClass|null $cm
 * @param bool $setwantsurltome
 * @param bool $preventredirect
 */
function local_ncaaaforms_after_require_login(
    $courseorid = null,
    $autologinguest = null,
    $cm = null,
    $setwantsurltome = null,
    $preventredirect = null
) {
    global $SCRIPT;
    if (CLI_SCRIPT || AJAX_SCRIPT || $cm || $preventredirect || $SCRIPT !== '/course/view.php') {
        return;
    }
    if (!get_config('local_ncaaaforms', 'hubredirect') && get_config('local_ncaaaforms', 'hubredirect') !== false) {
        return;
    }
    $courseid = is_object($courseorid) ? (int)$courseorid->id : (int)$courseorid;
    if (!$courseid || !\local_ncaaaforms\hub::is_hub($courseid)) {
        return;
    }
    if (optional_param('ncfcourse', 0, PARAM_BOOL)) {
        return;
    }
    redirect(new moodle_url('/local/ncaaaforms/hub.php'));
}
