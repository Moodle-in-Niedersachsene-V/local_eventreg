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

namespace local_eventreg\output;

use local_eventreg\local\registration_manager;
use stdClass;

/**
 * Text of the columns in the list and the export of registrations.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class registration_text {
    /**
     * Returns the status of a registration, with the position on the waiting list.
     *
     * @param stdClass $registration Registration with position.
     * @return string Text.
     */
    public static function status(stdClass $registration): string {
        if (
            ($registration->role ?? '') === registration_manager::ROLE_SPEAKER
                && $registration->status === registration_manager::STATUS_REGISTERED
        ) {
            return get_string('role:speaker', 'local_eventreg');
        }
        $pending = [registration_manager::STATUS_PENDING, registration_manager::STATUS_PENDINGWAIT];
        if (in_array($registration->status, $pending, true)) {
            $key = $registration->status === registration_manager::STATUS_PENDING
                && (int) $registration->timecreated > time() - registration_manager::pending_seconds()
                ? 'status:pending' : 'status:pendingwait';
            return get_string($key, 'local_eventreg');
        }
        if ($registration->status === registration_manager::STATUS_WAITLIST) {
            return get_string('status:waitlistpos', 'local_eventreg', (int) ($registration->position ?? 0));
        }
        return get_string('status:' . $registration->status, 'local_eventreg');
    }

    /**
     * Returns invoice number and payment state.
     *
     * @param stdClass $registration Registration with invoiceinfo (invoice, payment) or null.
     * @return string Text.
     */
    public static function invoice(stdClass $registration): string {
        $info = $registration->invoiceinfo ?? null;
        if (!$info || !$info->invoice) {
            return $info && $info->payment ? get_string('invoice:paid', 'local_eventreg') : '';
        }
        $state = get_string($info->payment ? 'invoice:paid' : 'invoice:open', 'local_eventreg');
        return $info->invoice->number . ' (' . $state . ')';
    }

    /**
     * Returns the invoice recipient as one line.
     *
     * @param stdClass $registration Registration.
     * @return string Recipient, empty for free events.
     */
    public static function recipient(stdClass $registration): string {
        if ($registration->recipienttype === '') {
            return '';
        }
        $name = $registration->recipienttype === 'organisation' ? $registration->organisation : $registration->recipientname;
        return trim($name . ', ' . trim($registration->postcode . ' ' . $registration->city), ', ');
    }

    /**
     * Returns the time of attendance; for speakers the day of the event once it has begun.
     *
     * @param stdClass $event Event record.
     * @param stdClass $registration Registration.
     * @return int Time of attendance, 0 if none.
     */
    public static function attended(stdClass $event, stdClass $registration): int {
        if ($registration->attended) {
            return (int) $registration->attended;
        }
        if (
            ($registration->role ?? '') === registration_manager::ROLE_SPEAKER
                && $registration->status === registration_manager::STATUS_REGISTERED
                && \local_eventreg\local\event_manager::attendance_open($event, time())
        ) {
            return (int) $event->eventstart;
        }
        return 0;
    }
}
