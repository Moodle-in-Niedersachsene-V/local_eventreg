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

use local_eventreg\form\registration_form;
use local_eventreg\output\event_card;
use stdClass;

/**
 * Registration together with a new account.
 *
 * Visitors without account start on the page of an event and are sent to the standard sign-up form
 * of Moodle, which this plugin extends with the fields of the registration. Moodle keeps its own
 * checks: reCAPTCHA, site policies, password rules and the confirmation by email. The registration is
 * stored as pending when the account is created and completed when the confirmed user logs in for
 * the first time; Moodle then returns the user to the event on any device.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class signup {
    /** @var string Prefix of the registration fields in the sign-up form. */
    public const PREFIX = 'eventreg_';

    /** @var array|null Registration data between the sign-up form and the creation of the account. */
    private static ?array $pending = null;

    /**
     * Tells whether the current user is a visitor without own account.
     *
     * @return bool True if not logged in or logged in as guest.
     */
    public static function is_visitor(): bool {
        return !isloggedin() || isguestuser();
    }

    /**
     * Tells whether visitors may see the events.
     *
     * The setting also applies on sites that force a login (forcelogin): like the login and sign-up
     * pages of Moodle, the event pages stay reachable, all other pages still need a login.
     *
     * @return bool True if switched on.
     */
    public static function public_overview(): bool {
        return (bool) get_config('local_eventreg', 'publicoverview');
    }

    /**
     * Tells whether visitors can create an account together with the registration.
     *
     * @return bool True if the email-based self-registration of Moodle is enabled.
     */
    public static function available(): bool {
        global $CFG, $DB;
        require_once($CFG->libdir . '/authlib.php');

        if (!get_config('local_eventreg', 'selfsignup') || ($CFG->registerauth ?? '') !== 'email') {
            return false;
        }
        return (bool) signup_is_enabled();
    }

    /**
     * Remembers the event for the sign-up and the page to return to after login or confirmation.
     *
     * @param stdClass $event Event record.
     * @param bool $newaccount The visitor creates a new account.
     * @return void
     */
    public static function start(stdClass $event, bool $newaccount): void {
        global $SESSION;

        $SESSION->wantsurl = (new \moodle_url('/local/eventreg/register.php', ['id' => $event->id]))->out(false);
        if ($newaccount) {
            $SESSION->local_eventreg_signup = (int) $event->id;
        } else {
            unset($SESSION->local_eventreg_signup);
        }
    }

    /**
     * Returns the event the visitor is signing up for, if it is still open.
     *
     * @return stdClass|null Event record with course name.
     */
    public static function current_event(): ?stdClass {
        global $DB, $SESSION;

        $eventid = (int) ($SESSION->local_eventreg_signup ?? 0);
        if (!$eventid || !self::is_visitor()) {
            return null;
        }
        $event = $DB->get_record('local_eventreg_events', ['id' => $eventid]);
        $course = $event ? $DB->get_record('course', ['id' => $event->courseid]) : null;
        if (!$course || !$event->visible || !$course->visible || !event_manager::is_open($event, time())) {
            return null;
        }
        $event->fullname = $course->fullname;
        return $event;
    }

    /**
     * Adds the registration fields to the sign-up form of Moodle.
     *
     * @param \MoodleQuickForm $mform Sign-up form.
     * @return void
     */
    public static function extend_form(\MoodleQuickForm $mform): void {
        $event = self::current_event();
        if (!$event) {
            return;
        }
        $p = self::PREFIX;
        $context = \context_course::instance($event->courseid);
        $mform->addElement('header', $p . 'header', get_string('signup:header', 'local_eventreg'));
        $mform->setExpanded($p . 'header');
        $full = !registration_manager::has_free_seat($event);
        $info = get_string('signup:info', 'local_eventreg', (object) [
            'event' => format_string($event->fullname, true, ['context' => $context]),
            'date' => event_card::when($event),
        ]);
        if ($full) {
            $info .= ' ' . get_string('signup:full', 'local_eventreg');
        }
        $mform->addElement('static', $p . 'info', '', s($info));
        registration_form::add_event_fields($mform, [
            'event' => $event,
            'schools' => $event->paid ? school_directory::options() : [],
            'schoolid' => 0,
            'institution' => '',
            'fullname' => '',
            'pricetext' => event_card::price($event),
        ], $p);
        $termsurl = get_config('local_eventreg', 'termsurl');
        if ($termsurl) {
            $terms = \html_writer::link($termsurl, get_string('termslink', 'local_eventreg'), ['target' => '_blank']);
            $mform->addElement('advcheckbox', $p . 'acceptterms', '', get_string('acceptterms', 'local_eventreg', $terms));
        }
        // Field for robots only; people do not see it.
        $mform->addElement('text', $p . 'website', get_string('signup:website', 'local_eventreg'), [
            'autocomplete' => 'off',
            'tabindex' => '-1',
        ]);
        $mform->setType($p . 'website', PARAM_RAW);
    }

    /**
     * Checks the registration fields of the sign-up form.
     *
     * @param array $data Submitted data.
     * @return array Errors by field.
     */
    public static function validate(array $data): array {
        $event = self::current_event();
        if (!$event) {
            return [];
        }
        $p = self::PREFIX;
        $errors = registration_form::validate_event_fields($data, $event, $p);
        if (trim((string) ($data[$p . 'website'] ?? '')) !== '') {
            $errors[$p . 'website'] = get_string('signup:robot', 'local_eventreg');
        }
        if (get_config('local_eventreg', 'termsurl') && empty($data[$p . 'acceptterms'])) {
            $errors[$p . 'acceptterms'] = get_string('error:acceptterms', 'local_eventreg');
        }
        if (!registration_manager::has_free_seat($event) && !$event->waitlist) {
            $errors[$p . 'info'] = get_string('error:full', 'local_eventreg');
        }
        return $errors;
    }

    /**
     * Keeps the registration data until the account exists and puts the institution into the profile.
     *
     * Called by Moodle after the sign-up form was submitted and before the account is created.
     *
     * @param stdClass $user New user with the submitted form data, changed in place.
     * @return void
     */
    public static function post_signup(stdClass $user): void {
        $event = self::current_event();
        if (!$event) {
            return;
        }
        $data = registration_form::event_data($user, $event, self::PREFIX);
        if ($data->institution !== '') {
            $user->institution = \core_text::substr($data->institution, 0, 255);
        }
        self::$pending = ['username' => $user->username, 'eventid' => (int) $event->id, 'data' => $data];
    }

    /**
     * Stores the pending registration once Moodle has created the account.
     *
     * @param int $userid New user.
     * @return void
     */
    public static function user_created(int $userid): void {
        global $DB, $SESSION;

        if (!self::$pending) {
            return;
        }
        $pending = self::$pending;
        $user = $DB->get_record('user', ['id' => $userid], 'id, username, confirmed');
        if (!$user || $user->username !== $pending['username']) {
            return;
        }
        self::$pending = null;
        unset($SESSION->local_eventreg_signup);
        $event = $DB->get_record('local_eventreg_events', ['id' => $pending['eventid']]);
        if (!$event) {
            return;
        }
        try {
            registration_manager::create_pending($event, $userid, $pending['data']);
        } catch (\moodle_exception $e) {
            // The account exists anyway; the person can register on the event page after logging in.
            debugging('Pending registration not stored: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }

    /**
     * Forgets the registration data kept for the current request; used by tests.
     *
     * @return void
     */
    public static function reset(): void {
        self::$pending = null;
    }
}
