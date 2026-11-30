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
 * Builds an invoice as an A4 PDF.
 *
 * The layout follows the usual German business letter: sender line and recipient address fit a
 * window envelope, an information block holds number and dates, and the footer holds the issuer,
 * the tax number and the bank account. The invoice states the tax exemption note from the site
 * settings and, depending on the recorded payment, either the payment request or the receipt of
 * the amount. The PDF is never stored; it is built from the stored invoice on each download.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class invoice_pdf {
    /** @var string Address of a school without contact person. */
    public const CONTACT_NONE = 'none';

    /** @var string Contact person below the school, name only. */
    public const CONTACT_NAME = 'name';

    /** @var string Contact person below the school with "z. Hd.". */
    public const CONTACT_ATTENTION = 'attention';

    /** @var float Page width of A4 in millimetres. */
    private const PAGE_WIDTH = 210.0;

    /** @var float Page height of A4 in millimetres. */
    private const PAGE_HEIGHT = 297.0;

    /** @var float Left margin in millimetres. */
    private const LEFT = 25.0;

    /** @var float Right margin in millimetres. */
    private const RIGHT = 20.0;

    /** @var string Font that covers German umlauts. */
    private const FONT = 'freesans';

    /** @var int[] Colour of headings (dark blue). */
    private const ACCENT = [31, 56, 100];

    /** @var int[] Colour of the table header background. */
    private const HEADER_FILL = [247, 245, 243];

    /** @var float Maximum width of the logo in millimetres. */
    private const LOGO_MAX_WIDTH = 55.0;

    /** @var float Maximum height of the logo in millimetres. */
    private const LOGO_MAX_HEIGHT = 22.0;

    /** @var string Logo of Moodle in Niedersachsen e. V., used when no other logo is uploaded. */
    public const DEFAULT_LOGO = '/local/eventreg/pix/invoicelogo.svg';

    /**
     * Returns the PDF of an invoice.
     *
     * @param stdClass $invoice Invoice record.
     * @param stdClass|null $payment Recorded payment of the participant, null if none.
     * @param bool $preview Print the watermark that marks the PDF as sample.
     * @return string PDF content.
     */
    public static function build(stdClass $invoice, ?stdClass $payment, bool $preview = false): string {
        global $CFG;
        require_once($CFG->libdir . '/pdflib.php');

        $issuer = issuer::get();
        $width = self::PAGE_WIDTH - self::LEFT - self::RIGHT;

        $pdf = new \pdf('P', 'mm', 'A4');
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(self::LEFT, 20, self::RIGHT);
        $pdf->SetAutoPageBreak(true, 40);
        $pdf->SetTitle(get_string('inv:pdf:title', 'local_eventreg') . ' ' . $invoice->number);
        $pdf->SetAuthor($issuer->issuername);
        $pdf->SetCreator('Moodle local_eventreg');
        $pdf->AddPage();

        self::logo($pdf);
        self::addresses($pdf, $invoice, $issuer);
        self::information($pdf, $invoice, $payment);

        $pdf->SetXY(self::LEFT, 105);
        $pdf->SetTextColor(...self::ACCENT);
        $pdf->SetFont(self::FONT, 'B', 18);
        $pdf->Cell($width, 10, get_string('inv:pdf:title', 'local_eventreg') . ' ' . $invoice->number, 0, 1, 'L');
        $pdf->Ln(4);

        self::items($pdf, $invoice, $width);

        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetFont(self::FONT, '', 10);
        if ($issuer->taxnote !== '') {
            $pdf->MultiCell($width, 0, $issuer->taxnote, 0, 'L');
            $pdf->Ln(3);
        }
        $pdf->MultiCell($width, 0, self::payment_note($invoice, $payment), 0, 'L');
        $pdf->Ln(6);
        $pdf->MultiCell($width, 0, get_string('inv:pdf:closing', 'local_eventreg'), 0, 'L');

        self::footer($pdf, $issuer);
        if ($preview) {
            self::watermark($pdf, get_string('inv:pdf:sample', 'local_eventreg'));
        } else if ($invoice->timecancelled) {
            self::watermark($pdf, get_string('inv:pdf:cancelled', 'local_eventreg'));
        }
        return $pdf->Output('', 'S');
    }

    /**
     * Returns a sample invoice for the preview, filled with the data of the event and the user.
     *
     * @param stdClass $event Event record.
     * @param stdClass $course Course record.
     * @param stdClass $user User who requests the preview.
     * @return stdClass Invoice data, not stored.
     */
    public static function sample(stdClass $event, stdClass $course, stdClass $user): stdClass {
        $now = time();
        return (object) [
            'number' => invoice_manager::format_number(issuer::get()->numberprefix, (int) date('Y', $now), 0),
            'recipienttype' => invoice_manager::RECIPIENT_ORGANISATION,
            'organisation' => get_string('inv:sample:organisation', 'local_eventreg'),
            'recipientname' => fullname($user),
            'street' => get_string('inv:sample:street', 'local_eventreg'),
            'postcode' => '12345',
            'city' => get_string('inv:sample:city', 'local_eventreg'),
            'reference' => '',
            'participantname' => fullname($user),
            'coursename' => format_string($course->fullname, true, ['escape' => false]),
            'itemtext' => trim((string) $event->itemtext) !== '' ? $event->itemtext : get_string('invoiceitem', 'local_eventreg'),
            'amount' => $event->price,
            'servicedate' => (int) $event->eventstart,
            'timedue' => $now + (int) $event->paymentdays * DAYSECS,
            'timecreated' => $now,
            'timecancelled' => 0,
        ];
    }

    /**
     * Returns the file name of the PDF.
     *
     * @param stdClass $invoice Invoice record.
     * @return string File name.
     */
    public static function filename(stdClass $invoice): string {
        return clean_filename(get_string('inv:pdf:title', 'local_eventreg') . ' ' . $invoice->number . '.pdf');
    }

    /**
     * Returns the sentence about payment: receipt of the amount, or the request to transfer it.
     *
     * @param stdClass $invoice Invoice record.
     * @param stdClass|null $payment Recorded payment, null if none.
     * @return string Sentence.
     */
    public static function payment_note(stdClass $invoice, ?stdClass $payment): string {
        if ($payment) {
            return get_string('inv:pdf:paid', 'local_eventreg', self::date((int) $payment->timepaid));
        }
        return get_string('inv:pdf:payby', 'local_eventreg', (object) [
            'date' => self::date((int) $invoice->timedue),
            'number' => $invoice->number,
        ]);
    }

    /**
     * Formats an amount in euros in the current language.
     *
     * @param float|string $amount Amount.
     * @return string Formatted amount.
     */
    public static function money($amount): string {
        return get_string('inv:pdf:money', 'local_eventreg', format_float((float) $amount, 2));
    }

    /**
     * Returns the recipient address as lines.
     *
     * For a school or organisation the setting contactline decides whether the contact person is
     * printed; the participant always appears in the item of the invoice.
     *
     * @param stdClass $invoice Invoice record.
     * @return string[] Address lines.
     */
    public static function recipient_lines(stdClass $invoice): array {
        $lines = [];
        if ($invoice->recipienttype === invoice_manager::RECIPIENT_ORGANISATION) {
            $lines[] = $invoice->organisation;
            $contact = get_config('local_eventreg', 'contactline') ?: self::CONTACT_NONE;
            if ($invoice->recipientname !== '' && $contact === self::CONTACT_ATTENTION) {
                $lines[] = get_string('inv:pdf:attention', 'local_eventreg', $invoice->recipientname);
            } else if ($invoice->recipientname !== '' && $contact === self::CONTACT_NAME) {
                $lines[] = $invoice->recipientname;
            }
        } else {
            $lines[] = $invoice->recipientname;
        }
        $lines[] = $invoice->street;
        $lines[] = trim($invoice->postcode . ' ' . $invoice->city);
        return $lines;
    }

    /**
     * Prints sender line and recipient address in the window area.
     *
     * @param \pdf $pdf PDF document.
     * @param stdClass $invoice Invoice record.
     * @param stdClass $issuer Issuer data.
     * @return void
     */
    private static function addresses(\pdf $pdf, stdClass $invoice, stdClass $issuer): void {
        $sender = implode(' · ', array_merge([$issuer->issuername], issuer::address_lines($issuer)));
        $pdf->SetTextColor(90, 90, 90);
        $pdf->SetFont(self::FONT, 'U', 7);
        $pdf->SetXY(self::LEFT, 47);
        $pdf->Cell(85, 4, $sender, 0, 1, 'L', false, '', 1);

        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetFont(self::FONT, '', 11);
        $pdf->SetXY(self::LEFT, 53);
        $pdf->MultiCell(85, 0, implode("\n", self::recipient_lines($invoice)), 0, 'L');
    }

    /**
     * Prints the information block with number and dates on the right.
     *
     * @param \pdf $pdf PDF document.
     * @param stdClass $invoice Invoice record.
     * @param stdClass|null $payment Recorded payment, null if none.
     * @return void
     */
    private static function information(\pdf $pdf, stdClass $invoice, ?stdClass $payment): void {
        $rows = [
            [get_string('inv:pdf:number', 'local_eventreg'), $invoice->number],
            [get_string('inv:pdf:date', 'local_eventreg'), self::date((int) $invoice->timecreated)],
        ];
        if ($invoice->servicedate) {
            $rows[] = [get_string('inv:pdf:servicedate', 'local_eventreg'), self::date((int) $invoice->servicedate)];
        }
        if (!$payment) {
            $rows[] = [get_string('inv:pdf:due', 'local_eventreg'), self::date((int) $invoice->timedue)];
        }
        if ($invoice->reference !== '') {
            $rows[] = [get_string('inv:pdf:reference', 'local_eventreg'), $invoice->reference];
        }

        $y = 53;
        foreach ($rows as [$label, $value]) {
            $pdf->SetXY(120, $y);
            $pdf->SetFont(self::FONT, '', 9);
            $pdf->Cell(32, 5, $label, 0, 0, 'L');
            $pdf->SetFont(self::FONT, 'B', 9);
            $pdf->MultiCell(self::PAGE_WIDTH - self::RIGHT - 152, 5, $value, 0, 'L');
            $y = max($y + 5, $pdf->GetY());
        }
    }

    /**
     * Prints the table of services with the total.
     *
     * @param \pdf $pdf PDF document.
     * @param stdClass $invoice Invoice record.
     * @param float $width Text width.
     * @return void
     */
    private static function items(\pdf $pdf, stdClass $invoice, float $width): void {
        $columns = [14, $width - 14 - 35, 35];
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetFillColor(...self::HEADER_FILL);
        $pdf->SetDrawColor(217, 212, 206);
        $pdf->SetFont(self::FONT, 'B', 10);
        $pdf->Cell($columns[0], 8, get_string('inv:pdf:position', 'local_eventreg'), 'B', 0, 'L', true);
        $pdf->Cell($columns[1], 8, get_string('inv:pdf:description', 'local_eventreg'), 'B', 0, 'L', true);
        $pdf->Cell($columns[2], 8, get_string('inv:pdf:amount', 'local_eventreg'), 'B', 1, 'R', true);

        $lines = [$invoice->itemtext, $invoice->coursename];
        if ($invoice->servicedate) {
            $lines[] = get_string('inv:pdf:eventdate', 'local_eventreg', self::date((int) $invoice->servicedate));
        }
        $lines[] = get_string('inv:pdf:participant', 'local_eventreg', $invoice->participantname);

        $top = $pdf->GetY() + 2;
        $pdf->SetFont(self::FONT, '', 10);
        $pdf->SetXY(self::LEFT, $top);
        $pdf->Cell($columns[0], 6, '1', 0, 0, 'L');
        $pdf->SetXY(self::LEFT + $columns[0], $top);
        $pdf->MultiCell($columns[1], 0, implode("\n", array_filter($lines, 'strlen')), 0, 'L');
        $bottom = $pdf->GetY();
        $pdf->SetXY(self::LEFT + $columns[0] + $columns[1], $top);
        $pdf->Cell($columns[2], 6, self::money($invoice->amount), 0, 0, 'R');

        $pdf->SetXY(self::LEFT, $bottom + 2);
        $pdf->SetFont(self::FONT, 'B', 11);
        $pdf->Cell($columns[0] + $columns[1], 9, get_string('inv:pdf:total', 'local_eventreg'), 'T', 0, 'L');
        $pdf->Cell($columns[2], 9, self::money($invoice->amount), 'T', 1, 'R');
        $pdf->Ln(6);
    }

    /**
     * Prints issuer, tax number and bank account at the bottom of every page.
     *
     * @param \pdf $pdf PDF document.
     * @param stdClass $issuer Issuer data.
     * @return void
     */
    private static function footer(\pdf $pdf, stdClass $issuer): void {
        $columns = [
            implode("\n", array_merge([$issuer->issuername], issuer::address_lines($issuer))),
            implode("\n", array_filter([
                get_string('inv:pdf:taxnumber', 'local_eventreg', $issuer->taxnumber),
                $issuer->contact,
            ], 'strlen')),
            implode("\n", array_filter([
                $issuer->accountholder,
                $issuer->bankname,
                get_string('inv:pdf:iban', 'local_eventreg', $issuer->iban),
                $issuer->bic !== '' ? get_string('inv:pdf:bic', 'local_eventreg', $issuer->bic) : '',
            ], 'strlen')),
        ];
        $width = (self::PAGE_WIDTH - self::LEFT - self::RIGHT) / 3;
        $pdf->SetAutoPageBreak(false);
        for ($page = 1; $page <= $pdf->getNumPages(); $page++) {
            $pdf->setPage($page);
            $pdf->SetDrawColor(249, 128, 18);
            $pdf->SetLineWidth(0.6);
            $pdf->Line(self::LEFT, self::PAGE_HEIGHT - 32, self::PAGE_WIDTH - self::RIGHT, self::PAGE_HEIGHT - 32);
            $pdf->SetTextColor(90, 90, 90);
            $pdf->SetFont(self::FONT, '', 7.5);
            foreach ($columns as $index => $text) {
                $pdf->SetXY(self::LEFT + $index * $width, self::PAGE_HEIGHT - 29);
                $pdf->MultiCell($width - 3, 0, $text, 0, 'L');
            }
        }
    }

    /**
     * Draws the logo at the top right. An image uploaded in the site settings replaces the logo of
     * the association; the setting showlogo switches the logo off.
     *
     * @param \pdf $pdf PDF document.
     * @return void
     * @throws \moodle_exception When the uploaded logo is no readable image.
     */
    private static function logo(\pdf $pdf): void {
        global $CFG;

        if ((string) get_config('local_eventreg', 'invoiceshowlogo') === '0') {
            return;
        }
        $files = get_file_storage()->get_area_files(
            \context_system::instance()->id,
            'local_eventreg',
            'invoicelogo',
            0,
            'id DESC',
            false
        );
        if (!$files) {
            $path = $CFG->dirroot . self::DEFAULT_LOGO;
            [$width, $height] = self::fit(self::svg_size($path));
            $pdf->ImageSVG($path, self::PAGE_WIDTH - self::RIGHT - $width, 15, $width, $height);
            return;
        }
        $path = make_request_directory() . '/logo';
        reset($files)->copy_content_to($path);
        $size = getimagesize($path);
        if (!$size || !in_array($size[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG], true)) {
            throw new \moodle_exception('inv:error:invalidlogo', 'local_eventreg');
        }
        [$width, $height] = self::fit([(float) $size[0], (float) $size[1]]);
        $type = $size[2] === IMAGETYPE_PNG ? 'PNG' : 'JPG';
        $pdf->Image($path, self::PAGE_WIDTH - self::RIGHT - $width, 15, $width, $height, $type);
    }

    /**
     * Returns the size of an SVG file from its viewBox.
     *
     * @param string $path File path.
     * @return float[] Width and height in the units of the drawing.
     * @throws \coding_exception When the file has no viewBox.
     */
    private static function svg_size(string $path): array {
        if (!preg_match('/viewBox="[\d.\-]+[ ,]+[\d.\-]+[ ,]+([\d.]+)[ ,]+([\d.]+)"/', file_get_contents($path), $matches)) {
            throw new \coding_exception('The logo ' . $path . ' has no viewBox.');
        }
        return [(float) $matches[1], (float) $matches[2]];
    }

    /**
     * Scales a size into the logo box, keeping its proportions.
     *
     * @param float[] $size Width and height in any unit.
     * @return float[] Width and height in millimetres.
     */
    private static function fit(array $size): array {
        [$width, $height] = $size;
        $scale = min(self::LOGO_MAX_WIDTH / $width, self::LOGO_MAX_HEIGHT / $height);
        return [$width * $scale, $height * $scale];
    }

    /**
     * Prints a watermark diagonally across every page.
     *
     * @param \pdf $pdf PDF document.
     * @param string $text Watermark text.
     * @return void
     */
    private static function watermark(\pdf $pdf, string $text): void {
        for ($page = 1; $page <= $pdf->getNumPages(); $page++) {
            $pdf->setPage($page);
            $pdf->SetAlpha(0.15);
            $pdf->SetTextColor(200, 0, 0);
            $pdf->SetFont(self::FONT, 'B', 80);
            $pdf->StartTransform();
            $pdf->Rotate(55, self::PAGE_WIDTH / 2, self::PAGE_HEIGHT / 2);
            $pdf->SetXY(0, self::PAGE_HEIGHT / 2 - 20);
            $pdf->Cell(self::PAGE_WIDTH, 40, $text, 0, 0, 'C');
            $pdf->StopTransform();
            $pdf->SetAlpha(1);
        }
    }

    /**
     * Formats a date in the current language.
     *
     * @param int $time Timestamp.
     * @return string Date.
     */
    private static function date(int $time): string {
        return userdate($time, get_string('strftimedate', 'langconfig'));
    }
}
