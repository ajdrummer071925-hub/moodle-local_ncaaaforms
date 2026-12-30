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

#[\PHPUnit\Framework\Attributes\CoversClass(\local_ncaaaforms\schema::class)]
/**
 * Tests for the form definitions.
 *
 * @package    local_ncaaaforms
 * @category   test
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ncaaaforms\schema
 */
final class schema_test extends \advanced_testcase {
    /**
     * Every form type has a title and sections with unique keys.
     */
    public function test_every_type_is_well_formed(): void {
        foreach (schema::TYPES as $type) {
            $s = schema::get($type);
            $this->assertNotEmpty($s['title'], $type);
            $this->assertNotEmpty($s['sections'], $type);
            $keys = array_column($s['sections'], 'key');
            $this->assertSame(count($keys), count(array_unique($keys)), "Duplicate section key in $type");
        }
    }

    /**
     * Program-level and course-level form types are told apart.
     */
    public function test_program_and_course_forms(): void {
        $this->assertTrue(schema::is_program_form('programspec'));
        $this->assertTrue(schema::is_program_form('programreport'));
        $this->assertFalse(schema::is_program_form('coursespec'));
        $this->assertTrue(schema::is_course_form('coursereport'));
    }

    /**
     * Required fields are reported until they are filled in.
     */
    public function test_missing_required(): void {
        $s = schema::get('programreport');
        $missing = schema::missing_required($s, []);
        $this->assertNotEmpty($missing);
        $data = ['program' => 'BSN', 'academic_year' => '2026-2027', 'department' => 'Nursing', 'college' => 'CMHS',
            'report_date' => '2026-12-01', 'plo_results' => [['code' => 'K1', 'plo' => 'x', 'target' => 70, 'actual' => 80]]];
        $this->assertLessThan(count($missing), count(schema::missing_required($s, $data)));
    }

    /**
     * Every text of every form comes from the language file, and fixed options keep their stored value.
     */
    public function test_texts_come_from_language_file(): void {
        $sm = get_string_manager();
        foreach (schema::TYPES as $type) {
            $json = json_decode(file_get_contents(__DIR__ . '/../forms/' . $type . '.json'), true);
            array_walk_recursive($json, function ($v, $k) use ($sm, $type) {
                if (
                    in_array($k, ['title', 'label', 'note', 'help', 'rowheader', 'emptytext', 'viewlabel', 'code'], true)
                        && is_string($v) && preg_match('/^fo?_[a-z0-9_]+$/', $v)
                ) {
                    $this->assertTrue($sm->string_exists($v, 'local_ncaaaforms'), "$type: missing string $v");
                }
            });
        }
        $spec = schema::get('coursespec');
        $field = $spec['sections'][1]['fields'][4];
        $this->assertSame('course_type_b', $field['key']);
        $this->assertSame('Required', $field['options'][0]['value']);
        $this->assertSame('Elective', schema::option_label($field, 'Elective'));
        $this->assertSame('Something else', schema::option_label($field, 'Something else'));
    }
}
