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
 * Registrations of an event: list, attendance, invoices, payments, certificates and export.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use core\output\notification;
use local_eventreg\certificate\issue_manager;
use local_eventreg\invoice\archive;
use local_eventreg\invoice\delivery;
use local_eventreg\invoice\invoice_manager;
use local_eventreg\invoice\issuer;
use local_eventreg\invoice\payment_manager;
use local_eventreg\local\billing;
use local_eventreg\local\event_manager;
use local_eventreg\local\registration_manager;
use local_eventreg\output\event_card;
use local_eventreg\output\registration_text;

$courseid = required_param('courseid', PARAM_INT);
$status = optional_param('status', 'active', PARAM_ALPHA);
$action = optional_param('action', '', PARAM_ALPHA);
$download = optional_param('download', '', PARAM_ALPHA);
$invoiceid = optional_param('invoiceid', 0, PARAM_INT);

$course = get_course($courseid);
require_login($course);
$context = context_course::instance($course->id);
require_capability('local/eventreg:manageregistrations', $context);

$event = event_manager::get_by_course($course->id);
if (!$event) {
    throw new moodle_exception('error:noevent', 'local_eventreg');
}
if (!in_array($status, ['active', 'registered', 'speaker', 'waitlist', 'cancelled', 'all'], true)) {
    $status = 'active';
}

$url = new moodle_url('/local/eventreg/registrations.php', ['courseid' => $course->id, 'status' => $status]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('registrations', 'local_eventreg'));
$PAGE->set_heading(format_string($course->fullname, true, ['context' => $context]));

/**
 * Shows a confirmation page that posts the selection again with confirm=1.
 *
 * @param moodle_url $url Page URL.
 * @param string $action Action.
 * @param int[] $userids Selected users.
 * @param string $question Question, plain text.
 * @param string[] $lines List items, plain text.
 * @param string $button Label of the confirm button.
 * @param array $extra Further hidden fields.
 * @return void
 */
function local_eventreg_confirm_page(
    moodle_url $url,
    string $action,
    array $userids,
    string $question,
    array $lines,
    string $button,
    array $extra = []
): void {
    global $OUTPUT;

    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string('registrations', 'local_eventreg'));
    echo html_writer::tag('p', s($question));
    echo html_writer::start_tag('ul');
    foreach ($lines as $line) {
        echo html_writer::tag('li', s($line));
    }
    echo html_writer::end_tag('ul');
    echo html_writer::start_tag('form', ['method' => 'post', 'action' => $url->out(false)]);
    $hidden = ['sesskey' => sesskey(), 'action' => $action, 'confirm' => 1] + $extra;
    foreach ($hidden as $name => $value) {
        echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => $name, 'value' => $value]);
    }
    foreach ($userids as $userid) {
        echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'userids[]', 'value' => (int) $userid]);
    }
    echo html_writer::empty_tag('input', ['type' => 'submit', 'value' => $button, 'class' => 'btn btn-primary me-2']);
    echo html_writer::link($url, get_string('cancel'), ['class' => 'btn btn-secondary']);
    echo html_writer::end_tag('form');
    echo $OUTPUT->footer();
    exit;
}

// Cancelling a single invoice: confirmation page, then POST with session key.
if ($action === 'cancelinvoice') {
    $invoice = invoice_manager::get((int) $event->id, $invoiceid);
    if (optional_param('confirm', 0, PARAM_BOOL) && data_submitted()) {
        require_sesskey();
        invoice_manager::cancel($invoice, $context);
        redirect(
            $url,
            get_string('inv:invoicecancelled', 'local_eventreg', $invoice->number),
            null,
            notification::NOTIFY_SUCCESS
        );
    }
    echo $OUTPUT->header();
    echo $OUTPUT->confirm(
        get_string('cancelinvoiceconfirm', 'local_eventreg', s($invoice->number)),
        new single_button(new moodle_url($url, ['action' => 'cancelinvoice', 'invoiceid' => $invoice->id, 'confirm' => 1,
            'sesskey' => sesskey()]), get_string('inv:cancelinvoice', 'local_eventreg'), 'post', single_button::BUTTON_DANGER),
        new single_button($url, get_string('back'), 'get')
    );
    echo $OUTPUT->footer();
    exit;
}

