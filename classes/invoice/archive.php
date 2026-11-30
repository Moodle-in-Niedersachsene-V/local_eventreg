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
 * Packs several invoices as PDF files into one ZIP file, for example as vouchers for the accounts.
 *
 * Cancelled invoices are included with their watermark, so the numbers have no gaps.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class archive {
    /**
     * Returns the file name of an invoice inside the archive: number first, so the files sort by number.
     *
     * @param stdClass $invoice Invoice record.
     * @return string File name.
     */
    public static function entry_name(stdClass $invoice): string {
        $parts = [$invoice->number, $invoice->participantname];
        if ($invoice->timecancelled) {
            $parts[] = get_string('inv:status:cancelled', 'local_eventreg');
        }
        $name = clean_filename(implode(' ', array_filter(array_map('trim', $parts))));
        return \core_text::substr($name, 0, 120) . '.pdf';
    }

    /**
     * Builds the ZIP file in a request directory.
     *
     * @param stdClass[] $invoices Invoice records, sorted as they should appear.
     * @param callable $payment Returns the payment record or null for an invoice.
     * @return string Path of the ZIP file.
     */
    public static function build(array $invoices, callable $payment): string {
        \core_php_time_limit::raise(300);
        raise_memory_limit(MEMORY_EXTRA);

        $files = [];
        foreach ($invoices as $invoice) {
            $name = self::entry_name($invoice);
            // Two invoices never share a number, the suffix only guards against clean_filename() collisions.
            $files[isset($files[$name]) ? $invoice->id . ' ' . $name : $name] = [invoice_pdf::build($invoice, $payment($invoice))];
        }
        $path = make_request_directory() . '/invoices.zip';
        $packer = get_file_packer('application/zip');
        if (!$packer->archive_to_pathname($files, $path)) {
            throw new \moodle_exception('inv:error:zip', 'local_eventreg');
        }
        return $path;
    }

    /**
     * Sends the invoices as ZIP file and ends the request.
     *
     * @param stdClass[] $invoices Invoice records.
     * @param callable $payment Returns the payment record or null for an invoice.
     * @param string $filename File name without extension.
     * @return void
     */
    public static function send(array $invoices, callable $payment, string $filename): void {
        if (!$invoices) {
            throw new \moodle_exception('inv:error:noinvoice', 'local_eventreg');
        }
        $path = self::build($invoices, $payment);
        send_temp_file($path, clean_filename($filename) . '.zip');
    }
}
