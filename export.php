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

/**
 * Download a form as PDF (default) or Word.
 *
 * @package    local_ncaaaforms
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_ncaaaforms\workflow;
use local_ncaaaforms\renderview;

$id = required_param('id', PARAM_INT);
$doc = workflow::get($id);
if ($doc->courseid) {
    workflow::require_course_login(get_course($doc->courseid));
} else {
    require_login();
}
$PAGE->set_context(workflow::context($doc));
$PAGE->set_url('/local/ncaaaforms/export.php', ['id' => $id]);
if (!workflow::can_view($doc)) {
    throw new required_capability_exception(workflow::context($doc), 'local/ncaaaforms:view', 'nopermissions', '');
}

$format = optional_param('format', 'pdf', PARAM_ALPHA);
if ($format === 'pdf') {
    $bytes = (new \local_ncaaaforms\renderpdf($doc))->output();
    $filename = clean_filename(preg_replace('/\s+/', '_', $doc->title) . '_v' . $doc->docversion . '.pdf');
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . strlen($bytes));
    header('Cache-Control: private, max-age=0');
    echo $bytes;
    exit;
}

$institution = \local_ncaaaforms\moodledata::institution();
$css = file_get_contents(__DIR__ . '/export.css');
$body = renderview::render($doc, false);
$html = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" ' .
    'xmlns="http://www.w3.org/TR/REC-html40"><head><meta charset="utf-8"><title>' . s($doc->title) . '</title>' .
    '<!--[if gte mso 9]><xml><w:WordDocument><w:View>Print</w:View><w:Zoom>100</w:Zoom></w:WordDocument></xml><![endif]-->' .
    '<style>' . $css . '</style></head><body><div class="WordSection1">' .
    '<p class="ncf-inst">' . s($institution) . '</p>' . $body .
    '<p class="ncf-foot">' . get_string('export_version', 'local_ncaaaforms', (int)$doc->docversion) . ' &middot; ' .
    get_string('status_' . $doc->status, 'local_ncaaaforms') . ' &middot; ' . userdate(time()) . '</p>' .
    '</div></body></html>';

$filename = clean_filename(preg_replace('/\s+/', '_', $doc->title) . '_v' . $doc->docversion . '.doc');
header('Content-Type: application/msword; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: private, max-age=0');
echo $html;
