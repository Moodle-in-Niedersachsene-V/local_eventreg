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
 * Downloads or shows an invoice as PDF.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_eventreg\invoice\invoice_manager;
use local_eventreg\invoice\invoice_pdf;
use local_eventreg\invoice\payment_manager;
use local_eventreg\local\event_manager;

require(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);
$invoiceid = required_param('invoiceid', PARAM_INT);
$inline = optional_param('inline', false, PARAM_BOOL);

$event = event_manager::get($id);
$course = get_course($event->courseid);
require_login($course, false);
$context = context_course::instance($course->id);

$invoice = invoice_manager::get((int) $event->id, $invoiceid);
// Participants see their own invoices, organisers all invoices of the event.
if ((int) $invoice->userid !== (int) $USER->id || isguestuser()) {
    require_capability('local/eventreg:manageregistrations', $context);
}

$payment = $invoice->userid ? payment_manager::get((int) $event->id, (int) $invoice->userid) : null;
send_file(invoice_pdf::build($invoice, $payment), invoice_pdf::filename($invoice), 0, 0, true, !$inline, 'application/pdf');
