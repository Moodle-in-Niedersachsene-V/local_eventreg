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
 * Import of participants: a list with email, school, address and date of payment.
 *
 * Rows are matched to user accounts by email address. New participants are registered, enrolled
 * and added to the group; for events with a fee the invoices are issued and payments recorded.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use core\output\notification;
use local_eventreg\form\import_form;
use local_eventreg\invoice\importer;
use local_eventreg\invoice\issuer;
use local_eventreg\local\event_manager;

require(__DIR__ . '/../../config.php');

$courseid = required_param('courseid', PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);
$draftid = optional_param('draftid', 0, PARAM_INT);

$course = get_course($courseid);
require_login($course);
$context = context_course::instance($course->id);
require_capability('local/eventreg:manageregistrations', $context);
$event = event_manager::get_by_course($course->id);
if (!$event) {
    throw new moodle_exception('error:noevent', 'local_eventreg');
}

$url = new moodle_url('/local/eventreg/import.php', ['courseid' => $course->id]);
$reporturl = new moodle_url('/local/eventreg/registrations.php', ['courseid' => $course->id]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('importparticipants', 'local_eventreg'));
$PAGE->set_heading(format_string($course->fullname, true, ['context' => $context]));

// The template only reads data.
if ($action === 'template') {
    \core\dataformat::download_data(
        clean_filename($course->shortname . ' ' . get_string('inv:import:templatefile', 'local_eventreg')),
        'excel',
        importer::template_columns(),
        importer::template_rows($event)
    );
    die();
}

// Registering and issuing invoices needs POST with a valid session key.
if ($action === 'apply' && data_submitted()) {
    require_sesskey();
    $file = importer::draft_file($draftid);
    if (!$file) {
        redirect($url, get_string('inv:import:error:nofile', 'local_eventreg'), null, notification::NOTIFY_ERROR);
    }
    $results = importer::check($event, importer::read_file($file));
    $summary = importer::apply($event, $results, optional_param('sendinvoices', 0, PARAM_BOOL));
    $file->delete();
    $type = $summary->failed ? notification::NOTIFY_WARNING : notification::NOTIFY_SUCCESS;
    redirect($reporturl, get_string('import:done', 'local_eventreg', $summary), null, $type);
}

