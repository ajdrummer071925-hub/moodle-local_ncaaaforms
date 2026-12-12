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

/**
 * Tests for the privacy API implementation.
 *
 * @package    local_ncaaaforms
 * @category   test
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ncaaaforms\privacy\provider
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ncaaaforms\privacy\provider::class)]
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
}
