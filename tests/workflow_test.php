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
 * Tests for saving forms and the review workflow.
 *
 * @package    local_ncaaaforms
 * @category   test
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ncaaaforms\workflow
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ncaaaforms\workflow::class)]
final class workflow_test extends \advanced_testcase {
    /**
     * Forget the hub course cached by an earlier test.
     */
    protected function setUp(): void {
        parent::setUp();
        \local_ncaaaforms\hub::reset_cache();
    }

    /**
     * A course form goes from draft to approved and is logged at every step.
     */
    public function test_submit_endorse_approve(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course(['shortname' => 'NURS101']);
        $doc = workflow::save((object)['formtype' => 'coursespec', 'courseid' => $course->id], ['course_code' => 'NURS101']);
        $this->assertSame('draft', $doc->status);
        workflow::transition($doc, 'submit');
        $this->assertSame('submitted', workflow::get($doc->id)->status);
        workflow::transition(workflow::get($doc->id), 'endorse', 'Fine');
        workflow::transition(workflow::get($doc->id), 'approve', 'Approved by council');
        $this->assertSame('approved', workflow::get($doc->id)->status);
        $this->assertGreaterThanOrEqual(3, $DB->count_records('local_ncaaaforms_log', ['docid' => $doc->id]));
    }

    /**
     * Annual Program Report versions are numbered per academic year.
     */
    public function test_programreport_versions_per_year(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $a = workflow::save(
            (object)['formtype' => 'programreport', 'courseid' => 0],
            ['program' => 'BSN', 'academic_year' => '2025-2026']
        );
        $b = workflow::save(
            (object)['formtype' => 'programreport', 'courseid' => 0],
            ['program' => 'BSN', 'academic_year' => '2026-2027']
        );
        $c = workflow::save(
            (object)['formtype' => 'programreport', 'courseid' => 0],
            ['program' => 'BSN', 'academic_year' => '2026-2027']
        );
        $this->assertEquals(1, $a->docversion);
        $this->assertEquals(1, $b->docversion);
        $this->assertEquals(2, $c->docversion);
    }

    /**
     * Only teachers of the course, or faculty with a task, may create its forms.
     */
    public function test_can_create(): void {
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $teacher = $gen->create_and_enrol($course, 'editingteacher');
        $student = $gen->create_and_enrol($course, 'student');
        $ctx = \context_course::instance($course->id);
        $this->setUser($teacher);
        $this->assertTrue(workflow::can_create('coursespec', $ctx));
        $this->assertFalse(workflow::can_create('programspec', $ctx));
        $this->setUser($student);
        $this->assertFalse(workflow::can_create('coursespec', $ctx));
    }
}