$form = new import_form($url);
$form->set_data(['courseid' => $course->id]);
$results = null;
$readerror = '';
if ($data = $form->get_data()) {
    $draftid = (int) $data->importfile;
    $file = importer::draft_file($draftid);
    try {
        if (!$file) {
            throw new moodle_exception('inv:import:error:nofile', 'local_eventreg');
        }
        $results = importer::check($event, importer::read_file($file));
    } catch (moodle_exception $e) {
        $readerror = $e->getMessage();
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('importparticipants', 'local_eventreg') . $OUTPUT->help_icon(
    'importparticipants',
    'local_eventreg'
));

if ($results === null) {
    if ($event->paid && !issuer::is_complete()) {
        echo $OUTPUT->notification(get_string('issuermissing', 'local_eventreg'), notification::NOTIFY_WARNING);
    }
    if ($readerror !== '') {
        echo $OUTPUT->notification(s($readerror), notification::NOTIFY_ERROR);
    }
    echo $OUTPUT->heading(get_string('inv:import:step1', 'local_eventreg'), 3);
    echo html_writer::tag('p', s(get_string('import:step1info', 'local_eventreg')));
    echo html_writer::div(
        html_writer::link(
            new moodle_url($url, ['action' => 'template']),
            get_string('inv:import:template', 'local_eventreg'),
            ['class' => 'btn btn-secondary']
        ) . $OUTPUT->help_icon('inv:import:template', 'local_eventreg'),
        'mb-4'
    );
    echo $OUTPUT->heading(get_string('inv:import:step2', 'local_eventreg'), 3);
    echo html_writer::tag('p', s(get_string('inv:import:step2info', 'local_eventreg')));
    $form->display();
    echo html_writer::link($reporturl, get_string('back'), ['class' => 'btn btn-link']);
    echo $OUTPUT->footer();
    exit;
}

// Step 3: result of the check and confirmation.
$labels = [
    importer::ACTION_CREATE => ['import:action:create', 'bg-success'],
    importer::ACTION_PAYMENT => ['import:action:update', 'bg-info text-dark'],
    importer::ACTION_NONE => ['inv:import:action:none', 'bg-light text-dark border'],
    importer::ACTION_ERROR => ['inv:import:action:error', 'bg-danger'],
];
$counts = array_fill_keys(array_keys($labels), 0);
$dateformat = get_string('strftimedate', 'langconfig');
$table = new html_table();
$table->head = [
    get_string('inv:import:line', 'local_eventreg'),
    get_string('fullname'),
    get_string('email'),
    get_string('inv:import:school', 'local_eventreg'),
    get_string('inv:import:address', 'local_eventreg'),
    get_string('inv:datepaid', 'local_eventreg'),
    get_string('inv:import:result', 'local_eventreg'),
];
$newinvoices = 0;
foreach ($results as $result) {
    $counts[$result->action]++;
    if ($result->invoice && $result->action !== importer::ACTION_ERROR) {
        $newinvoices++;
    }
    [$labelkey, $class] = $labels[$result->action];
    $table->data[] = [
        (int) $result->line,
        s($result->name),
        s($result->email),
        s($result->organisation),
        s(implode(', ', array_filter([$result->street, trim($result->postcode . ' ' . $result->city)]))),
        $result->timepaid ? userdate($result->timepaid, $dateformat) : s(get_string('inv:import:open', 'local_eventreg')),
        html_writer::span(s(get_string($labelkey, 'local_eventreg')), 'badge ' . $class) .
            ($result->message !== '' ? html_writer::div(s($result->message), 'small text-muted') : ''),
    ];
}

echo $OUTPUT->heading(get_string('inv:import:step3', 'local_eventreg'), 3);
echo html_writer::tag('p', s(get_string('import:summary', 'local_eventreg', (object) [
    'rows' => count($results),
    'create' => $counts[importer::ACTION_CREATE],
    'update' => $counts[importer::ACTION_PAYMENT],
    'none' => $counts[importer::ACTION_NONE],
    'error' => $counts[importer::ACTION_ERROR],
    'invoices' => $newinvoices,
])));
if ($counts[importer::ACTION_ERROR]) {
    echo $OUTPUT->notification(get_string('import:errorsinfo', 'local_eventreg'), notification::NOTIFY_WARNING);
}
if ($newinvoices && !issuer::is_complete()) {
    echo $OUTPUT->notification(get_string('issuermissing', 'local_eventreg'), notification::NOTIFY_WARNING);
}
echo html_writer::table($table);

$todo = $counts[importer::ACTION_CREATE] + $counts[importer::ACTION_PAYMENT];
echo html_writer::start_div('d-flex flex-wrap gap-2 mb-3 align-items-center');
if ($todo) {
    echo html_writer::start_tag('form', ['method' => 'post', 'action' => $url->out(false),
        'class' => 'd-flex gap-3 align-items-center']);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'action', 'value' => 'apply']);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'draftid', 'value' => $draftid]);
    if ($newinvoices) {
        echo html_writer::div(
            html_writer::checkbox('sendinvoices', 1, false, get_string('import:sendinvoices', 'local_eventreg'), [
                'id' => 'local-eventreg-sendinvoices',
            ]),
            'form-check'
        );
    }
    echo html_writer::empty_tag('input', [
        'type' => 'submit',
        'value' => get_string('import:apply', 'local_eventreg', $todo),
        'class' => 'btn btn-primary',
    ]);
    echo html_writer::end_tag('form');
}
echo html_writer::link($url, get_string('inv:import:again', 'local_eventreg'), ['class' => 'btn btn-secondary']);
echo html_writer::end_div();

echo $OUTPUT->footer();
