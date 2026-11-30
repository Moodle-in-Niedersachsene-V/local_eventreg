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

namespace local_eventreg\task;

use local_eventreg\invoice\delivery;

/**
 * Ad-hoc task that sends the invoices chosen by the organiser by email.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class send_invoices extends \core\task\adhoc_task {
    /**
     * Returns the name of the task.
     *
     * @return string Name.
     */
    public function get_name() {
        return get_string('inv:task:sendinvoices', 'local_eventreg');
    }

    /**
     * Sends the invoices; ends quietly if the event was deleted meanwhile.
     *
     * @return void
     */
    public function execute() {
        global $DB;

        $data = $this->get_custom_data();
        $event = $DB->get_record('local_eventreg_events', ['courseid' => (int) ($data->courseid ?? 0)]);
        if (!$event) {
            mtrace('Event not found, nothing sent.');
            return;
        }
        $context = \context_course::instance($event->courseid);
        $sent = 0;
        foreach ((array) ($data->invoiceids ?? []) as $invoiceid) {
            $invoice = $DB->get_record('local_eventreg_invoices', ['id' => (int) $invoiceid, 'eventid' => $event->id]);
            if ($invoice && delivery::send($invoice, $context)) {
                $sent++;
            }
        }
        mtrace("Invoices sent: {$sent} of " . count((array) ($data->invoiceids ?? [])) . '.');
    }
}
