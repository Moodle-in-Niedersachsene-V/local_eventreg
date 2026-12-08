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

namespace local_eventreg\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider: registrations, invoices, payments and certificates of attendance.
 *
 * All data belongs to the course context of the event. Invoices are accounting records that must be
 * retained (Art. 17 (3) (b) GDPR together with the retention periods of German tax law). A deletion
 * request therefore removes the link between the invoice and the user account, while the invoice
 * itself with the address printed on it is kept. Payments, registrations and certificates are deleted.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Describes the stored personal data.
     *
     * @param collection $collection Collection.
     * @return collection Collection.
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_eventreg_regs', [
            'userid' => 'privacy:metadata:regs:userid',
            'status' => 'privacy:metadata:regs:status',
            'role' => 'privacy:metadata:regs:role',
            'contributions' => 'privacy:metadata:regs:contributions',
            'note' => 'privacy:metadata:regs:note',
            'recipienttype' => 'privacy:metadata:regs:recipienttype',
            'organisation' => 'privacy:metadata:regs:organisation',
            'recipientname' => 'privacy:metadata:regs:recipientname',
            'street' => 'privacy:metadata:regs:street',
            'postcode' => 'privacy:metadata:regs:postcode',
            'city' => 'privacy:metadata:regs:city',
            'reference' => 'privacy:metadata:regs:reference',
            'attended' => 'privacy:metadata:regs:attended',
            'attendedby' => 'privacy:metadata:regs:attendedby',
            'timecreated' => 'privacy:metadata:regs:timecreated',
            'timecancelled' => 'privacy:metadata:regs:timecancelled',
        ], 'privacy:metadata:regs');
        $collection->add_database_table('local_eventreg_invoices', [
            'userid' => 'privacy:metadata:invoices:userid',
            'organisation' => 'privacy:metadata:regs:organisation',
            'recipientname' => 'privacy:metadata:regs:recipientname',
            'street' => 'privacy:metadata:regs:street',
            'postcode' => 'privacy:metadata:regs:postcode',
            'city' => 'privacy:metadata:regs:city',
            'reference' => 'privacy:metadata:regs:reference',
            'participantname' => 'privacy:metadata:invoices:participantname',
            'amount' => 'privacy:metadata:invoices:amount',
            'timecreated' => 'privacy:metadata:invoices:timecreated',
            'cancelledby' => 'privacy:metadata:invoices:cancelledby',
            'timeemailed' => 'privacy:metadata:invoices:timeemailed',
        ], 'privacy:metadata:invoices');
        $collection->add_database_table('local_eventreg_payments', [
            'userid' => 'privacy:metadata:payments:userid',
            'timepaid' => 'privacy:metadata:payments:timepaid',
            'usermodified' => 'privacy:metadata:payments:usermodified',
        ], 'privacy:metadata:payments');
        $collection->add_database_table('local_eventreg_certs', [
            'userid' => 'privacy:metadata:certs:userid',
            'code' => 'privacy:metadata:certs:code',
            'timecreated' => 'privacy:metadata:certs:timecreated',
            'timeemailed' => 'privacy:metadata:certs:timeemailed',
        ], 'privacy:metadata:certs');
        $collection->add_database_table('local_eventreg_events', [
            'usermodified' => 'privacy:metadata:events:usermodified',
        ], 'privacy:metadata:events');
        $collection->add_subsystem_link('core_enrol', [], 'privacy:metadata:enrol');
        $collection->add_subsystem_link('core_group', [], 'privacy:metadata:group');
        $collection->add_subsystem_link('core_message', [], 'privacy:metadata:message');
        return $collection;
    }

    /**
     * Returns the course contexts with registrations of a user.
     *
     * @param int $userid User id.
     * @return contextlist Contexts.
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $params = ['courselevel' => CONTEXT_COURSE, 'u1' => $userid, 'u2' => $userid];
        $contextlist->add_from_sql('SELECT ctx.id FROM {context} ctx
             WHERE ctx.contextlevel = :courselevel AND ctx.instanceid IN (
                   SELECT e.courseid FROM {local_eventreg_regs} r JOIN {local_eventreg_events} e ON e.id = r.eventid
                    WHERE r.userid = :u1 OR r.attendedby = :u2)', $params);
        $contextlist->add_from_sql('SELECT ctx.id FROM {context} ctx
             WHERE ctx.contextlevel = :courselevel AND ctx.instanceid IN (
                   SELECT e.courseid FROM {local_eventreg_invoices} i JOIN {local_eventreg_events} e ON e.id = i.eventid
                    WHERE i.userid = :u1 OR i.cancelledby = :u2)', $params);
        $contextlist->add_from_sql('SELECT ctx.id FROM {context} ctx
             WHERE ctx.contextlevel = :courselevel AND ctx.instanceid IN (
                   SELECT e.courseid FROM {local_eventreg_payments} p JOIN {local_eventreg_events} e ON e.id = p.eventid
                    WHERE p.userid = :u1 OR p.usermodified = :u2)', $params);
        $contextlist->add_from_sql('SELECT ctx.id FROM {context} ctx
             WHERE ctx.contextlevel = :courselevel AND ctx.instanceid IN (
                   SELECT e.courseid FROM {local_eventreg_certs} c JOIN {local_eventreg_events} e ON e.id = c.eventid
                    WHERE c.userid = :u1 OR c.userid = :u2)', $params);
        return $contextlist;
    }

    /**
     * Returns the users with registrations in a course context.
     *
     * @param userlist $userlist User list.
     * @return void
     */
    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();
        if ($context->contextlevel != CONTEXT_COURSE) {
            return;
        }
        $params = ['courseid' => $context->instanceid];
        $userlist->add_from_sql('userid', 'SELECT r.userid FROM {local_eventreg_regs} r
            JOIN {local_eventreg_events} e ON e.id = r.eventid WHERE e.courseid = :courseid', $params);
        $userlist->add_from_sql('attendedby', 'SELECT r.attendedby FROM {local_eventreg_regs} r
            JOIN {local_eventreg_events} e ON e.id = r.eventid WHERE e.courseid = :courseid AND r.attendedby > 0', $params);
        $userlist->add_from_sql('userid', 'SELECT i.userid FROM {local_eventreg_invoices} i
            JOIN {local_eventreg_events} e ON e.id = i.eventid WHERE e.courseid = :courseid AND i.userid > 0', $params);
        $userlist->add_from_sql('cancelledby', 'SELECT i.cancelledby FROM {local_eventreg_invoices} i
            JOIN {local_eventreg_events} e ON e.id = i.eventid WHERE e.courseid = :courseid AND i.cancelledby > 0', $params);
        $userlist->add_from_sql('userid', 'SELECT p.userid FROM {local_eventreg_payments} p
            JOIN {local_eventreg_events} e ON e.id = p.eventid WHERE e.courseid = :courseid', $params);
        $userlist->add_from_sql('usermodified', 'SELECT p.usermodified FROM {local_eventreg_payments} p
            JOIN {local_eventreg_events} e ON e.id = p.eventid WHERE e.courseid = :courseid AND p.usermodified > 0', $params);
        $userlist->add_from_sql('userid', 'SELECT c.userid FROM {local_eventreg_certs} c
            JOIN {local_eventreg_events} e ON e.id = c.eventid WHERE e.courseid = :courseid', $params);
    }

    /**
     * Exports the registrations of a user.
     *
     * @param approved_contextlist $contextlist Contexts.
     * @return void
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;

        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel != CONTEXT_COURSE) {
                continue;
            }
            $event = $DB->get_record('local_eventreg_events', ['courseid' => $context->instanceid]);
            if (!$event) {
                continue;
            }
            $base = [get_string('pluginname', 'local_eventreg')];
            $registration = $DB->get_record('local_eventreg_regs', ['eventid' => $event->id, 'userid' => $userid]);
            if ($registration) {
                writer::with_context($context)->export_data($base, (object) [
                    'status' => $registration->status,
                    'role' => $registration->role,
                    'contributions' => (string) $registration->contributions,
                    'note' => $registration->note,
                    'recipienttype' => $registration->recipienttype,
                    'organisation' => $registration->organisation,
                    'recipientname' => $registration->recipientname,
                    'street' => $registration->street,
                    'postcode' => $registration->postcode,
                    'city' => $registration->city,
                    'reference' => $registration->reference,
                    'registered' => transform::datetime($registration->timecreated),
                    'attended' => $registration->attended ? transform::datetime($registration->attended) : '-',
                    'cancelled' => $registration->timecancelled ? transform::datetime($registration->timecancelled) : '-',
                ]);
            }
            $invoices = [];
            $records = $DB->get_records('local_eventreg_invoices', ['eventid' => $event->id, 'userid' => $userid], 'id');
            foreach ($records as $invoice) {
                $invoices[] = [
                    'number' => $invoice->number,
                    'recipient' => trim($invoice->organisation . ' ' . $invoice->recipientname),
                    'address' => trim($invoice->street . ', ' . $invoice->postcode . ' ' . $invoice->city, ', '),
                    'reference' => $invoice->reference,
                    'amount' => format_float((float) $invoice->amount, 2),
                    'date' => transform::date($invoice->timecreated),
                    'cancelled' => $invoice->timecancelled ? transform::date($invoice->timecancelled) : '-',
                    'emailed' => $invoice->timeemailed ? transform::datetime($invoice->timeemailed) : '-',
                ];
            }
            if ($invoices) {
                writer::with_context($context)->export_data(
                    array_merge($base, [get_string('invoice', 'local_eventreg')]),
                    (object) ['invoices' => $invoices]
                );
            }
            $payment = $DB->get_record('local_eventreg_payments', ['eventid' => $event->id, 'userid' => $userid]);
            if ($payment) {
                writer::with_context($context)->export_data(
                    array_merge($base, [get_string('inv:datepaid', 'local_eventreg')]),
                    (object) ['timepaid' => transform::date($payment->timepaid)]
                );
            }
            $cert = $DB->get_record('local_eventreg_certs', ['eventid' => $event->id, 'userid' => $userid]);
            if ($cert) {
                writer::with_context($context)->export_data(
                    array_merge($base, [get_string('certificate', 'local_eventreg')]),
                    (object) [
                        'code' => $cert->code,
                        'issued' => transform::date($cert->timecreated),
                        'emailed' => $cert->timeemailed ? transform::datetime($cert->timeemailed) : '-',
                    ]
                );
            }
        }
    }

    /**
     * Deletes all registrations in a course context.
     *
     * @param \context $context Context.
     * @return void
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;

        if ($context->contextlevel != CONTEXT_COURSE) {
            return;
        }
        $event = $DB->get_record('local_eventreg_events', ['courseid' => $context->instanceid]);
        if ($event) {
            $DB->delete_records('local_eventreg_regs', ['eventid' => $event->id]);
            $DB->delete_records('local_eventreg_certs', ['eventid' => $event->id]);
            $DB->delete_records('local_eventreg_payments', ['eventid' => $event->id]);
            // Invoices are retained; only the link to the user accounts is removed.
            $DB->set_field('local_eventreg_invoices', 'userid', 0, ['eventid' => $event->id]);
            $DB->set_field('local_eventreg_invoices', 'cancelledby', 0, ['eventid' => $event->id]);
        }
    }

    /**
     * Deletes the registrations of a user; confirmations made by the user lose the reference.
     *
     * @param approved_contextlist $contextlist Contexts.
     * @return void
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            self::delete_users($context, [$userid]);
        }
    }

    /**
     * Deletes the registrations of several users in a context.
     *
     * @param approved_userlist $userlist Users.
     * @return void
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        self::delete_users($userlist->get_context(), $userlist->get_userids());
    }

    /**
     * Deletes registrations, payments and certificates of users and unlinks their invoices.
     *
     * @param \context $context Context.
     * @param int[] $userids Users.
     * @return void
     */
    private static function delete_users(\context $context, array $userids): void {
        global $DB;

        if ($context->contextlevel != CONTEXT_COURSE || !$userids) {
            return;
        }
        $event = $DB->get_record('local_eventreg_events', ['courseid' => $context->instanceid]);
        if (!$event) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $DB->delete_records_select(
            'local_eventreg_regs',
            "eventid = :eventid AND userid {$insql}",
            $params + ['eventid' => $event->id]
        );
        $params['eventid'] = $event->id;
        $DB->set_field_select('local_eventreg_regs', 'attendedby', 0, "eventid = :eventid AND attendedby {$insql}", $params);
        $DB->delete_records_select('local_eventreg_certs', "eventid = :eventid AND userid {$insql}", $params);
        $DB->delete_records_select('local_eventreg_payments', "eventid = :eventid AND userid {$insql}", $params);
        $DB->set_field_select(
            'local_eventreg_payments',
            'usermodified',
            0,
            "eventid = :eventid AND usermodified {$insql}",
            $params
        );
        $DB->set_field_select('local_eventreg_invoices', 'userid', 0, "eventid = :eventid AND userid {$insql}", $params);
        $DB->set_field_select(
            'local_eventreg_invoices',
            'cancelledby',
            0,
            "eventid = :eventid AND cancelledby {$insql}",
            $params
        );
    }
}
