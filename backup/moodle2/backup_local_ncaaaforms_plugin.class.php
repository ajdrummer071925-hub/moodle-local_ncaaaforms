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
 * Backup of the NCAAA forms that belong to a course.
 *
 * @package    local_ncaaaforms
 * @category   backup
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Adds the course's forms (and, with user data, their history and tasks) to course backups.
 */
class backup_local_ncaaaforms_plugin extends backup_local_plugin {
    /**
     * Course-level structure.
     *
     * @return backup_plugin_element
     */
    protected function define_course_plugin_structure() {
        $plugin = $this->get_plugin_element();
        $wrapper = new backup_nested_element($this->get_recommended_name());

        $docs = new backup_nested_element('docs');
        $doc = new backup_nested_element('doc', ['id'], [
            'formtype', 'program', 'title', 'docversion', 'status', 'data', 'reviewnotes', 'approval',
            'userid', 'usermodified', 'timecreated', 'timemodified', 'timesubmitted', 'timeapproved',
        ]);
        $logs = new backup_nested_element('logs');
        $log = new backup_nested_element('log', ['id'], [
            'userid', 'action', 'fromstatus', 'tostatus', 'logcomment', 'timecreated',
        ]);
        $tasks = new backup_nested_element('tasks');
        $task = new backup_nested_element('task', ['id'], [
            'userid', 'formtype', 'cycle', 'duedate', 'docid', 'lastreminder', 'createdby', 'timecreated',
        ]);

        $plugin->add_child($wrapper);
        $wrapper->add_child($docs);
        $docs->add_child($doc);
        $doc->add_child($logs);
        $logs->add_child($log);
        $wrapper->add_child($tasks);
        $tasks->add_child($task);

        // The forms are course documents and always travel with the course.
        $doc->set_source_table('local_ncaaaforms_doc', ['courseid' => backup::VAR_COURSEID], 'id ASC');
        $doc->annotate_ids('user', 'userid');
        $doc->annotate_ids('user', 'usermodified');

        // Workflow history and task assignments are about people: only with user data.
        if ($this->get_setting_value('users')) {
            $log->set_source_table('local_ncaaaforms_log', ['docid' => backup::VAR_PARENTID], 'id ASC');
            $log->annotate_ids('user', 'userid');
            $task->set_source_table('local_ncaaaforms_task', ['courseid' => backup::VAR_COURSEID], 'id ASC');
            $task->annotate_ids('user', 'userid');
            $task->annotate_ids('user', 'createdby');
        }

        return $plugin;
    }
}
