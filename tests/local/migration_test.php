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
 * Tests of the takeover of mod_eventinvoice and mod_participationcert.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(migration::class)]
final class migration_test extends \advanced_testcase {
    public function test_invoices_payments_and_certificates_are_taken_over(): void {
        global $DB;
        $this->resetAfterTest();
        if (!migration::available() || !$DB->get_manager()->table_exists('eventinvoice')) {
            $this->markTestSkipped('mod_eventinvoice and mod_participationcert are not installed.');
        }
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $user = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $now = time();
        $year = (int) date('Y', $now);
        $instance = $this->getDataGenerator()->create_module('eventinvoice', ['course' => $course->id, 'amount' => 120,
            'itemtext' => 'Tagungsbeitrag', 'servicedate' => make_timestamp(2026, 11, 14), 'paymentdays' => 21]);
        $DB->insert_record('eventinvoice_invoices', (object) [
            'eventinvoiceid' => $instance->id, 'userid' => $user->id, 'numberyear' => $year, 'numbersequence' => 7,
            'number' => "RE-$year-0007", 'recipienttype' => 'organisation', 'organisation' => 'IGS Linden',
            'recipientname' => 'Anna', 'street' => 'Weg 1', 'postcode' => '30451', 'city' => 'Hannover', 'reference' => '',
            'participantname' => 'Anna', 'coursename' => 'Tagung', 'itemtext' => 'Tagungsbeitrag', 'amount' => 120,
            'servicedate' => 0, 'timedue' => $now, 'timecreated' => $now, 'timecancelled' => 0, 'cancelledby' => 0,
            'timeemailed' => 0,
        ]);
        $DB->insert_record('eventinvoice_payments', (object) ['eventinvoiceid' => $instance->id, 'userid' => $user->id,
            'timepaid' => $now, 'usermodified' => 2, 'timemodified' => $now]);
        $cert = $this->getDataGenerator()->create_module('participationcert', ['course' => $course->id,
            'eventstart' => make_timestamp(2026, 11, 14), 'eventend' => make_timestamp(2026, 11, 15)]);
        $DB->insert_record('participationcert_issues', (object) ['participationcertid' => $cert->id, 'userid' => $user->id,
            'code' => 'ABCDEFGHJK', 'timecreated' => $now, 'timeemailed' => 0]);
        set_config('issuername', 'Verein', 'mod_eventinvoice');
        unset_config('issuername', 'local_eventreg');

        $this->assertSame(3, migration::pending());
        $result = migration::run();
        $this->assertSame(1, $result->invoices);
        $this->assertSame(1, $result->payments);
        $this->assertSame(1, $result->certificates);
        $this->assertSame(0, migration::pending());
        $this->assertSame('Verein', get_config('local_eventreg', 'issuername'));

        $event = event_manager::get_by_course((int) $course->id);
        $this->assertEquals(120, (float) $event->price);
        $this->assertSame(21, (int) $event->paymentdays);
        $this->assertSame(1, (int) $event->certenabled);
        $this->assertSame(make_timestamp(2026, 11, 14), (int) $event->eventstart);
        $this->assertSame(make_timestamp(2026, 11, 15), (int) $event->eventend);
        $this->assertStringNotContainsString(':', \local_eventreg\output\event_card::when($event));
        $registration = registration_manager::get((int) $event->id, (int) $user->id);
        $this->assertSame('IGS Linden', $registration->organisation);
        $this->assertSame(make_timestamp(2026, 11, 14), (int) $registration->attended);
        $this->assertTrue(\local_eventreg\certificate\issue_manager::can_receive($event, (int) $user->id));

        // The numbering continues after the taken-over invoice; a second run copies nothing.
        $this->getDataGenerator()->get_plugin_generator('local_eventreg')->set_issuer();
        $other = $this->getDataGenerator()->create_user();
        $invoice = \local_eventreg\invoice\invoice_manager::create(
            $event,
            \context_course::instance($course->id),
            (int) $other->id,
            $this->getDataGenerator()->get_plugin_generator('local_eventreg')->school_address()
        );
        $this->assertSame("RE-$year-0008", $invoice->number);
        $again = migration::run();
        $this->assertSame(0, $again->invoices + $again->payments + $again->certificates);
    }

    public function test_fix_dates_of_taken_over_registrations(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $start = make_timestamp(2026, 11, 24, 9);
        $event = $this->getDataGenerator()->get_plugin_generator('local_eventreg')->create_event($course, ['eventstart' => $start]);
        $taken = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $confirmed = $this->getDataGenerator()->create_user();
        $enrolled = make_timestamp(2026, 11, 10, 12);
        $DB->set_field('user_enrolments', 'timecreated', $enrolled, ['userid' => $taken->id]);
        $base = ['eventid' => $event->id, 'status' => 'registered', 'role' => 'participant', 'note' => '',
            'recipienttype' => '', 'organisation' => '', 'recipientname' => '', 'street' => '', 'postcode' => '',
            'city' => '', 'reference' => '', 'timemodified' => time(), 'timecancelled' => 0];
        $takenid = $DB->insert_record('local_eventreg_regs', (object) ($base + ['userid' => $taken->id,
            'attended' => make_timestamp(2026, 11, 27), 'attendedby' => 0, 'timecreated' => make_timestamp(2026, 11, 30, 13)]));
        $confirmedid = $DB->insert_record('local_eventreg_regs', (object) ($base + ['userid' => $confirmed->id,
            'attended' => $start + HOURSECS, 'attendedby' => 2, 'timecreated' => make_timestamp(2026, 11, 1)]));

        $this->assertSame(1, migration::fix_dates());
        $record = $DB->get_record('local_eventreg_regs', ['id' => $takenid]);
        $this->assertSame($start, (int) $record->attended);
        $this->assertSame($enrolled, (int) $record->timecreated);
        $this->assertSame($start + HOURSECS, (int) $DB->get_field('local_eventreg_regs', 'attended', ['id' => $confirmedid]));
        $this->assertSame(0, migration::fix_dates());
    }
}
