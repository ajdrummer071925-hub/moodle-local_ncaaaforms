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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\backup_local_ncaaaforms_plugin::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\restore_local_ncaaaforms_plugin::class)]
/**
 * Tests for course backup and restore of NCAAA forms.
 *
 * @package    local_ncaaaforms
 * @category   test
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \backup_local_ncaaaforms_plugin
 * @covers     \restore_local_ncaaaforms_plugin
 */
final class backup_test extends \advanced_testcase {
    /**
     * Skip when Moodle's own backup XML writer cannot run on this PHP build.
     *
     * Moodle 4.2 cleans backup XML with the pattern /[\x-\x8...]/, which newer PCRE2 libraries reject;
     * every course backup then fails, with or without this plugin. Later Moodle versions fixed the pattern.
     */
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        $writer = file_get_contents($CFG->dirroot . '/backup/util/xml/xml_writer.class.php');
        if (strpos($writer, '[\x-\x8') !== false && @preg_match('/[\x-\x8]/', '') === false) {
            $this->markTestSkipped('Moodle core backup XML writer is not compatible with this PCRE version.');
        }
    }

    /**
     * Back up a course and restore it as a new course.
     *
     * @param \stdClass $course
     * @param bool $users include user data
     * @return int new course id
     */
    protected function backup_and_restore(\stdClass $course, bool $users): int {
        global $CFG, $USER;
        $bc = new \backup_controller(
            \backup::TYPE_1COURSE,
            $course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id
        );
        $bc->get_plan()->get_setting('users')->set_value($users);
        $bc->execute_plan();
        $file = $bc->get_results()['backup_destination'];
        $dir = 'ncaaaforms_' . uniqid();
        $file->extract_to_pathname(get_file_packer('application/vnd.moodle.backup'), $CFG->tempdir . '/backup/' . $dir);
        $bc->destroy();

        $newid = \restore_dbops::create_new_course('Copy', 'COPY' . uniqid(), $course->category);
        $rc = new \restore_controller(
            $dir,
            $newid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id,
            \backup::TARGET_NEW_COURSE
        );
        $rc->get_plan()->get_setting('users')->set_value($users);
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();
        return (int)$newid;
    }

    /**
     * Forms, history and tasks come back in the restored course, with links between versions kept.
     */
    public function test_restore_with_users(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $v1 = workflow::save((object)['formtype' => 'coursespec', 'courseid' => $course->id], ['course_code' => 'NURS101']);
        workflow::transition($v1, 'submit');
        workflow::transition(workflow::get($v1->id), 'endorse');
        workflow::transition(workflow::get($v1->id), 'approve');
        $v2 = workflow::new_version(workflow::get($v1->id));
        $DB->insert_record('local_ncaaaforms_task', (object)['userid' => $teacher->id, 'courseid' => $course->id,
            'formtype' => 'coursereport', 'cycle' => '2026-2027', 'duedate' => time(), 'docid' => 0,
            'lastreminder' => 0, 'createdby' => 2, 'timecreated' => time()]);

        $newid = $this->backup_and_restore($course, true);

        $docs = $DB->get_records('local_ncaaaforms_doc', ['courseid' => $newid], 'docversion ASC');
        $this->assertCount(2, $docs);
        [$n1, $n2] = array_values($docs);
        $this->assertSame('approved', $n1->status);
        $this->assertSame('draft', $n2->status);
        $this->assertSame((int)$n1->id, (int)json_decode($n2->data, true)['_basis']['docid']);
        $this->assertGreaterThanOrEqual(3, $DB->count_records('local_ncaaaforms_log', ['docid' => $n1->id]));
        $this->assertTrue($DB->record_exists('local_ncaaaforms_task', ['courseid' => $newid, 'userid' => $teacher->id]));
        // The original is untouched.
        $this->assertCount(2, $DB->get_records('local_ncaaaforms_doc', ['courseid' => $course->id]));
        $this->assertNotEquals($v2->id, $n2->id);
    }

    /**
     * Without user data the forms still come back, but not their history or tasks.
     */
    public function test_restore_without_users(): void {
        global $DB, $USER;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        workflow::save((object)['formtype' => 'coursespec', 'courseid' => $course->id], ['course_code' => 'NURS101']);
        $DB->insert_record('local_ncaaaforms_task', (object)['userid' => $teacher->id, 'courseid' => $course->id,
            'formtype' => 'coursereport', 'cycle' => '', 'duedate' => 0, 'docid' => 0, 'lastreminder' => 0,
            'createdby' => 0, 'timecreated' => time()]);

        $newid = $this->backup_and_restore($course, false);

        $docs = $DB->get_records('local_ncaaaforms_doc', ['courseid' => $newid]);
        $this->assertCount(1, $docs);
        $this->assertEquals($USER->id, reset($docs)->userid);
        $this->assertSame(0, $DB->count_records('local_ncaaaforms_log', ['docid' => reset($docs)->id]));
        $this->assertSame(0, $DB->count_records('local_ncaaaforms_task', ['courseid' => $newid]));
    }
}
