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

use local_eventreg\event\certificate_issued;
use local_eventreg\local\registration_manager;
use stdClass;

/**
 * Decides who may receive the certificate of attendance and keeps the issued certificates.
 *
 * A certificate is available to a registered participant once the organisers have confirmed the
 * attendance, or once Moodle marks the course as completed for the participant. The first download
 * or email issues it: the date of issue and a random code are stored and stay the same afterwards.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class issue_manager {
    /** @var int Length of the certificate code. */
    public const CODE_LENGTH = 10;

    /** @var string Characters of the code, without 0, O, 1 and I which are easily confused. */
    private const CODE_CHARS = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /**
     * Tells whether the user may receive the certificate of the event now.
     *
     * @param stdClass $event Event record.
     * @param int $userid User id.
     * @return bool True when the certificate is switched on, the user is registered and attended or completed the course.
     */
    public static function can_receive(stdClass $event, int $userid): bool {
        if (empty($event->certenabled)) {
            return false;
        }
        if (self::get((int) $event->id, $userid)) {
            return true;
        }
        $registration = registration_manager::get((int) $event->id, $userid);
        if (!$registration || $registration->status !== registration_manager::STATUS_REGISTERED) {
            return false;
        }
        if (($registration->role ?? '') === registration_manager::ROLE_SPEAKER) {
            // Speakers receive their certificate from the day of the event without confirmation.
            return $registration->attended > 0 || \local_eventreg\local\event_manager::attendance_open($event, time());
        }
        return $registration->attended > 0 || self::course_completed((int) $event->courseid, $userid);
    }

    /**
     * Tells whether Moodle marks the course as completed for the user.
     *
     * @param int $courseid Course id.
     * @param int $userid User id.
     * @return bool True if completed.
     */
    public static function course_completed(int $courseid, int $userid): bool {
        global $DB;

        return $DB->record_exists_select(
            'course_completions',
            'course = :course AND userid = :userid AND timecompleted > 0',
            ['course' => $courseid, 'userid' => $userid]
        );
    }

    /**
     * Returns the issued certificate of a user, or null if none was issued.
     *
     * @param int $eventid Event id.
     * @param int $userid User id.
     * @return stdClass|null Certificate record.
     */
    public static function get(int $eventid, int $userid): ?stdClass {
        global $DB;

        $issue = $DB->get_record('local_eventreg_certs', ['eventid' => $eventid, 'userid' => $userid]);
        return $issue ?: null;
    }

    /**
     * Returns all issued certificates of an event by user id.
     *
     * @param int $eventid Event id.
     * @return stdClass[] Certificate records by user id.
     */
    public static function get_all(int $eventid): array {
        global $DB;

        $issues = [];
        foreach ($DB->get_records('local_eventreg_certs', ['eventid' => $eventid]) as $issue) {
            $issues[(int) $issue->userid] = $issue;
        }
        return $issues;
    }

    /**
     * Returns the issued certificate of a user and issues it first if needed.
     *
     * The caller checks with can_receive() that the user is entitled to the certificate.
     *
     * @param stdClass $event Event record.
     * @param int $userid User id.
     * @return stdClass Certificate record.
     */
    public static function issue(stdClass $event, int $userid): stdClass {
        global $DB;

        $existing = self::get((int) $event->id, $userid);
        if ($existing) {
            return $existing;
        }
        $issue = (object) [
            'eventid' => (int) $event->id,
            'userid' => $userid,
            'code' => self::new_code(),
            'timecreated' => time(),
            'timeemailed' => 0,
        ];
        $issue->id = $DB->insert_record('local_eventreg_certs', $issue);

        certificate_issued::create([
            'objectid' => $issue->id,
            'context' => \context_course::instance($event->courseid),
            'relateduserid' => $userid,
        ])->trigger();
        return $issue;
    }

    /**
     * Records that the certificate was sent by email.
     *
     * @param stdClass $issue Certificate record, updated in place.
     * @return void
     */
    public static function mark_emailed(stdClass $issue): void {
        global $DB;

        $issue->timeemailed = time();
        $DB->set_field('local_eventreg_certs', 'timeemailed', $issue->timeemailed, ['id' => $issue->id]);
    }

    /**
     * Returns a random code that is not used by any certificate yet.
     *
     * @return string Code.
     */
    private static function new_code(): string {
        global $DB;

        do {
            $code = '';
            for ($i = 0; $i < self::CODE_LENGTH; $i++) {
                $code .= self::CODE_CHARS[random_int(0, strlen(self::CODE_CHARS) - 1)];
            }
        } while ($DB->record_exists('local_eventreg_certs', ['code' => $code]));
        return $code;
    }
}
