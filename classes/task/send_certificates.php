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

use local_eventreg\certificate\delivery;

/**
 * Ad-hoc task that issues and sends certificates of attendance by email.
 *
 * Custom data: eventid, userids (empty for all registered participants) and force.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class send_certificates extends \core\task\adhoc_task {
    /**
     * Queues a delivery; an identical waiting task is not queued twice.
     *
     * @param int $eventid Event id.
     * @param int[] $userids Users, empty for all registered participants.
     * @param bool $force Send again even if the certificate was already sent.
     * @param int $runtime Earliest time to run, 0 for now.
     * @return void
     */
    public static function queue(int $eventid, array $userids, bool $force, int $runtime = 0): void {
        $task = new self();
        if ($runtime > 0) {
            $task->set_next_run_time(max($runtime, time()));
        }
        $task->set_custom_data([
            'eventid' => $eventid,
            'userids' => array_values(array_unique(array_map('intval', $userids))),
            'force' => $force,
        ]);
        $task->set_component('local_eventreg');
        if ($runtime > 0) {
            // Speaker certificates wait for the day of the event; a changed date moves the task.
            \core\task\manager::reschedule_or_queue_adhoc_task($task);
        } else {
            \core\task\manager::queue_adhoc_task($task, true);
        }
    }

    /**
     * Returns the task name for the task overview.
     *
     * @return string Task name.
     */
    public function get_name() {
        return get_string('cert:tasksendcertificates', 'local_eventreg');
    }

    /**
     * Sends the certificates. A deleted event ends the task without sending.
     *
     * @return void
     */
    public function execute() {
        global $DB;

        $data = $this->get_custom_data();
        $event = $DB->get_record('local_eventreg_events', ['id' => (int) $data->eventid]);
        if (!$event) {
            mtrace('Event ' . (int) $data->eventid . ' no longer exists, nothing to send.');
            return;
        }
        $sent = delivery::run($event, (array) ($data->userids ?? []), !empty($data->force));
        mtrace("Sent $sent certificate(s) for event {$event->id}.");
    }
}
