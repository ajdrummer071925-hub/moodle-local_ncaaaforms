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

#[\PHPUnit\Framework\Attributes\CoversClass(\local_ncaaaforms\workflow::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ncaaaforms\carry::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ncaaaforms\moodledata::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ncaaaforms\plodash::class)]
/**
 * Tests for who may see documents and data.
 *
 * @package    local_ncaaaforms
 * @category   test
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ncaaaforms\workflow
 * @covers     \local_ncaaaforms\carry
 * @covers     \local_ncaaaforms\moodledata
 * @covers     \local_ncaaaforms\plodash
 */
final class access_test extends \advanced_testcase {
    /**
     * Forget the hub course cached by an earlier test.
     */
    protected function setUp(): void {
        parent::setUp();
        hub::reset_cache();
    }

    /**
     * Create a program specification as admin with the given status.
     *
     * @param string $status
     * @return \stdClass
     */
    protected function programspec(string $status): \stdClass {
        global $DB;
        $this->setAdminUser();
        $doc = workflow::save((object)['formtype' => 'programspec', 'courseid' => 0], ['program' => 'BSN']);
        $DB->set_field('local_ncaaaforms_doc', 'status', $status, ['id' => $doc->id]);
        return workflow::get($doc->id);
    }

    /**
     * A logged-in user with no plugin role cannot read program forms.
     */
    public function test_program_form_needs_a_role(): void {
        $this->resetAfterTest();
        $draft = $this->programspec('draft');
        $approved = $this->programspec('approved');

        $student = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        $this->setUser($student);
        $this->assertFalse(workflow::can_view($draft));
        $this->assertFalse(workflow::can_view($approved));

        $this->setGuestUser();
        $this->assertFalse(workflow::can_view($approved));
    }

    /**
     * Teachers see approved program forms only; managers see every version.
     */
    public function test_program_form_teacher_and_manager(): void {
        $this->resetAfterTest();
        $draft = $this->programspec('draft');
        $approved = $this->programspec('approved');

        $teacher = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();
        $this->getDataGenerator()->enrol_user($teacher->id, $course->id, 'editingteacher');
        $this->setUser($teacher);
        $this->assertTrue(workflow::can_view($approved));
        $this->assertFalse(workflow::can_view($draft));

        $manager = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->role_assign('manager', $manager->id, \context_system::instance()->id);
        $this->setUser($manager);
        $this->assertTrue(workflow::can_view($draft));
    }

    /**
     * A basis id sent by the browser is ignored unless the server offered that document.
     */
    public function test_basis_is_decided_on_the_server(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $c1 = $this->getDataGenerator()->create_course();
        $c2 = $this->getDataGenerator()->create_course();
        $other = workflow::save((object)['formtype' => 'coursespec', 'courseid' => $c2->id], ['course_code' => 'SECRET']);
        workflow::transition($other, 'submit');

        // A new form in course 1 that claims course 2's document as its basis gets no basis.
        $new = (object)['id' => 0, 'formtype' => 'coursespec', 'courseid' => $c1->id, 'data' => ''];
        $this->assertNull(carry::trusted_basis($new, ['_basis' => ['docid' => $other->id]]));
        $this->assertNull(carry::basis_config('coursespec', ['_basis' => ['docid' => $other->id]], $new));

        // A form of another type is never a basis either.
        $report = (object)['id' => 0, 'formtype' => 'coursereport', 'courseid' => $c2->id, 'data' => ''];
        $this->assertNull(carry::basis_config('coursereport', ['_basis' => ['docid' => $other->id]], $report));

        // The document the server offers for course 2 is accepted.
        $new2 = (object)['id' => 0, 'formtype' => 'coursespec', 'courseid' => $c2->id, 'data' => ''];
        $this->assertSame(['docid' => (int)$other->id], carry::trusted_basis($new2, ['_basis' => ['docid' => $other->id]]));
        $this->assertNotNull(carry::basis_config('coursespec', ['_basis' => ['docid' => $other->id]], $new2));

        // An existing document keeps its stored basis, whatever the browser sends.
        $saved = workflow::save((object)['formtype' => 'coursespec', 'courseid' => $c1->id], ['course_code' => 'X']);
        $this->assertNull(carry::trusted_basis($saved, ['_basis' => ['docid' => $other->id]]));
    }

    /**
     * A basis the user may not view is not loaded.
     */
    public function test_basis_needs_view_access(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $basis = workflow::save((object)['formtype' => 'coursespec', 'courseid' => $course->id], ['course_code' => 'A']);
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $doc = (object)['id' => 0, 'formtype' => 'coursespec', 'courseid' => $course->id, 'data' => ''];
        $this->assertNull(carry::basis_doc('coursespec', ['_basis' => ['docid' => $basis->id]], $doc));
    }

    /**
     * Hidden courses and unapproved specifications are not sent to the form editor.
     */
    public function test_courses_list_respects_visibility(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $shown = $this->getDataGenerator()->create_course(['shortname' => 'SHOWN']);
        $hidden = $this->getDataGenerator()->create_course(['shortname' => 'HIDDEN', 'visible' => 0]);
        $draft = workflow::save((object)['formtype' => 'coursespec', 'courseid' => $shown->id], ['program' => 'BSN']);

        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $ctx = moodledata::build('programspec', null);
        $codes = array_column($ctx['courses'], 'code');
        $this->assertContains('SHOWN', $codes);
        $this->assertNotContains('HIDDEN', $codes);
        foreach ($ctx['courses'] as $c) {
            $this->assertNull($c['spec'], 'Draft specification data must not be shared');
        }

        global $DB;
        $DB->set_field('local_ncaaaforms_doc', 'status', 'approved', ['id' => $draft->id]);
        $ctx = moodledata::build('programspec', null);
        $byid = array_column($ctx['courses'], 'spec', 'id');
        $this->assertSame('BSN', $byid[$shown->id]['program']);

        $this->setAdminUser();
        $codes = array_column(moodledata::build('programspec', null)['courses'], 'code');
        $this->assertContains('HIDDEN', $codes);
    }

    /**
     * Only well-formed or known academic years pass.
     */
    public function test_clean_year(): void {
        $this->resetAfterTest();
        $this->assertSame('2026-2027', plodash::clean_year('2026-2027'));
        $this->assertSame('', plodash::clean_year('<script>alert(1)</script>'));
        $this->assertSame('', plodash::clean_year('2026"><b>'));
        $this->assertSame('', plodash::clean_year(''));
    }
}
