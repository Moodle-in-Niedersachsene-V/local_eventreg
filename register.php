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
 * Registration for an event, and the own registration with self-cancellation.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/filelib.php');

use local_eventreg\certificate\issue_manager;
use local_eventreg\local\billing;
use local_eventreg\local\event_manager;
use local_eventreg\local\registration_manager;
use local_eventreg\local\school_directory;
use local_eventreg\output\event_card;

$id = required_param('id', PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);

// Visitors without account may see the event if the public overview is switched on.
$visitor = \local_eventreg\local\signup::is_visitor();
if ($visitor) {
    if (!\local_eventreg\local\signup::public_overview()) {
        require_login(null, false);
    }
} else {
    require_login(null, false);
}
$systemcontext = context_system::instance();
if (!$visitor) {
    require_capability('local/eventreg:register', $systemcontext);
}

$event = event_manager::get($id);
$course = get_course($event->courseid);
$coursecontext = context_course::instance($course->id);
$canmanage = !$visitor && has_capability('local/eventreg:manageregistrations', $coursecontext);
$registration = $visitor ? null : registration_manager::get((int) $event->id, (int) $USER->id);
// An announced event may be visible while its course is still hidden. Events hidden from the overview
// stay reachable for their participants and speakers (invoice, certificate).
if (!$event->visible && !$canmanage && !$registration) {
    throw new moodle_exception('error:notavailable', 'local_eventreg');
}

$url = new moodle_url('/local/eventreg/register.php', ['id' => $event->id]);
$PAGE->set_url($url);
$PAGE->set_context($systemcontext);
$PAGE->set_pagelayout('standard');
$title = format_string($course->fullname, true, ['context' => $coursecontext]);
$PAGE->set_title($title);
$PAGE->set_heading(get_string('events', 'local_eventreg'));
$PAGE->navbar->add(get_string('events', 'local_eventreg'), new moodle_url('/local/eventreg/index.php'));
$PAGE->navbar->add($title, $url);

$now = time();
$active = $registration && $registration->status !== registration_manager::STATUS_CANCELLED;
$speaker = $active && $registration->role === registration_manager::ROLE_SPEAKER;

// Self-cancellation: confirmation page first, then a POST with sesskey.
if ($action === 'cancel' && $active) {
    if ($speaker || !event_manager::can_cancel_self($event, $now)) {
        throw new moodle_exception('error:nocancel', 'local_eventreg');
    }
    if (optional_param('confirm', 0, PARAM_BOOL) && confirm_sesskey()) {
        $invoice = registration_manager::cancel($event, $registration);
        $message = get_string('cancelled', 'local_eventreg');
        if ($invoice === 'paid') {
            $message .= ' ' . get_string('cancelled_paid', 'local_eventreg');
        }
        redirect($url, $message, null, \core\output\notification::NOTIFY_SUCCESS);
    }
    echo $OUTPUT->header();
    echo $OUTPUT->heading($title);
    $confirmurl = new moodle_url($url, ['action' => 'cancel', 'confirm' => 1, 'sesskey' => sesskey()]);
    echo $OUTPUT->confirm(
        get_string('cancelconfirm', 'local_eventreg', $title),
        new single_button($confirmurl, get_string('cancelregistration', 'local_eventreg'), 'post', single_button::BUTTON_DANGER),
        new single_button($url, get_string('back'), 'get')
    );
    echo $OUTPUT->footer();
    exit;
}

$event->fullname = $course->fullname;
$card = event_card::export($event, $visitor ? 0 : (int) $USER->id, $now);
$summary = file_rewrite_pluginfile_urls($course->summary, 'pluginfile.php', $coursecontext->id, 'course', 'summary', null);
$card['summary'] = format_text($summary, $course->summaryformat, ['context' => $coursecontext]);
$card['canmanage'] = $canmanage;
$card['manageurl'] = (new moodle_url('/local/eventreg/registrations.php', ['courseid' => $course->id]))->out(false);

