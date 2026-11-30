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

/**
 * Data generator of local_eventreg.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class local_eventreg_generator extends component_generator_base {
    /**
     * Creates an event for a course, saved like the form does.
     *
     * @param stdClass $course Course.
     * @param array $fields Fields that differ from the defaults.
     * @return stdClass Event record.
     */
    public function create_event(stdClass $course, array $fields = []): stdClass {
        $fields += [
            'courseid' => $course->id,
            'visible' => 1,
            'regopen' => 1,
            'regstart' => 0,
            'regend' => 0,
            'unregend' => time() + WEEKSECS,
            'maxseats' => 0,
            'waitlist' => 1,
            'roleid' => 0,
            'eventstart' => time() + 2 * WEEKSECS,
            'eventend' => 0,
            'location' => 'Hannover',
            'format' => 'Tagung',
            'paid' => 0,
            'price' => 0,
            'itemtext' => 'Tagungsbeitrag',
            'paymentdays' => 14,
            'certenabled' => 1,
            'certtitle' => 'Teilnahmebescheinigung',
            'certscope' => '6 Zeitstunden',
            'certtopics' => '<p>Moodle an Schulen</p>',
            'certtopicsformat' => FORMAT_HTML,
            'certemail' => 0,
        ];
        return \local_eventreg\local\event_manager::save((object) $fields);
    }

    /**
     * Fills in the issuer settings required for invoices.
     *
     * @param string $prefix Prefix of invoice numbers.
     * @return void
     */
    public function set_issuer(string $prefix = 'RE-'): void {
        set_config('issuername', 'Moodle in Niedersachsen e. V.', 'local_eventreg');
        set_config('issueraddress', "Musterweg 1\n31249 Hohenhameln", 'local_eventreg');
        set_config('taxnumber', '12/345/67890', 'local_eventreg');
        set_config('iban', 'DE02 1203 0000 0000 2020 51', 'local_eventreg');
        set_config('contact', 'vorstand@moo-ni.de', 'local_eventreg');
        set_config('numberprefix', $prefix, 'local_eventreg');
    }

    /**
     * Returns the form data of a registration with a school address.
     *
     * @return stdClass Form data.
     */
    public function school_address(): stdClass {
        return (object) [
            'note' => 'vegetarisch',
            'recipienttype' => 'organisation',
            'organisation' => 'BBS am Schölerberg',
            'recipientname' => '',
            'street' => 'Schölerbergstraße 1',
            'postcode' => '49082',
            'city' => 'Osnabrück',
            'reference' => 'B-17',
        ];
    }
}
