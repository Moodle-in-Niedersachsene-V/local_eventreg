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

namespace local_eventreg\certificate;

use local_eventreg\event\certificate_sent;
use local_eventreg\local\registration_manager;
use moodle_url;
use stdClass;

/**
 * Sends certificates of attendance by email as PDF attachment.
 *
 * A certificate is sent only to users who may receive it. Without force, a certificate that was
 * already sent is not sent again, so repeated runs for the same users are harmless.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class delivery {
    /**
     * Issues and sends the certificate to the given users or to all registered participants who may receive it.
     *
     * @param stdClass $event Event record.
     * @param int[] $userids Users, empty for all registered participants.
     * @param bool $force Send again even if the certificate was already sent.
     * @return int Number of emails sent.
     */
    public static function run(stdClass $event, array $userids, bool $force): int {
        global $DB;

        if (!$userids) {
            $userids = $DB->get_fieldset_select(
                'local_eventreg_regs',
                'userid',
                'eventid = :eventid AND status = :status',
                ['eventid' => $event->id, 'status' => registration_manager::STATUS_REGISTERED]
            );
        }
        $sent = 0;
        foreach (array_unique(array_map('intval', $userids)) as $userid) {
            if (!issue_manager::can_receive($event, $userid)) {
                continue;
            }
            $user = \core_user::get_user($userid);
            if (!$user || $user->deleted || $user->suspended) {
                continue;
            }
            $existing = issue_manager::get((int) $event->id, $userid);
            if (!$force && $existing && $existing->timeemailed > 0) {
                continue;
            }
            $issue = $existing ?? issue_manager::issue($event, $userid);
            self::send($event, $user, $issue);
            $sent++;
        }
        return $sent;
    }

    /**
     * Sends an issued certificate to its recipient, in the recipient's language.
     *
     * @param stdClass $event Event record.
     * @param stdClass $user Recipient.
     * @param stdClass $issue Certificate record of the recipient, updated in place.
     * @return void
     * @throws \moodle_exception When the mail could not be handed over.
     */
    public static function send(stdClass $event, stdClass $user, stdClass $issue): void {
        $course = get_course((int) $event->courseid);
        $context = \context_course::instance($course->id);

        $previouslanguage = force_current_language($user->lang ?? '');
        try {
            $pdf = certificate_pdf::build($event, $course, $user, $issue, $context);
            $filename = certificate_pdf::filename($event, $user);
            $a = (object) [
                'firstname' => $user->firstname,
                'course' => format_string($course->fullname, true, ['context' => $context, 'escape' => false]),
                'url' => (new moodle_url('/local/eventreg/register.php', ['id' => $event->id]))->out(false),
            ];
            $subject = get_string('cert:emailsubject', 'local_eventreg', $a);
            $text = get_string('cert:emailbody', 'local_eventreg', $a);
        } finally {
            force_current_language($previouslanguage);
        }

        $path = make_request_directory() . '/' . $filename;
        file_put_contents($path, $pdf);
        $ok = email_to_user(
            $user,
            \core_user::get_noreply_user(),
            $subject,
            $text,
            text_to_html(s($text), false, false, true),
            $path,
            $filename
        );
        if (!$ok) {
            throw new \moodle_exception('cert:error:emailfailed', 'local_eventreg', '', fullname($user));
        }

        issue_manager::mark_emailed($issue);
        certificate_sent::create([
            'objectid' => $issue->id,
            'context' => $context,
            'relateduserid' => $user->id,
        ])->trigger();
    }
}