// Bulk actions: always POST with session key.
if ($action !== '' && $action !== 'zip') {
    require_sesskey();
    $userids = array_values(array_unique(array_map('intval', optional_param_array('userids', [], PARAM_INT))));
    // Only users with a registration for this event can be changed.
    $userids = array_values(array_filter($userids, fn($userid) => registration_manager::get((int) $event->id, $userid)));
    if (!$userids) {
        redirect($url, get_string('nothingselected', 'local_eventreg'), null, notification::NOTIFY_WARNING);
    }
    $confirm = optional_param('confirm', 0, PARAM_BOOL);
    switch ($action) {
        case 'attend':
        case 'unattend':
            if ($action === 'attend' && !event_manager::attendance_open($event, time())) {
                $day = $event->eventstart ? userdate($event->eventstart, get_string('strftimedatefullshort', 'langconfig')) : '';
                $message = $day !== ''
                    ? get_string('error:attendancetooearly_date', 'local_eventreg', $day)
                    : get_string('error:attendancetooearly', 'local_eventreg');
                redirect($url, $message, null, notification::NOTIFY_ERROR);
            }
            $count = registration_manager::set_attendance($event, $userids, $action === 'attend');
            redirect($url, get_string('done:attendance', 'local_eventreg', $count), null, notification::NOTIFY_SUCCESS);
            break;
        case 'admit':
            $count = registration_manager::admit($event, $userids);
            redirect($url, get_string('promotedcount', 'local_eventreg', $count), null, notification::NOTIFY_SUCCESS);
            break;
        case 'cancel':
            if (!$confirm) {
                $names = array_map(fn($userid) => fullname(core_user::get_user($userid)), $userids);
                local_eventreg_confirm_page(
                    $url,
                    'cancel',
                    $userids,
                    get_string('cancelconfirm_bulk', 'local_eventreg', count($userids)),
                    $names,
                    get_string('cancelregistration', 'local_eventreg')
                );
            }
            $count = 0;
            foreach ($userids as $userid) {
                $registration = registration_manager::get((int) $event->id, $userid);
                if ($registration->status !== registration_manager::STATUS_CANCELLED) {
                    registration_manager::cancel($event, $registration);
                    $count++;
                }
            }
            redirect($url, get_string('done:cancelled', 'local_eventreg', $count), null, notification::NOTIFY_SUCCESS);
            break;
        case 'markpaid':
            $paiddate = optional_param('paiddate', '', PARAM_ALPHANUMEXT);
            $valid = preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $paiddate, $parts)
                && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
            if (!$valid) {
                redirect($url, get_string('inv:error:paiddate', 'local_eventreg'), null, notification::NOTIFY_ERROR);
            }
            $count = payment_manager::mark_paid($event, $context, $userids, make_timestamp($parts[1], $parts[2], $parts[3], 12));
            redirect($url, get_string('inv:markedpaid', 'local_eventreg', $count), null, notification::NOTIFY_SUCCESS);
            break;
        case 'markunpaid':
            $count = payment_manager::mark_unpaid($event, $context, $userids);
            redirect($url, get_string('inv:markedunpaid', 'local_eventreg', $count), null, notification::NOTIFY_SUCCESS);
            break;
        case 'issueinvoice':
            if (!issuer::is_complete()) {
                redirect($url, get_string('issuermissing', 'local_eventreg'), null, notification::NOTIFY_ERROR);
            }
            $count = 0;
            $missing = 0;
            foreach ($userids as $userid) {
                $registration = registration_manager::get((int) $event->id, $userid);
                if (
                    $registration->status !== registration_manager::STATUS_REGISTERED
                        || invoice_manager::get_current((int) $event->id, $userid)
                ) {
                    continue;
                }
                if (!billing::has_address($registration)) {
                    $missing++;
                    continue;
                }
                if (billing::issue_invoice($event, $registration, false)) {
                    $count++;
                }
            }
            $message = get_string('done:issued', 'local_eventreg', $count);
            if ($missing) {
                $message .= ' ' . get_string('done:noaddress', 'local_eventreg', $missing);
            }
            redirect($url, $message, null, $missing ? notification::NOTIFY_WARNING : notification::NOTIFY_SUCCESS);
            break;
        case 'sendinvoice':
            $invoices = delivery::sendable_invoices($event, $userids);
            if (!$invoices) {
                redirect($url, get_string('inv:sendnoinvoices', 'local_eventreg'), null, notification::NOTIFY_WARNING);
            }
            if (!$confirm) {
                $dateformat = get_string('strftimedate', 'langconfig');
                $lines = [];
                foreach ($invoices as $invoice) {
                    $lines[] = $invoice->number . ' · ' . $invoice->participantname . ($invoice->timeemailed
                        ? ' ' . get_string('inv:emailedon', 'local_eventreg', userdate($invoice->timeemailed, $dateformat)) : '');
                }
                $question = get_string('inv:sendconfirm', 'local_eventreg', (object) [
                    'count' => count($invoices),
                    'without' => count($userids) - count($invoices),
                    'already' => count(array_filter($invoices, fn($invoice) => $invoice->timeemailed)),
                ]);
                local_eventreg_confirm_page(
                    $url,
                    'sendinvoice',
                    array_map(fn($invoice) => (int) $invoice->userid, $invoices),
                    $question,
                    $lines,
                    get_string('inv:sendnow', 'local_eventreg', count($invoices))
                );
            }
            delivery::queue($context, array_keys($invoices));
            redirect($url, get_string('inv:sendqueued', 'local_eventreg', count($invoices)), null, notification::NOTIFY_SUCCESS);
            break;
        case 'downloadzip':
            $overview = billing::invoice_overview($event);
            $invoices = [];
            foreach ($userids as $userid) {
                $entry = $overview[$userid] ?? null;
                foreach ($entry ? array_merge($entry->invoice ? [$entry->invoice] : [], $entry->cancelled) : [] as $invoice) {
                    $invoices[$invoice->number] = $invoice;
                }
            }
            if (!$invoices) {
                redirect($url, get_string('inv:sendnoinvoices', 'local_eventreg'), null, notification::NOTIFY_WARNING);
            }
            ksort($invoices);
            archive::send(
                array_values($invoices),
                fn($invoice) => $invoice->timecancelled ? null : ($overview[(int) $invoice->userid]->payment ?? null),
                $course->shortname . ' ' . get_string('inv:zipfile', 'local_eventreg')
            );
            break;
        case 'sendcert':
            if (!$confirm) {
                $ready = array_values(array_filter($userids, fn($userid) => issue_manager::can_receive($event, $userid)));
                if (!$ready) {
                    redirect($url, get_string('cert:nonready', 'local_eventreg'), null, notification::NOTIFY_WARNING);
                }
                $names = array_map(fn($userid) => fullname(core_user::get_user($userid)), $ready);
                local_eventreg_confirm_page(
                    $url,
                    'sendcert',
                    $ready,
                    get_string('cert:sendconfirm', 'local_eventreg', (object) ['count' => count($ready),
                        'without' => count($userids) - count($ready)]),
                    $names,
                    get_string('cert:sendnow', 'local_eventreg', count($ready))
                );
            }
            \local_eventreg\task\send_certificates::queue((int) $event->id, $userids, true);
            redirect(
                $url,
                get_string('cert:sendqueued', 'local_eventreg', count($userids)),
                null,
                notification::NOTIFY_SUCCESS
            );
            break;
        default:
            throw new moodle_exception('invalidparameter', 'debug');
    }
}

