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
 * Restore of the NCAAA forms that belong to a course.
 *
 * @package    local_ncaaaforms
 * @category   backup
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Restores the course's forms, their history and tasks.
 */
class restore_local_ncaaaforms_plugin extends restore_local_plugin {
    /** @var int[] new ids of the documents restored here */
    protected $restoreddocs = [];

    /**
     * Course-level paths.
     *
     * @return restore_path_element[]
     */
    protected function define_course_plugin_structure() {
        $paths = [
            new restore_path_element('ncaaaforms_doc', $this->get_pathfor('/docs/doc')),
        ];
        if ($this->get_setting_value('users')) {
            $paths[] = new restore_path_element('ncaaaforms_log', $this->get_pathfor('/docs/doc/logs/log'));
            $paths[] = new restore_path_element('ncaaaforms_task', $this->get_pathfor('/tasks/task'));
        }
        return $paths;
    }

    /**
     * A user id in the target site: the mapped user, else the fallback.
     *
     * @param int $olduserid
     * @param int $fallback
     * @return int
     */
    protected function user(int $olduserid, int $fallback = 0): int {
        if (!$olduserid) {
            return $fallback;
        }
        $new = $this->get_mappingid('user', $olduserid);
        return $new ? (int)$new : $fallback;
    }

    /**
     * Restore one document.
     *
     * @param array|object $data
     */
    public function process_ncaaaforms_doc($data) {
        global $DB;
        $data = (object)$data;
        $oldid = $data->id;
        unset($data->id);
        $data->courseid = $this->task->get_courseid();
        // Without user data the person restoring becomes the author.
        $data->userid = $this->user((int)$data->userid, (int)$this->task->get_userid());
        $data->usermodified = $this->user((int)$data->usermodified);
        $newid = $DB->insert_record('local_ncaaaforms_doc', $data);
        $this->set_mapping('ncaaaforms_doc', $oldid, $newid);
        $this->restoreddocs[] = (int)$newid;
    }

    /**
     * Restore one workflow log entry.
     *
     * @param array|object $data
     */
    public function process_ncaaaforms_log($data) {
        global $DB;
        $data = (object)$data;
        unset($data->id);
        $data->docid = $this->get_new_parentid('ncaaaforms_doc');
        if (!$data->docid) {
            return;
        }
        $data->userid = $this->user((int)$data->userid);
        $DB->insert_record('local_ncaaaforms_log', $data);
    }

    /**
     * Restore one task.
     *
     * @param array|object $data
     */
    public function process_ncaaaforms_task($data) {
        global $DB;
        $data = (object)$data;
        unset($data->id);
        $data->userid = $this->user((int)$data->userid);
        if (!$data->userid) {
            return; // A task without its person makes no sense.
        }
        $data->courseid = $this->task->get_courseid();
        $data->docid = $data->docid ? (int)$this->get_mappingid('ncaaaforms_doc', $data->docid) : 0;
        $data->createdby = $this->user((int)$data->createdby);
        if (
            $DB->record_exists('local_ncaaaforms_task', ['userid' => $data->userid, 'courseid' => $data->courseid,
                'formtype' => $data->formtype, 'cycle' => $data->cycle])
        ) {
            return; // Restoring into a course that already has this task.
        }
        $DB->insert_record('local_ncaaaforms_task', $data);
    }

    /**
     * Point "started from" links at the restored copies.
     */
    public function after_execute_course() {
        global $DB;
        foreach ($this->restoreddocs as $id) {
            $doc = $DB->get_record('local_ncaaaforms_doc', ['id' => $id], 'id, data');
            $data = json_decode($doc->data ?? '', true);
            if (!is_array($data) || empty($data['_basis']['docid'])) {
                continue;
            }
            $new = $this->get_mappingid('ncaaaforms_doc', $data['_basis']['docid']);
            if ($new) {
                $data['_basis']['docid'] = (int)$new;
            } else {
                unset($data['_basis']);
            }
            $DB->set_field('local_ncaaaforms_doc', 'data', json_encode($data, JSON_UNESCAPED_UNICODE), ['id' => $id]);
        }
    }
}
