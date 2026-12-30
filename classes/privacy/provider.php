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
            'usermodified' => 'privacy:metadata:doc:usermodified',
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
            'formtype' => 'privacy:metadata:task:formtype',
            'cycle' => 'privacy:metadata:task:cycle',
            'duedate' => 'privacy:metadata:task:duedate',
            'lastreminder' => 'privacy:metadata:task:lastreminder',
            'createdby' => 'privacy:metadata:task:createdby',
            'timecreated' => 'privacy:metadata:task:timecreated',
        ], 'privacy:metadata:task');
        $collection->add_database_table('local_ncaaaforms_kpi', [
            'usermodified' => 'privacy:metadata:kpi:usermodified',
            'timemodified' => 'privacy:metadata:kpi:timemodified',
        ], 'privacy:metadata:kpi');
        return $collection;
    }

    /**
     * Contexts with user data. Course forms and tasks live in their course; program forms and KPIs in the system.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        global $DB;
        $list = new contextlist();
        $docwhere = "(d.userid = :u1 OR d.usermodified = :u2 OR EXISTS (SELECT 1 FROM {local_ncaaaforms_log} l
                   WHERE l.docid = d.id AND l.userid = :u3))";
        $params = ['u1' => $userid, 'u2' => $userid, 'u3' => $userid, 'lvl' => CONTEXT_COURSE];
        $list->add_from_sql("SELECT ctx.id FROM {context} ctx
            JOIN {local_ncaaaforms_doc} d ON d.courseid = ctx.instanceid AND ctx.contextlevel = :lvl
            WHERE $docwhere", $params);
        $list->add_from_sql("SELECT ctx.id FROM {context} ctx
            JOIN {local_ncaaaforms_task} t ON t.courseid = ctx.instanceid AND ctx.contextlevel = :lvl
            WHERE t.userid = :u1 OR t.createdby = :u2", ['u1' => $userid, 'u2' => $userid, 'lvl' => CONTEXT_COURSE]);
        unset($params['lvl']);
        if (
            $DB->record_exists_sql("SELECT 1 FROM {local_ncaaaforms_doc} d WHERE d.courseid = 0 AND $docwhere", $params)
            || $DB->record_exists('local_ncaaaforms_kpi', ['usermodified' => $userid])
        ) {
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
        $courseid = self::courseid($userlist->get_context());
        if ($courseid === null) {
            return;
        }
        $p = ['c' => $courseid];
        $userlist->add_from_sql('userid', "SELECT userid FROM {local_ncaaaforms_doc} WHERE courseid = :c", $p);
        $userlist->add_from_sql('usermodified', "SELECT usermodified FROM {local_ncaaaforms_doc} WHERE courseid = :c", $p);
        $userlist->add_from_sql('userid', "SELECT l.userid FROM {local_ncaaaforms_log} l
            JOIN {local_ncaaaforms_doc} d ON d.id = l.docid WHERE d.courseid = :c", $p);
        if ($courseid) {
            $userlist->add_from_sql('userid', "SELECT userid FROM {local_ncaaaforms_task} WHERE courseid = :c", $p);
            $userlist->add_from_sql('createdby', "SELECT createdby FROM {local_ncaaaforms_task} WHERE courseid = :c", $p);
        } else {
            $userlist->add_from_sql('usermodified', "SELECT usermodified FROM {local_ncaaaforms_kpi}", []);
        }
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
            $docs = $DB->get_records_select(
                'local_ncaaaforms_doc',
                'courseid = :c AND (userid = :u1 OR usermodified = :u2)',
                ['c' => $cid, 'u1' => $userid, 'u2' => $userid]
            );
            $logs = $DB->get_records_sql("SELECT l.* FROM {local_ncaaaforms_log} l JOIN {local_ncaaaforms_doc} d ON d.id = l.docid
                WHERE d.courseid = :c AND l.userid = :u", ['c' => $cid, 'u' => $userid]);
            $tasks = $cid ? $DB->get_records_select(
                'local_ncaaaforms_task',
                'courseid = :c AND (userid = :u1 OR createdby = :u2)',
                ['c' => $cid, 'u1' => $userid, 'u2' => $userid]
            ) : [];
            $kpis = $cid ? [] : $DB->get_records('local_ncaaaforms_kpi', ['usermodified' => $userid]);
            if (!$docs && !$logs && !$tasks && !$kpis) {
                continue;
            }
            $out = [];
            if ($docs) {
                $out['forms'] = array_values(array_map(function ($d) use ($userid) {
                    return ['title' => $d->title, 'status' => $d->status,
                        'author' => \core_privacy\local\request\transform::yesno((int)$d->userid === (int)$userid),
                        'timemodified' => \core_privacy\local\request\transform::datetime($d->timemodified),
                        'data' => json_decode($d->data ?? '', true)];
                }, $docs));
            }
            if ($logs) {
                $out['actions'] = array_values(array_map(function ($l) {
                    return ['action' => $l->action, 'comment' => $l->logcomment,
                        'time' => \core_privacy\local\request\transform::datetime($l->timecreated)];
                }, $logs));
            }
            if ($tasks) {
                $out['tasks'] = array_values(array_map(function ($t) use ($userid) {
                    return ['form' => $t->formtype, 'cycle' => $t->cycle,
                        'assignedtoyou' => \core_privacy\local\request\transform::yesno((int)$t->userid === (int)$userid),
                        'createdbyyou' => \core_privacy\local\request\transform::yesno((int)$t->createdby === (int)$userid),
                        'duedate' => $t->duedate ? \core_privacy\local\request\transform::date($t->duedate) : '',
                        'lastreminder' => $t->lastreminder ?
                            \core_privacy\local\request\transform::datetime($t->lastreminder) : '',
                        'timecreated' => \core_privacy\local\request\transform::datetime($t->timecreated)];
                }, $tasks));
            }
            if ($kpis) {
                $out['kpis'] = array_values(array_map(function ($k) {
                    return ['program' => $k->program, 'year' => $k->year, 'code' => $k->code, 'actual' => $k->actual,
                        'benchmark' => $k->benchmark, 'note' => $k->note,
                        'timemodified' => \core_privacy\local\request\transform::datetime($k->timemodified)];
                }, $kpis));
            }
            writer::with_context($ctx)->export_data([get_string('pluginname', 'local_ncaaaforms')], (object)$out);
        }
    }

    /**
     * Remove everyone's personal data in a context. Accreditation documents and KPI values are institutional
     * records, so they are kept and anonymised; tasks are about the person and are deleted.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        $cid = self::courseid($context);
        if ($cid === null) {
            return;
        }
        $DB->execute("UPDATE {local_ncaaaforms_log} SET userid = 0
            WHERE docid IN (SELECT id FROM {local_ncaaaforms_doc} WHERE courseid = :c)", ['c' => $cid]);
        $DB->execute("UPDATE {local_ncaaaforms_doc} SET userid = 0, usermodified = 0 WHERE courseid = :c", ['c' => $cid]);
        if ($cid) {
            $DB->delete_records('local_ncaaaforms_task', ['courseid' => $cid]);
        } else {
            $DB->execute("UPDATE {local_ncaaaforms_kpi} SET usermodified = 0");
        }
    }

    /**
     * Remove one user's personal data.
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
     * Remove several users' personal data.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        self::anonymise($userlist->get_context(), $userlist->get_userids());
    }

    /**
     * Replace user ids by 0 in documents, logs and KPIs; delete the users' own tasks.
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
        if ($cid) {
            $DB->execute("DELETE FROM {local_ncaaaforms_task} WHERE courseid = :c AND userid $in", $params);
            $DB->execute("UPDATE {local_ncaaaforms_task} SET createdby = 0 WHERE courseid = :c AND createdby $in", $params);
        } else {
            unset($params['c']);
            $DB->execute("UPDATE {local_ncaaaforms_kpi} SET usermodified = 0 WHERE usermodified $in", $params);
        }
    }
}