$form = null;
if (!$visitor && !$active && $event->visible && ($card['canregister'] || $card['canwaitlist'])) {
    $schools = $event->paid ? school_directory::options() : [];
    $schoolid = 0;
    if ($schools && trim((string) $USER->institution) !== '') {
        foreach (school_directory::get_all() as $school) {
            if (core_text::strtolower($school->name) === core_text::strtolower(trim($USER->institution))) {
                $schoolid = (int) $school->id;
                break;
            }
        }
    }
    $form = new \local_eventreg\form\registration_form($url, [
        'event' => $event,
        'fullname' => fullname($USER),
        'email' => $USER->email,
        'pricetext' => event_card::price($event),
        'schools' => $schools,
        'schoolid' => $schoolid,
        'institution' => (string) $USER->institution,
        'privacyurl' => get_config('local_eventreg', 'privacyurl'),
        'termsurl' => get_config('local_eventreg', 'termsurl'),
        'full' => !$card['canregister'],
    ]);
    $form->set_data(['id' => $event->id]);
    if ($form->is_cancelled()) {
        redirect(new moodle_url('/local/eventreg/index.php'));
    }
    if ($data = $form->get_data()) {
        $eventdata = \local_eventreg\form\registration_form::event_data($data, $event, '');
        $result = registration_manager::register($event, (int) $USER->id, $eventdata);
        registration_manager::set_institution((int) $USER->id, $eventdata->institution);
        $message = get_string(
            $result->status === registration_manager::STATUS_REGISTERED ? 'done:registered' : 'done:waitlisted',
            'local_eventreg'
        );
        redirect($url, $message, null, \core\output\notification::NOTIFY_SUCCESS);
    }
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_eventreg/event_details', $card);

if ($visitor && ($card['canregister'] || $card['canwaitlist'])) {
    // Visitors log in or create an account together with the registration.
    $loginurl = new moodle_url('/local/eventreg/signup.php', ['id' => $event->id, 'action' => 'login']);
    $signupurl = \local_eventreg\local\signup::available()
        ? new moodle_url('/local/eventreg/signup.php', ['id' => $event->id, 'action' => 'signup']) : null;
    echo $OUTPUT->render_from_template('local_eventreg/visitor', [
        'loginurl' => $loginurl->out(false),
        'signupurl' => $signupurl ? $signupurl->out(false) : '',
        'cansignup' => (bool) $signupurl,
        'waitlist' => !$card['canregister'],
    ]);
} else if ($active) {
    $info = [
        'isregistered' => $registration->status === registration_manager::STATUS_REGISTERED,
        'iswaiting' => $registration->status === registration_manager::STATUS_WAITLIST,
        'position' => registration_manager::waitlist_position($registration),
        'registeredon' => userdate($registration->timecreated, get_string('strftimedatetime', 'langconfig')),
        'courseurl' => (new moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
        'isspeaker' => $speaker,
        'contributions' => $speaker ? array_values(array_map(
            fn($line) => ['text' => $line],
            array_filter(explode("\n", (string) $registration->contributions), 'strlen')
        )) : [],
        'hascontributions' => $speaker && (string) $registration->contributions !== '',
        'cancancel' => !$speaker && event_manager::can_cancel_self($event, $now),
        'cancelurl' => (new moodle_url($url, ['action' => 'cancel']))->out(false),
        'canceluntil' => $event->unregend ? userdate($event->unregend, get_string('strftimedatetime', 'langconfig')) : '',
        'hasinvoice' => false,
        'certenabled' => (bool) $event->certenabled && $registration->status === registration_manager::STATUS_REGISTERED,
        'certready' => false,
    ];
    if ($event->paid && $info['isregistered'] && !$speaker) {
        $invoice = billing::invoice_info($event, (int) $USER->id);
        if ($invoice->invoice) {
            $info['hasinvoice'] = true;
            $info['invoicenumber'] = $invoice->invoice->number;
            $info['invoicepaid'] = (bool) $invoice->payment;
            $info['invoiceurl'] = (new moodle_url('/local/eventreg/invoice.php', ['id' => $event->id,
                'invoiceid' => $invoice->invoice->id]))->out(false);
        } else {
            $info['invoicepending'] = true;
        }
    }
    if ($info['certenabled'] && issue_manager::can_receive($event, (int) $USER->id)) {
        $info['certready'] = true;
        $info['certurl'] = (new moodle_url('/local/eventreg/certificate.php', ['id' => $event->id]))->out(false);
        $info['sesskey'] = sesskey();
    }
    echo $OUTPUT->render_from_template('local_eventreg/myregistration', $info);
} else if ($form) {
    $form->display();
} else if ($card['isclosed']) {
    echo $OUTPUT->notification(s($card['statustext']), 'info');
} else {
    echo $OUTPUT->notification(get_string('status:full', 'local_eventreg'), 'info');
}
echo $OUTPUT->footer();
