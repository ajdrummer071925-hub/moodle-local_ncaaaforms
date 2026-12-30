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

#[\PHPUnit\Framework\Attributes\CoversClass(\local_ncaaaforms\privacy\provider::class)]
/**
 * Tests for the privacy API implementation.
 *
 * @package    local_ncaaaforms
 * @category   test
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ncaaaforms\privacy\provider
 */
final class provider_test extends \core_privacy\tests\provider_testcase {
    /**
     * Forget the hub course cached by an earlier test.
     */
    protected function setUp(): void {
        parent::setUp();
        \local_ncaaaforms\hub::reset_cache();
    }

    /**
     * The plugin describes the personal data it stores.
     */
    public function test_get_metadata(): void {
        $collection = provider::get_metadata(new \core_privacy\local\metadata\collection('local_ncaaaforms'));
        $this->assertNotEmpty($collection->get_collection());
    }

    /**
     * A user's forms are found, exported and deleted.
     */
    public function test_user_data(): void {
        global $DB;
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $teacher = $gen->create_and_enrol($course, 'editingteacher');
        $this->setUser($teacher);
        \local_ncaaaforms\workflow::save((object)['formtype' => 'coursespec', 'courseid' => $course->id], ['course_code' => 'X']);

        $contexts = provider::get_contexts_for_userid($teacher->id);
        $this->assertContains((int)\context_course::instance($course->id)->id, array_map('intval', $contexts->get_contextids()));

        $approved = new \core_privacy\local\request\approved_contextlist($teacher, 'local_ncaaaforms', $contexts->get_contextids());
        provider::export_user_data($approved);
        $this->assertTrue(\core_privacy\local\request\writer::with_context(\context_course::instance($course->id))
            ->has_any_data());

        provider::delete_data_for_user($approved);
        $this->assertSame(0, $DB->count_records_select(
            'local_ncaaaforms_doc',
            'usermodified = ? OR userid = ?',
            [$teacher->id, $teacher->id]
        ));
    }
    /**
     * Tasks and KPI values are found, exported and removed.
     */
    public function test_tasks_and_kpis(): void {
        global $DB;
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $teacher = $gen->create_user();
        $manager = $gen->create_user();
        $DB->insert_record('local_ncaaaforms_task', (object)['userid' => $teacher->id, 'courseid' => $course->id,
            'formtype' => 'coursereport', 'cycle' => '2026-2027', 'duedate' => time(), 'docid' => 0,
            'lastreminder' => 0, 'createdby' => $manager->id, 'timecreated' => time()]);
        $DB->insert_record('local_ncaaaforms_kpi', (object)['program' => 'BSN', 'year' => '2026-2027', 'code' => 'KPI-P-02',
            'actual' => '85%', 'usermodified' => $manager->id, 'timemodified' => time()]);
        $coursectx = \context_course::instance($course->id);
        $sysctx = \context_system::instance();

        // Discovery.
        $this->assertContains((int)$coursectx->id, array_map('intval', provider::get_contexts_for_userid($teacher->id)
            ->get_contextids()));
        $mctx = array_map('intval', provider::get_contexts_for_userid($manager->id)->get_contextids());
        $this->assertContains((int)$coursectx->id, $mctx);
        $this->assertContains((int)$sysctx->id, $mctx);
        $ul = new \core_privacy\local\request\userlist($coursectx, 'local_ncaaaforms');
        provider::get_users_in_context($ul);
        $this->assertEqualsCanonicalizing([$teacher->id, $manager->id], array_map('intval', $ul->get_userids()));
        $ul = new \core_privacy\local\request\userlist($sysctx, 'local_ncaaaforms');
        provider::get_users_in_context($ul);
        $this->assertContains((int)$manager->id, array_map('intval', $ul->get_userids()));

        // Export.
        $approved = new \core_privacy\local\request\approved_contextlist($manager, 'local_ncaaaforms', $mctx);
        provider::export_user_data($approved);
        $name = [get_string('pluginname', 'local_ncaaaforms')];
        $this->assertCount(1, \core_privacy\local\request\writer::with_context($sysctx)->get_data($name)->kpis);
        $this->assertCount(1, \core_privacy\local\request\writer::with_context($coursectx)->get_data($name)->tasks);

        // Deletion: the manager's KPI entry and task authorship are anonymised.
        provider::delete_data_for_user($approved);
        $this->assertSame(0, $DB->count_records('local_ncaaaforms_kpi', ['usermodified' => $manager->id]));
        $this->assertSame(0, $DB->count_records('local_ncaaaforms_task', ['createdby' => $manager->id]));
        $this->assertSame(1, $DB->count_records('local_ncaaaforms_kpi'));

        // Deletion: the teacher's own task is removed.
        $ul = new \core_privacy\local\request\approved_userlist($coursectx, 'local_ncaaaforms', [$teacher->id]);
        provider::delete_data_for_users($ul);
        $this->assertSame(0, $DB->count_records('local_ncaaaforms_task', ['userid' => $teacher->id]));
    }

    /**
     * Deleting all users in a course context removes tasks and anonymises forms.
     */
    public function test_delete_all_in_context(): void {
        global $DB;
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $teacher = $gen->create_and_enrol($course, 'editingteacher');
        $this->setUser($teacher);
        \local_ncaaaforms\workflow::save((object)['formtype' => 'coursespec', 'courseid' => $course->id], ['course_code' => 'X']);
        $DB->insert_record('local_ncaaaforms_task', (object)['userid' => $teacher->id, 'courseid' => $course->id,
            'formtype' => 'coursespec', 'cycle' => '', 'duedate' => 0, 'docid' => 0, 'lastreminder' => 0,
            'createdby' => 0, 'timecreated' => time()]);
        provider::delete_data_for_all_users_in_context(\context_course::instance($course->id));
        $this->assertSame(0, $DB->count_records('local_ncaaaforms_task', ['courseid' => $course->id]));
        $this->assertSame(0, $DB->count_records_select('local_ncaaaforms_doc', 'userid <> 0 OR usermodified <> 0'));
        $this->assertSame(0, $DB->count_records_select('local_ncaaaforms_log', 'userid <> 0'));
    }
}