// All registrations with user names.
$registrations = $DB->get_records_sql(
    "SELECT r.*, u.email, u.institution, u.firstname, u.lastname, u.firstnamephonetic, u.lastnamephonetic,
            u.middlename, u.alternatename
       FROM {local_eventreg_regs} r
       JOIN {user} u ON u.id = r.userid AND u.deleted = 0
      WHERE r.eventid = :eventid
   ORDER BY r.status ASC, r.timecreated ASC, r.id ASC",
    ['eventid' => $event->id]
);
$invoices = $event->paid ? billing::invoice_overview($event) : [];
$certificates = $event->certenabled ? issue_manager::get_all((int) $event->id) : [];

$counts = ['registered' => 0, 'waitlist' => 0, 'cancelled' => 0, 'attended' => 0, 'paid' => 0, 'invoices' => 0,
    'pending' => 0, 'pendingwait' => 0, 'speakers' => 0];
$waitpos = 0;
$rows = [];
foreach ($registrations as $registration) {
    $isspeaker = $registration->role === registration_manager::ROLE_SPEAKER;
    $active = $registration->status === registration_manager::STATUS_REGISTERED;
    if ($active && $isspeaker) {
        $counts['speakers']++;
    } else {
        $counts[$registration->status] = ($counts[$registration->status] ?? 0) + 1;
    }
    $info = $invoices[(int) $registration->userid] ?? null;
    if ($active && !$isspeaker && $registration->attended) {
        $counts['attended']++;
    }
    if ($active && !$isspeaker && $info && $info->payment) {
        $counts['paid']++;
    }
    if ($active && !$isspeaker && $info && $info->invoice) {
        $counts['invoices']++;
    }
    $position = 0;
    if ($registration->status === registration_manager::STATUS_WAITLIST) {
        $waitpos++;
        $position = $waitpos;
    }
    $show = match ($status) {
        'active' => $registration->status !== registration_manager::STATUS_CANCELLED,
        'speaker' => $active && $isspeaker,
        'registered' => $active && !$isspeaker,
        'all' => true,
        default => $registration->status === $status,
    };
    if ($show) {
        $registration->position = $position;
        $registration->invoiceinfo = $info;
        $registration->certificate = $certificates[(int) $registration->userid] ?? null;
        $rows[(int) $registration->userid] = $registration;
    }
}

