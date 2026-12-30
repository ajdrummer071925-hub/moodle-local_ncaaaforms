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
 * Document storage, permissions and the review/approval workflow.
 *
 * Status flow:
 *   draft -> submitted -> (endorsed, when two-stage review is on) -> approved
 *   submitted/endorsed -> returned -> submitted ...
 *   approved -> new version (draft)
 *
 * @package    local_ncaaaforms
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class workflow {
    /** Statuses. */
    public const STATUSES = ['draft', 'submitted', 'endorsed', 'returned', 'approved'];

    /**
     * Load a document.
     *
     * @param int $id
     * @return \stdClass
     */
    public static function get(int $id): \stdClass {
        global $DB;
        return $DB->get_record('local_ncaaaforms_doc', ['id' => $id], '*', MUST_EXIST);
    }

    /**
     * Context of a document (course, or system for program documents).
     *
     * @param \stdClass $doc
     * @return \context
     */
    public static function context(\stdClass $doc): \context {
        if ($doc->courseid && ($ctx = \context_course::instance($doc->courseid, IGNORE_MISSING))) {
            return $ctx;
        }
        return \context_system::instance();
    }

    /**
     * Log in to a course page. Reviewers and approvers assigned at category or system level
     * (e.g. Head of Department, Quality Unit) do not need to be enrolled in the course.
     *
     * @param \stdClass $course
     * @return \context_course
     */
    public static function require_course_login(\stdClass $course): \context_course {
        global $PAGE;
        $ctx = \context_course::instance($course->id);
        $reviewer = has_any_capability(['local/ncaaaforms:review', 'local/ncaaaforms:approve'], $ctx)
            || hub::has_cap('local/ncaaaforms:review') || hub::has_cap('local/ncaaaforms:approve')
            || hub::has_cap('local/ncaaaforms:managetasks');
        $hubmember = false;
        if (isloggedin() && !isguestuser() && hub::is_hub((int)$course->id)) {
            // Anyone with an NCAAA task, or who teaches a course, can use the hub without being enrolled in it.
            global $DB, $USER;
            $hubmember = $DB->record_exists(
                'local_ncaaaforms_task',
                ['userid' => $USER->id]
            ) || hub::taught_courses((int)$USER->id);
        }
        if (
            isloggedin() && !isguestuser() && ($reviewer || $hubmember || hub::has_any_task((int)$course->id))
                && !is_enrolled($ctx, null, '', true) && !has_capability('moodle/course:view', $ctx)
        ) {
            require_login();
            $PAGE->set_course($course);
        } else {
            require_login($course);
        }
        return $ctx;
    }

    /**
     * Latest document of a type for a course, preferring approved versions.
     *
     * @param string $type
     * @param int $courseid
     * @return \stdClass|null
     */
    public static function latest_doc(string $type, int $courseid): ?\stdClass {
        global $DB;
        $recs = $DB->get_records(
            'local_ncaaaforms_doc',
            ['formtype' => $type, 'courseid' => $courseid, 'status' => 'approved'],
            'docversion DESC, id DESC',
            '*',
            0,
            1
        );
        if (!$recs) {
            $recs = $DB->get_records(
                'local_ncaaaforms_doc',
                ['formtype' => $type, 'courseid' => $courseid],
                'docversion DESC, id DESC',
                '*',
                0,
                1
            );
        }
        return $recs ? reset($recs) : null;
    }

    /**
     * Whether two-stage review (reviewer endorses, approver approves) is on.
     *
     * @return bool
     */
    public static function twostage(): bool {
        $v = get_config('local_ncaaaforms', 'twostage');
        return $v === false ? true : (bool)$v;
    }

    /**
     * Can the user create a document of this type here?
     *
     * @param string $type
     * @param \context $context
     * @return bool
     */
    public static function can_create(string $type, \context $context): bool {
        if (schema::is_program_form($type)) {
            return hub::can('local/ncaaaforms:editprogram');
        }
        if (has_capability('local/ncaaaforms:edit', $context)) {
            return true;
        }
        // Faculty assigned this form in the hub task list, even when not enrolled in the course.
        return $context->contextlevel == CONTEXT_COURSE && hub::has_task((int)$context->instanceid, $type);
    }

    /**
     * Can the user view this document?
     *
     * @param \stdClass $doc
     * @return bool
     */
    public static function can_view(\stdClass $doc): bool {
        $ctx = self::context($doc);
        if (schema::is_program_form($doc->formtype)) {
            return self::can_view_program_form($doc);
        }
        if (
            has_any_capability(['local/ncaaaforms:view', 'local/ncaaaforms:edit', 'local/ncaaaforms:review',
                'local/ncaaaforms:approve'], $ctx)
        ) {
            return true;
        }
        if (hub::has_any_task((int)$doc->courseid)) {
            return true;
        }
        foreach (['review', 'approve', 'managetasks'] as $cap) {
            if (hub::has_cap('local/ncaaaforms:' . $cap)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Can the user view a program-level form (Program Specification, Annual Program Report)?
     *
     * People who edit, review or approve program forms, or manage tasks, see every version. Faculty who hold
     * a plugin capability in a course, or an NCAAA task, see approved versions only (their PLOs feed course specs).
     * Everyone else, including users without any plugin role, sees nothing.
     *
     * @param \stdClass $doc
     * @param int|null $userid
     * @return bool
     */
    public static function can_view_program_form(\stdClass $doc, ?int $userid = null): bool {
        global $DB, $USER;
        $userid = $userid ?? (int)$USER->id;
        if (!$userid || isguestuser($userid)) {
            return false;
        }
        if (!empty($doc->userid) && (int)$doc->userid === $userid) {
            return true;
        }
        foreach (['editprogram', 'review', 'approve', 'managetasks'] as $cap) {
            if (hub::can('local/ncaaaforms:' . $cap, $userid)) {
                return true;
            }
        }
        if ($doc->status !== 'approved') {
            return false;
        }
        if ($DB->record_exists('local_ncaaaforms_task', ['userid' => $userid])) {
            return true;
        }
        foreach (['local/ncaaaforms:view', 'local/ncaaaforms:edit'] as $cap) {
            if (
                has_capability($cap, \context_system::instance(), $userid)
                    || get_user_capability_course($cap, $userid, true, '', '', 1)
            ) {
                return true;
            }
        }
        return false;
    }

    /**
     * Can the user edit this document now?
     *
     * @param \stdClass $doc
     * @return bool
     */
    public static function can_edit(\stdClass $doc): bool {
        if (!in_array($doc->status, ['draft', 'returned'])) {
            return false;
        }
        return self::can_create($doc->formtype, self::context($doc));
    }

    /**
     * Review actions available to the user on this document.
     *
     * @param \stdClass $doc
     * @return string[] subset of endorse, approve, return
     */
    public static function review_actions(\stdClass $doc): array {
        $ctx = self::context($doc);
        // Course forms can also be reviewed/approved by people holding the capability in the hub course.
        $canreview = has_capability('local/ncaaaforms:review', $ctx) ||
            ($doc->courseid && hub::has_cap('local/ncaaaforms:review'));
        $canapprove = has_capability('local/ncaaaforms:approve', $ctx) ||
            ($doc->courseid && hub::has_cap('local/ncaaaforms:approve'));
        $actions = [];
        if ($doc->status === 'submitted') {
            if (self::twostage()) {
                if ($canreview) {
                    $actions[] = 'endorse';
                }
            } else if ($canapprove) {
                $actions[] = 'approve';
            }
            if ($canreview || $canapprove) {
                $actions[] = 'return';
            }
        } else if ($doc->status === 'endorsed') {
            if ($canapprove) {
                $actions[] = 'approve';
                $actions[] = 'return';
            }
        }
        return $actions;
    }

    /**
     * Save form data (create when $doc->id is empty).
     *
     * @param \stdClass $doc
     * @param array $data
     * @return \stdClass
     */
    public static function save(\stdClass $doc, array $data): \stdClass {
        global $DB, $USER;
        $now = time();
        $doc->data = json_encode($data, JSON_UNESCAPED_UNICODE);
        $doc->program = \core_text::substr((string)($data['program'] ?? ''), 0, 255);
        $doc->usermodified = $USER->id;
        $doc->timemodified = $now;
        $doc->title = self::make_title($doc, $data);
        if (empty($doc->id)) {
            $doc->userid = $USER->id;
            $doc->timecreated = $now;
            $doc->status = 'draft';
            $doc->docversion = self::next_version($doc);
            $doc->id = $DB->insert_record('local_ncaaaforms_doc', $doc);
            self::log($doc, 'create', null, 'draft');
            // Link the author's open task for this course and form type.
            if ($doc->courseid) {
                $DB->execute(
                    "UPDATE {local_ncaaaforms_task} SET docid = :d
                               WHERE userid = :u AND courseid = :c AND formtype = :t AND docid = 0",
                    ['d' => $doc->id, 'u' => $USER->id, 'c' => $doc->courseid, 't' => $doc->formtype]
                );
            }
        } else {
            $DB->update_record('local_ncaaaforms_doc', $doc);
        }
        return $doc;
    }

    /**
     * Next version number for a new document.
     *
     * @param \stdClass $doc
     * @return int
     */
    protected static function next_version(\stdClass $doc): int {
        global $DB;
        $params = ['type' => $doc->formtype, 'courseid' => (int)$doc->courseid];
        $sql = "SELECT MAX(docversion) FROM {local_ncaaaforms_doc} WHERE formtype = :type AND courseid = :courseid";
        if (schema::is_program_form($doc->formtype)) {
            $sql .= " AND program = :program";
            $params['program'] = (string)$doc->program;
            if ($doc->formtype === 'programreport') {
                // One series per academic year: the title carries the year.
                $sql .= " AND title = :title";
                $params['title'] = (string)$doc->title;
            }
        }
        return (int)$DB->get_field_sql($sql, $params) + 1;
    }

    /**
     * Human title of a document.
     *
     * @param \stdClass $doc
     * @param array $data
     * @return string
     */
    protected static function make_title(\stdClass $doc, array $data): string {
        $schema = schema::get($doc->formtype);
        if (schema::is_program_form($doc->formtype)) {
            $name = $data['program'] ?? '';
            if ($doc->formtype === 'programreport' && !empty($data['academic_year'])) {
                $name .= ' (' . $data['academic_year'] . ')';
            }
        } else {
            $name = $data['course_title'] ?? '';
            if ($doc->formtype === 'coursereport' && !empty($data['academic_year'])) {
                $name .= ' (' . $data['academic_year'] . (!empty($data['semester']) ? ', ' . $data['semester'] : '') . ')';
            }
        }
        return \core_text::substr($schema['title'] . ($name !== '' ? ' - ' . $name : ''), 0, 255);
    }

    /**
     * Change status, log and notify.
     *
     * @param \stdClass $doc
     * @param string $action submit, withdraw, endorse, approve, return
     * @param string $comment
     * @param array $extra reviewnotes / approval
     */
    public static function transition(\stdClass $doc, string $action, string $comment = '', array $extra = []): void {
        global $DB;
        $map = [
            'submit' => [['draft', 'returned'], 'submitted'],
            'withdraw' => [['submitted'], 'draft'],
            'endorse' => [['submitted'], 'endorsed'],
            'approve' => [['submitted', 'endorsed'], 'approved'],
            'return' => [['submitted', 'endorsed'], 'returned'],
        ];
        if (!isset($map[$action]) || !in_array($doc->status, $map[$action][0])) {
            throw new \moodle_exception('invalidaction', 'local_ncaaaforms');
        }
        $from = $doc->status;
        $doc->status = $map[$action][1];
        $doc->timemodified = time();
        if ($action === 'submit') {
            $doc->timesubmitted = time();
        }
        if ($action === 'approve') {
            $doc->timeapproved = time();
            $doc->approval = json_encode($extra['approval'] ?? [], JSON_UNESCAPED_UNICODE);
        }
        if (array_key_exists('reviewnotes', $extra)) {
            $doc->reviewnotes = json_encode($extra['reviewnotes'], JSON_UNESCAPED_UNICODE);
        }
        $DB->update_record('local_ncaaaforms_doc', $doc);
        self::log($doc, $action, $from, $doc->status, $comment);
        self::notify($doc, $action, $comment);
    }

    /**
     * Start a new editable version from an approved document.
     *
     * @param \stdClass $doc
     * @return \stdClass new document
     */
    public static function new_version(\stdClass $doc): \stdClass {
        $new = (object)[
            'formtype' => $doc->formtype,
            'courseid' => $doc->courseid,
            'program' => $doc->program,
        ];
        $data = json_decode($doc->data ?? '', true) ?: [];
        if ($doc->formtype === 'programspec') {
            $data['spec_status'] = 'Updated';
        }
        unset($data['approval'], $data['_confirmed']);
        $data['_basis'] = ['docid' => (int)$doc->id];
        $new = self::save($new, $data);
        self::log($new, 'newversion', null, 'draft', get_string('log_basedon', 'local_ncaaaforms', $doc->docversion));
        return $new;
    }

    /**
     * Delete a document and its history.
     *
     * @param \stdClass $doc
     */
    public static function delete(\stdClass $doc): void {
        global $DB;
        $DB->delete_records('local_ncaaaforms_log', ['docid' => $doc->id]);
        $DB->set_field('local_ncaaaforms_task', 'docid', 0, ['docid' => $doc->id]);
        $DB->delete_records('local_ncaaaforms_doc', ['id' => $doc->id]);
    }

    /**
     * Write a history entry.
     *
     * @param \stdClass $doc
     * @param string $action
     * @param string|null $from
     * @param string|null $to
     * @param string $comment
     */
    public static function log(\stdClass $doc, string $action, ?string $from, ?string $to, string $comment = ''): void {
        global $DB, $USER;
        $DB->insert_record('local_ncaaaforms_log', (object)[
            'docid' => $doc->id, 'userid' => $USER->id, 'action' => $action, 'fromstatus' => $from,
            'tostatus' => $to, 'logcomment' => $comment, 'timecreated' => time(),
        ]);
    }

    /**
     * Users holding a capability on the document's context or, for course forms, in the hub course.
     *
     * @param \stdClass $doc
     * @param \context $ctx
     * @param string $cap
     * @return array
     */
    protected static function cap_users(\stdClass $doc, \context $ctx, string $cap): array {
        $users = get_users_by_capability($ctx, $cap, 'u.*');
        if ($doc->courseid && ($hubctx = hub::context()) && $hubctx->id != $ctx->id) {
            foreach (get_users_by_capability($hubctx, $cap, 'u.*') as $u) {
                $users[$u->id] = $u;
            }
        }
        return $users;
    }

    /**
     * Send notifications.
     *
     * @param \stdClass $doc
     * @param string $action
     * @param string $comment
     */
    protected static function notify(\stdClass $doc, string $action, string $comment): void {
        global $USER, $DB;
        $ctx = self::context($doc);
        $url = new \moodle_url('/local/ncaaaforms/view.php', ['id' => $doc->id]);
        $recipients = [];
        $provider = 'reviewneeded';
        if ($action === 'submit') {
            $cap = self::twostage() ? 'local/ncaaaforms:review' : 'local/ncaaaforms:approve';
            $recipients = self::cap_users($doc, $ctx, $cap);
        } else if ($action === 'endorse') {
            $recipients = self::cap_users($doc, $ctx, 'local/ncaaaforms:approve');
        } else if (in_array($action, ['return', 'approve'])) {
            $provider = 'statuschanged';
            $author = $DB->get_record('user', ['id' => $doc->userid]);
            if ($author) {
                $recipients = [$author];
            }
        }
        $a = (object)[
            'title' => $doc->title,
            'status' => get_string('status_' . $doc->status, 'local_ncaaaforms'),
            'user' => fullname($USER),
            'comment' => $comment,
            'url' => $url->out(false),
        ];
        foreach ($recipients as $user) {
            if ($user->id == $USER->id) {
                continue;
            }
            $message = new \core\message\message();
            $message->component = 'local_ncaaaforms';
            $message->name = $provider;
            $message->userfrom = \core_user::get_noreply_user();
            $message->userto = $user;
            $message->subject = get_string('msg_subject', 'local_ncaaaforms', $a);
            $message->fullmessage = get_string('msg_body', 'local_ncaaaforms', $a);
            $message->fullmessageformat = FORMAT_PLAIN;
            $message->fullmessagehtml = nl2br(s($message->fullmessage));
            $message->smallmessage = $message->subject;
            $message->notification = 1;
            $message->contexturl = $a->url;
            $message->contexturlname = $doc->title;
            $message->courseid = $doc->courseid ?: SITEID;
            try {
                message_send($message);
            } catch (\Throwable $e) {
                debugging('local_ncaaaforms notify: ' . $e->getMessage(), DEBUG_DEVELOPER);
            }
        }
    }
}
