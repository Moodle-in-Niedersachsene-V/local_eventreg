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
 * Organisers correct the invoice address and the note of a registration.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_eventreg\local\event_manager;
use local_eventreg\local\registration_manager;

$courseid = required_param('courseid', PARAM_INT);
$userid = required_param('userid', PARAM_INT);

$course = get_course($courseid);
require_login($course);
$context = context_course::instance($course->id);
require_capability('local/eventreg:manageregistrations', $context);

$event = event_manager::get_by_course($course->id);
$registration = $event ? registration_manager::get((int) $event->id, $userid) : null;
if (!$registration) {
    throw new moodle_exception('error:noregistration', 'local_eventreg');
}
$user = core_user::get_user($userid, '*', MUST_EXIST);

$url = new moodle_url('/local/eventreg/editreg.php', ['courseid' => $course->id, 'userid' => $userid]);
$returnurl = new moodle_url('/local/eventreg/registrations.php', ['courseid' => $course->id]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('editregistration', 'local_eventreg'));
$PAGE->set_heading(format_string($course->fullname, true, ['context' => $context]));

$form = new \local_eventreg\form\editreg_form($url, ['event' => $event, 'fullname' => fullname($user)]);
$form->set_data((array) $registration + ['courseid' => $course->id]);
if ($form->is_cancelled()) {
    redirect($returnurl);
}
if ($data = $form->get_data()) {
    registration_manager::update_address($event, $registration, $data);
    $role = $data->role === registration_manager::ROLE_SPEAKER
        ? registration_manager::ROLE_SPEAKER : registration_manager::ROLE_PARTICIPANT;
    if ($role !== $registration->role || $role === registration_manager::ROLE_SPEAKER) {
        registration_manager::set_role($event, $registration, $role, (string) ($data->contributions ?? ''));
        if (
            $role === registration_manager::ROLE_SPEAKER && $event->paid
                && \local_eventreg\local\billing::invoice_info($event, $userid)->invoice
        ) {
            redirect(
                $returnurl,
                get_string('speakerpaidinvoice', 'local_eventreg', fullname($user)),
                null,
                \core\output\notification::NOTIFY_WARNING
            );
        }
    }
    if ($event->paid && ($data->recipienttype ?? '') === 'organisation') {
        registration_manager::set_institution($userid, $data->organisation ?? '');
    }
    redirect($returnurl, get_string('registrationsaved', 'local_eventreg'), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('editregistration', 'local_eventreg'));
$form->display();
echo $OUTPUT->footer();
