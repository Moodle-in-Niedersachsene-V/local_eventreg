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
 * Starts the login or the sign-up of a visitor for an event.
 *
 * Moodle returns the visitor to the event after logging in, or after confirming a new account,
 * on any device. A new account is created with the sign-up form of Moodle, which shows the
 * registration fields of this event.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Only for visitors without login: it sends them to the login or the sign-up form.
// phpcs:ignore moodle.Files.RequireLogin.Missing
require_once(__DIR__ . '/../../config.php');

use local_eventreg\local\event_manager;
use local_eventreg\local\signup;

$id = required_param('id', PARAM_INT);
$action = optional_param('action', 'login', PARAM_ALPHA);

// Without public overview, visitors have to log in first like on every other page.
if (!signup::is_visitor() || !signup::public_overview()) {
    require_login(null, false);
}
$event = event_manager::get($id);
$url = new moodle_url('/local/eventreg/register.php', ['id' => $event->id]);
if (!signup::is_visitor()) {
    redirect($url);
}
$course = $DB->get_record('course', ['id' => $event->courseid], 'id, visible', MUST_EXIST);
if (!$event->visible || !$course->visible) {
    throw new moodle_exception('error:notavailable', 'local_eventreg');
}

if ($action === 'signup' && signup::available() && event_manager::is_open($event, time())) {
    signup::start($event, true);
    redirect(new moodle_url('/login/signup.php'));
}
signup::start($event, false);
redirect(get_login_url());
