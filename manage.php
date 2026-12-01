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
 * List of all events for the organisers.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_eventreg\local\registration_manager;
use local_eventreg\output\event_card;

require_login(null, false);
admin_externalpage_setup('local_eventreg_manage');

// Taking over data of the former plugins needs POST with a valid session key.
if (optional_param('migrate', 0, PARAM_BOOL)) {
    require_sesskey();
    $result = \local_eventreg\local\migration::run();
    redirect(
        new moodle_url('/local/eventreg/manage.php'),
        get_string('migration:done', 'local_eventreg', $result),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

$PAGE->set_heading(get_string('manageevents', 'local_eventreg'));

echo $OUTPUT->header();
$pending = \local_eventreg\local\migration::pending();
if ($pending) {
    $button = new single_button(
        new moodle_url('/local/eventreg/manage.php', ['migrate' => 1, 'sesskey' => sesskey()]),
        get_string('migration:run', 'local_eventreg'),
        'post',
        single_button::BUTTON_PRIMARY
    );
    echo $OUTPUT->notification(
        get_string('migration:pending', 'local_eventreg', $pending) . $OUTPUT->render($button),
        \core\output\notification::NOTIFY_INFO
    );
}
echo html_writer::div(
    html_writer::link(
        new moodle_url('/local/eventreg/edit.php'),
        get_string('addevent', 'local_eventreg'),
        ['class' => 'btn btn-primary']
    ) . ' ' .
    html_writer::link(
        new moodle_url('/local/eventreg/index.php'),
        get_string('overview', 'local_eventreg'),
        ['class' => 'btn btn-secondary']
    ),
    'mb-3'
);

$events = \local_eventreg\local\event_manager::get_all(false);
if (!$events) {
    echo $OUTPUT->notification(get_string('noevents', 'local_eventreg'), 'info');
    echo $OUTPUT->footer();
    exit;
}

$table = new html_table();
$table->attributes['class'] = 'generaltable table-sm';
$table->head = [
    get_string('course'),
    get_string('date', 'local_eventreg'),
    get_string('seats', 'local_eventreg'),
    get_string('status:waitlist', 'local_eventreg'),
    get_string('price', 'local_eventreg'),
    get_string('regstatus', 'local_eventreg'),
    get_string('actions'),
];
$now = time();
foreach ($events as $event) {
    $coursecontext = $event->coursefound ? context_course::instance($event->courseid) : null;
    $registered = registration_manager::count_registered((int) $event->id);
    $state = [];
    $state[] = \local_eventreg\local\event_manager::is_open($event, $now)
        ? get_string('regstatus:open', 'local_eventreg') : get_string('regstatus:closed', 'local_eventreg');
    if (!$event->visible) {
        $state[] = get_string('hidden', 'local_eventreg');
    }
    $actions = [
        html_writer::link(
            new moodle_url('/local/eventreg/edit.php', ['id' => $event->id]),
            $OUTPUT->pix_icon('t/edit', get_string('edit'))
        ),
        html_writer::link(
            new moodle_url('/local/eventreg/registrations.php', ['courseid' => $event->courseid]),
            $OUTPUT->pix_icon('i/users', get_string('registrations', 'local_eventreg'))
        ),
        html_writer::link(
            new moodle_url('/local/eventreg/register.php', ['id' => $event->id]),
            $OUTPUT->pix_icon('i/preview', get_string('view'))
        ),
        html_writer::link(
            new moodle_url('/local/eventreg/delete.php', ['id' => $event->id]),
            $OUTPUT->pix_icon('t/delete', get_string('deleteevent', 'local_eventreg'))
        ),
    ];
    if (!$coursecontext) {
        // The course was deleted; only the invoices are left, which can be saved and deleted.
        $actions = [end($actions)];
    }
    $table->data[] = [
        $coursecontext ? html_writer::link(
            new moodle_url('/course/view.php', ['id' => $event->courseid]),
            format_string($event->fullname, true, ['context' => $coursecontext])
        ) : s(get_string('coursedeleted', 'local_eventreg', $event->id)),
        s(event_card::when($event)),
        $registered . ($event->maxseats ? ' / ' . $event->maxseats : ''),
        count(registration_manager::waitlist((int) $event->id)),
        s(event_card::price($event)),
        s(implode(', ', $state)),
        implode(' ', $actions),
    ];
}
echo html_writer::table($table);
echo $OUTPUT->footer();