// All invoices of the shown participants, cancelled ones included, as ZIP file.
if ($action === 'zip') {
    $all = [];
    foreach ($rows as $row) {
        $entry = $row->invoiceinfo;
        foreach ($entry ? array_merge($entry->invoice ? [$entry->invoice] : [], $entry->cancelled) : [] as $invoice) {
            $all[$invoice->number] = $invoice;
        }
    }
    ksort($all);
    archive::send(
        array_values($all),
        fn($invoice) => $invoice->timecancelled ? null : ($invoices[(int) $invoice->userid]->payment ?? null),
        $course->shortname . ' ' . get_string('inv:zipfile', 'local_eventreg')
    );
}

$dateformat = get_string('strftimedatefullshort', 'langconfig');
if ($download === 'csv') {
    $columns = [
        'lastname' => get_string('lastname'),
        'firstname' => get_string('firstname'),
        'email' => get_string('email'),
        'institution' => get_string('institution'),
        'status' => get_string('status', 'local_eventreg'),
        'contributions' => get_string('contributions', 'local_eventreg'),
        'registered' => get_string('registeredon', 'local_eventreg'),
        'note' => get_string('note', 'local_eventreg'),
    ];
    if ($event->paid) {
        $columns += [
            'recipienttype' => get_string('recipienttype', 'local_eventreg'),
            'organisation' => get_string('organisation', 'local_eventreg'),
            'recipientname' => get_string('recipientname', 'local_eventreg'),
            'street' => get_string('street', 'local_eventreg'),
            'postcode' => get_string('postcode', 'local_eventreg'),
            'city' => get_string('city'),
            'reference' => get_string('reference', 'local_eventreg'),
            'invoice' => get_string('invoice', 'local_eventreg'),
            'amount' => get_string('price', 'local_eventreg'),
            'paid' => get_string('inv:datepaid', 'local_eventreg'),
        ];
    }
    $columns['attended'] = get_string('attended', 'local_eventreg');
    if ($event->certenabled) {
        $columns['certificate'] = get_string('certificate', 'local_eventreg');
    }
    $data = [];
    foreach ($rows as $row) {
        $line = [
            'lastname' => $row->lastname,
            'firstname' => $row->firstname,
            'email' => $row->email,
            'institution' => $row->institution,
            'status' => registration_text::status($row),
            'contributions' => (string) $row->contributions,
            'registered' => userdate($row->timecreated, get_string('strftimedatetimeshort', 'langconfig')),
            'note' => $row->note,
        ];
        if ($event->paid) {
            $info = $row->invoiceinfo;
            $line += [
                'recipienttype' => $row->recipienttype === ''
                    ? '' : get_string('recipient:' . $row->recipienttype, 'local_eventreg'),
                'organisation' => $row->organisation,
                'recipientname' => $row->recipientname,
                'street' => $row->street,
                'postcode' => $row->postcode,
                'city' => $row->city,
                'reference' => $row->reference,
                'invoice' => $info && $info->invoice ? $info->invoice->number : '',
                'amount' => $info && $info->invoice ? format_float((float) $info->invoice->amount, 2) : '',
                'paid' => $info && $info->payment ? userdate($info->payment->timepaid, $dateformat) : '',
            ];
        }
        $attended = registration_text::attended($event, $row);
        $line['attended'] = $attended ? userdate($attended, $dateformat) : '';
        if ($event->certenabled) {
            $line['certificate'] = $row->certificate ? userdate($row->certificate->timecreated, $dateformat) : '';
        }
        $data[] = $line;
    }
    $filename = clean_filename(get_string('registrations', 'local_eventreg') . ' ' . $course->shortname);
    \core\dataformat::download_data($filename, 'csv', $columns, $data);
    exit;
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('registrations', 'local_eventreg') . $OUTPUT->help_icon('registrations', 'local_eventreg'));
echo html_writer::tag(
    'p',
    s(event_card::when($event)) . ($event->location !== '' ? ' · ' . s($event->location) : ''),
    ['class' => 'text-muted']
);
if ($event->paid && !issuer::is_complete()) {
    echo $OUTPUT->notification(get_string('issuermissing', 'local_eventreg'), notification::NOTIFY_WARNING);
}

