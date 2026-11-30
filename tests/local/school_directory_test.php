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
 * Tests of the school directory.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(school_directory::class)]
final class school_directory_test extends \advanced_testcase {
    public function test_parse_csv_with_semicolon_and_windows_encoding(): void {
        $csv = "Schulname;Straße;PLZ;Ort;Schulnummer\r\n"
            . "BBS am Schölerberg;Schölerbergstraße 1;49082;Osnabrück;12345\r\n"
            . "Ohne Anschrift;;;;\r\n"
            . "\"BBS Westerberg; Technik\";Westerbergstr. 2;49076;Osnabrück;\r\n";
        $schools = school_directory::parse_csv(\core_text::convert($csv, 'utf-8', 'windows-1252'));

        $this->assertCount(2, $schools);
        $this->assertSame('BBS am Schölerberg', $schools[0]->name);
        $this->assertSame('Schölerbergstraße 1', $schools[0]->street);
        $this->assertSame('49082', $schools[0]->postcode);
        $this->assertSame('12345', $schools[0]->schoolnumber);
        $this->assertSame('BBS Westerberg; Technik', $schools[1]->name);
    }

    public function test_parse_csv_with_comma_and_bom(): void {
        $csv = "\xEF\xBB\xBFName,Street,Postcode,City\nGrundschule Am Teich,Teichweg 3,31188,Holle\n";
        $schools = school_directory::parse_csv($csv);
        $this->assertCount(1, $schools);
        $this->assertSame('Holle', $schools[0]->city);
        $this->assertSame('', $schools[0]->schoolnumber);
    }

    public function test_import_updates_adds_and_replaces(): void {
        $this->resetAfterTest();
        $first = school_directory::import(school_directory::parse_csv(
            "Name;Straße;PLZ;Ort\nSchule A;Weg 1;11111;Aort\nSchule B;Weg 2;22222;Bort\n"
        ), false);
        $this->assertSame(2, $first->added);

        $second = school_directory::import(school_directory::parse_csv(
            "Name;Straße;PLZ;Ort\nSchule A;Neuer Weg 9;11111;Aort\nSchule C;Weg 3;33333;Cort\n"
        ), true);
        $this->assertSame(1, $second->added);
        $this->assertSame(1, $second->updated);
        $this->assertSame(1, $second->deleted);

        $options = school_directory::options();
        $this->assertSame(['Schule A, 11111 Aort', 'Schule C, 33333 Cort'], array_values($options));
        $a = school_directory::get((int) array_search('Schule A, 11111 Aort', $options));
        $this->assertSame('Neuer Weg 9', $a->street);

        school_directory::delete((int) $a->id);
        $this->assertNull(school_directory::get((int) $a->id));
    }
}
