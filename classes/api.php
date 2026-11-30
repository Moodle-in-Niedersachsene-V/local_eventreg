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

/**
 * Functions other plugins may call, for example the certificate of attendance.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class api {
    /**
     * Tells whether the course is an event with registration.
     *
     * @param int $courseid Course id.
     * @return bool True if the course has an event.
     */
    public static function is_event(int $courseid): bool {
        return local\event_manager::get_by_course($courseid) !== null;
    }

    /**
     * Tells whether the organisers confirmed the attendance of a user at the event of a course.
     *
     * @param int $courseid Course id.
     * @param int $userid User id.
     * @return bool True if the attendance was confirmed.
     */
    public static function has_attended(int $courseid, int $userid): bool {
        $event = local\event_manager::get_by_course($courseid);
        if (!$event) {
            return false;
        }
        $registration = local\registration_manager::get((int) $event->id, $userid);
        return $registration && $registration->status === local\registration_manager::STATUS_REGISTERED && $registration->attended;
    }
}