// Statistics.
$stats = [
    get_string('stat:registered', 'local_eventreg') => $counts['registered'] . ($event->maxseats ? ' / ' . $event->maxseats : ''),
    get_string('stat:speakers', 'local_eventreg') => $counts['speakers'],
    get_string('stat:waitlist', 'local_eventreg') => $counts['waitlist'],
    get_string('stat:pending', 'local_eventreg') => $counts['pending'] + $counts['pendingwait'],
    get_string('stat:cancelled', 'local_eventreg') => $counts['cancelled'],
    get_string('stat:attended', 'local_eventreg') => $counts['attended'],
];
if ($event->paid) {
    $stats[get_string('stat:invoices', 'local_eventreg')] = $counts['invoices'] . ' / ' . $counts['registered'];
    $stats[get_string('stat:paid', 'local_eventreg')] = $counts['paid'] . ' / ' . $counts['registered'];
}
if ($event->certenabled) {
    $stats[get_string('stat:certificates', 'local_eventreg')] = count($certificates);
}
echo html_writer::start_div('d-flex flex-wrap gap-3 mb-3');
foreach ($stats as $label => $value) {
    echo html_writer::div(
        html_writer::div(s($label), 'small text-muted') . html_writer::div(s($value), 'fs-4 fw-bold'),
        'border rounded px-3 py-2'
    );
}
echo html_writer::end_div();

// Links and status filter.
$links = [
    html_writer::link(
        new moodle_url('/local/eventreg/register.php', ['id' => $event->id]),
        get_string('registrationpage', 'local_eventreg'),
        ['class' => 'btn btn-secondary']
    ),
    html_writer::link(
        new moodle_url('/local/eventreg/import.php', ['courseid' => $course->id]),
        get_string('importparticipants', 'local_eventreg'),
        ['class' => 'btn btn-secondary']
    ),
    html_writer::link(
        new moodle_url('/local/eventreg/addspeaker.php', ['courseid' => $course->id]),
        get_string('addspeaker', 'local_eventreg'),
        ['class' => 'btn btn-secondary']
    ),
    html_writer::link(
        new moodle_url($url, ['download' => 'csv']),
        get_string('exportcsv', 'local_eventreg'),
        ['class' => 'btn btn-secondary']
    ),
];
if ($event->paid) {
    $links[] = html_writer::link(
        new moodle_url($url, ['action' => 'zip']),
        get_string('inv:zipall', 'local_eventreg'),
        ['class' => 'btn btn-secondary']
    );
    $links[] = html_writer::link(
        new moodle_url('/local/eventreg/preview.php', ['id' => $event->id, 'type' => 'invoice']),
        get_string('previewinvoice', 'local_eventreg'),
        ['class' => 'btn btn-secondary', 'target' => '_blank']
    );
}
if ($event->certenabled) {
    $links[] = html_writer::link(
        new moodle_url('/local/eventreg/preview.php', ['id' => $event->id, 'type' => 'certificate']),
        get_string('previewcertificate', 'local_eventreg'),
        ['class' => 'btn btn-secondary', 'target' => '_blank']
    );
    $links[] = html_writer::link(
        new moodle_url('/local/eventreg/preview.php', ['id' => $event->id, 'type' => 'speaker']),
        get_string('previewspeaker', 'local_eventreg'),
        ['class' => 'btn btn-secondary', 'target' => '_blank']
    );
}
if (has_capability('local/eventreg:manageevents', context_system::instance())) {
    $links[] = html_writer::link(
        new moodle_url('/local/eventreg/edit.php', ['id' => $event->id]),
        get_string('editevent', 'local_eventreg'),
        ['class' => 'btn btn-secondary']
    );
}
echo html_writer::div(implode(' ', $links), 'mb-3 d-flex flex-wrap gap-2');

