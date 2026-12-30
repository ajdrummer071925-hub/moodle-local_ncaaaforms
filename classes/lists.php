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
 * Admin-managed option lists feeding the drop-down menus and checkboxes.
 *
 * @package    local_ncaaaforms
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class lists {
    /** @var array|null request cache */
    protected static $cache = null;

    /** List keys, in the order shown on the Lists page. */
    public const KEYS = [
            'programs',
            'departments',
            'colleges',
            'levels',
            'academicyears',
            'semesters',
            'otheractivities',
            'teachingstrategies',
            'assessmentmethods',
            'assessmenttypes',
            'electronicmaterials',
            'othermaterials',
            'facilities',
            'technology',
            'otherequipment',
            'assessors',
            'qualitymethods',
            'gradecomments',
            'clocomments',
            'clorecommendations',
            'notcoveredreasons',
            'impact',
            'compensatingactions',
            'improvementrecs',
            'improvementactions',
            'neededsupport',
            'qualificationlevels',
            'locations',
            'professions',
            'sectors',
            'orientation',
            'counseling',
            'specialsupport',
            'learningresources',
            'programfacilities',
            'safety',
            'monitoring',
            'evalareas',
            'evalsources',
            'evalmethods',
            'evaltimes',
            'kpis',
            'kpimethods',
            'councils',
    ];

    /**
     * List definitions: key => [title, default values]. Titles and defaults are language strings
     * (list_<key>, and listdefaults_<key> with one value per line).
     *
     * @return array
     */
    public static function definitions(): array {
        $out = [];
        foreach (self::KEYS as $key) {
            $defaults = preg_split('/\R/', get_string('listdefaults_' . $key, 'local_ncaaaforms'));
            $out[$key] = [get_string('list_' . $key, 'local_ncaaaforms'), array_values(array_filter(
                array_map('trim', $defaults),
                'strlen'
            ))];
        }
        return $out;
    }

    /**
     * Get one list.
     *
     * @param string $key
     * @return string[]
     */
    public static function get(string $key): array {
        $all = self::get_all();
        return $all[$key] ?? [];
    }

    /**
     * Get every list, keyed by list key.
     *
     * @return array
     */
    public static function get_all(): array {
        global $DB;
        if (self::$cache !== null) {
            return self::$cache;
        }
        $out = [];
        foreach (self::definitions() as $key => $def) {
            $out[$key] = [];
        }
        $records = $DB->get_records('local_ncaaaforms_list', null, 'listkey, sortorder, id', 'id, listkey, value');
        foreach ($records as $r) {
            $out[$r->listkey][] = $r->value;
        }
        // Lists added by a later plugin version that have never been saved fall back to their defaults.
        foreach (self::definitions() as $key => $def) {
            if (empty($out[$key])) {
                $out[$key] = $def[1];
            }
        }
        self::$cache = $out;
        return $out;
    }

    /**
     * Replace a list.
     *
     * @param string $key
     * @param string[] $values
     */
    public static function set(string $key, array $values): void {
        global $DB;
        $DB->delete_records('local_ncaaaforms_list', ['listkey' => $key]);
        $i = 0;
        $seen = [];
        foreach ($values as $v) {
            $v = trim(\core_text::substr(trim($v), 0, 1333));
            if ($v === '' || isset($seen[$v])) {
                continue;
            }
            $seen[$v] = true;
            $DB->insert_record('local_ncaaaforms_list', (object)['listkey' => $key, 'value' => $v, 'sortorder' => $i++]);
        }
        self::$cache = null;
    }

    /**
     * Reset a list to its defaults.
     *
     * @param string $key
     */
    public static function reset(string $key): void {
        $defs = self::definitions();
        if (isset($defs[$key])) {
            self::set($key, $defs[$key][1]);
        }
    }
}
