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
 * Tests of the registration together with a new account.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(signup::class)]
#[CoversClass(registration_manager::class)]
final class signup_test extends \advanced_testcase {
    /**
     * Simulates the sign-up form of Moodle for an event: form data, then creation of the account.
     *
     * @param \stdClass $event Event record.
     * @param string $username Username of the new account.
     * @param array $fields Registration fields without prefix.
     * @return \stdClass New user.
     */
    private function sign_up(\stdClass $event, string $username, array $fields = []): \stdClass {
        global $SESSION;
        $this->setUser(null);
        $SESSION->local_eventreg_signup = (int) $event->id;
        $user = (object) ['username' => $username];
        foreach ($fields as $name => $value) {
            $user->{signup::PREFIX . $name} = $value;
        }
        signup::post_signup($user);
        return $this->getDataGenerator()->create_user([
            'username' => $username,
            'confirmed' => 0,
            'auth' => 'email',
            'institution' => $user->institution ?? '',
        ]);
    }

    public function test_pending_registration_reserves_and_completes_after_login(): void {
        global $SESSION;
        $this->resetAfterTest();
        $this->getDataGenerator()->get_plugin_generator('local_eventreg')->set_issuer();
        $course = $this->getDataGenerator()->create_course();
        $event = $this->getDataGenerator()->get_plugin_generator('local_eventreg')->create_event(
            $course,
            ['maxseats' => 1, 'paid' => 1, 'price' => 15]
        );
        $this->redirectMessages();

        $user = $this->sign_up($event, 'anna', ['recipienttype' => 'organisation', 'organisation' => 'IGS Linden',
            'street' => 'Weg 1', 'postcode' => '30451', 'city' => 'Hannover', 'note' => 'vegetarisch']);
        $this->assertSame('IGS Linden', $user->institution);
        $this->assertFalse(isset($SESSION->local_eventreg_signup));
        $registration = registration_manager::get((int) $event->id, (int) $user->id);
        $this->assertSame(registration_manager::STATUS_PENDING, $registration->status);
        $this->assertSame(1, registration_manager::count_registered((int) $event->id));
        $this->assertFalse(is_enrolled(\context_course::instance($course->id), $user->id));
        $this->assertCount(1, \core\task\manager::get_adhoc_tasks('\local_eventreg\task\expire_pending'));

        // The seat is reserved: an existing user goes to the waiting list.
        $other = $this->getDataGenerator()->create_user();
        $this->assertSame(
            registration_manager::STATUS_WAITLIST,
            registration_manager::register($event, (int) $other->id, new \stdClass())->status
        );

        // Confirmation and first login complete the registration.
        $this->assertSame(1, registration_manager::confirm_pending((int) $user->id));
        $registration = registration_manager::get((int) $event->id, (int) $user->id);
        $this->assertSame(registration_manager::STATUS_REGISTERED, $registration->status);
        $this->assertSame('vegetarisch', $registration->note);
        $this->assertTrue(is_enrolled(\context_course::instance($course->id), $user->id));
        $this->assertNotNull(billing::invoice_info($event, (int) $user->id)->invoice);
        $this->assertSame(0, registration_manager::confirm_pending((int) $user->id));
    }

    public function test_expired_reservation_goes_to_waiting_list(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $event = $this->getDataGenerator()->get_plugin_generator('local_eventreg')->create_event($course, ['maxseats' => 1]);
        $this->redirectMessages();
        $user = $this->sign_up($event, 'bernd');
        $DB->set_field('local_eventreg_regs', 'timecreated', time() - 2 * DAYSECS, ['userid' => $user->id]);
        $this->assertSame(0, registration_manager::count_registered((int) $event->id));

        // Someone else takes the seat; the expiry releases the reservation.
        $other = $this->getDataGenerator()->create_user();
        registration_manager::register($event, (int) $other->id, new \stdClass());
        $this->assertSame(1, registration_manager::expire_pending($event));
        $this->assertSame(
            registration_manager::STATUS_PENDINGWAIT,
            registration_manager::get((int) $event->id, (int) $user->id)->status
        );

        registration_manager::confirm_pending((int) $user->id);
        $this->assertSame(
            registration_manager::STATUS_WAITLIST,
            registration_manager::get((int) $event->id, (int) $user->id)->status
        );
    }

    public function test_deleted_unconfirmed_user_frees_the_seat(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $event = $this->getDataGenerator()->get_plugin_generator('local_eventreg')->create_event($course, ['maxseats' => 1]);
        $this->redirectMessages();
        $user = $this->sign_up($event, 'carla');
        $this->assertSame(1, registration_manager::count_registered((int) $event->id));
        delete_user($user);
        $this->assertNull(registration_manager::get((int) $event->id, (int) $user->id));
        $this->assertSame(0, registration_manager::count_registered((int) $event->id));
    }

    public function test_validation_and_robot_field(): void {
        global $SESSION;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $event = $this->getDataGenerator()->get_plugin_generator('local_eventreg')->create_event(
            $course,
            ['paid' => 1, 'price' => 10]
        );
        $this->setUser(null);
        $this->assertSame([], signup::validate([]));
        $SESSION->local_eventreg_signup = (int) $event->id;
        $errors = signup::validate([signup::PREFIX . 'recipienttype' => 'person', signup::PREFIX . 'website' => 'spam']);
        $this->assertArrayHasKey(signup::PREFIX . 'website', $errors);
        $this->assertArrayHasKey(signup::PREFIX . 'street', $errors);
        $this->assertArrayHasKey(signup::PREFIX . 'recipientname', $errors);
    }
}
