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

namespace local_eventreg\invoice;

use local_eventreg\event\invoice_cancelled;
use local_eventreg\event\invoice_created;
use stdClass;

/**
 * Issues, lists and cancels invoices.
 *
 * Every invoice keeps its own copy of recipient, service, amount and dates, so a later change of
 * the activity or of the user profile does not change an issued invoice. Invoice numbers are
 * consecutive per calendar year across the site; a site-wide lock keeps them without gaps or
 * duplicates. Invoices are never deleted: a wrong invoice is cancelled and a new one is issued.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class invoice_manager {
    /** @var string Invoice to the participant. */
    public const RECIPIENT_PERSON = 'person';

    /** @var string Invoice to a school or other organisation. */
    public const RECIPIENT_ORGANISATION = 'organisation';

    /** @var int Seconds to wait for the numbering lock. */
    private const LOCK_TIMEOUT = 10;

    /**
     * Returns the valid invoice of a user, or null if there is none.
     *
     * @param int $eventid Event id.
     * @param int $userid User id.
     * @return stdClass|null Invoice record.
     */
    public static function get_current(int $eventid, int $userid): ?stdClass {
        global $DB;

        $invoices = $DB->get_records(
            'local_eventreg_invoices',
            ['eventid' => $eventid, 'userid' => $userid, 'timecancelled' => 0],
            'id DESC',
            '*',
            0,
            1
        );
        return $invoices ? reset($invoices) : null;
    }

    /**
     * Returns an invoice of an event by id.
     *
     * @param int $eventid Event id.
     * @param int $invoiceid Invoice id.
     * @return stdClass Invoice record.
     * @throws \moodle_exception When the invoice does not belong to the activity.
     */
    public static function get(int $eventid, int $invoiceid): stdClass {
        global $DB;

        $invoice = $DB->get_record('local_eventreg_invoices', ['id' => $invoiceid, 'eventid' => $eventid]);
        if (!$invoice) {
            throw new \moodle_exception('inv:error:noinvoice', 'local_eventreg');
        }
        return $invoice;
    }

    /**
     * Returns all invoices of an event, newest first per user, cancelled ones included.
     *
     * @param int $eventid Event id.
     * @return stdClass[] Invoice records by id.
     */
    public static function get_all(int $eventid): array {
        global $DB;

        return $DB->get_records('local_eventreg_invoices', ['eventid' => $eventid], 'userid ASC, id DESC');
    }

    /**
     * Issues an invoice to a user.
     *
     * @param stdClass $event Event record.
     * @param \context $context Course context.
     * @param int $userid Participant.
     * @param stdClass $recipient Fields recipienttype, organisation, recipientname, street, postcode, city, reference.
     * @return stdClass New invoice record.
     * @throws \moodle_exception When the user already has a valid invoice, the issuer settings are
     *         incomplete or no invoice number could be reserved.
     */
    public static function create(stdClass $event, \context $context, int $userid, stdClass $recipient): stdClass {
        global $DB;

        if (!issuer::is_complete()) {
            throw new \moodle_exception('inv:error:issuermissing', 'local_eventreg');
        }
        if (self::get_current((int) $event->id, $userid)) {
            throw new \moodle_exception('inv:error:alreadyissued', 'local_eventreg');
        }

        $user = \core_user::get_user($userid, '*', MUST_EXIST);
        $course = get_course((int) $event->courseid);
        $now = time();
        $organisation = $recipient->recipienttype === self::RECIPIENT_ORGANISATION;
        $invoice = (object) [
            'eventid' => (int) $event->id,
            'userid' => $userid,
            'recipienttype' => $organisation ? self::RECIPIENT_ORGANISATION : self::RECIPIENT_PERSON,
            'organisation' => $organisation ? trim($recipient->organisation) : '',
            'recipientname' => trim($recipient->recipientname),
            'street' => trim($recipient->street),
            'postcode' => trim($recipient->postcode),
            'city' => trim($recipient->city),
            'reference' => trim($recipient->reference ?? ''),
            'participantname' => fullname($user),
            'coursename' => format_string($course->fullname, true, ['context' => $context, 'escape' => false]),
            'itemtext' => trim((string) $event->itemtext) !== '' ? $event->itemtext : get_string('invoiceitem', 'local_eventreg'),
            'amount' => $event->price,
            'servicedate' => (int) $event->eventstart,
            'timedue' => $now + max(0, (int) $event->paymentdays) * DAYSECS,
            'timecreated' => $now,
            'timecancelled' => 0,
            'cancelledby' => 0,
        ];

        $lock = \core\lock\lock_config::get_lock_factory('local_eventreg')->get_lock('invoicenumber', self::LOCK_TIMEOUT);
        if (!$lock) {
            throw new \moodle_exception('inv:error:numberlock', 'local_eventreg');
        }
        try {
            $invoice->numberyear = (int) date('Y', $now);
            $invoice->numbersequence = self::next_sequence($invoice->numberyear);
            $invoice->number = self::format_number(issuer::get()->numberprefix, $invoice->numberyear, $invoice->numbersequence);
            $invoice->id = $DB->insert_record('local_eventreg_invoices', $invoice);
        } finally {
            $lock->release();
        }

        invoice_created::create([
            'objectid' => $invoice->id,
            'context' => $context,
            'relateduserid' => $userid,
            'other' => ['number' => $invoice->number],
        ])->trigger();
        return $invoice;
    }

    /**
     * Cancels an invoice. The record stays, so the number is not reused.
     *
     * @param stdClass $invoice Invoice record, updated in place.
     * @param \context $context Course context.
     * @return void
     * @throws \moodle_exception When the invoice is already cancelled.
     */
    public static function cancel(stdClass $invoice, \context $context): void {
        global $DB, $USER;

        if ($invoice->timecancelled) {
            throw new \moodle_exception('inv:error:alreadycancelled', 'local_eventreg');
        }
        $invoice->timecancelled = time();
        $invoice->cancelledby = (int) $USER->id;
        $DB->update_record('local_eventreg_invoices', (object) [
            'id' => $invoice->id,
            'timecancelled' => $invoice->timecancelled,
            'cancelledby' => $invoice->cancelledby,
        ]);

        invoice_cancelled::create([
            'objectid' => $invoice->id,
            'context' => $context,
            'relateduserid' => $invoice->userid,
            'other' => ['number' => $invoice->number],
        ])->trigger();
    }

    /**
     * Builds the printed invoice number, for example RE-2026-0007.
     *
     * @param string $prefix Prefix from the site settings, may be empty.
     * @param int $year Calendar year.
     * @param int $sequence Consecutive number within the year.
     * @return string Invoice number.
     */
    public static function format_number(string $prefix, int $year, int $sequence): string {
        return $prefix . $year . '-' . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Returns the next consecutive number of a year. Must be called while holding the numbering lock.
     *
     * @param int $year Calendar year.
     * @return int Next number, starting with 1.
     */
    private static function next_sequence(int $year): int {
        global $DB;

        $max = $DB->get_field_sql(
            'SELECT MAX(numbersequence) FROM {local_eventreg_invoices} WHERE numberyear = :numberyear',
            ['numberyear' => $year]
        );
        return (int) $max + 1;
    }
}
