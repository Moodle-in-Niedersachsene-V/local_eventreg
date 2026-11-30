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

use local_eventreg\local\registration_manager;
use stdClass;

/**
 * Import of invoice data: a list with email, school, address and date of payment per participant.
 *
 * The organiser downloads a template with the members of a group, fills in school, address and
 * date of payment and uploads it again. Rows are matched to participants by email address. The
 * import issues invoices to the school with the participant as contact and records payments.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class importer {
    /** @var string Row issues an invoice (and records the payment if a date is given). */
    public const ACTION_CREATE = 'create';

    /** @var string Participant already has an invoice; only the payment is recorded. */
    public const ACTION_PAYMENT = 'payment';

    /** @var string Nothing to do for the row. */
    public const ACTION_NONE = 'none';

    /** @var string Row cannot be imported. */
    public const ACTION_ERROR = 'error';

    /** @var int Upper limit of data rows read from one file. */
    public const MAX_ROWS = 2000;

    /** @var int Upper limit of columns read from one file. */
    public const MAX_COLUMNS = 30;

    /** @var array Accepted column titles (lower case, without spaces) per field. */
    private const COLUMNS = [
        'lastname' => ['nachname', 'lastname', 'name'],
        'firstname' => ['vorname', 'firstname'],
        'email' => ['email', 'e-mail', 'e-mail-adresse', 'emailadresse', 'mail'],
        'organisation' => ['schule', 'einrichtung', 'organisation', 'school', 'organization'],
        'street' => ['straße', 'strasse', 'str.', 'street', 'straßeundhausnummer', 'anschrift'],
        'postcode' => ['plz', 'postleitzahl', 'postcode', 'zip'],
        'city' => ['ort', 'stadt', 'city', 'town'],
        'reference' => ['bestellnummer', 'zeichen', 'aktenzeichen', 'reference', 'ihrzeichen'],
        'paid' => ['bezahltam', 'bezahlt', 'zahlungseingang', 'paidon', 'paid', 'datepaid'],
    ];

    /**
     * Returns the column titles of the template in the current language.
     *
     * @return string[] Titles by field.
     */
    public static function template_columns(): array {
        $columns = [];
        foreach (array_keys(self::COLUMNS) as $field) {
            [$identifier, $component] = self::template_string($field);
            $columns[$field] = get_string($identifier, $component);
        }
        return $columns;
    }

    /**
     * Returns the template rows: all registered participants and the waiting list of the event.
     *
     * @param stdClass $event Event record.
     * @return array[] Rows keyed like template_columns().
     */
    public static function template_rows(stdClass $event): array {
        global $DB;

        $payments = payment_manager::get_all((int) $event->id);
        // A fixed format that the import reads back in every language.
        $dateformat = '%d.%m.%Y';
        $records = $DB->get_records_sql(
            "SELECT r.*, u.email, u.institution, u.firstname, u.lastname
               FROM {local_eventreg_regs} r
               JOIN {user} u ON u.id = r.userid AND u.deleted = 0
              WHERE r.eventid = :eventid AND r.status <> :cancelled
           ORDER BY u.lastname ASC, u.firstname ASC",
            ['eventid' => $event->id, 'cancelled' => registration_manager::STATUS_CANCELLED]
        );
        $rows = [];
        foreach ($records as $record) {
            $payment = $payments[(int) $record->userid] ?? null;
            $rows[] = [
                'lastname' => $record->lastname,
                'firstname' => $record->firstname,
                'email' => $record->email,
                'organisation' => $record->organisation !== '' ? $record->organisation : $record->institution,
                'street' => $record->street,
                'postcode' => $record->postcode,
                'city' => $record->city,
                'reference' => $record->reference,
                'paid' => $payment ? userdate($payment->timepaid, $dateformat) : '',
            ];
        }
        return $rows;
    }

    /**
     * Reads the rows of an uploaded CSV or Excel file.
     *
     * @param \stored_file $file Uploaded file.
     * @return array[] Rows with the fields of COLUMNS, each with its line number in 'line'.
     * @throws \moodle_exception When the file cannot be read or has no email column.
     */
    public static function read_file(\stored_file $file): array {
        $extension = \core_text::strtolower(pathinfo($file->get_filename(), PATHINFO_EXTENSION));
        if ($extension === 'xlsx') {
            $table = self::read_xlsx($file);
        } else if ($extension === 'csv' || $extension === 'txt') {
            $table = self::read_csv($file->get_content());
        } else {
            throw new \moodle_exception('inv:import:error:filetype', 'local_eventreg');
        }
        return self::map_columns($table);
    }

    /**
     * Returns the uploaded file from the draft area of the current user.
     *
     * Only the own draft area is read, so a foreign draft item id finds nothing.
     *
     * @param int $draftid Draft item id.
     * @return \stored_file|null File or null.
     */
    public static function draft_file(int $draftid): ?\stored_file {
        global $USER;

        if ($draftid <= 0) {
            return null;
        }
        $files = get_file_storage()->get_area_files(
            \context_user::instance($USER->id)->id,
            'user',
            'draft',
            $draftid,
            'id DESC',
            false
        );
        return $files ? reset($files) : null;
    }

    /**
     * Assigns the rows to user accounts and decides what happens with each row.
     *
     * Users are found by their email address among all accounts of the site. Each result has line,
     * email, name, userid, action, message and the cleaned values organisation, street, postcode,
     * city, reference and timepaid (0 when open).
     *
     * @param stdClass $event Event record.
     * @param array[] $rows Rows from read_file().
     * @return stdClass[] Results in the order of the rows.
     */
    public static function check(stdClass $event, array $rows): array {
        global $DB;

        $emails = array_filter(array_unique(array_map(fn($row) => \core_text::strtolower(trim($row['email'])), $rows)));
        $byemail = [];
        foreach (array_chunk($emails, 500) as $chunk) {
            [$insql, $params] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED);
            $users = $DB->get_records_select(
                'user',
                "LOWER(email) {$insql} AND deleted = 0 AND suspended = 0 AND confirmed = 1",
                $params,
                '',
                'id, email, firstname, lastname, firstnamephonetic, lastnamephonetic, middlename, alternatename'
            );
            foreach ($users as $user) {
                $byemail[\core_text::strtolower(trim($user->email))][] = $user;
            }
        }

        $results = [];
        $seen = [];
        foreach ($rows as $row) {
            $email = \core_text::strtolower(trim($row['email']));
            $result = (object) [
                'line' => $row['line'],
                'email' => $email,
                'name' => trim($row['firstname'] . ' ' . $row['lastname']),
                'userid' => 0,
                'action' => self::ACTION_ERROR,
                'message' => '',
                'organisation' => self::clean($row['organisation']),
                'street' => self::clean($row['street']),
                'postcode' => self::clean_postcode($row['postcode']),
                'city' => self::clean($row['city']),
                'reference' => self::clean($row['reference']),
                'timepaid' => 0,
                'registration' => null,
                'invoice' => false,
            ];
            $results[] = $result;

            if ($email === '') {
                $result->message = get_string('inv:import:error:noemail', 'local_eventreg');
                continue;
            }
            $matches = $byemail[$email] ?? [];
            if (count($matches) !== 1) {
                $key = $matches ? 'inv:import:error:ambiguous' : 'import:error:nouser';
                $result->message = get_string($key, 'local_eventreg');
                continue;
            }
            $user = reset($matches);
            $result->userid = (int) $user->id;
            $result->name = fullname($user);
            if (isset($seen[$result->userid])) {
                $result->message = get_string('inv:import:error:duplicate', 'local_eventreg', $seen[$result->userid]);
                continue;
            }
            $seen[$result->userid] = $result->line;

            $paid = trim((string) $row['paid']);
            if ($paid !== '' && !self::is_open($paid)) {
                $result->timepaid = self::parse_date($row['paid']);
                if (!$result->timepaid) {
                    $result->message = get_string('inv:import:error:date', 'local_eventreg', s($paid));
                    continue;
                }
            }

            $registration = registration_manager::get((int) $event->id, $result->userid);
            $result->registration = $registration && $registration->status !== registration_manager::STATUS_CANCELLED
                ? $registration : null;
            $complete = $result->organisation !== '' && $result->street !== '' && $result->postcode !== ''
                && $result->city !== '';
            $hasinvoice = invoice_manager::get_current((int) $event->id, $result->userid) !== null;
            $result->invoice = $event->paid && !$hasinvoice && $complete;
            $payment = payment_manager::get((int) $event->id, $result->userid);
            $newpayment = $result->timepaid
                && (!$payment || date('Y-m-d', (int) $payment->timepaid) !== date('Y-m-d', $result->timepaid));

            if (!$result->registration) {
                $result->action = self::ACTION_CREATE;
                $result->message = get_string($result->invoice ? 'import:note:newinvoice' : 'import:note:new', 'local_eventreg');
            } else if ($result->invoice || $newpayment) {
                $result->action = self::ACTION_PAYMENT;
                $result->message = get_string($result->invoice ? 'import:note:invoice' : 'import:note:payment', 'local_eventreg');
            } else {
                $result->action = self::ACTION_NONE;
                $result->message = get_string('import:note:nothing', 'local_eventreg');
            }
            if ($event->paid && !$hasinvoice && !$complete) {
                $result->message .= ' ' . get_string('import:note:noaddress', 'local_eventreg');
            }
        }
        return $results;
    }

    /**
     * Registers the participants, issues the invoices and records the payments of the checked rows.
     *
     * @param stdClass $event Event record.
     * @param stdClass[] $results Results from check().
     * @param bool $send Send new invoices by email.
     * @return stdClass Counters registered, created, paid and failed.
     */
    public static function apply(stdClass $event, array $results, bool $send): stdClass {
        $context = \context_course::instance($event->courseid);
        $summary = (object) ['registered' => 0, 'created' => 0, 'paid' => 0, 'failed' => 0];
        $tosend = [];
        foreach ($results as $result) {
            if (!in_array($result->action, [self::ACTION_CREATE, self::ACTION_PAYMENT], true)) {
                continue;
            }
            try {
                $address = (object) [
                    'recipienttype' => $result->organisation !== '' ? invoice_manager::RECIPIENT_ORGANISATION
                        : invoice_manager::RECIPIENT_PERSON,
                    'organisation' => $result->organisation,
                    'recipientname' => $result->name,
                    'street' => $result->street,
                    'postcode' => $result->postcode,
                    'city' => $result->city,
                    'reference' => $result->reference,
                ];
                if ($result->action === self::ACTION_CREATE) {
                    registration_manager::import($event, $result->userid, $address);
                    $summary->registered++;
                } else if ($result->invoice) {
                    registration_manager::update_address($event, $result->registration, $address);
                }
                if ($result->organisation !== '') {
                    registration_manager::set_institution($result->userid, $result->organisation);
                }
                if ($result->invoice) {
                    $invoice = invoice_manager::create($event, $context, $result->userid, $address);
                    $tosend[] = (int) $invoice->id;
                    $summary->created++;
                }
                if ($result->timepaid) {
                    payment_manager::mark_paid($event, $context, [$result->userid], $result->timepaid);
                    $summary->paid++;
                }
            } catch (\moodle_exception $e) {
                $summary->failed++;
            }
        }
        if ($send && $tosend) {
            delivery::queue($context, $tosend);
        }
        return $summary;
    }

    /**
     * Converts a date of payment into a timestamp at noon, or 0 if it is no valid date.
     *
     * Accepts Excel date numbers and the formats 31.12.2026, 31.12.26 and 2026-12-31.
     *
     * @param mixed $value Cell value.
     * @return int Timestamp or 0.
     */
    public static function parse_date($value): int {
        $value = trim((string) $value);
        if (preg_match('/^\d+(\.\d+)?$/', $value) && (float) $value > 20000 && (float) $value < 80000) {
            // Excel stores dates as days since 30 December 1899.
            $date = (new \DateTimeImmutable('1899-12-30', new \DateTimeZone('UTC')))->modify('+' . (int) $value . ' days');
            [$year, $month, $day] = array_map('intval', explode('-', $date->format('Y-n-j')));
        } else if (preg_match('/^(\d{1,2})\.(\d{1,2})\.(\d{2}|\d{4})$/', $value, $parts)) {
            [$day, $month, $year] = [(int) $parts[1], (int) $parts[2], (int) $parts[3]];
            if ($year < 100) {
                $year += 2000;
            }
        } else if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})/', $value, $parts)) {
            [$year, $month, $day] = [(int) $parts[1], (int) $parts[2], (int) $parts[3]];
        } else {
            return 0;
        }
        if (!checkdate($month, $day, $year) || $year < 2000 || $year > 2100) {
            return 0;
        }
        return make_timestamp($year, $month, $day, 12);
    }

    /**
     * Tells whether a payment cell means "not paid yet".
     *
     * @param string $value Cell value.
     * @return bool True for "offen", "nein", "open", "no" and "-".
     */
    private static function is_open(string $value): bool {
        return in_array(\core_text::strtolower($value), ['offen', 'nein', 'open', 'no', 'unpaid', '-'], true);
    }

    /**
     * Trims a text value, removes control characters and limits it to 255 characters.
     *
     * @param mixed $value Cell value.
     * @return string Clean text.
     */
    private static function clean($value): string {
        $value = clean_param(trim((string) $value), PARAM_TEXT);
        $value = preg_replace('/\s+/u', ' ', $value);
        return \core_text::substr($value, 0, 255);
    }

    /**
     * Cleans a postcode; numeric postcodes from Excel get their leading zero back.
     *
     * @param mixed $value Cell value.
     * @return string Postcode.
     */
    private static function clean_postcode($value): string {
        $value = self::clean($value);
        if (preg_match('/^\d{4}(\.0+)?$/', $value)) {
            $value = '0' . (int) $value;
        } else if (preg_match('/^\d{5}\.0+$/', $value)) {
            $value = (string) (int) $value;
        }
        return \core_text::substr($value, 0, 20);
    }

    /**
     * Reads the first sheet of an Excel file as a table of strings.
     *
     * @param \stored_file $file Excel file.
     * @return array[] Rows of cell values.
     */
    private static function read_xlsx(\stored_file $file): array {
        // PhpSpreadsheet ships with Moodle core and is found by the core autoloader.
        $path = $file->copy_content_to_temp('local_eventreg', 'import_');
        if (!$path) {
            throw new \moodle_exception('inv:import:error:read', 'local_eventreg');
        }
        try {
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader('Xlsx');
            $reader->setReadDataOnly(true);
            // Only the needed cells are loaded, so a crafted file cannot exhaust the memory.
            $reader->setReadFilter(new import_read_filter(self::MAX_ROWS + 1, self::MAX_COLUMNS));
            $sheet = $reader->load($path)->getSheet(0);
            $lastrow = min($sheet->getHighestDataRow(), self::MAX_ROWS + 1);
            $lastcol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(min(
                \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($sheet->getHighestDataColumn()),
                self::MAX_COLUMNS
            ));
            $table = $sheet->rangeToArray('A1:' . $lastcol . $lastrow, '', false, false, false);
        } catch (\Throwable $e) {
            throw new \moodle_exception('inv:import:error:read', 'local_eventreg');
        } finally {
            @unlink($path);
        }
        return $table;
    }

    /**
     * Reads a CSV text with comma or semicolon as separator.
     *
     * @param string $content File content.
     * @return array[] Rows of cell values.
     */
    private static function read_csv(string $content): array {
        // Excel saves "Unicode text" as UTF-16 and "CSV" in the Windows code page.
        if (str_starts_with($content, "\xFF\xFE")) {
            $content = \core_text::convert(substr($content, 2), 'utf-16le', 'utf-8');
        } else if (str_starts_with($content, "\xFE\xFF")) {
            $content = \core_text::convert(substr($content, 2), 'utf-16be', 'utf-8');
        } else if (!mb_check_encoding($content, 'UTF-8')) {
            $content = \core_text::convert($content, 'windows-1252', 'utf-8');
        }
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        $firstline = strtok($content, "\r\n") ?: '';
        $counts = [
            ';' => substr_count($firstline, ';'),
            ',' => substr_count($firstline, ','),
            "\t" => substr_count($firstline, "\t"),
        ];
        arsort($counts);
        $separator = (string) array_key_first($counts);

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);
        $table = [];
        while (($row = fgetcsv($handle, 0, $separator, '"', '')) !== false && count($table) <= self::MAX_ROWS) {
            $table[] = array_slice($row, 0, self::MAX_COLUMNS);
        }
        fclose($handle);
        return $table;
    }

    /**
     * Returns the accepted column titles per field: the fixed aliases and the titles of the
     * template in English, German and the current language.
     *
     * @return array Normalised titles by field.
     */
    private static function accepted_titles(): array {
        $columns = array_map(fn($titles) => array_map([self::class, 'normalise_title'], $titles), self::COLUMNS);
        $languages = array_unique(['en', 'de', current_language()]);
        $installed = get_string_manager()->get_list_of_translations();
        foreach (array_keys(self::template_columns()) as $field) {
            [$identifier, $component] = self::template_string($field);
            foreach ($languages as $lang) {
                if ($lang !== 'en' && !isset($installed[$lang])) {
                    continue;
                }
                $title = get_string_manager()->get_string($identifier, $component, null, $lang);
                $columns[$field][] = self::normalise_title($title);
            }
        }
        return $columns;
    }

    /**
     * Returns the language string of a template column title.
     *
     * @param string $field Field name.
     * @return string[] Identifier and component.
     */
    private static function template_string(string $field): array {
        $strings = [
            'lastname' => ['lastname', 'moodle'],
            'firstname' => ['firstname', 'moodle'],
            'email' => ['email', 'moodle'],
            'organisation' => ['inv:import:school', 'local_eventreg'],
            'street' => ['inv:street', 'local_eventreg'],
            'postcode' => ['inv:postcode', 'local_eventreg'],
            'city' => ['city', 'moodle'],
            'reference' => ['inv:reference', 'local_eventreg'],
            'paid' => ['inv:datepaid', 'local_eventreg'],
        ];
        return $strings[$field];
    }

    /**
     * Normalises a column title: lower case letters and digits only.
     *
     * @param string $title Title.
     * @return string Normalised title.
     */
    private static function normalise_title(string $title): string {
        // Only letters and digits count, so "E-Mail-Adresse", "E-Mail Adresse" and "email adresse" are equal.
        return \core_text::strtolower(preg_replace('/[^\p{L}\p{N}]+/u', '', $title));
    }

    /**
     * Assigns the cells of a title row to the fields.
     *
     * @param array $cells Cells of the row.
     * @param array $columns Accepted normalised titles by field.
     * @return int[] Column index by field.
     */
    private static function find_columns(array $cells, array $columns): array {
        $positions = [];
        foreach ($cells as $index => $title) {
            $key = self::normalise_title((string) $title);
            if ($key === '') {
                continue;
            }
            foreach ($columns as $field => $titles) {
                if (!isset($positions[$field]) && in_array($key, $titles, true)) {
                    $positions[$field] = $index;
                }
            }
            if (!isset($positions['email']) && str_contains($key, 'mail')) {
                $positions['email'] = $index;
            }
        }
        return $positions;
    }

    /**
     * Finds the column in which most filled cells are email addresses.
     *
     * @param array[] $rows Data rows.
     * @return int|null Column index or null.
     */
    private static function find_email_column(array $rows): ?int {
        $hits = [];
        $filled = [];
        foreach (array_slice($rows, 0, 50) as $cells) {
            foreach ($cells as $index => $value) {
                $value = trim((string) $value);
                if ($value === '') {
                    continue;
                }
                $filled[$index] = ($filled[$index] ?? 0) + 1;
                if (validate_email($value)) {
                    $hits[$index] = ($hits[$index] ?? 0) + 1;
                }
            }
        }
        arsort($hits);
        $index = array_key_first($hits);
        return ($index !== null && $hits[$index] * 2 > $filled[$index]) ? (int) $index : null;
    }

    /**
     * Finds the columns by their titles in the first row and returns the data rows.
     *
     * @param array[] $table Rows of cell values, titles in the first row.
     * @return array[] Rows with all fields of COLUMNS and their line number.
     * @throws \moodle_exception When there is no email column.
     */
    private static function map_columns(array $table): array {
        $columns = self::accepted_titles();
        // The titles are usually in the first row; a title line above them is skipped.
        $headerindex = 0;
        $positions = [];
        foreach (array_slice($table, 0, 5, true) as $index => $cells) {
            $found = self::find_columns($cells, $columns);
            if (isset($found['email'])) {
                $headerindex = $index;
                $positions = $found;
                break;
            }
        }
        if (!isset($positions['email'])) {
            // Without a recognised title, the column with email addresses is taken.
            $positions = self::find_columns($table[0] ?? [], $columns);
            $email = self::find_email_column(array_slice($table, 1));
            if ($email === null) {
                $titles = implode(' | ', array_filter(array_map('trim', array_map('strval', $table[0] ?? []))));
                $titles = s(\core_text::substr($titles, 0, 300));
                throw new \moodle_exception('inv:import:error:noemailcolumn', 'local_eventreg', '', $titles);
            }
            $positions['email'] = $email;
        }
        $table = array_slice($table, $headerindex + 1, null, true);

        $rows = [];
        foreach ($table as $index => $cells) {
            $row = ['line' => $index + 1];
            $empty = true;
            foreach (array_keys(self::COLUMNS) as $field) {
                $value = isset($positions[$field]) ? trim((string) ($cells[$positions[$field]] ?? '')) : '';
                $row[$field] = $value;
                $empty = $empty && $value === '';
            }
            if (!$empty) {
                $rows[] = $row;
            }
        }
        return $rows;
    }
}
