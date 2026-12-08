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
 * Shows a sample invoice or certificate of an event, marked as preview; nothing is stored.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_eventreg\certificate\certificate_pdf;
use local_eventreg\invoice\invoice_pdf;
use local_eventreg\local\event_manager;

require(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);
$type = required_param('type', PARAM_ALPHA);

$event = event_manager::get($id);
$course = get_course($event->courseid);
require_login($course, false);
$context = context_course::instance($course->id);
require_capability('local/eventreg:manageregistrations', $context);

if ($type === 'invoice') {
    $sample = invoice_pdf::sample($event, $course, $USER);
    send_file(invoice_pdf::build($sample, null, true), invoice_pdf::filename($sample), 0, 0, true, false, 'application/pdf');
}
$speaker = $type === 'speaker';
$pdf = certificate_pdf::build_preview($event, $course, $USER, $context, $speaker);
$title = $speaker ? get_string('speakertitle_default', 'local_eventreg') : get_string('cert:defaultcerttitle', 'local_eventreg');
send_file(
    $pdf,
    clean_filename($title . ' ' . get_string('cert:pdf:preview', 'local_eventreg') . '.pdf'),
    0,
    0,
    true,
    false,
    'application/pdf'
);
