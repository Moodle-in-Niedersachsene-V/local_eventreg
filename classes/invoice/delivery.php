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

use stdClass;

/**
 * Sends invoices by email with the PDF attached.
 *
 * The organiser selects the participants in the overview; the emails are sent by an ad-hoc task
 * so the page does not wait for the mail server.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class delivery {
    /**
     * Returns the current invoices of the given participants, the ones that can be sent.
     *
     * @param stdClass $event Event record.
     * @param int[] $userids Participants.
     * @return stdClass[] Invoices by id.
     */
    public static function sendable_invoices(stdClass $event, array $userids): array {
        $invoices = [];
        foreach ($userids as $userid) {
            $invoice = invoice_manager::get_current((int) $event->id, (int) $userid);
            if ($invoice) {
                $invoices[(int) $invoice->id] = $invoice;
            }
        }
        return $invoices;
    }

    /**
     * Queues the sending of the invoices.
     *
     * @param \context $context Course context.
     * @param int[] $invoiceids Invoices to send.
     * @return void
     */
    public static function queue(\context $context, array $invoiceids): void {
        global $USER;

        if (!$invoiceids) {
            return;
        }
        $task = new \local_eventreg\task\send_invoices();
        $task->set_custom_data([
            'courseid' => (int) $context->instanceid,
            'invoiceids' => array_values(array_map('intval', $invoiceids)),
        ]);
        $task->set_userid((int) $USER->id);
        \core\task\manager::queue_adhoc_task($task);
    }

    /**
     * Sends one invoice to the participant and records the time.
     *
     * Cancelled invoices and invoices of deleted or suspended users are skipped.
     *
     * @param stdClass $invoice Invoice record.
     * @param \context $context Course context.
     * @return bool True if the email was sent.
     */
    public static function send(stdClass $invoice, \context $context): bool {
        global $DB;

        if ($invoice->timecancelled || !$invoice->userid) {
            return false;
        }
        $user = \core_user::get_user((int) $invoice->userid);
        if (!$user || $user->deleted || $user->suspended || !validate_email($user->email)) {
            return false;
        }

        $payment = payment_manager::get((int) $invoice->eventid, (int) $invoice->userid);
        $issuer = issuer::get();
        $message = self::message($invoice, $payment, $issuer, $context, $user);

        $path = make_request_directory() . '/invoice.pdf';
        file_put_contents($path, invoice_pdf::build($invoice, $payment));

        $from = \core_user::get_noreply_user();
        $from->firstname = $issuer->issuername !== '' ? $issuer->issuername : $from->firstname;
        $from->lastname = '';
        $replyto = self::contact_email($issuer->contact);

        $sent = email_to_user(
            $user,
            $from,
            $message->subject,
            $message->text,
            $message->html,
            $path,
            invoice_pdf::filename($invoice),
            true,
            $replyto,
            $replyto !== '' ? $issuer->issuername : ''
        );
        @unlink($path);
        if (!$sent) {
            return false;
        }

        $DB->set_field('local_eventreg_invoices', 'timeemailed', time(), ['id' => $invoice->id]);
        \local_eventreg\event\invoice_sent::create([
            'context' => $context,
            'objectid' => $invoice->id,
            'relateduserid' => $invoice->userid,
            'other' => ['number' => $invoice->number],
        ])->trigger();
        return true;
    }

    /**
     * Builds subject and text of the email.
     *
     * @param stdClass $invoice Invoice record.
     * @param stdClass|null $payment Recorded payment, null if none.
     * @param stdClass $issuer Issuer data.
     * @param \context $context Course context.
     * @param stdClass $user Recipient.
     * @return stdClass Subject, text and html.
     */
    public static function message(
        stdClass $invoice,
        ?stdClass $payment,
        stdClass $issuer,
        \context $context,
        stdClass $user
    ): stdClass {
        $url = new \moodle_url('/local/eventreg/register.php', ['id' => $invoice->eventid]);
        $a = (object) [
            'fullname' => fullname($user),
            'number' => $invoice->number,
            'amount' => invoice_pdf::money($invoice->amount),
            'course' => $invoice->coursename,
            'paymentnote' => invoice_pdf::payment_note($invoice, $payment),
            'url' => $url->out(false),
            'issuer' => $issuer->issuername,
        ];
        $text = get_string('inv:email:body', 'local_eventreg', $a);
        $html = text_to_html(s($text), false, false, true);
        return (object) [
            'subject' => get_string('inv:email:subject', 'local_eventreg', $a),
            'text' => $text,
            'html' => $html,
        ];
    }

    /**
     * Returns the first email address in the contact setting, for replies.
     *
     * @param string $contact Contact setting.
     * @return string Email address or empty.
     */
    public static function contact_email(string $contact): string {
        if (preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $contact, $match) && validate_email($match[0])) {
            return $match[0];
        }
        return '';
    }
}
