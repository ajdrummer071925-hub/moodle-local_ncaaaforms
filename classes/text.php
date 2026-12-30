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

namespace local_ncaaaforms;

/**
 * Short access to the plugin's language strings.
 *
 * @package    local_ncaaaforms
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class text {
    /** Fixed values stored in documents, with the string that labels each one. */
    public const VALUES = [
        'Achieved' => 'val_achieved',
        'Not achieved' => 'val_notachieved',
        'Denied Entry' => 'val_deniedentry',
        'In Progress' => 'val_inprogress',
        'Incomplete' => 'val_incomplete',
        'Pass' => 'val_pass',
        'Fail' => 'val_fail',
        'Withdrawn' => 'val_withdrawn',
        'Implemented' => 'val_implemented',
        'Partially implemented' => 'val_partiallyimplemented',
        'In progress' => 'val_inprogress2',
        'Not implemented' => 'val_notimplemented',
    ];

    /**
     * Label of a fixed value stored in a document (the value itself when it is not a fixed value).
     *
     * @param string $value
     * @return string
     */
    public static function value(string $value): string {
        return isset(self::VALUES[$value]) ? get_string(self::VALUES[$value], 'local_ncaaaforms') : $value;
    }

    /**
     * A string from the plugin's language file.
     *
     * @param string $id string identifier
     * @param mixed $a value(s) for placeholders
     * @return string
     */
    public static function get(string $id, $a = null): string {
        return get_string($id, 'local_ncaaaforms', $a);
    }
}
