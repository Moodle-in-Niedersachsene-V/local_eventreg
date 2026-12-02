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

namespace local_eventreg\privacy;

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_eventreg\local\registration_manager;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests of the privacy provider.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(provider::class)]
final class provider_test extends \core_privacy\tests\provider_testcase {
    /**
     * Creates an event with two registrations; the attendance of the first is confirmed by a teacher.
     *
     * @return array [course, event, first user, second user, teacher]
     */
    private function create_setup(): array {
        $this->redirectMessages();
        $course = $this->getDataGenerator()->create_course();
        $event = $this->getDataGenerator()->get_plugin_generator('local_eventreg')->create_event(
            $course,
            ['eventstart' => time() - HOURSECS]
        );
        $first = $this->getDataGenerator()->create_user();
        $second = $this->getDataGenerator()->create_user();
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        registration_manager::register($event, (int) $first->id, (object) ['note' => 'vegetarisch']);
        registration_manager::register($event, (int) $second->id, new \stdClass());
        $this->setUser($teacher);
        registration_manager::set_attendance($event, [(int) $first->id], true);
        $this->setUser(null);
        return [$course, $event, $first, $second, $teacher];
    }

    public function test_contexts_users_and_export(): void {
        $this->resetAfterTest();
        [$course, , $first, , $teacher] = $this->create_setup();
        $context = \context_course::instance($course->id);

        foreach ([$first, $teacher] as $user) {
            $contextids = provider::get_contexts_for_userid((int) $user->id)->get_contextids();
            $this->assertSame([(int) $context->id], array_map('intval', $contextids));
        }
        $userlist = new userlist($context, 'local_eventreg');
        provider::get_users_in_context($userlist);
        $this->assertCount(3, $userlist->get_userids());

        provider::export_user_data(new approved_contextlist($first, 'local_eventreg', [$context->id]));
        $data = writer::with_context($context)->get_data([get_string('pluginname', 'local_eventreg')]);
        $this->assertSame('vegetarisch', $data->note);
    }

    public function test_delete_for_user_and_users(): void {
        global $DB;
        $this->resetAfterTest();
        [$course, $event, $first, $second, $teacher] = $this->create_setup();
        $context = \context_course::instance($course->id);

        provider::delete_data_for_user(new approved_contextlist($teacher, 'local_eventreg', [$context->id]));
        $this->assertSame(0, (int) $DB->get_field('local_eventreg_regs', 'attendedby', ['userid' => $first->id]));

        provider::delete_data_for_users(new approved_userlist($context, 'local_eventreg', [(int) $first->id]));
        $this->assertFalse($DB->record_exists('local_eventreg_regs', ['userid' => $first->id]));
        $this->assertTrue($DB->record_exists('local_eventreg_regs', ['userid' => $second->id]));

        provider::delete_data_for_all_users_in_context($context);
        $this->assertFalse($DB->record_exists('local_eventreg_regs', ['eventid' => $event->id]));
    }
}
