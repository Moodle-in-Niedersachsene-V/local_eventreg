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

/**
 * Library functions of local_eventreg.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Adds "Registrations" for organisers and "My registration" for participants to the course navigation of an event.
 *
 * @param navigation_node $navigation Course navigation node.
 * @param stdClass $course Course.
 * @param context_course $context Course context.
 * @return void
 */
function local_eventreg_extend_navigation_course(navigation_node $navigation, stdClass $course, context_course $context): void {
    global $USER;

    $event = \local_eventreg\local\event_manager::get_by_course((int) $course->id);
    if (!$event) {
        return;
    }
    if (has_capability('local/eventreg:manageregistrations', $context)) {
        $navigation->add(
            get_string('registrations', 'local_eventreg'),
            new moodle_url('/local/eventreg/registrations.php', ['courseid' => $course->id]),
            navigation_node::TYPE_SETTING,
            null,
            'local_eventreg_registrations',
            new pix_icon('i/users', '')
        );
    }
    $registration = isloggedin() && !isguestuser()
        ? \local_eventreg\local\registration_manager::get((int) $event->id, (int) $USER->id) : null;
    if ($registration && $registration->status !== \local_eventreg\local\registration_manager::STATUS_CANCELLED) {
        $navigation->add(
            get_string('myregistration', 'local_eventreg'),
            new moodle_url('/local/eventreg/register.php', ['id' => $event->id]),
            navigation_node::TYPE_SETTING,
            null,
            'local_eventreg_myregistration',
            new pix_icon('i/report', '')
        );
    }
}

/**
 * Adds the fields of the event registration to the sign-up form of Moodle.
 *
 * Only when the visitor started the sign-up on the page of an event.
 *
 * @param MoodleQuickForm $mform Sign-up form.
 * @return void
 */
function local_eventreg_extend_signup_form($mform): void {
    \local_eventreg\local\signup::extend_form($mform);
}

/**
 * Checks the fields of the event registration in the sign-up form.
 *
 * @param array $data Submitted data.
 * @return array Errors by field.
 */
function local_eventreg_validate_extend_signup_form($data): array {
    return \local_eventreg\local\signup::validate((array) $data);
}

/**
 * Keeps the registration data until Moodle has created the new account.
 *
 * @param stdClass $data New user with the submitted form data.
 * @return void
 */
function local_eventreg_post_signup_requests($data): void {
    \local_eventreg\local\signup::post_signup($data);
}
