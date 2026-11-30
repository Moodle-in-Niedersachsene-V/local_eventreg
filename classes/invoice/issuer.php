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

use stdClass;

/**
 * Data of the issuer printed on every invoice, taken from the site settings.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class issuer {
    /** @var string[] Settings an invoice cannot be issued without. */
    private const REQUIRED = ['issuername', 'issueraddress', 'taxnumber', 'iban'];

    /**
     * Tells whether all settings required for an invoice are filled in.
     *
     * @return bool True when invoices can be issued.
     */
    public static function is_complete(): bool {
        $issuer = self::get();
        foreach (self::REQUIRED as $name) {
            if ($issuer->$name === '') {
                return false;
            }
        }
        return true;
    }

    /**
     * Returns the issuer data with trimmed values; missing settings are empty strings.
     *
     * @return stdClass Issuer data.
     */
    public static function get(): stdClass {
        $config = (array) get_config('local_eventreg');
        $names = [
            'issuername', 'issueraddress', 'taxnumber', 'contact', 'accountholder', 'bankname', 'iban', 'bic',
            'numberprefix', 'taxnote',
        ];
        $issuer = new stdClass();
        foreach ($names as $name) {
            $issuer->$name = trim((string) ($config[$name] ?? ''));
        }
        if ($issuer->accountholder === '') {
            $issuer->accountholder = $issuer->issuername;
        }
        return $issuer;
    }

    /**
     * Returns the lines of the issuer address without empty lines.
     *
     * @param stdClass $issuer Issuer data.
     * @return string[] Address lines.
     */
    public static function address_lines(stdClass $issuer): array {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', $issuer->issueraddress)), 'strlen'));
    }
}
