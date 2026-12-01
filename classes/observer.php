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

namespace local_eventreg;

use local_eventreg\local\event_manager;
use local_eventreg\local\registration_manager;

/**
 * Keeps registrations in step with changes made elsewhere in Moodle.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class observer {
    /**
     * A participant removed from the course frees the place; the waiting list moves up.
     *
     * @param \core\event\user_enrolment_deleted $event Event.
     * @return void
     */
    public static function user_enrolment_deleted(\core\event\user_enrolment_deleted $event): void {
        $eventrecord = event_manager::get_by_course((int) $event->courseid);
        if (!$eventrecord || is_enrolled(\context_course::instance($event->courseid), $event->relateduserid)) {
            return;
        }
        $registration = registration_manager::get((int) $eventrecord->id, (int) $event->relateduserid);
        if ($registration && $registration->status === registration_manager::STATUS_REGISTERED) {
            registration_manager::cancel($eventrecord, $registration, false);
        }
    }

    /**
     * Sends the certificate of attendance after the course was completed, if the event says so.
     *
     * @param \core\event\course_completed $event Event.
     * @return void
     */
    public static function course_completed(\core\event\course_completed $event): void {
        $eventrecord = event_manager::get_by_course((int) $event->courseid);
        if (!$eventrecord || empty($eventrecord->certenabled) || empty($eventrecord->certemail)) {
            return;
        }
        $registration = registration_manager::get((int) $eventrecord->id, (int) $event->relateduserid);
        if ($registration && $registration->status === registration_manager::STATUS_REGISTERED) {
            \local_eventreg\task\send_certificates::queue((int) $eventrecord->id, [(int) $event->relateduserid], false);
        }
    }

    /**
     * Stores the pending registration of an account created with the sign-up form of an event.
     *
     * @param \core\event\user_created $event Event.
     * @return void
     */
    public static function user_created(\core\event\user_created $event): void {
        \local_eventreg\local\signup::user_created((int) $event->objectid);
    }

    /**
     * Completes pending registrations when the confirmed user logs in.
     *
     * @param \core\event\user_loggedin $event Event.
     * @return void
     */
    public static function user_loggedin(\core\event\user_loggedin $event): void {
        registration_manager::confirm_pending((int) $event->objectid);
    }

    /**
     * Removes unconfirmed registrations of deleted users.
     *
     * @param \core\event\user_deleted $event Event.
     * @return void
     */
    public static function user_deleted(\core\event\user_deleted $event): void {
        registration_manager::delete_pending_of_user((int) $event->objectid);
    }

    /**
     * The event of a deleted course is removed.
     *
     * @param \core\event\course_deleted $event Event.
     * @return void
     */
    public static function course_deleted(\core\event\course_deleted $event): void {
        event_manager::delete_by_course((int) $event->objectid);
    }
}
