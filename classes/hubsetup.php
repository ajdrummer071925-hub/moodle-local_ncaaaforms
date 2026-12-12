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

use html_writer;
use moodle_url;

/**
 * One-page set-up of the NCAAA Hub: course, people (through ready-made roles) and options.
 *
 * @package    local_ncaaaforms
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hubsetup {
    /** The roles the hub uses: short name => capabilities. */
    public const ROLES = [
        'ncaaareviewer' => ['local/ncaaaforms:view', 'local/ncaaaforms:review', 'local/ncaaaforms:managetasks'],
        'ncaaaapprover' => ['local/ncaaaforms:view', 'local/ncaaaforms:review', 'local/ncaaaforms:approve',
            'local/ncaaaforms:managetasks'],
        'ncaaaprogram' => ['local/ncaaaforms:view', 'local/ncaaaforms:editprogram'],
    ];

    /**
     * Create the NCAAA roles, or bring their capabilities up to date. Returns shortname => role id.
     *
     * @return int[]
     */
    public static function ensure_roles(): array {
        global $DB;
        $sys = \context_system::instance();
        $ids = [];
        foreach (self::ROLES as $short => $caps) {
            $id = (int)$DB->get_field('role', 'id', ['shortname' => $short]);
            if (!$id) {
                $id = create_role(
                    get_string('role_' . $short, 'local_ncaaaforms'),
                    $short,
                    get_string('role_' . $short . '_desc', 'local_ncaaaforms')
                );
                set_role_contextlevels($id, [CONTEXT_COURSE]);
            }
            foreach ($caps as $cap) {
                assign_capability($cap, CAP_ALLOW, $id, $sys->id, true);
            }
            $ids[$short] = $id;
        }
        $sys->mark_dirty();
        return $ids;
    }

    /**
     * Role ids, without creating anything.
     *
     * @return int[]
     */
    public static function role_ids(): array {
        global $DB;
        $ids = [];
        foreach (array_keys(self::ROLES) as $short) {
            $ids[$short] = (int)$DB->get_field('role', 'id', ['shortname' => $short]);
        }
        return $ids;
    }

    /**
     * Users holding a role in the hub course.
     *
     * @param string $short
     * @return \stdClass[] id => user
     */
    public static function members(string $short): array {
        $ctx = hub::context();
        $id = self::role_ids()[$short] ?? 0;
        if (!$ctx || !$id) {
            return [];
        }
        return get_role_users($id, $ctx, false, 'u.id, u.firstname, u.lastname, u.firstnamephonetic, u.lastnamephonetic, ' .
            'u.middlename, u.alternatename, u.email', 'u.lastname, u.firstname');
    }

    /**
     * Create a new hub course.
     *
     * @param string $fullname
     * @param string $shortname
     * @param int $category
     * @return \stdClass
     */
    public static function create_course(string $fullname, string $shortname, int $category): \stdClass {
        global $CFG;
        require_once($CFG->dirroot . '/course/lib.php');
        $data = (object)[
            'fullname' => $fullname,
            'shortname' => $shortname,
            'category' => $category,
            'summary' => get_string('hs_coursesummary', 'local_ncaaaforms'),
            'summaryformat' => FORMAT_HTML,
            'format' => 'topics',
            'numsections' => 0,
            'visible' => 1,
            'showgrades' => 0,
            'enablecompletion' => 0,
        ];
        return create_course($data);
    }

    /**
     * Use a course as the hub.
     *
     * @param int $courseid
     */
    public static function set_course(int $courseid): void {
        global $DB;
        $short = $DB->get_field('course', 'shortname', ['id' => $courseid], MUST_EXIST);
        set_config('hubcourse', $short, 'local_ncaaaforms');
        hub::reset_cache();
    }

    /**
     * Make the hub members of a role exactly these users: enrol and assign the new ones, unassign the others.
     *
     * @param string $short
     * @param int[] $userids
     * @return array [added, removed]
     */
    public static function set_members(string $short, array $userids): array {
        global $CFG, $DB;
        require_once($CFG->libdir . '/enrollib.php');
        $course = hub::course();
        $ctx = hub::context();
        $roleid = self::ensure_roles()[$short];
        $userids = array_unique(array_filter(array_map('intval', $userids)));
        $current = array_keys(self::members($short));

        $instance = null;
        foreach (enrol_get_instances($course->id, false) as $i) {
            if ($i->enrol === 'manual') {
                $instance = $i;
                break;
            }
        }
        $manual = enrol_get_plugin('manual');
        if (!$instance && $manual) {
            $id = $manual->add_default_instance($course);
            $instance = $DB->get_record('enrol', ['id' => $id]);
        }

        $added = 0;
        foreach (array_diff($userids, $current) as $uid) {
            if ($instance && $instance->status != ENROL_INSTANCE_ENABLED) {
                $manual->update_status($instance, ENROL_INSTANCE_ENABLED);
            }
            if ($instance && !is_enrolled($ctx, $uid, '', false)) {
                $manual->enrol_user($instance, $uid, $roleid);
            } else {
                role_assign($roleid, $uid, $ctx->id);
            }
            $added++;
        }
        $removed = 0;
        foreach (array_diff($current, $userids) as $uid) {
            role_unassign($roleid, $uid, $ctx->id);
            // Leave the course entirely when the hub role was their only role there.
            if (
                $instance && !get_user_roles($ctx, $uid, false) &&
                    $DB->record_exists('user_enrolments', ['enrolid' => $instance->id, 'userid' => $uid])
            ) {
                $manual->unenrol_user($instance, $uid);
            }
            $removed++;
        }
        return [$added, $removed];
    }

    /**
     * Readiness checks, in the order a new site would do them.
     *
     * @return array[] each: [ok (bool|null for optional), label, help, url|null, button]
     */
    public static function checks(): array {
        global $CFG, $DB;
        $hub = hub::course();
        $ctx = hub::context();
        $c = [];
        $c[] = [(bool)$hub, get_string('hs_c_course', 'local_ncaaaforms'),
            $hub ? format_string($hub->fullname) : get_string('hs_c_course_no', 'local_ncaaaforms'),
            $hub ? new moodle_url('/course/view.php', ['id' => $hub->id]) : null, get_string('hs_open', 'local_ncaaaforms')];
        $users = $ctx ? get_users_by_capability($ctx, 'local/ncaaaforms:review', 'u.*', 'u.lastname, u.firstname') : [];
        $c[] = [(bool)$users, get_string('hs_c_reviewers', 'local_ncaaaforms'), self::names($users), null, ''];
        $users = $ctx ? get_users_by_capability($ctx, 'local/ncaaaforms:approve', 'u.*', 'u.lastname, u.firstname') : [];
        $c[] = [(bool)$users, get_string('hs_c_approvers', 'local_ncaaaforms'), self::names($users), null, ''];
        $programs = count(lists::get('programs'));
        $c[] = [$programs > 0, get_string('hs_c_lists', 'local_ncaaaforms'),
            get_string('hs_c_programs', 'local_ncaaaforms', $programs), new moodle_url('/local/ncaaaforms/lists.php'),
            get_string('hs_edit', 'local_ncaaaforms')];
        $specs = $DB->count_records('local_ncaaaforms_doc', ['formtype' => 'programspec', 'status' => 'approved']);
        $c[] = [$specs > 0, get_string('hs_c_spec', 'local_ncaaaforms'), get_string('hs_c_spec_n', 'local_ncaaaforms', $specs),
            new moodle_url('/local/ncaaaforms/edit.php', ['type' => 'programspec']), get_string('hs_start', 'local_ncaaaforms')];
        $tasks = $DB->count_records('local_ncaaaforms_task');
        $c[] = [$tasks > 0, get_string('hs_c_tasks', 'local_ncaaaforms'), get_string('hs_c_tasks_n', 'local_ncaaaforms', $tasks),
            $hub ? new moodle_url('/local/ncaaaforms/hub.php', ['tab' => 'assign']) : null, get_string(
                'hs_assign',
                'local_ncaaaforms'
            )];
        $last = (int)get_config('tool_task', 'lastcronstart');
        $cronok = $last && (time() - $last) < 2 * HOURSECS;
        $c[] = [$cronok, get_string('hs_c_cron', 'local_ncaaaforms'),
            $last ? get_string('hs_c_cron_last', 'local_ncaaaforms', format_time(time() - $last)) :
                get_string('hs_c_cron_never', 'local_ncaaaforms'),
            new moodle_url('/admin/tool/task/scheduledtasks.php'), get_string('hs_view', 'local_ncaaaforms')];
        $c[] = [!empty($CFG->enableoutcomes) ? true : null, get_string('hs_c_outcomes', 'local_ncaaaforms'),
            get_string(!empty($CFG->enableoutcomes) ? 'hs_c_outcomes_on' : 'hs_c_outcomes_off', 'local_ncaaaforms'),
            new moodle_url('/admin/search.php', ['query' => 'enableoutcomes']), get_string('hs_edit', 'local_ncaaaforms')];
        return $c;
    }

    /**
     * "Fatima Al-Khalifa, Yousif Rashid and 3 more", or a prompt when empty.
     *
     * @param \stdClass[] $users
     * @return string
     */
    protected static function names(array $users): string {
        if (!$users) {
            return get_string('hs_c_nobody', 'local_ncaaaforms');
        }
        $names = array_map('fullname', array_slice(array_values($users), 0, 3));
        $more = count($users) - count($names);
        return implode(', ', $names) . ($more > 0 ? ' ' . get_string('hs_c_more', 'local_ncaaaforms', $more) : '');
    }

    /**
     * The readiness checklist as HTML.
     *
     * @return string
     */
    public static function render_checks(): string {
        $rows = '';
        $done = 0;
        $checks = self::checks();
        foreach ($checks as [$ok, $label, $help, $url, $button]) {
            if ($ok) {
                $done++;
            }
            $icon = $ok ? '<i class="fa fa-check-circle text-success" aria-hidden="true"></i>' :
                ($ok === null ? '<i class="fa fa-circle-o text-muted" aria-hidden="true"></i>' :
                    '<i class="fa fa-exclamation-circle text-warning" aria-hidden="true"></i>');
            $action = $url && $button ? html_writer::link($url, $button, ['class' => 'btn btn-sm btn-outline-secondary']) : '';
            $rows .= html_writer::tag(
                'li',
                html_writer::div($icon . ' <strong>' . s($label) . '</strong>' .
                html_writer::div(s($help), 'small text-muted'), 'ncf-hs-label') . html_writer::div($action, 'ncf-hs-act'),
                ['class' => 'list-group-item d-flex justify-content-between align-items-center']
            );
        }
        $pct = round($done / count($checks) * 100);
        $bar = html_writer::div(
            html_writer::div('', 'progress-bar bg-success', ['style' => "width:{$pct}%",
            'role' => 'progressbar', 'aria-valuenow' => $pct, 'aria-valuemin' => 0, 'aria-valuemax' => 100]),
            'progress mb-2',
            ['style' => 'height:8px']
        );
        return html_writer::div(
            html_writer::tag('h4', get_string('hs_ready', 'local_ncaaaforms', (object)['done' => $done,
            'all' => count($checks)])) . $bar . html_writer::tag('ul', $rows, ['class' => 'list-group']),
            'card card-body mb-4 ncf-hs-checks'
        );
    }
}
