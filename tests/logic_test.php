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

#[\PHPUnit\Framework\Attributes\CoversClass(\local_ncaaaforms\kpi::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ncaaaforms\cloevidence::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ncaaaforms\loop::class)]
/**
 * Tests for the calculation helpers: KPIs, CLO tags and the closing-the-loop checks.
 *
 * @package    local_ncaaaforms
 * @category   test
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ncaaaforms\kpi
 * @covers     \local_ncaaaforms\cloevidence
 * @covers     \local_ncaaaforms\loop
 */
final class logic_test extends \advanced_testcase {
    /**
     * KPI labels, numbers and met / not met results.
     */
    public function test_kpi_helpers(): void {
        $this->assertSame('KPI-P-04', kpi::code('KPI-P-04 | Completion rate'));
        $this->assertEqualsWithDelta(85.0, kpi::number('85%'), 0.001);
        $this->assertEqualsWithDelta(12.0, kpi::number('12:1'), 0.001);
        $this->assertNull(kpi::number('n/a'));
        $this->assertSame('met', kpi::status('KPI-P-04', '85%', '90%'));
        $this->assertSame('notmet', kpi::status('KPI-P-04', '85%', '80%'));
        // The student to staff ratio is better when lower.
        $this->assertSame('met', kpi::status('KPI-P-11', '10:1', '9:1'));
        $this->assertSame('notmet', kpi::status('KPI-P-11', '10:1', '12:1'));
        $this->assertSame('', kpi::status('KPI-P-04', '', '90%'));
        $this->assertSame('2025-2026', kpi::previous_year('2026-2027'));
    }

    /**
     * Question tags name a CLO code.
     */
    public function test_clo_tags(): void {
        $this->assertSame('1.1', cloevidence::code_of('CLO 1.1'));
        $this->assertSame('2.3', cloevidence::code_of(' clo2.3 '));
        $this->assertNull(cloevidence::code_of('Cardiology'));
        $this->resetAfterTest();
        set_config('qthreshold', 75, 'local_ncaaaforms');
        $this->assertEqualsWithDelta(0.75, cloevidence::threshold(), 0.001);
    }

    /**
     * CLOs below target need an action; the Annual Program Report checks PLOs and last year's actions.
     */
    public function test_closing_the_loop(): void {
        $this->resetAfterTest();
        $data = ['clo_results' => ['k' => [['code' => '1.1', 'target' => 70, 'actual' => 60],
            ['code' => '1.2', 'target' => 70, 'actual' => 80]]]];
        $this->assertSame(['1.1'], loop::below_target($data));

        $apr = ['plo_results' => [
            ['code' => 'K1', 'target' => 70, 'actual' => 55],
            ['code' => 'S1', 'target' => 70, 'actual' => 90],
        ],
            'apr_followup' => [['area' => 'x', 'status' => '']]];
        $problems = loop::submit_problems('programreport', $apr);
        $this->assertCount(2, $problems);
        $apr['devplan'] = [['targets' => ['K1'], 'actions' => 'Tutorials']];
        $apr['apr_followup'][0]['status'] = 'Implemented';
        $this->assertSame([], loop::submit_problems('programreport', $apr));
    }
}
