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
 * Event raised when a certificate of attendance is sent by email.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class certificate_sent extends \core\event\base {
    /**
     * Sets the basic data of the event.
     *
     * @return void
     */
    protected function init() {
        $this->data['crud'] = 'r';
        $this->data['edulevel'] = self::LEVEL_PARTICIPATING;
        $this->data['objecttable'] = 'local_eventreg_certs';
    }

    /**
     * Returns the localised name of the event.
     *
     * @return string Name.
     */
    public static function get_name() {
        return get_string('eventcertificatesent', 'local_eventreg');
    }

    /**
     * Returns the description for the logs.
     *
     * @return string Description.
     */
    public function get_description() {
        return "The user with id '$this->userid' sent the certificate with id '$this->objectid' "
            . "to the user with id '$this->relateduserid' "
            . "in the course with id '$this->courseid'.";
    }

    /**
     * Returns the page of the registrations.
     *
     * @return \moodle_url URL.
     */
    public function get_url() {
        return new \moodle_url('/local/eventreg/registrations.php', ['courseid' => $this->courseid]);
    }

    /**
     * Returns how the object is restored, not needed for these records.
     *
     * @return array Mapping.
     */
    public static function get_objectid_mapping() {
        return ['db' => 'local_eventreg_certs', 'restore' => \core\event\base::NOT_MAPPED];
    }

    /**
     * Checks the data of the event.
     *
     * @return void
     */
    protected function validate_data() {
        parent::validate_data();
        if (!isset($this->relateduserid)) {
            throw new \coding_exception('The relateduserid must be set.');
        }
    }
}
