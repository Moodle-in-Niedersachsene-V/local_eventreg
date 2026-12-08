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

use stdClass;

/**
 * Registrations: enrolment, group, waiting list, cancellation and invoice.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class registration_manager {
    /** @var string Registered and enrolled in the course. */
    public const STATUS_REGISTERED = 'registered';

    /** @var string On the waiting list. */
    public const STATUS_WAITLIST = 'waitlist';

    /** @var string Cancelled by the participant or the organisers. */
    public const STATUS_CANCELLED = 'cancelled';

    /** @var string Role of an ordinary participant. */
    public const ROLE_PARTICIPANT = 'participant';

    /** @var string Role of a speaker: no seat, no invoice, own group and certificate. */
    public const ROLE_SPEAKER = 'speaker';

    /** @var string Signed up with a new account that is not confirmed yet; a seat is reserved for some hours. */
    public const STATUS_PENDING = 'pending';

    /** @var string Signed up with a new account that is not confirmed yet; no seat is reserved. */
    public const STATUS_PENDINGWAIT = 'pendingwait';

    /**
     * Returns the registration of a user, or null.
     *
     * @param int $eventid Event id.
     * @param int $userid User id.
     * @return stdClass|null Registration record.
     */
    public static function get(int $eventid, int $userid): ?stdClass {
        global $DB;
        return $DB->get_record('local_eventreg_regs', ['eventid' => $eventid, 'userid' => $userid]) ?: null;
    }

    /**
     * Returns the number of registered participants.
     *
     * @param int $eventid Event id.
     * @return int Number.
     */
    public static function count_registered(int $eventid): int {
        global $DB;
        // Seats reserved for new accounts that wait for the confirmation by email count as taken.
        return $DB->count_records_select(
            'local_eventreg_regs',
            'eventid = :eventid AND role <> :speaker AND (status = :registered OR (status = :pending AND timecreated > :since))',
            [
                'eventid' => $eventid,
                'speaker' => self::ROLE_SPEAKER,
                'registered' => self::STATUS_REGISTERED,
                'pending' => self::STATUS_PENDING,
                'since' => time() - self::pending_seconds(),
            ]
        );
    }

    /**
     * Returns how long a seat stays reserved for a new account until it is confirmed.
     *
     * @return int Seconds.
     */
    public static function pending_seconds(): int {
        $hours = (int) get_config('local_eventreg', 'pendinghours');
        return ($hours > 0 ? $hours : 24) * HOURSECS;
    }

    /**
     * Returns the waiting list in order.
     *
     * @param int $eventid Event id.
     * @return stdClass[] Registration records.
     */
    public static function waitlist(int $eventid): array {
        global $DB;
        return $DB->get_records(
            'local_eventreg_regs',
            ['eventid' => $eventid, 'status' => self::STATUS_WAITLIST],
            'timecreated ASC, id ASC'
        );
    }

    /**
     * Returns the place on the waiting list, counted from 1.
     *
     * @param stdClass $registration Registration on the waiting list.
     * @return int Place.
     */
    public static function waitlist_position(stdClass $registration): int {
        $position = 1;
        foreach (self::waitlist((int) $registration->eventid) as $entry) {
            if ((int) $entry->id === (int) $registration->id) {
                return $position;
            }
            $position++;
        }
        return 0;
    }

    /**
     * Tells whether a seat is free.
     *
     * @param stdClass $event Event record.
     * @return bool True if a participant can be enrolled.
     */
    public static function has_free_seat(stdClass $event): bool {
        return !$event->maxseats || self::count_registered((int) $event->id) < $event->maxseats;
    }

    /**
     * Registers a user: enrols in the course and the group, or puts on the waiting list.
     *
     * @param stdClass $event Event record.
     * @param int $userid User id.
     * @param stdClass $data Note and invoice address from the form.
     * @return stdClass Registration record with its status.
     * @throws \moodle_exception When the registration is closed, the user is registered or the event is booked out.
     */
    public static function register(stdClass $event, int $userid, stdClass $data): stdClass {
        global $DB;

        if (!event_manager::is_open($event, time())) {
            throw new \moodle_exception('error:closed', 'local_eventreg');
        }
        $lock = self::lock($event);
        try {
            $existing = self::get((int) $event->id, $userid);
            if ($existing && $existing->status !== self::STATUS_CANCELLED) {
                throw new \moodle_exception('error:alreadyregistered', 'local_eventreg');
            }
            if (self::has_free_seat($event)) {
                $status = self::STATUS_REGISTERED;
            } else if ($event->waitlist) {
                $status = self::STATUS_WAITLIST;
            } else {
                throw new \moodle_exception('error:full', 'local_eventreg');
            }

            $now = time();
            $record = (object) array_merge((array) self::address_fields($event, $data), [
                'eventid' => (int) $event->id,
                'userid' => $userid,
                'status' => $status,
                'role' => self::ROLE_PARTICIPANT,
                'contributions' => null,
                'note' => self::clean($data->note ?? ''),
                'attended' => 0,
                'attendedby' => 0,
                'timecreated' => $now,
                'timemodified' => $now,
                'timecancelled' => 0,
            ]);
            if ($existing) {
                $record->id = $existing->id;
                $DB->update_record('local_eventreg_regs', $record);
            } else {
                $record->id = $DB->insert_record('local_eventreg_regs', $record);
            }
            if ($status === self::STATUS_REGISTERED) {
                self::enrol($event, $userid);
            }
        } finally {
            $lock->release();
        }

        if ($record->status === self::STATUS_REGISTERED) {
            billing::issue_invoice($event, $record);
        }
        self::notify($event, $record, $record->status === self::STATUS_REGISTERED ? 'registered' : 'waitlisted');
        \local_eventreg\event\registration_created::create([
            'context' => \context_course::instance($event->courseid),
            'objectid' => $record->id,
            'relateduserid' => $userid,
            'other' => ['status' => $record->status],
        ])->trigger();
        return $record;
    }

    /**
     * Adds a speaker, or turns an existing registration into one.
     *
     * Speakers take no seat and get no invoice; an open invoice of a former participant is
     * cancelled. They are enrolled and put into the group of the speakers.
     *
     * @param stdClass $event Event record.
     * @param int $userid User id.
     * @param string $contributions Talks and workshops, one per line.
     * @return stdClass Registration record.
     */
    public static function add_speaker(stdClass $event, int $userid, string $contributions): stdClass {
        global $DB;

        $now = time();
        $existing = self::get((int) $event->id, $userid);
        $wasparticipant = $existing && $existing->role !== self::ROLE_SPEAKER
            && $existing->status === self::STATUS_REGISTERED;
        $record = $existing ?: (object) [
            'eventid' => (int) $event->id,
            'userid' => $userid,
            'note' => '',
            'recipienttype' => '',
            'organisation' => '',
            'recipientname' => '',
            'street' => '',
            'postcode' => '',
            'city' => '',
            'reference' => '',
            'attended' => 0,
            'attendedby' => 0,
            'timecreated' => $now,
            'timecancelled' => 0,
        ];
        $record->status = self::STATUS_REGISTERED;
        $record->role = self::ROLE_SPEAKER;
        $record->contributions = self::clean_contributions($contributions);
        $record->timemodified = $now;
        $record->timecancelled = 0;
        if ($existing) {
            $DB->update_record('local_eventreg_regs', $record);
        } else {
            $record->id = $DB->insert_record('local_eventreg_regs', $record);
        }
        self::enrol($event, $userid, true);
        billing::cancel_invoice($event, $userid);
        if ($wasparticipant) {
            // The seat of the former participant is free now.
            self::promote_waitlist($event);
        }
        self::queue_speaker_certificates($event, [$userid]);
        \local_eventreg\event\registration_created::create([
            'context' => \context_course::instance($event->courseid),
            'objectid' => $record->id,
            'relateduserid' => $userid,
            'other' => ['status' => $record->status],
        ])->trigger();
        return $record;
    }

    /**
     * Turns a speaker back into a participant, or changes the contributions of a speaker.
     *
     * @param stdClass $event Event record.
     * @param stdClass $registration Registration record, updated in place.
     * @param string $role New role.
     * @param string $contributions Talks and workshops, one per line.
     * @return void
     */
    public static function set_role(stdClass $event, stdClass $registration, string $role, string $contributions): void {
        global $DB;

        if ($role === self::ROLE_SPEAKER) {
            if ($registration->role !== self::ROLE_SPEAKER || $registration->status !== self::STATUS_REGISTERED) {
                self::add_speaker($event, (int) $registration->userid, $contributions);
                foreach ((array) self::get((int) $event->id, (int) $registration->userid) as $field => $value) {
                    $registration->$field = $value;
                }
                return;
            }
            $registration->contributions = self::clean_contributions($contributions);
        } else {
            if ($registration->role === self::ROLE_SPEAKER && $registration->status === self::STATUS_REGISTERED) {
                self::enrol($event, (int) $registration->userid, false);
            }
            $registration->role = self::ROLE_PARTICIPANT;
        }
        $registration->timemodified = time();
        $DB->update_record('local_eventreg_regs', $registration);
    }

    /**
     * Queues the certificates of speakers for the day of the event, if the event sends certificates.
     *
     * @param stdClass $event Event record.
     * @param int[] $userids Speakers, empty for all speakers of the event.
     * @return void
     */
    public static function queue_speaker_certificates(stdClass $event, array $userids = []): void {
        global $DB;

        if (empty($event->certenabled) || empty($event->certemail) || !$event->eventstart) {
            return;
        }
        if (!$userids) {
            $userids = $DB->get_fieldset_select(
                'local_eventreg_regs',
                'userid',
                'eventid = :eventid AND role = :speaker AND status = :registered',
                ['eventid' => $event->id, 'speaker' => self::ROLE_SPEAKER, 'registered' => self::STATUS_REGISTERED]
            );
        }
        if ($userids) {
            $runtime = max(time(), usergetmidnight((int) $event->eventstart));
            \local_eventreg\task\send_certificates::queue((int) $event->id, $userids, false, $runtime);
        }
    }

    /**
     * Cleans the contributions of a speaker: plain text, one per line, without empty lines.
     *
     * @param string $contributions Input.
     * @return string Cleaned text.
     */
    public static function clean_contributions(string $contributions): string {
        $lines = preg_split('/\R/u', $contributions) ?: [];
        $lines = array_filter(array_map(fn($line) => \core_text::substr(self::clean($line), 0, 255), $lines), 'strlen');
        return implode("\n", array_slice($lines, 0, 20));
    }

    /**
     * Stores the registration of a new account that still has to be confirmed by email.
     *
     * A seat is reserved for some hours if one is free; otherwise the registration goes to the
     * waiting list once the account is confirmed. Nothing is enrolled, invoiced or sent yet.
     *
     * @param stdClass $event Event record.
     * @param int $userid New, unconfirmed user.
     * @param stdClass $data Note and invoice address from the sign-up form.
     * @return stdClass Registration record.
     * @throws \moodle_exception When the registration is closed or the event is booked out.
     */
    public static function create_pending(stdClass $event, int $userid, stdClass $data): stdClass {
        global $DB;

        if (!event_manager::is_open($event, time())) {
            throw new \moodle_exception('error:closed', 'local_eventreg');
        }
        $lock = self::lock($event);
        try {
            if (self::has_free_seat($event)) {
                $status = self::STATUS_PENDING;
            } else if ($event->waitlist) {
                $status = self::STATUS_PENDINGWAIT;
            } else {
                throw new \moodle_exception('error:full', 'local_eventreg');
            }
            $now = time();
            $record = (object) array_merge((array) self::address_fields($event, $data), [
                'eventid' => (int) $event->id,
                'userid' => $userid,
                'status' => $status,
                'role' => self::ROLE_PARTICIPANT,
                'contributions' => null,
                'note' => self::clean($data->note ?? ''),
                'attended' => 0,
                'attendedby' => 0,
                'timecreated' => $now,
                'timemodified' => $now,
                'timecancelled' => 0,
            ]);
            $record->id = $DB->insert_record('local_eventreg_regs', $record);
        } finally {
            $lock->release();
        }
        if ($status === self::STATUS_PENDING) {
            \local_eventreg\task\expire_pending::queue((int) $event->id, $now + self::pending_seconds() + MINSECS);
        }
        \local_eventreg\event\registration_created::create([
            'context' => \context_course::instance($event->courseid),
            'objectid' => $record->id,
            'relateduserid' => $userid,
            'other' => ['status' => $status],
        ])->trigger();
        return $record;
    }

    /**
     * Completes the registrations of a user whose account was confirmed and who logged in.
     *
     * A reserved seat is taken; otherwise the participant is registered if a seat is free and nobody
     * waits, or put on the waiting list. Without waiting list and seat, the registration is cancelled.
     *
     * @param int $userid User id.
     * @return int Number of completed registrations.
     */
    public static function confirm_pending(int $userid): int {
        global $DB;

        [$insql, $params] = $DB->get_in_or_equal([self::STATUS_PENDING, self::STATUS_PENDINGWAIT], SQL_PARAMS_NAMED);
        $params['userid'] = $userid;
        $records = $DB->get_records_select('local_eventreg_regs', "userid = :userid AND status {$insql}", $params);
        $done = 0;
        foreach ($records as $registration) {
            $event = $DB->get_record('local_eventreg_events', ['id' => $registration->eventid]);
            if (!$event || !$DB->record_exists('course', ['id' => $event->courseid])) {
                continue;
            }
            $lock = self::lock($event);
            try {
                $reserved = $registration->status === self::STATUS_PENDING
                    && (int) $registration->timecreated > time() - self::pending_seconds();
                // The own reservation must not block itself.
                $registration->status = self::STATUS_PENDINGWAIT;
                $DB->update_record('local_eventreg_regs', $registration);
                if ($reserved || (self::has_free_seat($event) && !self::waitlist((int) $event->id))) {
                    $registration->status = self::STATUS_REGISTERED;
                } else if ($event->waitlist) {
                    $registration->status = self::STATUS_WAITLIST;
                } else {
                    $registration->status = self::STATUS_CANCELLED;
                    $registration->timecancelled = time();
                }
                $registration->timemodified = time();
                $DB->update_record('local_eventreg_regs', $registration);
                if ($registration->status === self::STATUS_REGISTERED) {
                    self::enrol($event, $userid);
                }
            } finally {
                $lock->release();
            }
            if ($registration->status === self::STATUS_REGISTERED) {
                billing::issue_invoice($event, $registration);
                self::notify($event, $registration, 'registered');
            } else if ($registration->status === self::STATUS_WAITLIST) {
                self::notify($event, $registration, 'waitlisted');
            } else {
                self::notify($event, $registration, 'full');
            }
            $done++;
        }
        return $done;
    }

    /**
     * Releases seats reserved for accounts that were not confirmed in time.
     *
     * The registrations stay and go to the waiting list once the account is confirmed after all.
     *
     * @param stdClass $event Event record.
     * @return int Number of released seats.
     */
    public static function expire_pending(stdClass $event): int {
        global $DB;

        $released = $DB->count_records_select(
            'local_eventreg_regs',
            'eventid = :eventid AND status = :pending AND timecreated <= :since',
            ['eventid' => $event->id, 'pending' => self::STATUS_PENDING, 'since' => time() - self::pending_seconds()]
        );
        if ($released) {
            $DB->set_field_select(
                'local_eventreg_regs',
                'status',
                self::STATUS_PENDINGWAIT,
                'eventid = :eventid AND status = :pending AND timecreated <= :since',
                ['eventid' => $event->id, 'pending' => self::STATUS_PENDING, 'since' => time() - self::pending_seconds()]
            );
            self::promote_waitlist($event);
        }
        return $released;
    }

    /**
     * Removes the unconfirmed registrations of a deleted user and frees reserved seats.
     *
     * @param int $userid Deleted user.
     * @return void
     */
    public static function delete_pending_of_user(int $userid): void {
        global $DB;

        [$insql, $params] = $DB->get_in_or_equal([self::STATUS_PENDING, self::STATUS_PENDINGWAIT], SQL_PARAMS_NAMED);
        $params['userid'] = $userid;
        $eventids = $DB->get_fieldset_select('local_eventreg_regs', 'eventid', "userid = :userid AND status {$insql}", $params);
        $DB->delete_records_select('local_eventreg_regs', "userid = :userid AND status {$insql}", $params);
        foreach (array_unique($eventids) as $eventid) {
            $event = $DB->get_record('local_eventreg_events', ['id' => $eventid]);
            if ($event && $DB->record_exists('course', ['id' => $event->courseid])) {
                self::promote_waitlist($event);
            }
        }
    }

    /**
     * Cancels a registration: unenrols, cancels an open invoice and lets the waiting list move up.
     *
     * @param stdClass $event Event record.
     * @param stdClass $registration Registration record.
     * @param bool $unenrol Remove the enrolment; false when Moodle has removed it already.
     * @return string What happened with the invoice: none, cancelled or paid.
     */
    public static function cancel(stdClass $event, stdClass $registration, bool $unenrol = true): string {
        global $DB;

        if ($registration->status === self::STATUS_CANCELLED) {
            return 'none';
        }
        $wasregistered = $registration->status === self::STATUS_REGISTERED;
        $wasreserved = $registration->status === self::STATUS_PENDING;
        $registration->status = self::STATUS_CANCELLED;
        $registration->timecancelled = time();
        $registration->timemodified = time();
        // The status is saved first, so the observer of the unenrolment finds nothing to do.
        $DB->update_record('local_eventreg_regs', $registration);

        $invoice = 'none';
        if ($wasregistered) {
            if ($unenrol) {
                self::unenrol($event, (int) $registration->userid);
            }
            $invoice = billing::cancel_invoice($event, (int) $registration->userid);
        }
        self::notify($event, $registration, 'cancelled');
        \local_eventreg\event\registration_cancelled::create([
            'context' => \context_course::instance($event->courseid),
            'objectid' => $registration->id,
            'relateduserid' => $registration->userid,
            'other' => ['invoice' => $invoice],
        ])->trigger();

        if ($wasregistered || $wasreserved) {
            self::promote_waitlist($event);
        }
        return $invoice;
    }

    /**
     * Moves participants up from the waiting list while seats are free.
     *
     * @param stdClass $event Event record.
     * @return int Number of participants moved up.
     */
    public static function promote_waitlist(stdClass $event): int {
        global $DB;

        $promoted = [];
        $lock = self::lock($event);
        try {
            foreach (self::waitlist((int) $event->id) as $registration) {
                if (!self::has_free_seat($event)) {
                    break;
                }
                $registration->status = self::STATUS_REGISTERED;
                $registration->timemodified = time();
                $DB->update_record('local_eventreg_regs', $registration);
                self::enrol($event, (int) $registration->userid);
                $promoted[] = $registration;
            }
        } finally {
            $lock->release();
        }
        foreach ($promoted as $registration) {
            billing::issue_invoice($event, $registration);
            self::notify($event, $registration, 'promoted');
        }
        return count($promoted);
    }

    /**
     * Moves chosen participants up from the waiting list, also beyond the number of seats.
     *
     * @param stdClass $event Event record.
     * @param int[] $userids Participants on the waiting list.
     * @return int Number of participants moved up.
     */
    public static function admit(stdClass $event, array $userids): int {
        global $DB;

        $admitted = [];
        $lock = self::lock($event);
        try {
            foreach (array_unique(array_map('intval', $userids)) as $userid) {
                $registration = self::get((int) $event->id, $userid);
                if (!$registration || $registration->status !== self::STATUS_WAITLIST) {
                    continue;
                }
                $registration->status = self::STATUS_REGISTERED;
                $registration->timemodified = time();
                $DB->update_record('local_eventreg_regs', $registration);
                self::enrol($event, $userid);
                $admitted[] = $registration;
            }
        } finally {
            $lock->release();
        }
        foreach ($admitted as $registration) {
            billing::issue_invoice($event, $registration);
            self::notify($event, $registration, 'promoted');
        }
        return count($admitted);
    }

    /**
     * Registers a participant from the import: no deadline or seat check, no message.
     *
     * A cancelled registration is reused; an active one stays as it is.
     *
     * @param stdClass $event Event record.
     * @param int $userid User id.
     * @param stdClass $address Invoice address.
     * @return stdClass Registration record.
     */
    public static function import(stdClass $event, int $userid, stdClass $address): stdClass {
        global $DB;

        $existing = self::get((int) $event->id, $userid);
        if ($existing && $existing->status !== self::STATUS_CANCELLED) {
            return $existing;
        }
        $now = time();
        $record = (object) array_merge((array) self::address_fields($event, $address), [
            'eventid' => (int) $event->id,
            'userid' => $userid,
            'status' => self::STATUS_REGISTERED,
            'role' => self::ROLE_PARTICIPANT,
            'contributions' => null,
            'note' => '',
            'attended' => 0,
            'attendedby' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
            'timecancelled' => 0,
        ]);
        if ($existing) {
            $record->id = $existing->id;
            $DB->update_record('local_eventreg_regs', $record);
        } else {
            $record->id = $DB->insert_record('local_eventreg_regs', $record);
        }
        self::enrol($event, $userid);
        \local_eventreg\event\registration_created::create([
            'context' => \context_course::instance($event->courseid),
            'objectid' => $record->id,
            'relateduserid' => $userid,
            'other' => ['status' => $record->status],
        ])->trigger();
        return $record;
    }

    /**
     * Changes the invoice address and the note of a registration; issued invoices stay unchanged.
     *
     * @param stdClass $event Event record.
     * @param stdClass $registration Registration record, updated in place.
     * @param stdClass $address Invoice address, optionally with note.
     * @return void
     */
    public static function update_address(stdClass $event, stdClass $registration, stdClass $address): void {
        global $DB;

        foreach ((array) self::address_fields($event, $address) as $field => $value) {
            $registration->$field = $value;
        }
        if (isset($address->note)) {
            $registration->note = self::clean($address->note);
        }
        $registration->timemodified = time();
        $DB->update_record('local_eventreg_regs', $registration);
    }

    /**
     * Stores the school or organisation in the profile field "Institution" of the user.
     *
     * @param int $userid User id.
     * @param string $institution School or organisation.
     * @return void
     */
    public static function set_institution(int $userid, string $institution): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/user/lib.php');

        $institution = \core_text::substr(self::clean($institution), 0, 255);
        $user = $DB->get_record('user', ['id' => $userid, 'deleted' => 0], 'id, institution');
        if (!$user || $institution === '' || $user->institution === $institution) {
            return;
        }
        user_update_user((object) ['id' => $userid, 'institution' => $institution], false, true);
    }

    /**
     * Returns the cleaned invoice address fields; empty for events without fee.
     *
     * @param stdClass $event Event record.
     * @param stdClass $data Address data.
     * @return stdClass Fields recipienttype, organisation, recipientname, street, postcode, city and reference.
     */
    private static function address_fields(stdClass $event, stdClass $data): stdClass {
        $paid = !empty($event->paid);
        $type = $data->recipienttype ?? '';
        return (object) [
            'recipienttype' => $paid && in_array($type, ['organisation', 'person'], true) ? $type : '',
            'organisation' => $paid ? self::clean($data->organisation ?? '') : '',
            'recipientname' => $paid ? self::clean($data->recipientname ?? '') : '',
            'street' => $paid ? self::clean($data->street ?? '') : '',
            'postcode' => $paid ? \core_text::substr(self::clean($data->postcode ?? ''), 0, 20) : '',
            'city' => $paid ? self::clean($data->city ?? '') : '',
            'reference' => $paid ? \core_text::substr(self::clean($data->reference ?? ''), 0, 100) : '',
        ];
    }

    /**
     * Confirms or removes the attendance of participants; confirming is possible from the day of the event.
     *
     * @param stdClass $event Event record.
     * @param int[] $userids Participants.
     * @param bool $attended True to confirm, false to remove.
     * @return int Number of changed registrations.
     */
    public static function set_attendance(stdClass $event, array $userids, bool $attended): int {
        global $DB, $USER;

        // Confirming before the event would release certificates too early.
        if ($attended && !event_manager::attendance_open($event, time())) {
            throw new \moodle_exception('error:attendancetooearly', 'local_eventreg');
        }

        $changed = 0;
        $confirmed = [];
        foreach (array_unique(array_map('intval', $userids)) as $userid) {
            $registration = self::get((int) $event->id, $userid);
            if (!$registration || $registration->status !== self::STATUS_REGISTERED) {
                continue;
            }
            $registration->attended = $attended ? time() : 0;
            $registration->attendedby = $attended ? (int) $USER->id : 0;
            $registration->timemodified = time();
            $DB->update_record('local_eventreg_regs', $registration);
            \local_eventreg\event\attendance_updated::create([
                'context' => \context_course::instance($event->courseid),
                'objectid' => $registration->id,
                'relateduserid' => $userid,
                'other' => ['attended' => $attended],
            ])->trigger();
            $changed++;
            $confirmed[] = $userid;
        }
        if ($attended && $confirmed && !empty($event->certenabled) && !empty($event->certemail)) {
            \local_eventreg\task\send_certificates::queue((int) $event->id, $confirmed, false);
        }
        return $changed;
    }

    /**
     * Enrols a participant or speaker with the manual enrolment of the course and adds them to their group.
     *
     * @param stdClass $event Event record.
     * @param int $userid User id.
     * @param bool $speaker True to use the group of the speakers instead of the participants' group.
     * @return void
     */
    public static function enrol(stdClass $event, int $userid, bool $speaker = false): void {
        global $CFG;
        require_once($CFG->dirroot . '/group/lib.php');

        [$plugin, $instance] = self::manual_instance($event);
        $plugin->enrol_user($instance, $userid, event_manager::role($event), 0, 0, ENROL_USER_ACTIVE);
        $participants = event_manager::ensure_group($event);
        $speakers = event_manager::speaker_group($event);
        groups_add_member($speaker ? $speakers : $participants, $userid);
        groups_remove_member($speaker ? $participants : $speakers, $userid);
    }

    /**
     * Removes the enrolment of a participant made by the manual enrolment.
     *
     * @param stdClass $event Event record.
     * @param int $userid User id.
     * @return void
     */
    public static function unenrol(stdClass $event, int $userid): void {
        [$plugin, $instance] = self::manual_instance($event);
        $plugin->unenrol_user($instance, $userid);
    }

    /**
     * Returns the manual enrolment of the course, created if it is missing.
     *
     * @param stdClass $event Event record.
     * @return array [enrol plugin, instance]
     */
    private static function manual_instance(stdClass $event): array {
        global $DB;

        $plugin = enrol_get_plugin('manual');
        if (!$plugin) {
            throw new \moodle_exception('error:nomanual', 'local_eventreg');
        }
        $instance = $DB->get_record('enrol', ['courseid' => $event->courseid, 'enrol' => 'manual'], '*', IGNORE_MULTIPLE);
        if (!$instance) {
            $course = get_course((int) $event->courseid);
            $instanceid = $plugin->add_default_instance($course);
            $instance = $DB->get_record('enrol', ['id' => $instanceid], '*', MUST_EXIST);
        }
        if ((int) $instance->status !== ENROL_INSTANCE_ENABLED) {
            $plugin->update_status($instance, ENROL_INSTANCE_ENABLED);
            $instance->status = ENROL_INSTANCE_ENABLED;
        }
        return [$plugin, $instance];
    }

    /**
     * Sends the participant a message about the registration.
     *
     * @param stdClass $event Event record.
     * @param stdClass $registration Registration record.
     * @param string $kind registered, waitlisted, promoted or cancelled.
     * @return void
     */
    public static function notify(stdClass $event, stdClass $registration, string $kind): void {
        $user = \core_user::get_user((int) $registration->userid);
        if (!$user || $user->deleted) {
            return;
        }
        $course = get_course((int) $event->courseid);
        $courseurl = new \moodle_url('/course/view.php', ['id' => $course->id]);
        $a = (object) [
            'fullname' => fullname($user),
            'event' => format_string($course->fullname, true, ['context' => \context_course::instance($course->id)]),
            'date' => $event->eventstart ? userdate($event->eventstart, get_string('strftimedaydatetime', 'langconfig')) : '-',
            'url' => $courseurl->out(false),
            'overview' => (new \moodle_url('/local/eventreg/index.php'))->out(false),
            'position' => $kind === 'waitlisted' ? self::waitlist_position($registration) : 0,
        ];
        $providers = [
            'registered' => 'registration',
            'waitlisted' => 'registration',
            'promoted' => 'promoted',
            'cancelled' => 'cancelled',
            'full' => 'cancelled',
        ];

        $message = new \core\message\message();
        $message->component = 'local_eventreg';
        $message->name = $providers[$kind];
        $message->userfrom = \core_user::get_noreply_user();
        $message->userto = $user;
        $message->subject = get_string('message:' . $kind . ':subject', 'local_eventreg', $a);
        $message->fullmessage = get_string('message:' . $kind . ':body', 'local_eventreg', $a);
        $message->fullmessageformat = FORMAT_PLAIN;
        $message->fullmessagehtml = text_to_html(s($message->fullmessage), false, false, true);
        $message->smallmessage = $message->subject;
        $message->notification = 1;
        $message->courseid = (int) $course->id;
        $message->contexturl = in_array($kind, ['cancelled', 'full'], true) ? $a->overview : $a->url;
        $message->contexturlname = $a->event;
        message_send($message);
    }

    /**
     * Returns the lock of an event, so two registrations cannot take the last seat at once.
     *
     * @param stdClass $event Event record.
     * @return \core\lock\lock Lock.
     */
    private static function lock(stdClass $event): \core\lock\lock {
        $factory = \core\lock\lock_config::get_lock_factory('local_eventreg');
        $lock = $factory->get_lock('event' . (int) $event->id, 20);
        if (!$lock) {
            throw new \moodle_exception('error:busy', 'local_eventreg');
        }
        return $lock;
    }

    /**
     * Trims a text value, removes control characters and limits it to 255 characters.
     *
     * @param mixed $value Value.
     * @return string Clean text.
     */
    private static function clean($value): string {
        $value = preg_replace('/\s+/u', ' ', clean_param(trim((string) $value), PARAM_TEXT));
        return \core_text::substr($value, 0, 255);
    }
}
