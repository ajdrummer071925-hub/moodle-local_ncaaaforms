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
 * Form definitions mirroring the NCAAA templates.
 *
 * Field types: text, textarea, number, date, select, radio, checks (checkbox group),
 * multi (searchable drop-down with chips), combo (drop-down that also accepts typing),
 * table, gradedist, matrix, approval, speclinks.
 *
 * Table modes: fixed (fixed rows from the template), repeat (add/remove rows),
 * grouped (CLO / PLO domains, each with add/remove rows).
 *
 * Column types: text, textarea, number, select, multi, combo, checkbox, code (auto numbering),
 * pct (auto percentage), sum (auto sum of other columns), status (auto achieved / not achieved),
 * readonly, coursepick.
 *
 * Option sources: list:<key>, moodle:courses, moodle:teachers, moodle:sections, moodle:gradeitems,
 * moodle:outcomes, plos:<domain>, spec:topics, weeks, range:<from>:<to>, or a literal array.
 *
 * @package    local_ncaaaforms
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class schema {
    /** Form types. */
    public const TYPES = ['programspec', 'coursespec', 'coursereport', 'programreport'];

    /**
     * Get a form definition.
     *
     * @param string $type
     * @return array
     */
    public static function get(string $type): array {
        if (in_array($type, self::TYPES, true)) {
            return self::load($type);
        }
        throw new \coding_exception('Unknown form type ' . $type);
    }

    /**
     * Whether a form type belongs to a course.
     *
     * @param string $type
     * @return bool
     */
    public static function is_course_form(string $type): bool {
        return !self::is_program_form($type);
    }

    /**
     * Whether a form type belongs to a program (not a course).
     *
     * @param string $type
     * @return bool
     */
    public static function is_program_form(string $type): bool {
        return in_array($type, ['programspec', 'programreport'], true);
    }

    /** Keys of a form definition whose value is a language string identifier. */
    protected const TEXTKEYS = ['title', 'label', 'note', 'help', 'rowheader', 'emptytext', 'viewlabel'];

    /** @var array form definitions already loaded, per type and language */
    protected static $cache = [];

    /**
     * Load a form definition from forms/<type>.json, with its texts in the user's language.
     *
     * @param string $type
     * @return array
     */
    protected static function load(string $type): array {
        $lang = current_language();
        if (!isset(self::$cache[$lang][$type])) {
            $json = file_get_contents(__DIR__ . '/../forms/' . $type . '.json');
            $def = json_decode($json, true);
            if (!is_array($def)) {
                throw new \coding_exception('Invalid form definition ' . $type);
            }
            $def['code'] = get_string($def['code'], 'local_ncaaaforms');
            self::$cache[$lang][$type] = self::localise($def);
        }
        return self::$cache[$lang][$type];
    }

    /**
     * Replace language string identifiers by their text, recursively.
     * Fixed option lists keep their stored value and get a translated label.
     *
     * @param array $node
     * @return array
     */
    protected static function localise(array $node): array {
        foreach ($node as $k => $v) {
            if (is_string($v) && is_string($k) && in_array($k, self::TEXTKEYS, true)) {
                $node[$k] = get_string($v, 'local_ncaaaforms');
            } else if ($k === 'options' && is_array($v)) {
                foreach ($v as $i => $o) {
                    if (is_array($o) && isset($o['label'])) {
                        $node[$k][$i]['label'] = get_string($o['label'], 'local_ncaaaforms');
                    }
                }
            } else if (is_array($v)) {
                $node[$k] = self::localise($v);
            }
        }
        return $node;
    }

    /**
     * Label of a stored option value for a field with a fixed option list (the value itself otherwise).
     *
     * @param array $f field or column definition
     * @param string $value stored value
     * @return string
     */
    public static function option_label(array $f, string $value): string {
        foreach ((array)($f['options'] ?? []) as $o) {
            if (is_array($o) && ($o['value'] ?? null) === $value) {
                return (string)$o['label'];
            }
        }
        return $value;
    }

    /**
     * Server-side check of required fields.
     *
     * @param array $schema
     * @param array $data
     * @return string[] labels of missing items
     */
    public static function missing_required(array $schema, array $data): array {
        $missing = [];
        foreach ($schema['sections'] as $section) {
            foreach ($section['fields'] as $f) {
                if (empty($f['required'])) {
                    continue;
                }
                if (!empty($f['showif']) && !self::showif($f['showif'], $data)) {
                    continue;
                }
                if (!self::filled($data[$f['key']] ?? null, $f)) {
                    $missing[] = $section['title'] . ': ' . ($f['label'] ?? $section['title']);
                }
            }
        }
        return $missing;
    }

    /**
     * Evaluate a showif rule.
     *
     * @param array $rule
     * @param array $data
     * @return bool
     */
    public static function showif(array $rule, array $data): bool {
        $v = $data[$rule['field']] ?? null;
        if (!empty($rule['empty'])) {
            return empty($v);
        }
        if (isset($rule['has'])) {
            return is_array($v) && in_array($rule['has'], $v);
        }
        return !empty($v);
    }

    /**
     * Whether a value counts as filled.
     *
     * @param mixed $v
     * @param array $f field definition
     * @return bool
     */
    public static function filled($v, array $f): bool {
        if ($v === null || $v === '' || $v === []) {
            return false;
        }
        if (($f['type'] ?? '') === 'table') {
            $rows = [];
            if (($f['mode'] ?? '') === 'grouped') {
                foreach ((array)$v as $g) {
                    $rows = array_merge($rows, (array)$g);
                }
            } else {
                $rows = (array)$v;
            }
            foreach ($rows as $row) {
                foreach ((array)$row as $k => $cell) {
                    if ($k === 'code' || $k === '_label' || $k === 'percent' || $k === 'status') {
                        continue;
                    }
                    if ($cell !== '' && $cell !== null && $cell !== [] && $cell !== false) {
                        return true;
                    }
                }
            }
            return false;
        }
        if (($f['type'] ?? '') === 'gradedist') {
            foreach ((array)($v['counts'] ?? []) as $c) {
                if ($c !== '' && $c !== null) {
                    return true;
                }
            }
            return false;
        }
        return true;
    }
}
