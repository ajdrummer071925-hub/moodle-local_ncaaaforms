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

namespace local_ncaaaforms\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider. Forms are institutional records, so deletion requests anonymise
 * the user instead of deleting accreditation documents.
 *
 * @package    local_ncaaaforms
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Describe stored data.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_ncaaaforms_doc', [
            'userid' => 'privacy:metadata:doc:userid',
            'data' => 'privacy:metadata:doc:data',
            'timemodified' => 'privacy:metadata:doc:timemodified',
        ], 'privacy:metadata:doc');
        $collection->add_database_table('local_ncaaaforms_log', [
            'userid' => 'privacy:metadata:log:userid',
            'action' => 'privacy:metadata:log:action',
            'logcomment' => 'privacy:metadata:log:logcomment',
            'timecreated' => 'privacy:metadata:log:timecreated',
        ], 'privacy:metadata:log');
        $collection->add_database_table('local_ncaaaforms_task', [
            'userid' => 'privacy:metadata:task:userid',
            'duedate' => 'privacy:metadata:task:duedate',
        ], 'privacy:metadata:task');
        $collection->add_database_table('local_ncaaaforms_kpi', [
            'usermodified' => 'privacy:metadata:kpi:usermodified',
            'timemodified' => 'privacy:metadata:kpi:timemodified',
        ], 'privacy:metadata:kpi');
        return $collection;
    }

    /**
     * Contexts with user data.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        global $DB;
        $list = new contextlist();
        $where = "(d.userid = :u1 OR d.usermodified = :u2 OR EXISTS (SELECT 1 FROM {local_ncaaaforms_log} l
                   WHERE l.docid = d.id AND l.userid = :u3))";
        $params = ['u1' => $userid, 'u2' => $userid, 'u3' => $userid, 'lvl' => CONTEXT_COURSE];
        $list->add_from_sql("SELECT ctx.id FROM {context} ctx
            JOIN {local_ncaaaforms_doc} d ON d.courseid = ctx.instanceid AND ctx.contextlevel = :lvl
            WHERE $where", $params);
        unset($params['lvl']);
        if ($DB->record_exists_sql("SELECT 1 FROM {local_ncaaaforms_doc} d WHERE d.courseid = 0 AND $where", $params)) {
            $list->add_system_context();
        }
        return $list;
    }

    /**
     * Users in a context.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist) {
        $ctx = $userlist->get_context();
        $courseid = $ctx->contextlevel == CONTEXT_COURSE ? $ctx->instanceid : ($ctx->contextlevel == CONTEXT_SYSTEM ? 0 : -1);
        if ($courseid < 0) {
            return;
        }
        $userlist->add_from_sql('userid', "SELECT userid FROM {local_ncaaaforms_doc} WHERE courseid = :c", ['c' => $courseid]);
        $userlist->add_from_sql('userid', "SELECT l.userid FROM {local_ncaaaforms_log} l
            JOIN {local_ncaaaforms_doc} d ON d.id = l.docid WHERE d.courseid = :c", ['c' => $courseid]);
    }

    /**
     * Course id of a context, 0 for system, null otherwise.
     *
     * @param \context $ctx
     * @return int|null
     */
    protected static function courseid(\context $ctx): ?int {
        if ($ctx->contextlevel == CONTEXT_COURSE) {
            return (int)$ctx->instanceid;
        }
        return $ctx->contextlevel == CONTEXT_SYSTEM ? 0 : null;
    }

    /**
     * Export.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $ctx) {
            $cid = self::courseid($ctx);
            if ($cid === null) {
                continue;
            }
            $docs = $DB->get_records('local_ncaaaforms_doc', ['courseid' => $cid, 'userid' => $userid]);
            $logs = $DB->get_records_sql("SELECT l.* FROM {local_ncaaaforms_log} l JOIN {local_ncaaaforms_doc} d ON d.id = l.docid
                WHERE d.courseid = :c AND l.userid = :u", ['c' => $cid, 'u' => $userid]);
            if ($docs || $logs) {
                writer::with_context($ctx)->export_data([get_string('pluginname', 'local_ncaaaforms')], (object)[
                    'forms' => array_values(array_map(function ($d) {
                        return ['title' => $d->title, 'status' => $d->status, 'data' => json_decode($d->data ?? '', true)];
                    }, $docs)),
                    'actions' => array_values(array_map(function ($l) {
                        return ['action' => $l->action, 'comment' => $l->logcomment, 'time' => $l->timecreated];
                    }, $logs)),
                ]);
            }
        }
    }

    /**
     * Anonymise everyone in a context.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        $cid = self::courseid($context);
        if ($cid === null) {
            return;
        }
        $ids = $DB->get_fieldset_select('local_ncaaaforms_doc', 'id', 'courseid = :c', ['c' => $cid]);
        foreach ($ids as $id) {
            $DB->set_field('local_ncaaaforms_doc', 'userid', 0, ['id' => $id]);
            $DB->set_field('local_ncaaaforms_doc', 'usermodified', 0, ['id' => $id]);
            $DB->set_field('local_ncaaaforms_log', 'userid', 0, ['docid' => $id]);
        }
    }

    /**
     * Anonymise one user.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $ctx) {
            self::anonymise($ctx, [$userid]);
        }
    }

    /**
     * Anonymise several users.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        self::anonymise($userlist->get_context(), $userlist->get_userids());
    }

    /**
     * Replace user ids by 0.
     *
     * @param \context $ctx
     * @param int[] $userids
     */
    protected static function anonymise(\context $ctx, array $userids) {
        global $DB;
        $cid = self::courseid($ctx);
        if ($cid === null || !$userids) {
            return;
        }
        [$in, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $params['c'] = $cid;
        $DB->execute("UPDATE {local_ncaaaforms_doc} SET userid = 0 WHERE courseid = :c AND userid $in", $params);
        $DB->execute("UPDATE {local_ncaaaforms_doc} SET usermodified = 0 WHERE courseid = :c AND usermodified $in", $params);
        $DB->execute("UPDATE {local_ncaaaforms_log} SET userid = 0 WHERE userid $in
            AND docid IN (SELECT id FROM {local_ncaaaforms_doc} WHERE courseid = :c)", $params);
    }
}
