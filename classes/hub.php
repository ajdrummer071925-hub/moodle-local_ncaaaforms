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
 * The NCAAA hub course: one course where every faculty member finds their NCAAA tasks and
 * where the Dean / Vice Dean review and track them.
 *
 * A faculty member's tasks come from two places:
 *  - automatic: courses where they are an editing teacher (local/ncaaaforms:edit in that course);
 *  - assigned: rows in local_ncaaaforms_task (uploaded list or created on the Assign page),
 *    which work even when the faculty member is not enrolled in that course.
 *
 * Reviewers, approvers and task managers can hold their capabilities in the hub course only;
 * they then apply to every course form.
 *
 * @package    local_ncaaaforms
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hub {
    /** @var \stdClass|false|null cached hub course */
    protected static $course = null;

    /** Course form types that can be tasks. */
    public const TASKTYPES = ['coursespec', 'coursereport'];

    /**
     * The hub course, if configured.
     *
     * @return \stdClass|null
     */
    public static function course(): ?\stdClass {
        global $DB;
        if (self::$course === null) {
            $key = trim((string)get_config('local_ncaaaforms', 'hubcourse'));
            self::$course = false;
            if ($key !== '') {
                $c = ctype_digit($key) ? $DB->get_record('course', ['id' => (int)$key]) :
                    $DB->get_record('course', ['shortname' => $key]);
                self::$course = $c ?: false;
            }
        }
        return self::$course ?: null;
    }

    /**
     * Reset the cache (tests / after settings change).
     */
    public static function reset_cache(): void {
        self::$course = null;
    }

    /**
     * Is this the hub course?
     *
     * @param int $courseid
     * @return bool
     */
    public static function is_hub(int $courseid): bool {
        $hub = self::course();
        return $hub && (int)$hub->id === $courseid;
    }

    /**
     * Hub course context, if configured.
     *
     * @return \context_course|null
     */
    public static function context(): ?\context_course {
        $hub = self::course();
        return $hub ? \context_course::instance($hub->id) : null;
    }

    /**
     * Does the user hold a capability site-wide or in the hub course?
     *
     * @param string $cap
     * @param int|null $userid
     * @return bool
     */
    public static function can(string $cap, ?int $userid = null): bool {
        return has_capability($cap, \context_system::instance(), $userid) || self::has_cap($cap, $userid);
    }

    /**
     * Does the user hold a capability in the hub course?
     *
     * @param string $cap
     * @param int|null $userid
     * @return bool
     */
    public static function has_cap(string $cap, ?int $userid = null): bool {
        $ctx = self::context();
        return $ctx ? has_capability($cap, $ctx, $userid) : false;
    }

    /**
     * Is the user assigned a task for this course and form type?
     *
     * @param int $courseid
     * @param string $formtype
     * @param int|null $userid
     * @return bool
     */
    public static function has_task(int $courseid, string $formtype, ?int $userid = null): bool {
        global $DB, $USER;
        return $DB->record_exists('local_ncaaaforms_task', ['userid' => $userid ?? $USER->id, 'courseid' => $courseid,
            'formtype' => $formtype]);
    }

    /**
     * Is the user assigned any task for this course?
     *
     * @param int $courseid
     * @param int|null $userid
     * @return bool
     */
    public static function has_any_task(int $courseid, ?int $userid = null): bool {
        global $DB, $USER;
        return $DB->record_exists('local_ncaaaforms_task', ['userid' => $userid ?? $USER->id, 'courseid' => $courseid]);
    }

    /**
     * Current form for a task: the linked form, or an open/approved form of the same course and type
     * started by a co-assignee after the task was created.
     *
     * @param \stdClass $task
     * @return \stdClass|null
     */
    public static function task_doc(\stdClass $task): ?\stdClass {
        global $DB;
        if ($task->docid && ($doc = $DB->get_record('local_ncaaaforms_doc', ['id' => $task->docid]))) {
            return $doc;
        }
        $recs = $DB->get_records_select(
            'local_ncaaaforms_doc',
            'courseid = :c AND formtype = :t AND timecreated >= :since',
            ['c' => $task->courseid, 't' => $task->formtype, 'since' => (int)$task->timecreated - 60],
            'timecreated DESC',
            '*',
            0,
            1
        );
        return $recs ? reset($recs) : null;
    }

    /**
     * Task status key: notstarted, draft, submitted, endorsed, returned, approved.
     *
     * @param \stdClass $task
     * @param \stdClass|null $doc
     * @return string
     */
    public static function task_status(\stdClass $task, ?\stdClass $doc): string {
        return $doc ? $doc->status : 'notstarted';
    }

    /**
     * Is the task overdue?
     *
     * @param \stdClass $task
     * @param string $status
     * @return bool
     */
    public static function overdue(\stdClass $task, string $status): bool {
        return $task->duedate && $task->duedate < time() && in_array($status, ['notstarted', 'draft', 'returned']);
    }

    /**
     * Tasks assigned to a user.
     *
     * @param int $userid
     * @return array
     */
    public static function user_tasks(int $userid): array {
        global $DB;
        return $DB->get_records_sql("SELECT t.*, c.shortname, c.fullname, c.idnumber
                                       FROM {local_ncaaaforms_task} t
                                       JOIN {course} c ON c.id = t.courseid
                                      WHERE t.userid = :u
                                   ORDER BY t.duedate, c.shortname", ['u' => $userid]);
    }

    /**
     * Courses the user teaches with permission to fill forms (automatic tasks), excluding the hub.
     *
     * @param int $userid
     * @return \stdClass[]
     */
    public static function taught_courses(int $userid): array {
        $out = [];
        foreach (enrol_get_all_users_courses($userid, true, 'id, shortname, fullname, idnumber') as $c) {
            if (self::is_hub((int)$c->id) || $c->id == SITEID) {
                continue;
            }
            if (has_capability('local/ncaaaforms:edit', \context_course::instance($c->id), $userid)) {
                $out[$c->id] = $c;
            }
        }
        return $out;
    }

    /**
     * All tasks for the tracking board.
     *
     * @param array $filters status, formtype, cycle
     * @return array rows with task, user, course, doc, status, overdue
     */
    public static function board(array $filters = []): array {
        global $DB;
        $params = [];
        $where = '1=1';
        if (!empty($filters['formtype'])) {
            $where .= ' AND t.formtype = :ft';
            $params['ft'] = $filters['formtype'];
        }
        if (!empty($filters['cycle'])) {
            $where .= ' AND t.cycle = :cy';
            $params['cy'] = $filters['cycle'];
        }
        $userfields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
        $tasks = $DB->get_records_sql("SELECT t.*, c.shortname, c.fullname, c.idnumber, u.email, $userfields
                                         FROM {local_ncaaaforms_task} t
                                         JOIN {course} c ON c.id = t.courseid
                                         JOIN {user} u ON u.id = t.userid
                                        WHERE $where
                                     ORDER BY t.duedate, c.shortname, u.lastname", $params);
        $rows = [];
        foreach ($tasks as $t) {
            $doc = self::task_doc($t);
            $status = self::task_status($t, $doc);
            $overdue = self::overdue($t, $status);
            if (!empty($filters['status'])) {
                if ($filters['status'] === 'overdue' ? !$overdue : $status !== $filters['status']) {
                    continue;
                }
            }
            $rows[] = (object)['task' => $t, 'doc' => $doc, 'status' => $status, 'overdue' => $overdue];
        }
        return $rows;
    }

    /**
     * Distinct cycles used by tasks.
     *
     * @return string[]
     */
    public static function cycles(): array {
        global $DB;
        return array_values(array_filter($DB->get_fieldset_sql(
            "SELECT DISTINCT cycle FROM {local_ncaaaforms_task} WHERE cycle IS NOT NULL ORDER BY cycle"
        )));
    }

    /**
     * Create a task unless the same one exists.
     *
     * @param int $userid
     * @param int $courseid
     * @param string $formtype
     * @param string $cycle
     * @param int $duedate
     * @return bool true when created
     */
    public static function add_task(int $userid, int $courseid, string $formtype, string $cycle, int $duedate): bool {
        global $DB, $USER;
        if (!in_array($formtype, self::TASKTYPES)) {
            return false;
        }
        $exists = $DB->record_exists_select(
            'local_ncaaaforms_task',
            'userid = :u AND courseid = :c AND formtype = :t AND ' . $DB->sql_compare_text('cycle') . ' = ' .
            $DB->sql_compare_text(':cy'),
            ['u' => $userid, 'c' => $courseid, 't' => $formtype, 'cy' => $cycle]
        );
        if ($exists) {
            return false;
        }
        $DB->insert_record('local_ncaaaforms_task', (object)[
            'userid' => $userid, 'courseid' => $courseid, 'formtype' => $formtype, 'cycle' => $cycle,
            'duedate' => $duedate, 'docid' => 0, 'lastreminder' => 0, 'createdby' => $USER->id, 'timecreated' => time(),
        ]);
        return true;
    }

    /**
     * Normalise a form type written in a CSV file.
     *
     * @param string $v
     * @return string|null
     */
    public static function parse_formtype(string $v): ?string {
        $norm = function (string $s): string {
            return \core_text::strtolower(preg_replace('/[\s\-_.()]+/u', '', $s));
        };
        $v = $norm($v);
        $names = [
            'coursespec' => ['coursespec', 'coursespecification', 'coursespecifications', 'spec', 'specification', 'tp153'],
            'coursereport' => ['coursereport', 'report', 'tp154'],
        ];
        foreach ($names as $type => $aliases) {
            // The form's name in the user's language is accepted too.
            $aliases[] = $norm(get_string('type_' . $type, 'local_ncaaaforms'));
            if (in_array($v, $aliases, true)) {
                return $type;
            }
        }
        return null;
    }

    /**
     * Import tasks from CSV text. Columns: user (username or email), course (short name or ID number),
     * form, cycle, duedate (YYYY-MM-DD or DD/MM/YYYY).
     *
     * @param string $content
     * @return array [created, skipped, errors[]]
     */
    public static function import_csv(string $content): array {
        global $DB;
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        $lines = preg_split('/\r\n|\r|\n/', trim($content));
        $created = 0;
        $skipped = 0;
        $errors = [];
        $header = null;
        foreach ($lines as $n => $line) {
            if (trim($line) === '') {
                continue;
            }
            $cells = array_map('trim', str_getcsv($line));
            if ($header === null) {
                $header = array_map(function ($h) {
                    return strtolower(preg_replace('/[^a-z]/i', '', $h));
                }, $cells);
                continue;
            }
            $row = [];
            foreach ($header as $i => $h) {
                $row[$h] = $cells[$i] ?? '';
            }
            $who = $row['user'] ?? $row['username'] ?? $row['email'] ?? '';
            $courseref = $row['course'] ?? $row['courseshortname'] ?? $row['shortname'] ?? '';
            $form = self::parse_formtype($row['form'] ?? $row['formtype'] ?? '');
            $cycle = \core_text::substr($row['cycle'] ?? '', 0, 100);
            $due = self::parse_date($row['duedate'] ?? $row['due'] ?? $row['deadline'] ?? '');
            $line = $n + 1;
            $user = $DB->get_record('user', ['username' => \core_text::strtolower($who), 'deleted' => 0]);
            if (!$user && strpos($who, '@') !== false) {
                $user = $DB->get_record_select(
                    'user',
                    'LOWER(email) = :e AND deleted = 0',
                    ['e' => \core_text::strtolower($who)],
                    '*',
                    IGNORE_MULTIPLE
                );
            }
            $course = $DB->get_record('course', ['shortname' => $courseref]) ?:
                ($courseref !== '' ? $DB->get_record('course', ['idnumber' => $courseref], '*', IGNORE_MULTIPLE) : false);
            if (!$user) {
                $errors[] = get_string('csv_nouser', 'local_ncaaaforms', (object)['line' => $line, 'value' => $who]);
                continue;
            }
            if (!$course) {
                $errors[] = get_string('csv_nocourse', 'local_ncaaaforms', (object)['line' => $line, 'value' => $courseref]);
                continue;
            }
            if (!$form) {
                $errors[] = get_string('csv_noform', 'local_ncaaaforms', (object)['line' => $line, 'value' => $row['form'] ?? '']);
                continue;
            }
            if (self::add_task($user->id, $course->id, $form, $cycle, $due)) {
                $created++;
            } else {
                $skipped++;
            }
        }
        return [$created, $skipped, $errors];
    }

    /**
     * Parse a date from CSV.
     *
     * @param string $v
     * @return int timestamp (end of day) or 0
     */
    public static function parse_date(string $v): int {
        $v = trim($v);
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $v, $m)) {
            return make_timestamp((int)$m[1], (int)$m[2], (int)$m[3], 23, 59);
        }
        if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $v, $m)) {
            return make_timestamp((int)$m[3], (int)$m[2], (int)$m[1], 23, 59);
        }
        return 0;
    }

    /**
     * Create tasks for the editing teachers of every course in a category.
     *
     * @param int $categoryid
     * @param bool $subcats include sub-categories
     * @param string $formtype
     * @param string $cycle
     * @param int $duedate
     * @return int tasks created
     */
    public static function generate(int $categoryid, bool $subcats, string $formtype, string $cycle, int $duedate): int {
        $cat = \core_course_category::get($categoryid, MUST_EXIST, true);
        $courses = $cat->get_courses(['recursive' => $subcats]);
        $n = 0;
        foreach ($courses as $c) {
            if (self::is_hub((int)$c->id)) {
                continue;
            }
            $ctx = \context_course::instance($c->id);
            foreach (get_enrolled_users($ctx, 'local/ncaaaforms:edit', 0, 'u.id', null, 0, 0, true) as $u) {
                if (self::add_task($u->id, $c->id, $formtype, $cycle, $duedate)) {
                    $n++;
                }
            }
        }
        return $n;
    }

    /**
     * Send a reminder for a task.
     *
     * @param \stdClass $task
     * @return bool
     */
    public static function remind(\stdClass $task): bool {
        global $DB;
        $user = $DB->get_record('user', ['id' => $task->userid, 'deleted' => 0]);
        $course = $DB->get_record('course', ['id' => $task->courseid]);
        if (!$user || !$course) {
            return false;
        }
        $hub = self::course();
        $url = $hub ? new \moodle_url('/local/ncaaaforms/hub.php') : new \moodle_url(
            '/local/ncaaaforms/index.php',
            ['courseid' => $course->id]
        );
        $a = (object)[
            'form' => get_string('type_' . $task->formtype, 'local_ncaaaforms'),
            'course' => format_string($course->fullname, true, ['escape' => false]),
            'cycle' => $task->cycle,
            'due' => $task->duedate ? userdate($task->duedate, get_string('strftimedate', 'langconfig')) : '-',
            'url' => $url->out(false),
        ];
        $message = new \core\message\message();
        $message->component = 'local_ncaaaforms';
        $message->name = 'reminder';
        $message->userfrom = \core_user::get_noreply_user();
        $message->userto = $user;
        $message->subject = get_string('remind_subject', 'local_ncaaaforms', $a);
        $message->fullmessage = get_string('remind_body', 'local_ncaaaforms', $a);
        $message->fullmessageformat = FORMAT_PLAIN;
        $message->fullmessagehtml = nl2br(s($message->fullmessage));
        $message->smallmessage = $message->subject;
        $message->notification = 1;
        $message->contexturl = $a->url;
        $message->contexturlname = get_string('mytasks', 'local_ncaaaforms');
        $message->courseid = $hub ? $hub->id : $course->id;
        try {
            message_send($message);
        } catch (\Throwable $e) {
            debugging('local_ncaaaforms reminder: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return false;
        }
        $DB->set_field('local_ncaaaforms_task', 'lastreminder', time(), ['id' => $task->id]);
        return true;
    }
}
