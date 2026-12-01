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
 * Deletes an event with registrations, invoices, payments and certificates.
 *
 * Events with invoices can be deleted only after all invoices were downloaded as ZIP file on this
 * page and nothing changed since. The course itself, its enrolments and groups stay.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use core\output\notification;
use local_eventreg\invoice\archive;
use local_eventreg\invoice\invoice_manager;
use local_eventreg\invoice\payment_manager;
use local_eventreg\local\event_manager;

$id = required_param('id', PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);

require_login(null, false);
admin_externalpage_setup('local_eventreg_manage', '', null, new moodle_url('/local/eventreg/delete.php', ['id' => $id]));
$url = new moodle_url('/local/eventreg/delete.php', ['id' => $id]);
$returnurl = new moodle_url('/local/eventreg/manage.php');

$event = event_manager::get($id);
$course = $DB->get_record('course', ['id' => $event->courseid]);
$name = $course
    ? format_string($course->fullname, true, ['context' => context_course::instance($course->id)])
    : get_string('coursedeleted', 'local_eventreg', $event->id);

// Saving the invoices: the download itself is the backup, so the time is recorded first.
if ($action === 'archive') {
    require_sesskey();
    $invoices = invoice_manager::get_all((int) $event->id);
    if (!$invoices) {
        redirect($url);
    }
    $payments = payment_manager::get_all((int) $event->id);
    event_manager::mark_archived($event);
    archive::send(
        array_values($invoices),
        fn($invoice) => $invoice->timecancelled ? null : ($payments[(int) $invoice->userid] ?? null),
        ($course ? $course->shortname : 'event' . $event->id) . ' ' . get_string('inv:zipfile', 'local_eventreg')
    );
}

$info = event_manager::deletion_info($event);

if ($action === 'delete') {
    require_sesskey();
    if (!$info->archived) {
        redirect($url, get_string('error:notarchived', 'local_eventreg'), null, notification::NOTIFY_ERROR);
    }
    if ($info->invoices && !optional_param('confirmarchive', 0, PARAM_BOOL)) {
        redirect($url, get_string('error:confirmarchive', 'local_eventreg'), null, notification::NOTIFY_ERROR);
    }
    event_manager::delete($event);
    redirect($returnurl, get_string('eventdeleted', 'local_eventreg', $name), null, notification::NOTIFY_SUCCESS);
}

$PAGE->set_heading(get_string('deleteevent', 'local_eventreg'));
$PAGE->navbar->add(get_string('deleteevent', 'local_eventreg'));
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('deleteevent', 'local_eventreg') . ': ' . $name . $OUTPUT->help_icon(
    'deleteevent',
    'local_eventreg'
));

echo html_writer::tag('p', s(get_string('delete:removes', 'local_eventreg', $info)));
echo html_writer::tag('p', s(get_string('delete:keeps', 'local_eventreg')));

if ($info->invoices) {
    echo $OUTPUT->heading(get_string('delete:step1', 'local_eventreg'), 3);
    if ($event->timearchived && $info->archived) {
        echo $OUTPUT->notification(get_string(
            'delete:archivedon',
            'local_eventreg',
            userdate($event->timearchived, get_string('strftimedatetime', 'langconfig'))
        ), notification::NOTIFY_SUCCESS);
    } else if ($event->timearchived) {
        echo $OUTPUT->notification(get_string('delete:changedsince', 'local_eventreg'), notification::NOTIFY_WARNING);
    } else {
        echo html_writer::tag('p', s(get_string('delete:archiveinfo', 'local_eventreg')));
    }
    echo html_writer::start_tag('form', ['method' => 'post', 'action' => $url->out(false), 'class' => 'mb-2']);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'action', 'value' => 'archive']);
    echo html_writer::empty_tag('input', ['type' => 'submit', 'class' => 'btn btn-primary',
        'value' => get_string('delete:archive', 'local_eventreg', $info->invoices)]);
    echo html_writer::end_tag('form');
    if (!$info->archived) {
        echo html_writer::tag('p', s(get_string('delete:reload', 'local_eventreg')), ['class' => 'small text-muted']);
        echo html_writer::link($url, get_string('delete:reloadlink', 'local_eventreg'), ['class' => 'btn btn-secondary me-2']);
        echo html_writer::link($returnurl, get_string('cancel'), ['class' => 'btn btn-link']);
        echo $OUTPUT->footer();
        exit;
    }
    echo $OUTPUT->heading(get_string('delete:step2', 'local_eventreg'), 3);
}

echo html_writer::start_tag('form', ['method' => 'post', 'action' => $url->out(false)]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'action', 'value' => 'delete']);
if ($info->invoices) {
    echo html_writer::div(
        html_writer::checkbox('confirmarchive', 1, false, get_string('delete:confirmarchive', 'local_eventreg'), [
            'id' => 'local-eventreg-confirmarchive',
            'class' => 'form-check-input me-2',
            'required' => 'required',
        ]),
        'form-check mb-3'
    );
}
echo html_writer::empty_tag('input', ['type' => 'submit', 'class' => 'btn btn-danger me-2',
    'value' => get_string('deleteevent', 'local_eventreg')]);
echo html_writer::link($returnurl, get_string('cancel'), ['class' => 'btn btn-secondary']);
echo html_writer::end_tag('form');
echo $OUTPUT->footer();
