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
 * Directory of schools offered in the registration form.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class school_directory {
    /** @var int Upper limit of rows read from one file. */
    public const MAX_ROWS = 10000;

    /**
     * Returns all schools sorted by name.
     *
     * @return stdClass[] School records.
     */
    public static function get_all(): array {
        global $DB;
        return $DB->get_records('local_eventreg_schools', null, 'name ASC, city ASC');
    }

    /**
     * Returns the options of the school selection: "Name, City" by id.
     *
     * @return string[] Labels by id.
     */
    public static function options(): array {
        $options = [];
        foreach (self::get_all() as $school) {
            $options[(int) $school->id] = $school->name . ', ' . $school->postcode . ' ' . $school->city;
        }
        return $options;
    }

    /**
     * Returns a school, or null.
     *
     * @param int $id School id.
     * @return stdClass|null School record.
     */
    public static function get(int $id): ?stdClass {
        global $DB;
        return $id ? ($DB->get_record('local_eventreg_schools', ['id' => $id]) ?: null) : null;
    }

    /**
     * Reads a CSV text with the columns name, street, postcode, city and optionally school number.
     *
     * The first row holds the titles; separator semicolon, comma or tab; UTF-8 or Windows-1252.
     *
     * @param string $content File content.
     * @return stdClass[] Schools found; rows without name, street, postcode or city are skipped.
     */
    public static function parse_csv(string $content): array {
        if (!mb_check_encoding($content, 'UTF-8')) {
            $content = \core_text::convert($content, 'windows-1252', 'utf-8');
        }
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        $firstline = strtok($content, "\r\n") ?: '';
        $counts = [];
        foreach ([';', ',', "\t"] as $candidate) {
            $counts[$candidate] = substr_count($firstline, $candidate);
        }
        arsort($counts);
        $separator = (string) array_key_first($counts);

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);
        $header = array_map(
            fn($title) => \core_text::strtolower(preg_replace('/[^\p{L}\p{N}]+/u', '', (string) $title)),
            fgetcsv($handle, 0, $separator, '"', '') ?: []
        );
        $find = function (array $titles) use ($header): ?int {
            foreach ($header as $index => $title) {
                if (in_array($title, $titles, true)) {
                    return $index;
                }
            }
            return null;
        };
        $columns = [
            'name' => $find(['name', 'schule', 'schulname', 'school']),
            'street' => $find(['straße', 'strasse', 'street', 'straßeundhausnummer', 'anschrift']),
            'postcode' => $find(['plz', 'postleitzahl', 'postcode']),
            'city' => $find(['ort', 'stadt', 'city']),
            'schoolnumber' => $find(['schulnummer', 'schoolnumber', 'nummer']),
        ];
        $schools = [];
        while (($row = fgetcsv($handle, 0, $separator, '"', '')) !== false && count($schools) < self::MAX_ROWS) {
            $school = new stdClass();
            foreach ($columns as $field => $index) {
                $value = $index === null ? '' : trim((string) ($row[$index] ?? ''));
                $school->$field = \core_text::substr(preg_replace('/\s+/u', ' ', clean_param($value, PARAM_TEXT)), 0, 255);
            }
            $school->postcode = \core_text::substr($school->postcode, 0, 20);
            $school->schoolnumber = \core_text::substr($school->schoolnumber, 0, 20);
            if ($school->name !== '' && $school->street !== '' && $school->postcode !== '' && $school->city !== '') {
                $schools[] = $school;
            }
        }
        fclose($handle);
        return $schools;
    }

    /**
     * Imports schools: a school with the same name and city is updated, others are added.
     *
     * @param stdClass[] $schools Schools from parse_csv().
     * @param bool $replace Delete all schools that are not in the list.
     * @return stdClass Counters added, updated and deleted.
     */
    public static function import(array $schools, bool $replace): stdClass {
        global $DB;

        $existing = [];
        foreach (self::get_all() as $school) {
            $existing[\core_text::strtolower($school->name . '|' . $school->city)] = $school;
        }
        $result = (object) ['added' => 0, 'updated' => 0, 'deleted' => 0];
        $seen = [];
        $transaction = $DB->start_delegated_transaction();
        foreach ($schools as $school) {
            $key = \core_text::strtolower($school->name . '|' . $school->city);
            $school->timemodified = time();
            if (isset($existing[$key])) {
                $school->id = $existing[$key]->id;
                $DB->update_record('local_eventreg_schools', $school);
                $result->updated++;
            } else if (!isset($seen[$key])) {
                $school->id = $DB->insert_record('local_eventreg_schools', $school);
                $existing[$key] = $school;
                $result->added++;
            }
            $seen[$key] = true;
        }
        if ($replace) {
            foreach ($existing as $key => $school) {
                if (!isset($seen[$key])) {
                    $DB->delete_records('local_eventreg_schools', ['id' => $school->id]);
                    $result->deleted++;
                }
            }
        }
        $transaction->allow_commit();
        return $result;
    }

    /**
     * Deletes a school.
     *
     * @param int $id School id.
     * @return void
     */
    public static function delete(int $id): void {
        global $DB;
        $DB->delete_records('local_eventreg_schools', ['id' => $id]);
    }
}
