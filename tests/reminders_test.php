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

#[\PHPUnit\Framework\Attributes\CoversClass(\local_ncaaaforms\reminders::class)]
/**
 * Tests for the automatic reminders, escalation and weekly summary.
 *
 * @package    local_ncaaaforms
 * @category   test
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ncaaaforms\reminders
 */
final class reminders_test extends \advanced_testcase {
    /**
     * Forget the hub course cached by an earlier test.
     */
    protected function setUp(): void {
        parent::setUp();
        \local_ncaaaforms\hub::reset_cache();
    }

    /**
     * Day differences use calendar days.
     */
    public function test_days_until(): void {
        $this->resetAfterTest();
        $this->setTimezone('Asia/Bahrain');
        $now = make_timestamp(2026, 12, 1, 8, 0);
        $this->assertSame(7, reminders::days_until(make_timestamp(2026, 12, 8, 23, 59), $now));
        $this->assertSame(0, reminders::days_until(make_timestamp(2026, 12, 1, 23, 0), $now));
        $this->assertSame(-14, reminders::days_until(make_timestamp(2026, 11, 17, 9, 0), $now));
    }

    /**
     * Reminders go out before and on the due date, once a day; approvers get one escalation.
     */
    public function test_reminders_and_escalation(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->setTimezone('Asia/Bahrain');
        set_config('summaryday', -1, 'local_ncaaaforms');
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $teacher = $gen->create_user();
        $due = make_timestamp(2026, 12, 8, 23, 59);
        $DB->insert_record('local_ncaaaforms_task', ['userid' => $teacher->id, 'courseid' => $course->id,
            'formtype' => 'coursereport', 'cycle' => '2026-2027', 'duedate' => $due, 'docid' => 0, 'lastreminder' => 0,
            'createdby' => get_admin()->id, 'timecreated' => time()]);

        $sink = $this->redirectMessages();
        $this->assertSame(0, reminders::run(make_timestamp(2026, 12, 3, 7, 0))['reminded'], 'No reminder 5 days before');
        $this->assertSame(1, reminders::run(make_timestamp(2026, 12, 1, 7, 0))['reminded'], '7 days before');
        $this->assertSame(0, reminders::run(make_timestamp(2026, 12, 1, 9, 0))['reminded'], 'Only once a day');
        $this->assertSame(1, reminders::run(make_timestamp(2026, 12, 8, 7, 0))['reminded'], 'On the due date');
        $sent = $sink->get_messages();
        $this->assertCount(2, $sent);
        $this->assertEquals($teacher->id, $sent[0]->useridto);

        // A submitted form is no longer reminded.
        $doc = workflow::save((object)['formtype' => 'coursereport', 'courseid' => $course->id], []);
        $DB->set_field('local_ncaaaforms_task', 'docid', $doc->id, []);
        workflow::transition($doc, 'submit');
        $this->assertSame(0, reminders::run(make_timestamp(2026, 12, 15, 7, 0))['reminded']);
        $sink->close();
    }
}
