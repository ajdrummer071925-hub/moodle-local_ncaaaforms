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

#[\PHPUnit\Framework\Attributes\CoversClass(\local_ncaaaforms\hubsetup::class)]
/**
 * Tests for the one-page hub set-up.
 *
 * @package    local_ncaaaforms
 * @category   test
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ncaaaforms\hubsetup
 */
final class hubsetup_test extends \advanced_testcase {
    /**
     * Forget the hub course cached by an earlier test.
     */
    protected function setUp(): void {
        parent::setUp();
        \local_ncaaaforms\hub::reset_cache();
    }

    /**
     * The set-up creates the hub course and roles, and enrols or removes people.
     */
    public function test_setup_and_members(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $gen = $this->getDataGenerator();
        $cat = $gen->create_category();
        $course = hubsetup::create_course('NCAAA Hub', 'NCAAA-HUB-T', $cat->id);
        hubsetup::set_course($course->id);
        $this->assertSame((int)$course->id, (int)hub::course()->id);

        $roles = hubsetup::ensure_roles();
        $this->assertCount(3, $roles);
        $this->assertEquals($roles, hubsetup::ensure_roles(), 'Roles are created once');

        $dean = $gen->create_user();
        $vice = $gen->create_user();
        $coord = $gen->create_user();
        hubsetup::set_members('ncaaaapprover', [$dean->id]);
        hubsetup::set_members('ncaaareviewer', [$vice->id, $dean->id]);
        hubsetup::set_members('ncaaaprogram', [$coord->id]);
        $ctx = \context_course::instance($course->id);
        $this->assertTrue(is_enrolled($ctx, $dean->id, '', true));
        $this->assertTrue(has_capability('local/ncaaaforms:approve', $ctx, $dean->id));
        $this->assertFalse(has_capability('local/ncaaaforms:approve', $ctx, $vice->id));
        $this->assertTrue(hub::can('local/ncaaaforms:editprogram', $coord->id));

        [$added, $removed] = hubsetup::set_members('ncaaareviewer', [$dean->id]);
        $this->assertSame([0, 1], [$added, $removed]);
        $this->assertFalse(is_enrolled($ctx, $vice->id), 'Removed reviewer with no other role leaves the hub');
        $this->assertTrue(is_enrolled($ctx, $dean->id), 'Dean keeps the approver role');

        $checks = hubsetup::checks();
        $this->assertTrue($checks[0][0], 'Hub course check passes');
        $this->assertTrue($checks[1][0], 'Reviewer check passes');
    }
}
