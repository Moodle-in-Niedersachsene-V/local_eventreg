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

use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests of the registration: seats, waiting list, cancellation, invoice and attendance.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(registration_manager::class)]
#[CoversClass(event_manager::class)]
#[CoversClass(billing::class)]
final class registration_manager_test extends \advanced_testcase {
    /**
     * Returns the generator of the plugin.
     *
     * @return \local_eventreg_generator Generator.
     */
    private function generator(): \local_eventreg_generator {
        return $this->getDataGenerator()->get_plugin_generator('local_eventreg');
    }

    public function test_register_enrols_into_course_and_group(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $event = $this->generator()->create_event($course);
        $user = $this->getDataGenerator()->create_user();
        $messages = $this->redirectMessages();

        $registration = registration_manager::register($event, (int) $user->id, (object) ['note' => " Rollstuhl\t "]);

        $this->assertSame(registration_manager::STATUS_REGISTERED, $registration->status);
        $this->assertSame('Rollstuhl', $registration->note);
        $context = \context_course::instance($course->id);
        $this->assertTrue(is_enrolled($context, $user->id, '', true));
        $this->assertTrue(user_has_role_assignment(
            $user->id,
            $DB->get_field('role', 'id', ['shortname' => 'student']),
            $context->id
        ));
        $event = event_manager::get((int) $event->id);
        $this->assertTrue(groups_is_member($event->groupid, $user->id));
        $this->assertSame(get_string('groupname_default', 'local_eventreg'), groups_get_group_name($event->groupid));
        $this->assertCount(1, $messages->get_messages());
        $this->assertSame('registration', $messages->get_messages()[0]->eventtype);

        $this->expectException(\moodle_exception::class);
        registration_manager::register($event, (int) $user->id, new \stdClass());
    }

    public function test_full_event_uses_waiting_list_and_moves_up_after_cancellation(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $event = $this->generator()->create_event($course, ['maxseats' => 1]);
        $first = $this->getDataGenerator()->create_user();
        $second = $this->getDataGenerator()->create_user();
        $third = $this->getDataGenerator()->create_user();
        $messages = $this->redirectMessages();

        $one = registration_manager::register($event, (int) $first->id, new \stdClass());
        $two = registration_manager::register($event, (int) $second->id, new \stdClass());
        $three = registration_manager::register($event, (int) $third->id, new \stdClass());

        $this->assertSame(registration_manager::STATUS_WAITLIST, $two->status);
        $this->assertSame(2, registration_manager::waitlist_position($three));
        $context = \context_course::instance($course->id);
        $this->assertFalse(is_enrolled($context, $second->id));

        $messages->clear();
        $this->assertSame('none', registration_manager::cancel($event, $one));

        $this->assertFalse(is_enrolled($context, $first->id));
        $this->assertSame(registration_manager::STATUS_REGISTERED, registration_manager::get(
            (int) $event->id,
            (int) $second->id
        )->status);
        $this->assertTrue(is_enrolled($context, $second->id));
        $this->assertSame(1, registration_manager::waitlist_position(registration_manager::get(
            (int) $event->id,
            (int) $third->id
        )));
        $types = array_map(fn($message) => $message->eventtype, $messages->get_messages());
        $this->assertEqualsCanonicalizing(['cancelled', 'promoted'], $types);

        // A cancelled participant can register again and goes to the end of the waiting list.
        $this->waitForSecond();
        $again = registration_manager::register($event, (int) $first->id, new \stdClass());
        $this->assertSame(registration_manager::STATUS_WAITLIST, $again->status);
        $this->assertSame((int) $one->id, (int) $again->id);
        $this->assertSame(2, registration_manager::waitlist_position($again));
    }

