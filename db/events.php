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
 * Event observers of local_eventreg.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$observers = [
    // A participant removed from the course in Moodle frees the place.
    [
        'eventname' => '\core\event\user_enrolment_deleted',
        'callback' => '\local_eventreg\observer::user_enrolment_deleted',
    ],
    // A completed course releases the certificate of attendance; it is sent if the event says so.
    [
        'eventname' => '\core\event\course_completed',
        'callback' => '\local_eventreg\observer::course_completed',
    ],
    // A new account from the sign-up form of an event gets its pending registration.
    [
        'eventname' => '\core\event\user_created',
        'callback' => '\local_eventreg\observer::user_created',
    ],
    // The first login after the confirmation completes pending registrations.
    [
        'eventname' => '\core\event\user_loggedin',
        'callback' => '\local_eventreg\observer::user_loggedin',
    ],
    // Unconfirmed accounts deleted by Moodle free their reserved seats.
    [
        'eventname' => '\core\event\user_deleted',
        'callback' => '\local_eventreg\observer::user_deleted',
    ],
    // Events of deleted courses are removed.
    [
        'eventname' => '\core\event\course_deleted',
        'callback' => '\local_eventreg\observer::course_deleted',
    ],
];
