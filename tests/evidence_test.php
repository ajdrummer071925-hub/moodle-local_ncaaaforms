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
 * Tests for the accreditation evidence pack.
 *
 * @package    local_ncaaaforms
 * @category   test
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ncaaaforms\evidence
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ncaaaforms\evidence::class)]
final class evidence_test extends \advanced_testcase {
    /**
     * Forget the hub course cached by an earlier test.
     */
    protected function setUp(): void {
        parent::setUp();
        \local_ncaaaforms\hub::reset_cache();
    }

    /**
     * The pack holds the program documents, the data files and an index.
     */
    public function test_build_pack(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $spec = workflow::save(
            (object)['formtype' => 'programspec', 'courseid' => 0],
            ['program' => 'Bachelor of Science in Nursing (BSN)', 'plos' => ['k' => [['code' => 'K1', 'plo' => 'Know']]]]
        );
        workflow::transition($spec, 'submit');
        workflow::transition(workflow::get($spec->id), 'endorse');
        workflow::transition(workflow::get($spec->id), 'approve');

        [$path, $name] = evidence::build('Bachelor of Science in Nursing (BSN)', '2026-2027');
        $this->assertFileExists($path);
        $this->assertStringEndsWith('.zip', $name);
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($path));
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $names[] = $zip->getNameIndex($i);
        }
        $this->assertContains('index.html', $names);
        $this->assertNotEmpty(preg_grep('~^1 Program Specification/.+\.pdf$~', $names));
        $this->assertContains('5 Data/Approval_history.csv', $names);
        $this->assertStringContainsString('No submitted or approved Annual Program Report', $zip->getFromName('index.html'));
        $zip->close();
    }
}
