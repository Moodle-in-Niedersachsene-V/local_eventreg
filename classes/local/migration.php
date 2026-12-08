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
 * Takes over the data of the former plugins mod_eventinvoice and mod_participationcert.
 *
 * Settings, logos, invoices, payments and issued certificates are copied into the tables of this
 * plugin; each course with one of the activities becomes an event. Invoice numbers and certificate
 * codes stay the same, so the numbering continues without gaps. The copy can run again at any
 * time: records that were copied before are skipped. The old plugins are not changed and can be
 * uninstalled afterwards.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class migration {
    /** @var string[] Settings of mod_eventinvoice taken over with the same name. */
    private const INVOICE_SETTINGS = [
        'issuername', 'issueraddress', 'taxnumber', 'contact', 'taxnote', 'accountholder', 'bankname', 'iban', 'bic',
        'numberprefix', 'contactline',
    ];

    /**
     * Tells whether tables of the former plugins exist.
     *
     * @return bool True if there is something to take over.
     */
    public static function available(): bool {
        global $DB;
        $dbman = $DB->get_manager();
        return $dbman->table_exists('eventinvoice_invoices') || $dbman->table_exists('participationcert_issues');
    }

    /**
     * Counts the records of the former plugins that are not taken over yet.
     *
     * @return int Number of invoices, payments and certificates still to copy.
     */
    public static function pending(): int {
        global $DB;

        if (!self::available()) {
            return 0;
        }
        $dbman = $DB->get_manager();
        $count = 0;
        if ($dbman->table_exists('eventinvoice_invoices')) {
            $count += $DB->count_records_sql(
                'SELECT COUNT(1) FROM {eventinvoice_invoices} o
                  WHERE NOT EXISTS (SELECT 1 FROM {local_eventreg_invoices} n WHERE n.number = o.number)'
            );
            $count += $DB->count_records_sql(
                'SELECT COUNT(1) FROM {eventinvoice_payments} o
                   JOIN {eventinvoice} a ON a.id = o.eventinvoiceid
                  WHERE NOT EXISTS (SELECT 1 FROM {local_eventreg_payments} n
                                      JOIN {local_eventreg_events} e ON e.id = n.eventid
                                     WHERE e.courseid = a.course AND n.userid = o.userid)'
            );
        }
        if ($dbman->table_exists('participationcert_issues')) {
            $count += $DB->count_records_sql(
                'SELECT COUNT(1) FROM {participationcert_issues} o
                   JOIN {participationcert} a ON a.id = o.participationcertid
                  WHERE NOT EXISTS (SELECT 1 FROM {local_eventreg_certs} n WHERE n.code = o.code)
                    AND NOT EXISTS (SELECT 1 FROM {local_eventreg_certs} n
                                      JOIN {local_eventreg_events} e ON e.id = n.eventid
                                     WHERE e.courseid = a.course AND n.userid = o.userid)'
            );
        }
        return $count;
    }

    /**
     * Copies settings, logos, events, invoices, payments and certificates.
     *
     * @return stdClass Counters events, invoices, payments, certificates and registrations.
     */
    public static function run(): stdClass {
        global $DB;

        $result = (object) ['events' => 0, 'invoices' => 0, 'payments' => 0, 'certificates' => 0, 'registrations' => 0];
        if (!self::available()) {
            return $result;
        }
        \core_php_time_limit::raise(600);
        $dbman = $DB->get_manager();
        $transaction = $DB->start_delegated_transaction();
        if ($dbman->table_exists('eventinvoice_invoices')) {
            self::settings();
            self::invoices($result);
        }
        if ($dbman->table_exists('participationcert_issues')) {
            self::certificates($result);
        }
        $transaction->allow_commit();
        return $result;
    }

    /**
     * Takes over the issuer settings and logos where this plugin has none yet.
     *
     * @return void
     */
    private static function settings(): void {
        $old = (array) get_config('mod_eventinvoice');
        $new = (array) get_config('local_eventreg');
        foreach (self::INVOICE_SETTINGS as $name) {
            if (isset($old[$name]) && trim((string) ($new[$name] ?? '')) === '') {
                set_config($name, $old[$name], 'local_eventreg');
            }
        }
        if (isset($old['showlogo']) && !isset($new['invoiceshowlogo'])) {
            set_config('invoiceshowlogo', $old['showlogo'], 'local_eventreg');
        }
        $cert = (array) get_config('mod_participationcert');
        if (isset($cert['showlogo']) && !isset($new['certshowlogo'])) {
            set_config('certshowlogo', $cert['showlogo'], 'local_eventreg');
        }
        self::logo('mod_eventinvoice', 'invoicelogo');
        self::logo('mod_participationcert', 'certlogo');
    }

    /**
     * Copies an uploaded logo of a former plugin, unless this plugin has its own.
     *
     * @param string $component Former component.
     * @param string $filearea File area and setting name in this plugin.
     * @return void
     */
    private static function logo(string $component, string $filearea): void {
        $fs = get_file_storage();
        $contextid = \context_system::instance()->id;
        if ($fs->get_area_files($contextid, 'local_eventreg', $filearea, 0, 'id', false)) {
            return;
        }
        foreach ($fs->get_area_files($contextid, $component, 'logo', 0, 'id', false) as $file) {
            $fs->create_file_from_storedfile([
                'contextid' => $contextid,
                'component' => 'local_eventreg',
                'filearea' => $filearea,
                'itemid' => 0,
            ], $file);
            set_config($filearea, $file->get_filepath() . $file->get_filename(), 'local_eventreg');
        }
    }

    /**
     * Copies invoices and payments; each course with an invoice activity becomes an event.
     *
     * @param stdClass $result Counters, updated in place.
     * @return void
     */
    private static function invoices(stdClass $result): void {
        global $DB;

        $instances = $DB->get_records('eventinvoice', null, 'id ASC');
        $events = [];
        foreach ($instances as $instance) {
            $event = self::event((int) $instance->course, $result);
            $changes = ['id' => $event->id];
            if (!$event->paid) {
                $changes += ['paid' => 1, 'price' => $instance->amount];
            }
            if (trim((string) $event->itemtext) === '') {
                $changes['itemtext'] = $instance->itemtext;
                $changes['paymentdays'] = (int) $instance->paymentdays;
            }
            if (!$event->eventstart && $instance->servicedate) {
                $changes['eventstart'] = (int) $instance->servicedate;
            }
            if (count($changes) > 1) {
                $DB->update_record('local_eventreg_events', (object) $changes);
            }
            $events[(int) $instance->id] = self::event((int) $instance->course, $result);
        }

        $orphans = null;
        $invoices = $DB->get_recordset('eventinvoice_invoices', null, 'id ASC');
        foreach ($invoices as $invoice) {
            if ($DB->record_exists('local_eventreg_invoices', ['number' => $invoice->number])) {
                continue;
            }
            // Invoices of a deleted activity are kept with an archive event without course.
            if (!isset($events[(int) $invoice->eventinvoiceid])) {
                $orphans = $orphans ?? self::event(0, $result);
            }
            $event = $events[(int) $invoice->eventinvoiceid] ?? $orphans;
            $record = clone $invoice;
            unset($record->id, $record->eventinvoiceid);
            $record->eventid = $event->id;
            $DB->insert_record('local_eventreg_invoices', $record);
            $result->invoices++;
            if ($invoice->userid && !$invoice->timecancelled && $event->courseid) {
                self::registration($event, (int) $invoice->userid, $invoice, 0, $result);
            }
        }
        $invoices->close();

        $payments = $DB->get_recordset('eventinvoice_payments', null, 'id ASC');
        foreach ($payments as $payment) {
            $event = $events[(int) $payment->eventinvoiceid] ?? null;
            if (!$event || $DB->record_exists('local_eventreg_payments', ['eventid' => $event->id, 'userid' => $payment->userid])) {
                continue;
            }
            $record = clone $payment;
            unset($record->id, $record->eventinvoiceid);
            $record->eventid = $event->id;
            $DB->insert_record('local_eventreg_payments', $record);
            $result->payments++;
            self::registration($event, (int) $payment->userid, null, 0, $result);
        }
        $payments->close();
    }

    /**
     * Copies the settings and issued certificates of the certificate activities.
     *
     * @param stdClass $result Counters, updated in place.
     * @return void
     */
    private static function certificates(stdClass $result): void {
        global $DB;

        foreach ($DB->get_records('participationcert', null, 'id ASC') as $instance) {
            $event = self::event((int) $instance->course, $result);
            $changes = ['id' => $event->id, 'certenabled' => 1];
            if (trim((string) $event->certscope) === '' && trim((string) $event->certtopics) === '') {
                $changes += [
                    'certtitle' => $instance->certtitle,
                    'certscope' => $instance->scope,
                    'certtopics' => $instance->topics,
                    'certtopicsformat' => (int) $instance->topicsformat,
                    'certemail' => (int) $instance->emailcertificate,
                ];
            }
            // The date of the certificate counts: it also holds the last day of an event over several days.
            if (!empty($instance->eventstart) && (!$event->eventstart || !$event->eventend)) {
                $changes['eventstart'] = (int) $instance->eventstart;
                if (!empty($instance->eventend) && (int) $instance->eventend > (int) $instance->eventstart) {
                    $changes['eventend'] = (int) $instance->eventend;
                }
            }
            $DB->update_record('local_eventreg_events', (object) $changes);
            $event = self::event((int) $instance->course, $result);

            $issues = $DB->get_records('participationcert_issues', ['participationcertid' => $instance->id], 'id ASC');
            foreach ($issues as $issue) {
                if (
                    $DB->record_exists('local_eventreg_certs', ['code' => $issue->code])
                        || $DB->record_exists('local_eventreg_certs', ['eventid' => $event->id, 'userid' => $issue->userid])
                ) {
                    continue;
                }
                $DB->insert_record('local_eventreg_certs', (object) [
                    'eventid' => $event->id,
                    'userid' => $issue->userid,
                    'code' => $issue->code,
                    'timecreated' => $issue->timecreated,
                    'timeemailed' => $issue->timeemailed,
                ]);
                $result->certificates++;
                self::registration($event, (int) $issue->userid, null, (int) $issue->timecreated, $result);
            }
        }
    }

    /**
     * Returns the event of a course and creates a closed, hidden one if there is none.
     *
     * @param int $courseid Course id, 0 for the archive of invoices without course.
     * @param stdClass $result Counters, updated in place.
     * @return stdClass Event record.
     */
    private static function event(int $courseid, stdClass $result): stdClass {
        global $DB;

        $event = $DB->get_record('local_eventreg_events', ['courseid' => $courseid]);
        if ($event) {
            return $event;
        }
        $now = time();
        $event = (object) [
            'courseid' => $courseid,
            'visible' => 0,
            'regopen' => 0,
            'regstart' => 0,
            'regend' => 0,
            'unregend' => 0,
            'maxseats' => 0,
            'waitlist' => 0,
            'groupid' => 0,
            'roleid' => 0,
            'eventstart' => 0,
            'eventend' => 0,
            'location' => '',
            'format' => '',
            'paid' => 0,
            'price' => 0,
            'itemtext' => '',
            'paymentdays' => 14,
            'certenabled' => 0,
            'certtitle' => '',
            'certscope' => '',
            'certtopics' => '',
            'certtopicsformat' => FORMAT_HTML,
            'certemail' => 0,
            'timearchived' => 0,
            'speakertitle' => '',
            'timecreated' => $now,
            'timemodified' => $now,
            'usermodified' => 0,
        ];
        $event->id = $DB->insert_record('local_eventreg_events', $event);
        $result->events++;
        return $event;
    }

    /**
     * Adds a registration for a participant of a former activity, without enrolment or message.
     *
     * @param stdClass $event Event record.
     * @param int $userid User id.
     * @param stdClass|null $invoice Invoice with the address, if any.
     * @param int $attended Time of attendance (the date of an issued certificate), 0 if unknown.
     * @param stdClass $result Counters, updated in place.
     * @return void
     */
    private static function registration(stdClass $event, int $userid, ?stdClass $invoice, int $attended, stdClass $result): void {
        global $DB;

        // A certificate of the former activity proves the attendance on the day of the event.
        if ($attended && $event->eventstart) {
            $attended = (int) $event->eventstart;
        }
        $existing = $DB->get_record('local_eventreg_regs', ['eventid' => $event->id, 'userid' => $userid]);
        if ($existing) {
            if ($attended && !$existing->attended) {
                $DB->set_field('local_eventreg_regs', 'attended', $attended, ['id' => $existing->id]);
            }
            return;
        }
        if (!$DB->record_exists('user', ['id' => $userid, 'deleted' => 0])) {
            return;
        }
        $now = time();
        $DB->insert_record('local_eventreg_regs', (object) [
            'eventid' => $event->id,
            'userid' => $userid,
            'status' => registration_manager::STATUS_REGISTERED,
            'note' => '',
            'recipienttype' => $invoice->recipienttype ?? '',
            'organisation' => $invoice->organisation ?? '',
            'recipientname' => $invoice->recipientname ?? '',
            'street' => $invoice->street ?? '',
            'postcode' => $invoice->postcode ?? '',
            'city' => $invoice->city ?? '',
            'reference' => \core_text::substr((string) ($invoice->reference ?? ''), 0, 100),
            'attended' => $attended,
            'attendedby' => 0,
            'timecreated' => (int) ($invoice->timecreated ?? (self::enrolment_time((int) $event->courseid, $userid) ?: $now)),
            'timemodified' => $now,
            'timecancelled' => 0,
        ]);
        $result->registrations++;
    }

    /**
     * Returns when the user was first enrolled in the course.
     *
     * @param int $courseid Course id.
     * @param int $userid User id.
     * @return int Time of the first enrolment, 0 if unknown.
     */
    public static function enrolment_time(int $courseid, int $userid): int {
        global $DB;
        return (int) $DB->get_field_sql(
            'SELECT MIN(ue.timecreated)
               FROM {user_enrolments} ue
               JOIN {enrol} e ON e.id = ue.enrolid
              WHERE e.courseid = :courseid AND ue.userid = :userid AND ue.timecreated > 0',
            ['courseid' => $courseid, 'userid' => $userid]
        );
    }

    /**
     * Corrects the dates of registrations taken over from mod_participationcert.
     *
     * The former activity only knew the date of the certificate. Attendance is set to the day of the
     * event and the registration date to the first enrolment in the course. Attendance confirmed by
     * organisers (attendedby set) is not touched.
     *
     * @return int Number of corrected registrations.
     */
    public static function fix_dates(): int {
        global $DB;

        $records = $DB->get_records_sql(
            'SELECT r.id, r.userid, r.attended, r.timecreated, e.courseid, e.eventstart
               FROM {local_eventreg_regs} r
               JOIN {local_eventreg_events} e ON e.id = r.eventid
              WHERE r.attended > 0 AND r.attendedby = 0 AND e.eventstart > 0'
        );
        $fixed = 0;
        foreach ($records as $record) {
            $update = (object) ['id' => $record->id];
            if ((int) $record->attended !== (int) $record->eventstart) {
                $update->attended = (int) $record->eventstart;
            }
            if ((int) $record->timecreated > (int) $record->eventstart) {
                $enrolled = self::enrolment_time((int) $record->courseid, (int) $record->userid);
                if ($enrolled && $enrolled < (int) $record->timecreated) {
                    $update->timecreated = $enrolled;
                }
            }
            if (count((array) $update) > 1) {
                $DB->update_record('local_eventreg_regs', $update);
                $fixed++;
            }
        }
        return $fixed;
    }
}