$options = [];
foreach (['active', 'registered', 'speaker', 'waitlist', 'cancelled', 'all'] as $key) {
    $options[$key] = get_string('filter:' . $key, 'local_eventreg');
}
$select = new single_select(
    new moodle_url('/local/eventreg/registrations.php', ['courseid' => $course->id]),
    'status',
    $options,
    $status,
    null
);
$select->set_label(get_string('status', 'local_eventreg'));
echo html_writer::div($OUTPUT->render($select), 'mb-3');

if (!$rows) {
    echo $OUTPUT->notification(get_string('noregistrations', 'local_eventreg'), 'info');
    echo $OUTPUT->footer();
    exit;
}

echo html_writer::start_tag('form', ['method' => 'post', 'action' => $url->out(false), 'id' => 'local-eventreg-bulk']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);

$table = new html_table();
$table->attributes['class'] = 'generaltable table-sm';
$table->head = [
    html_writer::checkbox('selectall', 1, false, '', ['id' => 'local-eventreg-selectall',
        'aria-label' => get_string('selectall'), 'data-action' => 'toggle', 'data-togglegroup' => 'local-eventreg-regs',
        'data-toggle' => 'toggler']),
    get_string('fullname'),
    get_string('status', 'local_eventreg'),
    get_string('registeredon', 'local_eventreg'),
];
if ($event->paid) {
    $table->head[] = get_string('recipient', 'local_eventreg');
    $table->head[] = get_string('invoice', 'local_eventreg');
    $table->head[] = get_string('inv:datepaid', 'local_eventreg');
    $table->head[] = get_string('inv:emailed', 'local_eventreg');
} else {
    $table->head[] = get_string('institution');
}
$table->head[] = get_string('attended', 'local_eventreg');
if ($event->certenabled) {
    $table->head[] = get_string('certificate', 'local_eventreg');
}
$table->head[] = get_string('note', 'local_eventreg');
$table->head[] = get_string('actions');

foreach ($rows as $row) {
    $name = html_writer::link(
        new moodle_url('/user/view.php', ['id' => $row->userid, 'course' => $course->id]),
        s(fullname($row))
    ) . html_writer::div(s($row->email), 'small text-muted');
    if ($row->role === registration_manager::ROLE_SPEAKER && (string) $row->contributions !== '') {
        $name .= html_writer::div(nl2br(s($row->contributions)), 'small');
    }
    $cells = [
        html_writer::checkbox('userids[]', $row->userid, false, '', ['class' => 'local-eventreg-select',
            'aria-label' => fullname($row), 'data-action' => 'toggle', 'data-togglegroup' => 'local-eventreg-regs',
            'data-toggle' => 'target']),
        $name,
        s(registration_text::status($row)),
        s(userdate($row->timecreated, get_string('strftimedatetimeshort', 'langconfig'))),
    ];
    $actions = [html_writer::link(new moodle_url('/local/eventreg/editreg.php', ['courseid' => $course->id,
        'userid' => $row->userid]), $OUTPUT->pix_icon('t/edit', get_string('editregistration', 'local_eventreg')))];
    $noinvoices = !$row->invoiceinfo || (!$row->invoiceinfo->invoice && !$row->invoiceinfo->cancelled);
    if ($event->paid && $row->role === registration_manager::ROLE_SPEAKER && $noinvoices) {
        array_push($cells, '–', '–', '–', '–');
    } else if ($event->paid) {
        $info = $row->invoiceinfo;
        $invoicecell = '-';
        if ($info && $info->invoice) {
            $invoicecell = html_writer::link(new moodle_url('/local/eventreg/invoice.php', ['id' => $event->id,
                'invoiceid' => $info->invoice->id, 'inline' => 1]), s($info->invoice->number), ['target' => '_blank']);
            $actions[] = html_writer::link(
                new moodle_url($url, ['action' => 'cancelinvoice', 'invoiceid' => $info->invoice->id]),
                $OUTPUT->pix_icon('t/block', get_string('inv:cancelinvoice', 'local_eventreg'))
            );
        }
        foreach ($info ? $info->cancelled : [] as $cancelled) {
            $invoicecell .= html_writer::div(
                html_writer::link(
                    new moodle_url('/local/eventreg/invoice.php', ['id' => $event->id,
                    'invoiceid' => $cancelled->id, 'inline' => 1]),
                    s(get_string('inv:cancellednumber', 'local_eventreg', $cancelled->number)),
                    ['target' => '_blank']
                ),
                'small text-muted'
            );
        }
        $cells[] = s(registration_text::recipient($row));
        $cells[] = $invoicecell;
        $cells[] = $info && $info->payment ? s(userdate($info->payment->timepaid, $dateformat)) : '-';
        $cells[] = $info && $info->invoice && $info->invoice->timeemailed
            ? s(userdate($info->invoice->timeemailed, $dateformat)) : '-';
    } else {
        $cells[] = s($row->institution);
    }
    $attended = registration_text::attended($event, $row);
    $cells[] = $attended
        ? $OUTPUT->pix_icon('i/checked', get_string('attended', 'local_eventreg')) . ' ' . s(userdate($attended, $dateformat))
            . ($row->attended ? '' : html_writer::div(get_string('attended:speaker', 'local_eventreg'), 'small text-muted'))
        : '';
    if ($event->certenabled) {
        if ($row->certificate) {
            $cells[] = html_writer::link(new moodle_url('/local/eventreg/certificate.php', ['id' => $event->id,
                'userid' => $row->userid, 'sesskey' => sesskey()]), s(userdate($row->certificate->timecreated, $dateformat)));
        } else if (
            $row->status === registration_manager::STATUS_REGISTERED
                && issue_manager::can_receive($event, (int) $row->userid)
        ) {
            $cells[] = html_writer::span(get_string('cert:readynotissued', 'local_eventreg'), 'small text-muted');
        } else {
            $cells[] = '';
        }
    }
    $cells[] = s($row->note);
    $cells[] = implode(' ', $actions);
    $table->data[] = $cells;
}
echo html_writer::div(html_writer::table($table), 'table-responsive');

