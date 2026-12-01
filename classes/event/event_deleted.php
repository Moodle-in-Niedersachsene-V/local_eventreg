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

namespace local_eventreg\event;

/**
 * Event raised when an event with its registrations, invoices and certificates is deleted.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class event_deleted extends \core\event\base {
    /**
     * Sets the basic data of the event.
     *
     * @return void
     */
    protected function init() {
        $this->data['crud'] = 'd';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'local_eventreg_events';
    }

    /**
     * Returns the localised name of the event.
     *
     * @return string Name.
     */
    public static function get_name() {
        return get_string('eventeventdeleted', 'local_eventreg');
    }

    /**
     * Returns the description for the logs.
     *
     * @return string Description.
     */
    public function get_description() {
        return "The user with id '$this->userid' deleted the event with id '$this->objectid' of the course with id '"
            . (int) ($this->other['courseid'] ?? 0) . "' with " . (int) ($this->other['registrations'] ?? 0)
            . ' registrations and ' . (int) ($this->other['invoices'] ?? 0) . ' invoices.';
    }

    /**
     * Returns the list of events.
     *
     * @return \moodle_url URL.
     */
    public function get_url() {
        return new \moodle_url('/local/eventreg/manage.php');
    }

    /**
     * Returns how the object is restored, not needed for deleted events.
     *
     * @return array Mapping.
     */
    public static function get_objectid_mapping() {
        return ['db' => 'local_eventreg_events', 'restore' => \core\event\base::NOT_MAPPED];
    }

    /**
     * Returns how the other data is restored, not needed for deleted events.
     *
     * @return bool False.
     */
    public static function get_other_mapping() {
        return false;
    }
}
