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

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;

/**
 * Limits the cells loaded from an uploaded Excel file, so a crafted file cannot exhaust the memory.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class import_read_filter implements IReadFilter {
    /**
     * Sets the limits.
     *
     * @param int $maxrow Last row to read.
     * @param int $maxcolumn Last column to read, 1 for column A.
     */
    public function __construct(
        /** @var int Last row to read. */
        private int $maxrow,
        /** @var int Last column to read. */
        private int $maxcolumn
    ) {
    }

    // The method name is given by the PhpSpreadsheet interface.
    // phpcs:disable moodle.NamingConventions.ValidFunctionName.LowercaseMethod
    /**
     * Tells whether a cell is loaded.
     *
     * @param string $columnaddress Column letters.
     * @param int $row Row number.
     * @param string $worksheetname Sheet name.
     * @return bool True within the limits.
     */
    public function readCell(string $columnaddress, int $row, string $worksheetname = ''): bool {
        return $row <= $this->maxrow && Coordinate::columnIndexFromString($columnaddress) <= $this->maxcolumn;
    }
    // phpcs:enable
}