$actions = [
    get_string('actiongroup:registration', 'local_eventreg') => [
        'attend' => get_string('action:attend', 'local_eventreg'),
        'unattend' => get_string('action:unattend', 'local_eventreg'),
        'admit' => get_string('action:admit', 'local_eventreg'),
        'cancel' => get_string('action:cancel', 'local_eventreg'),
    ],
];
if ($event->paid) {
    $actions[get_string('actiongroup:invoice', 'local_eventreg')] = [
        'issueinvoice' => get_string('action:issueinvoice', 'local_eventreg'),
        'sendinvoice' => get_string('inv:sendemail', 'local_eventreg'),
        'markpaid' => get_string('inv:markpaid', 'local_eventreg'),
        'markunpaid' => get_string('inv:markunpaid', 'local_eventreg'),
        'downloadzip' => get_string('inv:downloadzip', 'local_eventreg'),
    ];
}
if ($event->certenabled) {
    $actions[get_string('actiongroup:certificate', 'local_eventreg')] = [
        'sendcert' => get_string('action:sendcert', 'local_eventreg'),
    ];
}
$selectoptions = [];
foreach ($actions as $group => $items) {
    $selectoptions[] = [$group => $items];
}
echo html_writer::start_div('d-flex flex-wrap gap-2 align-items-center');
echo html_writer::label(get_string('withselected', 'local_eventreg'), 'local-eventreg-action', false, ['class' => 'me-1']);
echo html_writer::select($selectoptions, 'action', '', ['' => 'choosedots'], ['id' => 'local-eventreg-action',
    'class' => 'form-select w-auto']);
if ($event->paid) {
    echo html_writer::label(get_string('inv:datepaid', 'local_eventreg'), 'local-eventreg-paiddate', false, ['class' => 'ms-2']);
    echo html_writer::empty_tag('input', ['type' => 'date', 'name' => 'paiddate', 'id' => 'local-eventreg-paiddate',
        'value' => date('Y-m-d'), 'class' => 'form-control w-auto']);
}
echo html_writer::empty_tag('input', ['type' => 'submit', 'class' => 'btn btn-primary', 'value' => get_string('go')]);
echo $OUTPUT->help_icon('attendance', 'local_eventreg');
if ($event->paid) {
    echo $OUTPUT->help_icon('inv:markpaid', 'local_eventreg');
}
echo html_writer::end_div();
echo html_writer::end_tag('form');

$PAGE->requires->js_call_amd('core/checkbox-toggleall', 'init');
echo $OUTPUT->footer();
