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

use local_eventreg\event\payment_updated;
use stdClass;

/**
 * Records which participants have paid the fee.
 *
 * Payments are kept independently of invoices: a participant may pay before requesting an invoice.
 * The invoice then states that the amount has been received instead of asking for a transfer.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class payment_manager {
    /**
     * Returns the payment of a user, or null if no payment is recorded.
     *
     * @param int $eventid Event id.
     * @param int $userid User id.
     * @return stdClass|null Payment record.
     */
    public static function get(int $eventid, int $userid): ?stdClass {
        global $DB;

        $payment = $DB->get_record('local_eventreg_payments', ['eventid' => $eventid, 'userid' => $userid]);
        return $payment ?: null;
    }

    /**
     * Returns all recorded payments of an event.
     *
     * @param int $eventid Event id.
     * @return stdClass[] Payment records by user id.
     */
    public static function get_all(int $eventid): array {
        global $DB;

        $payments = [];
        foreach ($DB->get_records('local_eventreg_payments', ['eventid' => $eventid]) as $payment) {
            $payments[(int) $payment->userid] = $payment;
        }
        return $payments;
    }

    /**
     * Records the payment of users on the given date; an existing date is replaced.
     *
     * @param stdClass $event Event record.
     * @param \context $context Course context.
     * @param int[] $userids Users who paid.
     * @param int $timepaid Date of payment.
     * @return int Number of users changed.
     */
    public static function mark_paid(stdClass $event, \context $context, array $userids, int $timepaid): int {
        global $DB, $USER;

        $changed = 0;
        foreach (array_unique(array_map('intval', $userids)) as $userid) {
            $record = (object) [
                'timepaid' => $timepaid,
                'usermodified' => (int) $USER->id,
                'timemodified' => time(),
            ];
            $existing = self::get((int) $event->id, $userid);
            if ($existing) {
                $record->id = $existing->id;
                $DB->update_record('local_eventreg_payments', $record);
            } else {
                $record->eventid = (int) $event->id;
                $record->userid = $userid;
                $DB->insert_record('local_eventreg_payments', $record);
            }
            self::trigger($event, $context, $userid, true);
            $changed++;
        }
        return $changed;
    }

    /**
     * Removes the recorded payment of users.
     *
     * @param stdClass $event Event record.
     * @param \context $context Course context.
     * @param int[] $userids Users whose payment is removed.
     * @return int Number of users changed.
     */
    public static function mark_unpaid(stdClass $event, \context $context, array $userids): int {
        global $DB;

        $changed = 0;
        foreach (array_unique(array_map('intval', $userids)) as $userid) {
            if (!self::get((int) $event->id, $userid)) {
                continue;
            }
            $DB->delete_records('local_eventreg_payments', ['eventid' => $event->id, 'userid' => $userid]);
            self::trigger($event, $context, $userid, false);
            $changed++;
        }
        return $changed;
    }

    /**
     * Raises the event for a changed payment status.
     *
     * @param stdClass $event Event record.
     * @param \context $context Course context.
     * @param int $userid Participant.
     * @param bool $paid New status.
     * @return void
     */
    private static function trigger(stdClass $event, \context $context, int $userid, bool $paid): void {
        payment_updated::create([
            'objectid' => $event->id,
            'context' => $context,
            'relateduserid' => $userid,
            'other' => ['paid' => $paid],
        ])->trigger();
    }
}
