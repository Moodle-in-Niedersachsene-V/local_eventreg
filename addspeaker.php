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
 * Organisers add a speaker to an event; speakers take no seat and receive no invoice.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_eventreg\form\addspeaker_form;
use local_eventreg\local\event_manager;
use local_eventreg\local\registration_manager;

$courseid = required_param('courseid', PARAM_INT);

$course = get_course($courseid);
require_login($course);
$context = context_course::instance($course->id);
require_capability('local/eventreg:manageregistrations', $context);

$event = event_manager::get_by_course($course->id);
if (!$event) {
    throw new moodle_exception('error:noevent', 'local_eventreg');
}

$url = new moodle_url('/local/eventreg/addspeaker.php', ['courseid' => $course->id]);
$returnurl = new moodle_url('/local/eventreg/registrations.php', ['courseid' => $course->id, 'status' => 'speaker']);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('addspeaker', 'local_eventreg'));
$PAGE->set_heading(format_string($course->fullname, true, ['context' => $context]));

$form = new addspeaker_form($url);
$form->set_data(['courseid' => $course->id]);
if ($form->is_cancelled()) {
    redirect($returnurl);
}
if ($data = $form->get_data()) {
    $user = addspeaker_form::find_user($data->email);
    registration_manager::add_speaker($event, (int) $user->id, $data->contributions);
    $name = fullname(core_user::get_user($user->id));
    if ($event->paid && \local_eventreg\local\billing::invoice_info($event, (int) $user->id)->invoice) {
        redirect(
            $returnurl,
            get_string('speakerpaidinvoice', 'local_eventreg', $name),
            null,
            \core\output\notification::NOTIFY_WARNING
        );
    }
    redirect($returnurl, get_string('speakeradded', 'local_eventreg', $name), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('addspeaker', 'local_eventreg') . $OUTPUT->help_icon('addspeaker', 'local_eventreg'));
$form->display();
echo $OUTPUT->footer();
