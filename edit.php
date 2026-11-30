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
 * Creates or edits an event.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_eventreg\local\event_manager;
use local_eventreg\local\registration_manager;

$id = optional_param('id', 0, PARAM_INT);

require_login(null, false);
admin_externalpage_setup('local_eventreg_manage', '', null, new moodle_url('/local/eventreg/edit.php', ['id' => $id]));
$returnurl = new moodle_url('/local/eventreg/manage.php');

$event = $id ? event_manager::get($id) : null;
$coursename = '';
$courses = [];
if ($event) {
    $course = get_course($event->courseid);
    $coursecontext = context_course::instance($course->id);
    $coursename = format_string($course->fullname, true, ['context' => $coursecontext]);
    $roles = get_default_enrol_roles($coursecontext);
} else {
    $used = $DB->get_fieldset_select('local_eventreg_events', 'courseid', '1 = 1');
    [$notin, $params] = $DB->get_in_or_equal(array_merge([SITEID], $used), SQL_PARAMS_NAMED, 'c', false);
    $records = $DB->get_records_select('course', "id {$notin}", $params, 'fullname ASC', 'id, fullname, shortname');
    foreach ($records as $record) {
        $courses[$record->id] = format_string($record->fullname, true, ['context' => context_course::instance($record->id)])
            . ' (' . format_string($record->shortname) . ')';
    }
    $roles = get_default_enrol_roles(context_system::instance());
}

$form = new \local_eventreg\form\event_form(new moodle_url('/local/eventreg/edit.php', ['id' => $id]), [
    'event' => $event,
    'coursename' => $coursename,
    'courses' => $courses,
    'roles' => [0 => get_string('defaultrole', 'local_eventreg')] + $roles,
    'issuercomplete' => \local_eventreg\invoice\issuer::is_complete(),
]);

if ($event) {
    $formdata = clone $event;
    $formdata->certtopicseditor = ['text' => $event->certtopics, 'format' => $event->certtopicsformat];
    $form->set_data($formdata);
} else {
    $form->set_data([
        'visible' => 1,
        'regopen' => 1,
        'waitlist' => 1,
        'eventstart' => usergetmidnight(time()) + 30 * DAYSECS + 9 * HOURSECS,
    ]);
}

if ($form->is_cancelled()) {
    redirect($returnurl);
}
if ($data = $form->get_data()) {
    if (!$event) {
        // The course list of the form excludes the site and courses in use; check it again.
        if ((int) $data->courseid === SITEID || event_manager::get_by_course((int) $data->courseid)) {
            throw new moodle_exception('error:courseinuse', 'local_eventreg');
        }
        get_course((int) $data->courseid);
    } else {
        $data->courseid = $event->courseid;
        $data->id = $event->id;
    }
    $saved = event_manager::save($data);
    // More seats or a newly allowed waiting list may let participants move up.
    $promoted = registration_manager::promote_waitlist($saved);
    $message = get_string('eventsaved', 'local_eventreg');
    if ($promoted) {
        $message .= ' ' . get_string('promotedcount', 'local_eventreg', $promoted);
    }
    redirect($returnurl, $message, null, \core\output\notification::NOTIFY_SUCCESS);
}

$heading = get_string($event ? 'editevent' : 'addevent', 'local_eventreg');
$PAGE->set_heading($heading);
$PAGE->navbar->add($heading);
echo $OUTPUT->header();
$form->display();
echo $OUTPUT->footer();
