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

use stdClass;

/**
 * Events: a course with the settings of its registration.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class event_manager {
    /**
     * Returns an event.
     *
     * @param int $id Event id.
     * @return stdClass Event record.
     */
    public static function get(int $id): stdClass {
        global $DB;
        return $DB->get_record('local_eventreg_events', ['id' => $id], '*', MUST_EXIST);
    }

    /**
     * Returns the event of a course, or null if the course is no event.
     *
     * @param int $courseid Course id.
     * @return stdClass|null Event record.
     */
    public static function get_by_course(int $courseid): ?stdClass {
        global $DB;
        return $DB->get_record('local_eventreg_events', ['courseid' => $courseid]) ?: null;
    }

    /**
     * Returns all events, the next ones first.
     *
     * @param bool $onlyvisible Only events shown in the overview of existing courses.
     * @return stdClass[] Event records with the course fields fullname, shortname and summary.
     */
    public static function get_all(bool $onlyvisible): array {
        global $DB;

        return $DB->get_records_sql(
            "SELECT e.*, c.fullname, c.shortname, c.summary, c.summaryformat
               FROM {local_eventreg_events} e
               JOIN {course} c ON c.id = e.courseid
              WHERE (:all = 1 OR (e.visible = 1 AND c.visible = 1))
           ORDER BY e.eventstart ASC, c.fullname ASC",
            ['all' => $onlyvisible ? 0 : 1]
        );
    }

    /**
     * Creates or updates an event from the form data.
     *
     * Creates the participant group if needed.
     *
     * @param stdClass $data Form data, with id for an update.
     * @return stdClass Saved event record.
     */
    public static function save(stdClass $data): stdClass {
        global $DB, $USER;

        $now = time();
        $record = (object) [
            'courseid' => (int) $data->courseid,
            'visible' => empty($data->visible) ? 0 : 1,
            'regopen' => empty($data->regopen) ? 0 : 1,
            'regstart' => (int) ($data->regstart ?? 0),
            'regend' => (int) ($data->regend ?? 0),
            'unregend' => (int) ($data->unregend ?? 0),
            'maxseats' => max(0, (int) ($data->maxseats ?? 0)),
            'waitlist' => empty($data->waitlist) ? 0 : 1,
            'roleid' => (int) ($data->roleid ?? 0),
            'eventstart' => (int) ($data->eventstart ?? 0),
            'eventend' => (int) ($data->eventend ?? 0),
            'location' => trim($data->location ?? ''),
            'format' => trim($data->format ?? ''),
            'paid' => empty($data->paid) ? 0 : 1,
            'price' => empty($data->paid) ? 0 : round((float) ($data->price ?? 0), 2),
            'itemtext' => \core_text::substr(trim($data->itemtext ?? ''), 0, 255),
            'paymentdays' => min(365, max(0, (int) ($data->paymentdays ?? 14))),
            'certenabled' => empty($data->certenabled) ? 0 : 1,
            'certtitle' => \core_text::substr(trim($data->certtitle ?? ''), 0, 255),
            'certscope' => \core_text::substr(trim($data->certscope ?? ''), 0, 255),
            'certtopics' => $data->certtopicseditor['text'] ?? ($data->certtopics ?? ''),
            'certtopicsformat' => (int) ($data->certtopicseditor['format'] ?? ($data->certtopicsformat ?? FORMAT_HTML)),
            'certemail' => empty($data->certemail) ? 0 : 1,
            'timemodified' => $now,
            'usermodified' => (int) $USER->id,
        ];
        if ($record->eventend && $record->eventend < $record->eventstart) {
            $record->eventend = 0;
        }

        if (!empty($data->id)) {
            $record->id = (int) $data->id;
            $record->groupid = (int) $DB->get_field('local_eventreg_events', 'groupid', ['id' => $record->id]);
            $DB->update_record('local_eventreg_events', $record);
        } else {
            $record->groupid = 0;
            $record->timecreated = $now;
            $record->id = $DB->insert_record('local_eventreg_events', $record);
        }

        $event = self::get((int) $record->id);
        self::ensure_group($event);

        $context = \context_course::instance($event->courseid);
        \local_eventreg\event\event_updated::create([
            'context' => $context,
            'objectid' => $event->id,
        ])->trigger();
        return $event;
    }

    /**
     * Makes sure the group of the event exists and returns its id.
     *
     * @param stdClass $event Event record, its groupid is updated.
     * @return int Group id.
     */
    public static function ensure_group(stdClass $event): int {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/group/lib.php');

        if ($event->groupid && $DB->record_exists('groups', ['id' => $event->groupid, 'courseid' => $event->courseid])) {
            return (int) $event->groupid;
        }
        $name = trim((string) get_config('local_eventreg', 'groupname'));
        if ($name === '') {
            $name = get_string('groupname_default', 'local_eventreg');
        }
        $groupid = groups_get_group_by_name($event->courseid, $name);
        if (!$groupid) {
            $groupid = groups_create_group((object) ['courseid' => $event->courseid, 'name' => $name]);
        }
        $event->groupid = (int) $groupid;
        $DB->set_field('local_eventreg_events', 'groupid', $event->groupid, ['id' => $event->id]);
        return $event->groupid;
    }

    /**
     * Returns the role participants are enrolled with.
     *
     * @param stdClass $event Event record.
     * @return int Role id.
     */
    public static function role(stdClass $event): int {
        if ($event->roleid) {
            return (int) $event->roleid;
        }
        $roles = get_archetype_roles('student');
        return (int) reset($roles)->id;
    }

    /**
     * Tells whether the registration is open at the given time.
     *
     * @param stdClass $event Event record.
     * @param int $now Time.
     * @return bool True if users can register.
     */
    public static function is_open(stdClass $event, int $now): bool {
        return $event->regopen
            && (!$event->regstart || $event->regstart <= $now)
            && (!$event->regend || $event->regend >= $now);
    }

    /**
     * Tells whether participants may still cancel their registration themselves.
     *
     * @param stdClass $event Event record.
     * @param int $now Time.
     * @return bool True until the deadline.
     */
    public static function can_cancel_self(stdClass $event, int $now): bool {
        return $event->unregend && $now <= $event->unregend;
    }

    /**
     * Deletes the event of a course with registrations and certificates; issued invoices and payments stay.
     *
     * @param int $courseid Course id.
     * @return void
     */
    public static function delete_by_course(int $courseid): void {
        global $DB;

        $event = self::get_by_course($courseid);
        if (!$event) {
            return;
        }
        $DB->delete_records('local_eventreg_regs', ['eventid' => $event->id]);
        $DB->delete_records('local_eventreg_certs', ['eventid' => $event->id]);
        // Invoices and payments must be retained; the event record stays with them as reference.
        if ($DB->record_exists('local_eventreg_invoices', ['eventid' => $event->id])) {
            $DB->set_field('local_eventreg_events', 'visible', 0, ['id' => $event->id]);
            $DB->set_field('local_eventreg_events', 'regopen', 0, ['id' => $event->id]);
            return;
        }
        $DB->delete_records('local_eventreg_payments', ['eventid' => $event->id]);
        $DB->delete_records('local_eventreg_events', ['id' => $event->id]);
    }
}
