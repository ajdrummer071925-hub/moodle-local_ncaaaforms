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
 * Download the accreditation evidence pack of a program.
 *
 * @package    local_ncaaaforms
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

require_login();
$program = required_param('program', PARAM_RAW_TRIMMED);
$year = optional_param('year', '', PARAM_RAW_TRIMMED);
if (!\local_ncaaaforms\plodash::can_view()) {
    throw new required_capability_exception(context_system::instance(), 'local/ncaaaforms:review', 'nopermissions', '');
}
if (!isset(\local_ncaaaforms\plodash::programs()[$program])) {
    throw new moodle_exception('ev_noprogram', 'local_ncaaaforms');
}
[$path, $name] = \local_ncaaaforms\evidence::build($program, $year);
send_file($path, $name, 0, 0, false, true, 'application/zip');
