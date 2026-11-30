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

namespace local_eventreg\invoice;

use local_eventreg\local\registration_manager;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests of the participant import.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(importer::class)]
final class importer_test extends \advanced_testcase {
    public function test_check_and_apply_register_invoice_and_payment(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator()->get_plugin_generator('local_eventreg');
        $generator->set_issuer();
        $course = $this->getDataGenerator()->create_course();
        $event = $generator->create_event($course, ['paid' => 1, 'price' => 89.5]);
        $anna = $this->getDataGenerator()->create_user(['email' => 'anna@example.org', 'institution' => '']);
        $bernd = $this->getDataGenerator()->create_user(['email' => 'bernd@example.org']);
        $this->redirectMessages();
        registration_manager::register($event, (int) $bernd->id, $generator->school_address());

        $rows = [
            ['line' => 2, 'lastname' => 'A', 'firstname' => 'Anna', 'email' => 'ANNA@example.org', 'organisation' => 'IGS Linden',
                'street' => 'Weg 1', 'postcode' => '30451', 'city' => 'Hannover', 'reference' => '', 'paid' => '01.12.2026'],
            ['line' => 3, 'lastname' => 'B', 'firstname' => 'Bernd', 'email' => 'bernd@example.org', 'organisation' => '',
                'street' => '', 'postcode' => '', 'city' => '', 'reference' => '', 'paid' => '02.12.2026'],
            ['line' => 4, 'lastname' => 'C', 'firstname' => 'Carla', 'email' => 'unknown@example.org', 'organisation' => '',
                'street' => '', 'postcode' => '', 'city' => '', 'reference' => '', 'paid' => ''],
        ];
        $results = importer::check($event, $rows);
        $this->assertSame(importer::ACTION_CREATE, $results[0]->action);
        $this->assertTrue($results[0]->invoice);
        $this->assertSame(importer::ACTION_PAYMENT, $results[1]->action);
        $this->assertFalse($results[1]->invoice);
        $this->assertSame(importer::ACTION_ERROR, $results[2]->action);

        $summary = importer::apply($event, $results, true);
        $this->assertSame(1, $summary->registered);
        $this->assertSame(1, $summary->created);
        $this->assertSame(2, $summary->paid);
        $this->assertTrue(is_enrolled(\context_course::instance($course->id), $anna->id));
        $invoice = invoice_manager::get_current((int) $event->id, (int) $anna->id);
        $this->assertSame('IGS Linden', $invoice->organisation);
        $this->assertNotNull(payment_manager::get((int) $event->id, (int) $bernd->id));
        $this->assertSame('IGS Linden', \core_user::get_user($anna->id)->institution);
        $this->assertCount(2, importer::template_rows($event));
    }

    public function test_parse_date(): void {
        $this->assertSame(make_timestamp(2026, 12, 1, 12), importer::parse_date('01.12.2026'));
        $this->assertSame(0, importer::parse_date('morgen'));
    }
}
