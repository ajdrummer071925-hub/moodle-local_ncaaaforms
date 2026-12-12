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
require_once($CFG->libdir . '/pdflib.php');

/**
 * PDF page with template-style header and footer.
 *
 * @package    local_ncaaaforms
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class pdfdoc extends \pdf {
    /** @var string */
    public $formcode = '';
    /** @var string */
    public $institution = '';
    /** @var string */
    public $status = '';
    /** @var bool */
    public $iscover = false;

    /**
     * Page header (TCPDF calls this method by name).
     *
     * @return void
     */
    public function Header() { // phpcs:ignore moodle.NamingConventions.ValidFunctionName.LowercaseMethod
        $this->SetFont('freesans', 'B', 9);
        $this->SetTextColor(76, 61, 142);
        $this->SetXY(15, 9);
        $this->Cell(90, 5, $this->institution, 0, 0, 'L');
        $this->SetTextColor(82, 181, 194);
        $this->Cell(90, 5, $this->formcode, 0, 0, 'R');
        $this->SetDrawColor(76, 61, 142);
        $this->SetLineWidth(0.4);
        $this->Line(15, 15.5, 195, 15.5);
    }

    /**
     * Page footer (TCPDF calls this method by name).
     *
     * @return void
     */
    public function Footer() { // phpcs:ignore moodle.NamingConventions.ValidFunctionName.LowercaseMethod
        $this->SetY(-13);
        $this->SetFont('freesans', '', 7.5);
        $this->SetTextColor(76, 61, 142);
        $this->Cell(60, 5, "\u{25C6}\u{25C6}\u{25C6}\u{25C6}", 0, 0, 'L');
        $this->SetTextColor(120, 120, 120);
        $this->Cell(60, 5, $this->getAliasNumPage(), 0, 0, 'C');
        $this->Cell(60, 5, $this->status, 0, 0, 'R');
    }
}
