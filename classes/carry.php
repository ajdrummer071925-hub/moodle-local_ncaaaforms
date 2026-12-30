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
 * Start a form from the previous version: what carries over, and the basis used to mark changes.
 *
 * @package    local_ncaaaforms
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ncaaaforms;

/**
 * Carry-over helper.
 */
class carry {
    /** Course Report fields that stay the same from one cycle to the next. Everything else is cycle-specific. */
    public const REPORT_KEEP = ['department', 'program', 'college', 'instructors', 'coordinator', 'location',
        'sections', '_source'];

    /**
     * The document a new form of this type should start from: the latest approved one, else the latest submitted one.
     *
     * @param string $type
     * @param int $courseid
     * @param int $excludeid
     * @return \stdClass|null
     */
    public static function basis_for(string $type, int $courseid, int $excludeid = 0): ?\stdClass {
        global $DB;
        if (schema::is_program_form($type) && !$courseid) {
            return null; // The program is chosen in the form; new versions of program specs start from "New version".
        }
        foreach ([['approved'], ['endorsed', 'submitted']] as $statuses) {
            [$in, $params] = $DB->get_in_or_equal($statuses, SQL_PARAMS_NAMED);
            $params += ['type' => $type, 'courseid' => $courseid, 'ex' => $excludeid];
            $recs = $DB->get_records_select(
                'local_ncaaaforms_doc',
                "formtype = :type AND courseid = :courseid AND id <> :ex AND status $in",
                $params,
                'timemodified DESC, id DESC',
                '*',
                0,
                1
            );
            if ($recs) {
                return reset($recs);
            }
        }
        return null;
    }

    /**
     * The part of a document's data that a new form starts with.
     *
     * @param string $type
     * @param array $data
     * @return array
     */
    public static function carry_data(string $type, array $data): array {
        unset($data['approval'], $data['_basis'], $data['_confirmed']);
        if ($type === 'coursereport') {
            return array_intersect_key($data, array_flip(self::REPORT_KEEP));
        }
        if ($type === 'coursespec') {
            unset($data['revision_date']);
        }
        if ($type === 'programspec') {
            unset($data['review_date']);
            $data['spec_status'] = 'Updated';
        }
        return $data;
    }

    /**
     * The basis reference to store with a document, worked out on the server.
     *
     * The browser never chooses the basis: an existing document keeps the basis it was created with, and a new
     * document may only use the basis the server offered for it (basis_for), and only if the browser kept it.
     *
     * @param \stdClass $doc document being saved (id 0 when new)
     * @param array $posted data sent by the browser
     * @return array|null ['docid' => int] or null
     */
    public static function trusted_basis(\stdClass $doc, array $posted): ?array {
        if (!empty($doc->id)) {
            $stored = json_decode($doc->data ?? '', true) ?: [];
            $id = (int)($stored['_basis']['docid'] ?? 0);
            return $id ? ['docid' => $id] : null;
        }
        if (empty($posted['_basis']['docid'])) {
            return null; // The user chose to start blank.
        }
        $basis = self::basis_for($doc->formtype, (int)$doc->courseid);
        return $basis && (int)$basis->id === (int)$posted['_basis']['docid'] ? ['docid' => (int)$basis->id] : null;
    }

    /**
     * Load a basis document if it fits the document being edited and the user may view it.
     *
     * @param string $type form type of the document being edited
     * @param array $data its data (may hold _basis)
     * @param \stdClass|null $doc the document being edited
     * @return \stdClass|null
     */
    public static function basis_doc(string $type, array $data, ?\stdClass $doc = null): ?\stdClass {
        global $DB;
        $docid = (int)($data['_basis']['docid'] ?? 0);
        if (!$docid || ($doc && !empty($doc->id) && (int)$doc->id === $docid)) {
            return null;
        }
        $basis = $DB->get_record('local_ncaaaforms_doc', ['id' => $docid]);
        if (!$basis || $basis->formtype !== $type) {
            return null;
        }
        if ($doc && schema::is_course_form($type) && (int)$basis->courseid !== (int)$doc->courseid) {
            return null;
        }
        return workflow::can_view($basis) ? $basis : null;
    }

    /**
     * Basis information for the form engine, or null.
     *
     * @param string $type
     * @param array $data current data (may hold _basis)
     * @param \stdClass|null $doc the document being edited
     * @return array|null
     */
    public static function basis_config(string $type, array $data, ?\stdClass $doc = null): ?array {
        $basis = self::basis_doc($type, $data, $doc);
        if (!$basis) {
            return null;
        }
        $bdata = json_decode($basis->data ?? '', true) ?: [];
        return [
            'docid' => (int)$basis->id,
            'label' => $basis->title . ' (v' . $basis->docversion . ', ' .
                get_string('status_' . $basis->status, 'local_ncaaaforms') . ')',
            'version' => (int)$basis->docversion,
            'url' => (new \moodle_url('/local/ncaaaforms/view.php', ['id' => $basis->id]))->out(false),
            'data' => (object)self::carry_data($type, $bdata),
        ];
    }

    /**
     * Number of carried-over fields not yet checked or changed (for a submit warning on the server side).
     *
     * @param string $type
     * @param array $data
     * @param \stdClass|null $doc the document being edited
     * @return int
     */
    public static function unchecked(string $type, array $data, ?\stdClass $doc = null): int {
        $basis = self::basis_config($type, $data, $doc);
        if (!$basis) {
            return 0;
        }
        $confirmed = (array)($data['_confirmed'] ?? []);
        $n = 0;
        foreach ((array)$basis['data'] as $k => $v) {
            if ($k[0] === '_' || in_array($k, $confirmed, true) || $v === '' || $v === null || $v === []) {
                continue;
            }
            if (json_encode($v) === json_encode($data[$k] ?? null)) {
                $n++;
            }
        }
        return $n;
    }
}