    public function test_full_event_without_waiting_list_refuses(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $event = $this->generator()->create_event($course, ['maxseats' => 1, 'waitlist' => 0]);
        $this->redirectMessages();
        registration_manager::register($event, (int) $this->getDataGenerator()->create_user()->id, new \stdClass());

        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('error:full', 'local_eventreg'));
        registration_manager::register($event, (int) $this->getDataGenerator()->create_user()->id, new \stdClass());
    }

    public function test_closed_registration_refuses(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $event = $this->generator()->create_event($course, ['regend' => time() - HOURSECS]);

        $this->assertFalse(event_manager::is_open($event, time()));
        $this->expectException(\moodle_exception::class);
        registration_manager::register($event, (int) $this->getDataGenerator()->create_user()->id, new \stdClass());
    }

    public function test_admit_moves_up_beyond_the_seats(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $event = $this->generator()->create_event($course, ['maxseats' => 1]);
        $first = $this->getDataGenerator()->create_user();
        $second = $this->getDataGenerator()->create_user();
        $this->redirectMessages();
        registration_manager::register($event, (int) $first->id, new \stdClass());
        registration_manager::register($event, (int) $second->id, new \stdClass());

        $this->assertSame(1, registration_manager::admit($event, [(int) $second->id, (int) $first->id]));
        $this->assertSame(2, registration_manager::count_registered((int) $event->id));
        $this->assertTrue(is_enrolled(\context_course::instance($course->id), $second->id));
    }

    public function test_paid_event_issues_and_cancels_the_invoice(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->generator()->set_issuer();
        $course = $this->getDataGenerator()->create_course(['fullname' => 'Moodle-Tagung']);
        $start = make_timestamp(2027, 3, 12, 9);
        $event = $this->generator()->create_event($course, ['paid' => 1, 'price' => 89.5, 'eventstart' => $start]);
        $user = $this->getDataGenerator()->create_user();
        $this->redirectMessages();
        $registration = registration_manager::register($event, (int) $user->id, $this->generator()->school_address());

        $info = billing::invoice_info($event, (int) $user->id);
        $this->assertNotNull($info->invoice);
        $year = (int) date('Y');
        $this->assertSame("RE-$year-0001", $info->invoice->number);
        $this->assertSame('BBS am Schölerberg', $info->invoice->organisation);
        $this->assertSame('B-17', $info->invoice->reference);
        $this->assertSame('Tagungsbeitrag', $info->invoice->itemtext);
        $this->assertSame('Moodle-Tagung', $info->invoice->coursename);
        $this->assertSame($start, (int) $info->invoice->servicedate);
        $this->assertEquals(89.5, (float) $info->invoice->amount);
        $this->assertCount(1, \core\task\manager::get_adhoc_tasks('\local_eventreg\task\send_invoices'));
        $overview = billing::invoice_overview($event);
        $this->assertSame($info->invoice->number, $overview[(int) $user->id]->invoice->number);

        $this->assertSame('cancelled', registration_manager::cancel($event, $registration));
        $this->assertNull(billing::invoice_info($event, (int) $user->id)->invoice);
        $this->assertCount(1, billing::invoice_overview($event)[(int) $user->id]->cancelled);
    }

    public function test_paid_invoice_is_kept_on_cancellation(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->generator()->set_issuer();
        $course = $this->getDataGenerator()->create_course();
        $event = $this->generator()->create_event($course, ['paid' => 1, 'price' => 50]);
        $user = $this->getDataGenerator()->create_user();
        $this->redirectMessages();
        $registration = registration_manager::register($event, (int) $user->id, $this->generator()->school_address());
        \local_eventreg\invoice\payment_manager::mark_paid(
            $event,
            \context_course::instance($course->id),
            [(int) $user->id],
            time()
        );

        $this->assertSame('paid', registration_manager::cancel($event, $registration));
        $this->assertNotNull(billing::invoice_info($event, (int) $user->id)->invoice);
    }

    public function test_no_invoice_without_issuer_settings(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $event = $this->generator()->create_event($course, ['paid' => 1, 'price' => 50]);
        $user = $this->getDataGenerator()->create_user();
        $this->redirectMessages();
        $registration = registration_manager::register($event, (int) $user->id, $this->generator()->school_address());

        $this->assertSame(registration_manager::STATUS_REGISTERED, $registration->status);
        $this->assertNull(billing::invoice_info($event, (int) $user->id)->invoice);
    }

    public function test_attendance_releases_the_certificate_and_sends_it(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $event = $this->generator()->create_event($course, ['certemail' => 1, 'eventstart' => time() - HOURSECS]);
        $user = $this->getDataGenerator()->create_user();
        $this->redirectMessages();
        registration_manager::register($event, (int) $user->id, new \stdClass());

        $this->assertFalse(\local_eventreg\api::has_attended((int) $course->id, (int) $user->id));
        $this->assertFalse(\local_eventreg\certificate\issue_manager::can_receive($event, (int) $user->id));

        $sink = $this->redirectEvents();
        $this->assertSame(1, registration_manager::set_attendance($event, [(int) $user->id], true));
        $this->assertCount(1, array_filter(
            $sink->get_events(),
            fn($e) => $e instanceof \local_eventreg\event\attendance_updated
        ));
        $sink->close();
        $this->assertTrue(\local_eventreg\certificate\issue_manager::can_receive($event, (int) $user->id));
        $this->assertCount(1, \core\task\manager::get_adhoc_tasks('\local_eventreg\task\send_certificates'));

        $emails = $this->redirectEmails();
        $this->expectOutputRegex('/Sent 1 certificate/');
        $this->runAdhocTasks('\local_eventreg\task\send_certificates');
        $this->assertCount(1, $emails->get_messages());
        $issue = \local_eventreg\certificate\issue_manager::get((int) $event->id, (int) $user->id);
        $this->assertNotNull($issue);
        $this->assertGreaterThan(0, (int) $issue->timeemailed);
        $this->assertSame(10, strlen($issue->code));
    }

    public function test_course_completion_releases_the_certificate(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $event = $this->generator()->create_event($course);
        $user = $this->getDataGenerator()->create_user();
        $this->redirectMessages();
        registration_manager::register($event, (int) $user->id, new \stdClass());
        $this->assertFalse(\local_eventreg\certificate\issue_manager::can_receive($event, (int) $user->id));

        $DB->insert_record('course_completions', (object) ['course' => $course->id, 'userid' => $user->id,
            'timeenrolled' => time(), 'timestarted' => time(), 'timecompleted' => time(), 'reaggregate' => 0]);
        $this->assertTrue(\local_eventreg\certificate\issue_manager::can_receive($event, (int) $user->id));

        $DB->set_field('local_eventreg_events', 'certenabled', 0, ['id' => $event->id]);
        $this->assertFalse(\local_eventreg\certificate\issue_manager::can_receive(
            event_manager::get((int) $event->id),
            (int) $user->id
        ));
    }

    public function test_certificate_pdf_and_invoice_pdf_are_built(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->generator()->set_issuer();
        $course = $this->getDataGenerator()->create_course();
        $event = $this->generator()->create_event($course, ['paid' => 1, 'price' => 20]);
        $user = $this->getDataGenerator()->create_user();
        $context = \context_course::instance($course->id);
        $this->redirectMessages();
        registration_manager::register($event, (int) $user->id, $this->generator()->school_address());

        $issue = \local_eventreg\certificate\issue_manager::issue($event, (int) $user->id);
        $pdf = \local_eventreg\certificate\certificate_pdf::build($event, $course, $user, $issue, $context);
        $this->assertStringStartsWith('%PDF', $pdf);
        $invoice = billing::invoice_info($event, (int) $user->id)->invoice;
        $this->assertStringStartsWith('%PDF', \local_eventreg\invoice\invoice_pdf::build($invoice, null));
        $sample = \local_eventreg\invoice\invoice_pdf::sample($event, $course, $user);
        $this->assertStringStartsWith('%PDF', \local_eventreg\invoice\invoice_pdf::build($sample, null, true));
    }

    public function test_update_address_and_institution(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $event = $this->generator()->create_event($course, ['paid' => 1, 'price' => 10]);
        $user = $this->getDataGenerator()->create_user(['institution' => '']);
        $this->redirectMessages();
        $registration = registration_manager::register($event, (int) $user->id, $this->generator()->school_address());

        $address = $this->generator()->school_address();
        $address->street = 'Neue Straße 2';
        $address->note = 'Rollstuhl';
        registration_manager::update_address($event, $registration, $address);
        $stored = registration_manager::get((int) $event->id, (int) $user->id);
        $this->assertSame('Neue Straße 2', $stored->street);
        $this->assertSame('Rollstuhl', $stored->note);

        registration_manager::set_institution((int) $user->id, 'BBS am Schölerberg');
        $this->assertSame('BBS am Schölerberg', \core_user::get_user($user->id)->institution);
    }

    public function test_saving_the_event_keeps_invoice_and_certificate_settings(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $event = $this->generator()->create_event($course, ['paid' => 1, 'price' => 20, 'paymentdays' => 30]);
        $data = clone $event;
        $data->certtopicseditor = ['text' => '<p>Neu</p>', 'format' => FORMAT_HTML];
        $data->price = 35;
        $saved = event_manager::save($data);
        $this->assertEquals(35, (float) $saved->price);
        $this->assertSame(30, (int) $saved->paymentdays);
        $this->assertSame('<p>Neu</p>', $saved->certtopics);
    }

    public function test_unenrolment_cancels_the_registration(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $event = $this->generator()->create_event($course, ['maxseats' => 1]);
        $first = $this->getDataGenerator()->create_user();
        $second = $this->getDataGenerator()->create_user();
        $this->redirectMessages();
        registration_manager::register($event, (int) $first->id, new \stdClass());
        registration_manager::register($event, (int) $second->id, new \stdClass());

        registration_manager::unenrol($event, (int) $first->id);

        $this->assertSame(
            registration_manager::STATUS_CANCELLED,
            registration_manager::get((int) $event->id, (int) $first->id)->status
        );
        $this->assertSame(
            registration_manager::STATUS_REGISTERED,
            registration_manager::get((int) $event->id, (int) $second->id)->status
        );
    }

    public function test_self_cancellation_deadline(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $now = time();
        $this->assertTrue(event_manager::can_cancel_self($this->generator()->create_event(
            $course,
            ['unregend' => $now + HOURSECS]
        ), $now));
        $other = $this->getDataGenerator()->create_course();
        $this->assertFalse(event_manager::can_cancel_self($this->generator()->create_event(
            $other,
            ['unregend' => $now - HOURSECS]
        ), $now));
        $third = $this->getDataGenerator()->create_course();
        $this->assertFalse(event_manager::can_cancel_self($this->generator()->create_event($third, ['unregend' => 0]), $now));
    }

    public function test_delete_free_event(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $event = $this->generator()->create_event($course);
        $user = $this->getDataGenerator()->create_user();
        $this->redirectMessages();
        registration_manager::register($event, (int) $user->id, new \stdClass());

        $this->assertTrue(event_manager::deletion_info($event)->archived);
        event_manager::delete($event);
        $this->assertFalse($DB->record_exists('local_eventreg_events', ['id' => $event->id]));
        $this->assertFalse($DB->record_exists('local_eventreg_regs', ['eventid' => $event->id]));
        $this->assertTrue(is_enrolled(\context_course::instance($course->id), $user->id));
    }

    public function test_paid_event_is_deleted_only_after_saving_the_invoices(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->generator()->set_issuer();
        $course = $this->getDataGenerator()->create_course();
        $event = $this->generator()->create_event($course, ['paid' => 1, 'price' => 15]);
        $user = $this->getDataGenerator()->create_user();
        $this->redirectMessages();
        registration_manager::register($event, (int) $user->id, $this->generator()->school_address());

        $info = event_manager::deletion_info($event);
        $this->assertSame(1, $info->invoices);
        $this->assertFalse($info->archived);
        try {
            event_manager::delete($event);
            $this->fail('An event with unsaved invoices must not be deleted.');
        } catch (\moodle_exception $e) {
            $this->assertSame('error:notarchived', $e->errorcode);
        }

        event_manager::mark_archived($event);
        $this->assertTrue(event_manager::deletion_info($event)->archived);
        // A payment recorded after the download needs a new download.
        $this->waitForSecond();
        \local_eventreg\invoice\payment_manager::mark_paid(
            $event,
            \context_course::instance($course->id),
            [(int) $user->id],
            time()
        );
        $this->assertFalse(event_manager::deletion_info($event)->archived);

        $this->waitForSecond();
        event_manager::mark_archived($event);
        event_manager::delete($event);
        $this->assertFalse($DB->record_exists('local_eventreg_invoices', ['eventid' => $event->id]));
        $this->assertFalse($DB->record_exists('local_eventreg_payments', ['eventid' => $event->id]));
    }

    public function test_announced_events_show_when_registration_opens(): void {
        $this->resetAfterTest();
        $now = time();
        $course = $this->getDataGenerator()->create_course(['visible' => 0]);
        $event = $this->generator()->create_event($course, ['regopen' => 0, 'eventstart' => $now + 60 * DAYSECS]);
        $this->assertArrayHasKey($event->id, event_manager::get_all(true));
        $card = \local_eventreg\output\event_card::export(event_manager::get_all(true)[$event->id], 0, $now);
        $this->assertFalse($card['canregister']);
        $this->assertTrue($card['upcomingreg']);
        $this->assertSame(get_string('status:announced', 'local_eventreg'), $card['statustext']);

        $other = $this->getDataGenerator()->create_course();
        $later = $this->generator()->create_event($other, ['regstart' => $now + 10 * DAYSECS, 'eventstart' => $now + 60 * DAYSECS]);
        $card = \local_eventreg\output\event_card::export(event_manager::get_all(true)[$later->id], 0, $now);
        $this->assertStringContainsString(
            userdate($now + 10 * DAYSECS, get_string('strftimedatefullshort', 'langconfig')),
            $card['statustext']
        );
    }

    public function test_attendance_only_from_the_day_of_the_event(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $event = $this->generator()->create_event($course, ['eventstart' => time() + 3 * DAYSECS]);
        $user = $this->getDataGenerator()->create_user();
        $this->redirectMessages();
        registration_manager::register($event, (int) $user->id, new \stdClass());
        $this->assertFalse(event_manager::attendance_open($event, time()));
        $this->assertTrue(event_manager::attendance_open($event, (int) $event->eventstart));
        $this->expectException(\moodle_exception::class);
        registration_manager::set_attendance($event, [(int) $user->id], true);
    }

    public function test_speaker_takes_no_seat_and_gets_the_certificate_from_the_day_of_the_event(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->generator()->set_issuer();
        $course = $this->getDataGenerator()->create_course();
        $event = $this->generator()->create_event($course, ['paid' => 1, 'price' => 40, 'maxseats' => 1,
            'certemail' => 1, 'eventstart' => time() + 3 * DAYSECS]);
        $participant = $this->getDataGenerator()->create_user();
        $speaker = $this->getDataGenerator()->create_user();
        $this->redirectMessages();
        registration_manager::register($event, (int) $participant->id, $this->generator()->school_address());

        $registration = registration_manager::add_speaker($event, (int) $speaker->id, "Vortrag: Moodle\n\n Workshop: H5P ");
        $this->assertSame(registration_manager::ROLE_SPEAKER, $registration->role);
        $this->assertSame("Vortrag: Moodle\nWorkshop: H5P", $registration->contributions);
        $this->assertSame(1, registration_manager::count_registered((int) $event->id));
        $this->assertNull(billing::invoice_info($event, (int) $speaker->id)->invoice);
        $this->assertTrue(is_enrolled(\context_course::instance($course->id), $speaker->id));
        $groupid = event_manager::speaker_group($event);
        $this->assertTrue(groups_is_member($groupid, $speaker->id));
        $this->assertSame(get_string('speakergroupname_default', 'local_eventreg'), groups_get_group_name($groupid));

        $issuemanager = \local_eventreg\certificate\issue_manager::class;
        $this->assertFalse($issuemanager::can_receive($event, (int) $speaker->id));
        $tasks = \core\task\manager::get_adhoc_tasks('\\local_eventreg\\task\\send_certificates');
        $this->assertCount(1, $tasks);
        $this->assertSame(usergetmidnight((int) $event->eventstart), (int) reset($tasks)->get_next_run_time());

        $DB->set_field('local_eventreg_events', 'eventstart', time() - HOURSECS, ['id' => $event->id]);
        $event = event_manager::get((int) $event->id);
        $this->assertTrue($issuemanager::can_receive($event, (int) $speaker->id));
        $this->assertFalse($issuemanager::can_receive($event, (int) $participant->id));
        $issue = $issuemanager::issue($event, (int) $speaker->id);
        $context = \context_course::instance($course->id);
        $pdf = \local_eventreg\certificate\certificate_pdf::build($event, $course, $speaker, $issue, $context);
        $this->assertStringStartsWith('%PDF', $pdf);
        $preview = \local_eventreg\certificate\certificate_pdf::build_preview($event, $course, $speaker, $context, true);
        $this->assertStringStartsWith('%PDF', $preview);
    }

    public function test_participant_becomes_speaker_and_back(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->generator()->set_issuer();
        $course = $this->getDataGenerator()->create_course();
        $event = $this->generator()->create_event($course, ['paid' => 1, 'price' => 40, 'maxseats' => 1]);
        $first = $this->getDataGenerator()->create_user();
        $second = $this->getDataGenerator()->create_user();
        $this->redirectMessages();
        $registration = registration_manager::register($event, (int) $first->id, $this->generator()->school_address());
        $waiting = registration_manager::register($event, (int) $second->id, $this->generator()->school_address());
        $this->assertSame(registration_manager::STATUS_WAITLIST, $waiting->status);
        $this->assertNotNull(billing::invoice_info($event, (int) $first->id)->invoice);

        registration_manager::set_role($event, $registration, registration_manager::ROLE_SPEAKER, 'Workshop: Kurse');
        $this->assertSame(registration_manager::ROLE_SPEAKER, $registration->role);
        $this->assertNull(billing::invoice_info($event, (int) $first->id)->invoice);
        $this->assertSame(
            registration_manager::STATUS_REGISTERED,
            registration_manager::get((int) $event->id, (int) $second->id)->status
        );
        $this->assertTrue(groups_is_member(event_manager::speaker_group($event), $first->id));

        registration_manager::set_role($event, $registration, registration_manager::ROLE_PARTICIPANT, '');
        $registration = registration_manager::get((int) $event->id, (int) $first->id);
        $this->assertSame(registration_manager::ROLE_PARTICIPANT, $registration->role);
        $this->assertFalse(groups_is_member(event_manager::speaker_group($event), $first->id));
    }
}
