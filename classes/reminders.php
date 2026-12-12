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
 * Automatic reminders, the weekly summary for reviewers and the escalation to approvers.
 *
 * @package    local_ncaaaforms
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class reminders {
    /**
     * Days from today to a timestamp's day (negative when past).
     *
     * @param int $time
     * @param int $now
     * @return int
     */
    public static function days_until(int $time, int $now): int {
        $a = new \DateTime('@' . $now);
        $b = new \DateTime('@' . $time);
        $tz = \core_date::get_server_timezone_object();
        $a->setTimezone($tz);
        $b->setTimezone($tz);
        $a = new \DateTime($a->format('Y-m-d'), $tz);
        $b = new \DateTime($b->format('Y-m-d'), $tz);
        return (int)$a->diff($b)->format('%r%a');
    }

    /**
     * Whether two timestamps fall on the same day.
     *
     * @param int $a
     * @param int $b
     * @return bool
     */
    protected static function same_day(int $a, int $b): bool {
        return $a && $b && self::days_until($a, $b) === 0;
    }

    /**
     * Run once a day.
     *
     * @param int|null $now
     * @return array counts: reminded, escalated, summaries
     */
    public static function run(?int $now = null): array {
        global $DB;
        $now = $now ?? time();
        $counts = ['reminded' => 0, 'escalated' => 0, 'summaries' => 0];
        $on = get_config('local_ncaaaforms', 'autoremind');
        if ($on !== false && !$on) {
            return $counts;
        }
        $before = (int)(get_config('local_ncaaaforms', 'remindbefore') ?: 7);
        $esc = get_config('local_ncaaaforms', 'escalateafter');
        $escalate = $esc === false || $esc === '' ? 7 : (int)$esc;

        $escalations = [];
        $overdue = [];
        foreach ($DB->get_records_select('local_ncaaaforms_task', 'duedate > 0') as $task) {
            $status = hub::task_status($task, hub::task_doc($task));
            if (!in_array($status, ['notstarted', 'draft', 'returned'])) {
                continue;
            }
            $days = self::days_until((int)$task->duedate, $now);
            if ($days < 0) {
                $overdue[] = $task;
            }
            $due = $days === $before || $days === 0 || ($days < 0 && (-$days) % 7 === 0);
            if ($due && !self::same_day((int)$task->lastreminder, $now) && hub::remind($task)) {
                $counts['reminded']++;
                $DB->set_field('local_ncaaaforms_task', 'lastreminder', $now, ['id' => $task->id]);
            }
            if ($escalate > 0 && $days === -$escalate) {
                $escalations[] = $task;
            }
        }
        if ($escalations) {
            $counts['escalated'] = self::escalate($escalations, $now);
        }
        $day = get_config('local_ncaaaforms', 'summaryday');
        $day = $day === false || $day === '' ? 0 : (int)$day;
        $last = (int)get_config('local_ncaaaforms', 'lastsummary');
        $weekday = (int)userdate($now, '%w', \core_date::get_server_timezone());
        if ($day >= 0 && $weekday === $day && !self::same_day($last, $now)) {
            $counts['summaries'] = self::summary($overdue, $now);
            set_config('lastsummary', $now, 'local_ncaaaforms');
        }
        return $counts;
    }

    /**
     * Users with a capability at system level or in the hub course.
     *
     * @param string $cap
     * @return array
     */
    public static function cap_users(string $cap): array {
        $users = get_users_by_capability(\context_system::instance(), $cap, 'u.*');
        if ($hubctx = hub::context()) {
            foreach (get_users_by_capability($hubctx, $cap, 'u.*') as $u) {
                $users[$u->id] = $u;
            }
        }
        return array_filter($users, function ($u) {
            return empty($u->deleted) && empty($u->suspended);
        });
    }

    /**
     * One line describing a task.
     *
     * @param \stdClass $task
     * @param int $now
     * @return string
     */
    protected static function line(\stdClass $task, int $now): string {
        global $DB;
        $u = \core_user::get_user($task->userid);
        $c = $DB->get_record('course', ['id' => $task->courseid], 'id, fullname, shortname');
        return '- ' . get_string('type_' . $task->formtype, 'local_ncaaaforms') . ' - ' .
            ($c ? format_string($c->fullname, true, ['escape' => false]) : '?') . ' - ' . ($u ? fullname($u) : '?') . ' (' .
            get_string('rem_daysover', 'local_ncaaaforms', -self::days_until((int)$task->duedate, $now)) . ')';
    }

    /**
     * Send a plain notification.
     *
     * @param string $name
     * @param \stdClass $user
     * @param string $subject
     * @param string $body
     * @return bool
     */
    protected static function send(string $name, \stdClass $user, string $subject, string $body): bool {
        $url = hub::course() ? new \moodle_url('/local/ncaaaforms/hub.php', ['tab' => 'board']) :
            new \moodle_url('/local/ncaaaforms/index.php');
        $m = new \core\message\message();
        $m->component = 'local_ncaaaforms';
        $m->name = $name;
        $m->userfrom = \core_user::get_noreply_user();
        $m->userto = $user;
        $m->subject = $subject;
        $m->fullmessage = $body . "\n\n" . $url->out(false);
        $m->fullmessageformat = FORMAT_PLAIN;
        $m->fullmessagehtml = nl2br(s($m->fullmessage));
        $m->smallmessage = $subject;
        $m->notification = 1;
        $m->contexturl = $url->out(false);
        $m->contexturlname = get_string('trackingboard', 'local_ncaaaforms');
        $m->courseid = ($hub = hub::course()) ? $hub->id : SITEID;
        try {
            return (bool)message_send($m);
        } catch (\Throwable $e) {
            debugging('local_ncaaaforms ' . $name . ': ' . $e->getMessage(), DEBUG_DEVELOPER);
            return false;
        }
    }

    /**
     * Tell the approvers about tasks overdue for the escalation period.
     *
     * @param \stdClass[] $tasks
     * @param int $now
     * @return int messages sent
     */
    protected static function escalate(array $tasks, int $now): int {
        $lines = implode("\n", array_map(function ($t) use ($now) {
            return self::line($t, $now);
        }, $tasks));
        $sent = 0;
        foreach (self::cap_users('local/ncaaaforms:approve') as $u) {
            $a = (object)['count' => count($tasks), 'days' => (int)(get_config('local_ncaaaforms', 'escalateafter') ?: 7),
                'list' => $lines, 'name' => fullname($u)];
            $sent += (int)self::send(
                'escalation',
                $u,
                get_string('esc_subject', 'local_ncaaaforms', $a),
                get_string('esc_body', 'local_ncaaaforms', $a)
            );
        }
        return $sent;
    }

    /**
     * Weekly summary for reviewers and approvers.
     *
     * @param \stdClass[] $overdue
     * @param int $now
     * @return int messages sent
     */
    protected static function summary(array $overdue, int $now): int {
        global $DB;
        $submitted = $DB->count_records('local_ncaaaforms_doc', ['status' => 'submitted']);
        $endorsed = $DB->count_records('local_ncaaaforms_doc', ['status' => 'endorsed']);
        $weekago = $now - 7 * DAYSECS;
        $approved = $DB->count_records_select(
            'local_ncaaaforms_doc',
            'status = :s AND timeapproved >= :t',
            ['s' => 'approved', 't' => $weekago]
        );
        $list = $overdue ? implode("\n", array_map(function ($t) use ($now) {
            return self::line($t, $now);
        }, array_slice($overdue, 0, 30))) : get_string('sum_nooverdue', 'local_ncaaaforms');
        $users = self::cap_users('local/ncaaaforms:review') + self::cap_users('local/ncaaaforms:approve');
        $sent = 0;
        foreach ($users as $u) {
            $a = (object)['name' => fullname($u), 'submitted' => $submitted, 'endorsed' => $endorsed,
                'approved' => $approved, 'overdue' => count($overdue), 'list' => $list];
            $sent += (int)self::send(
                'summary',
                $u,
                get_string('sum_subject', 'local_ncaaaforms', $a),
                get_string('sum_body', 'local_ncaaaforms', $a)
            );
        }
        return $sent;
    }
}
