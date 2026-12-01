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

namespace local_eventreg\task;

use local_eventreg\local\registration_manager;

/**
 * Ad-hoc task that releases seats reserved for new accounts which were not confirmed in time.
 *
 * It is queued once per event with the time the reservation ends; no scheduled task is needed.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class expire_pending extends \core\task\adhoc_task {
    /**
     * Queues the task for an event at the given time.
     *
     * @param int $eventid Event id.
     * @param int $runtime Earliest time to run.
     * @return void
     */
    public static function queue(int $eventid, int $runtime): void {
        $task = new self();
        $task->set_custom_data(['eventid' => $eventid]);
        $task->set_component('local_eventreg');
        $task->set_next_run_time($runtime);
        \core\task\manager::queue_adhoc_task($task);
    }

    /**
     * Returns the task name for the task overview.
     *
     * @return string Task name.
     */
    public function get_name() {
        return get_string('task:expirepending', 'local_eventreg');
    }

    /**
     * Releases the expired reservations of the event.
     *
     * @return void
     */
    public function execute() {
        global $DB;

        $eventid = (int) ($this->get_custom_data()->eventid ?? 0);
        $event = $DB->get_record('local_eventreg_events', ['id' => $eventid]);
        if (!$event || !$DB->record_exists('course', ['id' => $event->courseid])) {
            return;
        }
        $released = registration_manager::expire_pending($event);
        mtrace("Released $released reserved seat(s) of event $eventid.");
    }
}
