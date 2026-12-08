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

namespace local_eventreg\local;

use local_eventreg\invoice\delivery;
use local_eventreg\invoice\invoice_manager;
use local_eventreg\invoice\issuer;
use local_eventreg\invoice\payment_manager;
use stdClass;

/**
 * Links registrations with invoices and payments.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class billing {
    /**
     * Returns the invoice address of a registration in the form the invoice manager expects.
     *
     * @param stdClass $registration Registration record.
     * @return stdClass Recipient.
     */
    public static function recipient(stdClass $registration): stdClass {
        return (object) [
            'recipienttype' => $registration->recipienttype,
            'organisation' => $registration->organisation,
            'recipientname' => $registration->recipientname,
            'street' => $registration->street,
            'postcode' => $registration->postcode,
            'city' => $registration->city,
            'reference' => $registration->reference,
        ];
    }

    /**
     * Tells whether the registration holds a complete invoice address.
     *
     * @param stdClass $registration Registration record.
     * @return bool True if an invoice can be issued.
     */
    public static function has_address(stdClass $registration): bool {
        $name = $registration->recipienttype === invoice_manager::RECIPIENT_ORGANISATION
            ? $registration->organisation : $registration->recipientname;
        return in_array($registration->recipienttype, [invoice_manager::RECIPIENT_ORGANISATION,
            invoice_manager::RECIPIENT_PERSON], true)
            && trim($name) !== '' && trim($registration->street) !== '' && trim($registration->postcode) !== ''
            && trim($registration->city) !== '';
    }

    /**
     * Issues the invoice for a registration and queues it for sending by email.
     *
     * Incomplete issuer settings or address do not stop the registration; the organisers can issue
     * the invoice later in the list of registrations.
     *
     * @param stdClass $event Event record.
     * @param stdClass $registration Registration record.
     * @param bool $send Queue the invoice for sending by email.
     * @return stdClass|null Invoice record, null if none was issued.
     */
    public static function issue_invoice(stdClass $event, stdClass $registration, bool $send = true): ?stdClass {
        if (($registration->role ?? '') === registration_manager::ROLE_SPEAKER) {
            return null;
        }
        if (!$event->paid || !self::has_address($registration) || !issuer::is_complete()) {
            return null;
        }
        if (invoice_manager::get_current((int) $event->id, (int) $registration->userid)) {
            return null;
        }
        $context = \context_course::instance($event->courseid);
        try {
            $invoice = invoice_manager::create($event, $context, (int) $registration->userid, self::recipient($registration));
        } catch (\moodle_exception $e) {
            debugging('Invoice for registration ' . $registration->id . ' not issued: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return null;
        }
        if ($send) {
            delivery::queue($context, [(int) $invoice->id]);
        }
        return $invoice;
    }

    /**
     * Cancels the open invoice of a cancelled registration. Paid invoices stay for a refund.
     *
     * @param stdClass $event Event record.
     * @param int $userid Participant.
     * @return string none, cancelled or paid.
     */
    public static function cancel_invoice(stdClass $event, int $userid): string {
        $invoice = invoice_manager::get_current((int) $event->id, $userid);
        if (!$invoice) {
            return 'none';
        }
        if (payment_manager::get((int) $event->id, $userid)) {
            return 'paid';
        }
        invoice_manager::cancel($invoice, \context_course::instance($event->courseid));
        return 'cancelled';
    }

    /**
     * Returns the current invoice and payment of a participant.
     *
     * @param stdClass $event Event record.
     * @param int $userid Participant.
     * @return stdClass invoice and payment, each null if there is none.
     */
    public static function invoice_info(stdClass $event, int $userid): stdClass {
        return (object) [
            'invoice' => invoice_manager::get_current((int) $event->id, $userid),
            'payment' => payment_manager::get((int) $event->id, $userid),
        ];
    }

    /**
     * Returns current invoice, cancelled invoices and payment of all participants at once.
     *
     * @param stdClass $event Event record.
     * @return array Objects with invoice, cancelled (list) and payment by user id.
     */
    public static function invoice_overview(stdClass $event): array {
        $result = [];
        foreach (invoice_manager::get_all((int) $event->id) as $invoice) {
            $userid = (int) $invoice->userid;
            $result[$userid] = $result[$userid] ?? (object) ['invoice' => null, 'cancelled' => [], 'payment' => null];
            if ($invoice->timecancelled) {
                $result[$userid]->cancelled[] = $invoice;
            } else if (!$result[$userid]->invoice) {
                $result[$userid]->invoice = $invoice;
            }
        }
        foreach (payment_manager::get_all((int) $event->id) as $userid => $payment) {
            $result[$userid] = $result[$userid] ?? (object) ['invoice' => null, 'cancelled' => [], 'payment' => null];
            $result[$userid]->payment = $payment;
        }
        return $result;
    }
}
