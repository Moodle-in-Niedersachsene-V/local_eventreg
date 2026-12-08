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
 * English strings for local_eventreg.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['acceptprivacy'] = 'I have read the {$a} and agree that my details are processed for the event.';
$string['acceptterms'] = 'I accept the {$a}.';
$string['action:admit'] = 'Move up from waiting list';
$string['action:attend'] = 'Confirm attendance (release certificate)';
$string['action:cancel'] = 'Cancel registration';
$string['action:issueinvoice'] = 'Issue invoice';
$string['action:sendcert'] = 'Send certificate by email';
$string['action:unattend'] = 'Remove attendance';
$string['actiongroup:certificate'] = 'Certificate';
$string['actiongroup:invoice'] = 'Invoice';
$string['actiongroup:registration'] = 'Registration';
$string['addevent'] = 'Add event';
$string['addspeaker'] = 'Add speaker';
$string['addspeaker_help'] = 'Speakers need an account on this site. Enter the email address of that account. Speakers are added to the speaker group of the course, take no seat and receive no invoice. Their certificate lists their contributions and is available from the day of the event without attendance confirmation.';
$string['addspeaker_intro'] = 'Speakers take no seat and receive no invoice. Their certificate of participation lists the contributions below and is available from the day of the event.';
$string['attendance'] = 'Attendance';
$string['attendance_help'] = 'The registration is confirmed automatically: participants receive a confirmation by email when they register. On the day of the event or afterwards, select the participants who were present and choose "Confirm attendance (release certificate)"; this releases their certificate of attendance and sends it, if set in the event. Before the day of the event this is not possible. "Move up from waiting list" admits waiting participants even if all seats are taken. "Issue invoice" creates invoices for registrations with a complete address that have none yet.';
$string['attended'] = 'Attended';
$string['attended:speaker'] = 'as speaker';
$string['cancelconfirm'] = 'Do you really want to cancel your registration for "{$a}"?';
$string['cancelconfirm_bulk'] = 'Cancel the registration of {$a} participants? They are unenrolled from the course, open invoices are cancelled.';
$string['cancelinvoiceconfirm'] = 'Cancel invoice {$a}? The number stays used; you can issue a new invoice afterwards.';
$string['cancelled'] = 'The registration has been cancelled.';
$string['cancelled_paid'] = 'The invoice has already been paid; the organisers will contact you about the refund.';
$string['cancelregistration'] = 'Cancel registration';
$string['canceluntil'] = 'possible until {$a}';
$string['cert:defaultcerttitle'] = 'Certificate of participation';
$string['cert:downloadcertificate'] = 'Download certificate';
$string['cert:emailbody'] = 'Hello {$a->firstname},

attached you will find your certificate of participation for "{$a->course}".

You can download it again at any time on this page:
{$a->url}';
$string['cert:emailsubject'] = 'Your certificate of participation: {$a->course}';
$string['cert:error:emailfailed'] = 'The email to {$a} could not be sent.';
$string['cert:error:invalidlogo'] = 'The logo uploaded in the site settings is no PNG or JPEG image.';
$string['cert:error:noissue'] = 'No certificate has been issued to this user.';
$string['cert:logo'] = 'Logo on the certificate';
$string['cert:logo_desc'] = 'PNG or JPEG image printed centred at the top of every certificate, for example the logo of your school. Without an image, the logo of Moodle in Niedersachsen e. V. is printed. A wide image with transparent background works best; it is scaled to at most 60 mm × 24 mm.';
$string['cert:nonready'] = 'None of the selected participants can receive the certificate yet.';
$string['cert:notavailable'] = 'The certificate is not available to you.';
$string['cert:pdf:after'] = 'as a participant.';
$string['cert:pdf:afterspeaker'] = 'as a speaker.';
$string['cert:pdf:before'] = 'This is to certify that';
$string['cert:pdf:between'] = 'has taken part in';
$string['cert:pdf:betweenspeaker'] = 'has contributed to';
$string['cert:pdf:code'] = 'Certificate code: {$a}';
$string['cert:pdf:contributions'] = 'Contributions';
$string['cert:pdf:dateformat'] = '%d %B %Y';
$string['cert:pdf:dateformatday'] = '%d';
$string['cert:pdf:dateformatdaymonth'] = '%d %B';
$string['cert:pdf:eventday'] = 'on {$a}';
$string['cert:pdf:eventdays'] = 'from {$a->start} to {$a->end}';
$string['cert:pdf:issuedon'] = 'Issued on {$a}';
$string['cert:pdf:preview'] = 'PREVIEW';
$string['cert:pdf:scope'] = 'Scope: {$a}';
$string['cert:pdf:topics'] = 'Contents';
$string['cert:readynotissued'] = 'Ready, not downloaded yet';
$string['cert:samplecontributions'] = 'Talk: Example talk
Workshop: Example workshop';
$string['cert:sendconfirm'] = 'The certificate is sent by email to {$a->count} participants. {$a->without} selected participants cannot receive it yet and are skipped.';
$string['cert:sendnow'] = 'Send {$a} certificates';
$string['cert:sendqueued'] = 'The certificates are being sent.';
$string['cert:showlogo'] = 'Show logo';
$string['cert:showlogo_desc'] = 'Print a logo at the top of the certificates.';
$string['cert:tasksendcertificates'] = 'Send certificates of participation by email';
$string['certdate'] = 'Date on the certificate';
$string['certdate_desc'] = 'The date of the event (section "Event") is printed on the certificate, for events over several days from the first to the last day.';
$string['certemail'] = 'Send by email';
$string['certemail_help'] = 'The certificate is sent as PDF attachment right after the attendance was confirmed or the course was completed. Participants can always download it on the page "My registration".';
$string['certemail_label'] = 'Send the certificate by email as soon as it is available';
$string['certenabled'] = 'Certificate';
$string['certenabled_help'] = 'The certificate becomes available once the organisers have confirmed the attendance in the list of registrations, or once Moodle marks the course as completed for the participant.';
$string['certenabled_label'] = 'Participants receive a certificate of attendance';
$string['certificate'] = 'Certificate';
$string['certscope'] = 'Scope';
$string['certscope_help'] = 'Optional, for example "6 hours" or "2 days". Printed below the date.';
$string['certtitle'] = 'Title of the certificate';
$string['certtitle_default'] = 'Certificate of attendance';
$string['certtitle_help'] = 'Heading printed on the certificate.';
$string['certtopics'] = 'Contents';
$string['certtopics_help'] = 'Topics of the event printed on the certificate. Paragraphs, lists, bold, italic and underline are kept; images, links and tables are removed.';
$string['contributions'] = 'Contributions';
$string['contributions_help'] = 'One contribution per line, e.g. "Talk: Moodle in schools" and "Workshop: Creating H5P content". The lines are printed on the speaker certificate.';
$string['coursedeleted'] = 'Deleted course (event {$a})';
$string['date'] = 'Date';
$string['datecurrent'] = 'Currently: {$a}.';
$string['deadline'] = 'Deadline {$a}';
$string['defaultrole'] = 'Default (Student)';
$string['delete:archive'] = 'Download {$a} invoices as ZIP';
$string['delete:archivedon'] = 'All invoices were downloaded as ZIP file on {$a}.';
$string['delete:archiveinfo'] = 'Download all invoices of the event, cancelled ones included, as ZIP file and file them, for example in the accounting software. Deleting is possible afterwards.';
$string['delete:changedsince'] = 'Invoices or payments changed after the last download. Download the ZIP file again.';
$string['delete:confirmarchive'] = 'I have saved the ZIP file with the invoices (for example in the accounting software).';
$string['delete:keeps'] = 'The course with its enrolments and groups stays; delete it separately if it is no longer needed.';
$string['delete:reload'] = 'After the download, reload this page.';
$string['delete:reloadlink'] = 'Reload page';
$string['delete:removes'] = 'Deleted are {$a->registrations} registrations, {$a->invoices} invoices, {$a->payments} payments and {$a->certificates} certificates.';
$string['delete:step1'] = '1. Save the invoices';
$string['delete:step2'] = '2. Delete the event';
$string['deleteevent'] = 'Delete event';
$string['deleteevent_help'] = 'Deletes the event with all registrations, invoices, payments and certificates from Moodle. The course, its enrolments and groups stay. Invoices must be retained for ten years: for an event with invoices, first download all invoices as ZIP file here and file them, for example in the accounting software. Deleting is possible only if nothing changed after that download.';
$string['done:attendance'] = 'Attendance changed for {$a} participants.';
$string['done:cancelled'] = '{$a} registrations cancelled.';
$string['done:issued'] = '{$a} invoices issued.';
$string['done:noaddress'] = '{$a} without complete invoice address were skipped.';
$string['done:registered'] = 'You are registered. You will receive a confirmation by email.';
$string['done:waitlisted'] = 'The event is booked out; you are on the waiting list. You will be notified when you move up.';
$string['editevent'] = 'Edit event';
$string['editregistration'] = 'Edit registration';
$string['editregistration_hint'] = 'Changes apply to invoices issued from now on. To correct an issued invoice, cancel it in the list and issue a new one.';
$string['error:acceptprivacy'] = 'Please agree to the privacy notice.';
$string['error:acceptterms'] = 'Please accept the terms of participation.';
$string['error:alreadyregistered'] = 'You are already registered for this event.';
$string['error:attendancetooearly'] = 'The attendance can be confirmed from the day of the event.';
$string['error:attendancetooearly_date'] = 'The attendance can be confirmed from the day of the event ({$a}). The registration itself is confirmed automatically when people register.';
$string['error:busy'] = 'Many registrations are being processed at the moment. Please try again.';
$string['error:closed'] = 'Registration for this event is closed.';
$string['error:confirmarchive'] = 'Please confirm that the invoices are saved.';
$string['error:courseinuse'] = 'This course already has an event.';
$string['error:endwithoutstart'] = 'Enter the start as well, or switch off the end.';
$string['error:eventend'] = 'The end must be after the start.';
$string['error:full'] = 'The event is booked out.';
$string['error:maxseats'] = 'The number of seats cannot be negative.';
$string['error:nocancel'] = 'The registration can no longer be cancelled here. Please contact the organisers.';
$string['error:noevent'] = 'This course is not an event with registration.';
$string['error:nomanual'] = 'The enrolment method "Manual enrolments" is not available.';
$string['error:noregistration'] = 'There is no registration for this person.';
$string['error:noschools'] = 'No schools found in the file. Check the column titles.';
$string['error:notarchived'] = 'Download all invoices of the event as ZIP file before deleting it.';
$string['error:notavailable'] = 'This event is not available.';
$string['error:nouseremail'] = 'No account, or more than one account, uses this email address. The speaker first needs an account on this site.';
$string['error:opennodate'] = 'To open the registration, the event needs a date. To announce it without date, switch the registration off.';
$string['error:paymentdays'] = 'Enter a number of days between 0 and 365.';
$string['error:price'] = 'Enter a fee greater than 0.';
$string['error:regend'] = 'The deadline must be after the start of registration.';
$string['error:sitecourse'] = 'The front page cannot be an event.';
$string['eventattendanceupdated'] = 'Attendance updated';
$string['eventcertificateissued'] = 'Certificate issued';
$string['eventcertificatesent'] = 'Certificate sent';
$string['eventcourse'] = 'Event course';
$string['eventcourse_help'] = 'Participants are enrolled in this course. Each course can hold one event. The course name is the title of the event; leave the date out of the course name, it is set below.';
$string['eventdeleted'] = 'The event "{$a}" has been deleted.';
$string['eventend'] = 'End / last day';
$string['eventend_help'] = 'End of the event. For events over several days, the certificate shows the period from the first to the last day. A time of 0:00 is not shown.';
$string['eventeventdeleted'] = 'Event deleted';
$string['eventeventupdated'] = 'Event saved';
$string['eventinvoicecancelled'] = 'Invoice cancelled';
$string['eventinvoicecreated'] = 'Invoice issued';
$string['eventinvoicesent'] = 'Invoice sent';
$string['eventpaymentupdated'] = 'Payment updated';
$string['eventreg:manageevents'] = 'Manage events';
$string['eventreg:manageregistrations'] = 'Manage registrations of an event';
$string['eventreg:manageschools'] = 'Manage the school directory';
$string['eventreg:register'] = 'Register for events';
$string['eventregistrationcancelled'] = 'Event registration cancelled';
$string['eventregistrationcreated'] = 'Event registration created';
$string['events'] = 'Events';
$string['eventsaved'] = 'The event has been saved.';
$string['eventstart'] = 'Date of the event (start)';
$string['eventstart_help'] = 'Date and time the event begins. It is the one place for the date: it is printed on the invoice as date of service and on the certificate of attendance. Do not repeat the date in the course name. To announce an event whose date is not fixed yet, switch the date off; the overview then shows "Date to be announced". The registration can only be opened once a date is set.';
$string['exportcsv'] = 'Download CSV';
$string['filter'] = 'Filter';
$string['filter:active'] = 'Registered and waiting list';
$string['filter:all'] = 'All';
$string['filter:cancelled'] = 'Cancelled';
$string['filter:free'] = 'Free of charge';
$string['filter:mine'] = 'My registrations';
$string['filter:paid'] = 'With fee';
$string['filter:registered'] = 'Registered participants';
$string['filter:speaker'] = 'Speakers';
$string['filter:upcoming'] = 'Upcoming';
$string['filter:waitlist'] = 'Waiting list';
$string['format'] = 'Type of event';
$string['format_help'] = 'Short label shown above the title, for example "Conference", "Workshop" or "Online seminar".';
$string['free'] = 'Free of charge';
$string['gotocourse'] = 'Go to the event course';
$string['groupname'] = 'Name of the participant group';
$string['groupname_default'] = 'Participants';
$string['groupname_desc'] = 'Registered participants are added to a group of this name in the event course. The group is created if needed.';
$string['hidden'] = 'hidden';
$string['import:action:create'] = 'Register';
$string['import:action:update'] = 'Update';
$string['import:apply'] = 'Apply {$a} rows';
$string['import:done'] = 'Import finished: {$a->registered} registered, {$a->created} invoices issued, {$a->paid} payments recorded, {$a->failed} failed.';
$string['import:error:nouser'] = 'No user account with this email address.';
$string['import:errorsinfo'] = 'Rows with errors are skipped. Correct them in the file and import again.';
$string['import:note:invoice'] = 'Already registered; the invoice is issued.';
$string['import:note:new'] = 'Is registered, enrolled and added to the group.';
$string['import:note:newinvoice'] = 'Is registered, enrolled and added to the group; the invoice is issued.';
$string['import:note:noaddress'] = 'No invoice: school or address incomplete.';
$string['import:note:nothing'] = 'Already registered, nothing to change.';
$string['import:note:payment'] = 'Already registered; the payment is recorded.';
$string['import:sendinvoices'] = 'Send new invoices by email right away';
$string['import:step1info'] = 'Optional: download the list of the current registrations as template, add new people and fill in school, address and date of payment.';
$string['import:summary'] = '{$a->rows} rows: {$a->create} new registrations, {$a->update} updates, {$a->none} without change, {$a->error} errors; {$a->invoices} invoices will be issued.';
$string['importparticipants'] = 'Import participants';
$string['importparticipants_help'] = 'Registers participants from a list (Excel or CSV) with email address and, for events with a fee, school, address and date of payment. People are found by their email address; they need a user account. New participants are enrolled and added to the group, invoices are issued where the address is complete, and payments are recorded. Participants mostly register themselves; the import is meant for lists collected elsewhere.';
$string['institution'] = 'School / institution';
$string['institution_help'] = 'Optional. Taken from your profile field "Institution" and saved there again.';
$string['inv:accountholder'] = 'Account holder';
$string['inv:accountholder_desc'] = 'Leave empty to use the name of the issuer.';
$string['inv:bankheading'] = 'Bank account';
$string['inv:bankname'] = 'Bank';
$string['inv:bic'] = 'BIC';
$string['inv:cancelinvoice'] = 'Cancel';
$string['inv:cancellednumber'] = '{$a} (cancelled)';
$string['inv:contact'] = 'Contact';
$string['inv:contact_desc'] = 'Optional. Email address or phone number printed in the footer, for example "kasse@example.org".';
$string['inv:contactline'] = 'Contact person in the address';
$string['inv:contactline:attention'] = '"Attn." and name';
$string['inv:contactline:name'] = 'Name only';
$string['inv:contactline:none'] = 'Do not print (school only)';
$string['inv:contactline_desc'] = 'For invoices to a school or organisation: whether the contact person is printed in the address below the name of the school. The participant is always named in the item of the invoice. Applies to every download, also of invoices issued before.';
$string['inv:datepaid'] = 'Paid on';
$string['inv:downloadzip'] = 'Download invoices (ZIP)';
$string['inv:email:body'] = 'Dear {$a->fullname},

please find attached invoice {$a->number} of {$a->amount} for "{$a->course}".

{$a->paymentnote}

You can also download the invoice in Moodle at any time:
{$a->url}

Kind regards
{$a->issuer}';
$string['inv:email:subject'] = 'Invoice {$a->number}: {$a->course}';
$string['inv:emailed'] = 'Sent by email';
$string['inv:emailedon'] = '(already sent on {$a})';
$string['inv:error:alreadycancelled'] = 'The invoice has already been cancelled.';
$string['inv:error:alreadyissued'] = 'An invoice has already been issued to you.';
$string['inv:error:invalidlogo'] = 'The logo uploaded in the site settings is no PNG or JPEG image.';
$string['inv:error:issuermissing'] = 'Invoices cannot be issued yet because the issuer data in the site settings is incomplete.';
$string['inv:error:noinvoice'] = 'The invoice does not exist.';
$string['inv:error:numberlock'] = 'No invoice number could be reserved. Please try again in a moment.';
$string['inv:error:paiddate'] = 'Enter a valid date of payment.';
$string['inv:error:zip'] = 'The ZIP file could not be created.';
$string['inv:iban'] = 'IBAN';
$string['inv:iban_desc'] = 'Account for transfers, printed in the footer and in the payment request.';
$string['inv:import:action:error'] = 'Not imported';
$string['inv:import:action:none'] = 'No change';
$string['inv:import:address'] = 'Address';
$string['inv:import:again'] = 'Upload another file';
$string['inv:import:check'] = 'Check file';
$string['inv:import:error:ambiguous'] = 'Several participants use this email address.';
$string['inv:import:error:date'] = 'The date of payment "{$a}" is not valid. Use the format 31.12.2026 or leave the cell empty.';
$string['inv:import:error:duplicate'] = 'This participant already appears in line {$a}.';
$string['inv:import:error:filetype'] = 'Upload an Excel file (.xlsx) or a CSV file.';
$string['inv:import:error:noemail'] = 'The email address is missing.';
$string['inv:import:error:noemailcolumn'] = 'No column with email addresses was found. The file needs a column titled "Email" (or "E-Mail") with the email addresses of the participants. Column titles found in the first row: {$a}';
$string['inv:import:error:nofile'] = 'The uploaded file was not found. Please upload it again.';
$string['inv:import:error:read'] = 'The file could not be read.';
$string['inv:import:file'] = 'Filled-in list';
$string['inv:import:file_help'] = 'Excel file (.xlsx) or CSV file with the column titles in the first row. Required is the column "Email". For an invoice the columns School, Street, Postcode and City are needed as well. The column "Paid on" takes the date of payment, for example 15.11.2026; leave it empty or write "offen" if the fee is not paid yet. Other columns are ignored.';
$string['inv:import:line'] = 'Line';
$string['inv:import:open'] = 'open';
$string['inv:import:result'] = 'Result';
$string['inv:import:school'] = 'School';
$string['inv:import:step1'] = 'Step 1: Download the list';
$string['inv:import:step2'] = 'Step 2: Upload the filled-in list';
$string['inv:import:step2info'] = 'Nothing is saved yet: first you see what will happen with each row.';
$string['inv:import:step3'] = 'Step 3: Check and apply';
$string['inv:import:template'] = 'Download list';
$string['inv:import:template_help'] = 'Participants who already have an invoice appear with the address of that invoice. Their invoice is not changed by the import; only a date of payment is taken over.';
$string['inv:import:templatefile'] = 'invoice data';
$string['inv:invoicecancelled'] = 'Invoice {$a} has been cancelled.';
$string['inv:issueraddress'] = 'Address';
$string['inv:issueraddress_desc'] = 'Street and postcode with city of the issuer, one per line.';
$string['inv:issuerheading'] = 'Issuer';
$string['inv:issuerheading_desc'] = 'These data are printed on every invoice. Invoices can only be issued when name, address, tax number and IBAN are filled in.';
$string['inv:issuername'] = 'Name of the issuer';
$string['inv:issuername_desc'] = 'For example the name of the association.';
$string['inv:layoutheading'] = 'Numbering and layout';
$string['inv:logo'] = 'Logo on the invoice';
$string['inv:logo_desc'] = 'PNG or JPEG image printed at the top right of every invoice. Without an image, the logo of Moodle in Niedersachsen e. V. is printed. It is scaled to at most 55 mm × 22 mm.';
$string['inv:markedpaid'] = 'Payment recorded for {$a} participant(s).';
$string['inv:markedunpaid'] = 'Payment removed for {$a} participant(s).';
$string['inv:markpaid'] = 'Mark as paid';
$string['inv:markpaid_help'] = 'Select participants in the table, choose the action and the date of payment and click "Apply". You can mark participants as paid before they request an invoice: their invoice then states that the amount has been received. Without a recorded payment, the invoice asks for a transfer to the bank account of the issuer.';
$string['inv:markunpaid'] = 'Remove payment';
$string['inv:numberprefix'] = 'Prefix of invoice numbers';
$string['inv:numberprefix_desc'] = 'Printed before year and consecutive number, for example "RE-" gives RE-2026-0001. Letters, digits, - _ and / only, at most 15 characters. Numbers are consecutive per calendar year across the whole site.';
$string['inv:pdf:amount'] = 'Amount';
$string['inv:pdf:attention'] = 'Attn. {$a}';
$string['inv:pdf:bic'] = 'BIC: {$a}';
$string['inv:pdf:cancelled'] = 'CANCELLED';
$string['inv:pdf:closing'] = 'Thank you for your participation.';
$string['inv:pdf:date'] = 'Invoice date';
$string['inv:pdf:description'] = 'Description';
$string['inv:pdf:due'] = 'Due date';
$string['inv:pdf:eventdate'] = 'Date of the event: {$a}';
$string['inv:pdf:iban'] = 'IBAN: {$a}';
$string['inv:pdf:money'] = '{$a} €';
$string['inv:pdf:number'] = 'Invoice no.';
$string['inv:pdf:paid'] = 'The invoice amount was received with thanks on {$a}.';
$string['inv:pdf:participant'] = 'Participant: {$a}';
$string['inv:pdf:payby'] = 'Please transfer the amount by {$a->date} to the account below, stating the invoice number {$a->number}.';
$string['inv:pdf:position'] = 'Item';
$string['inv:pdf:reference'] = 'Your reference';
$string['inv:pdf:sample'] = 'SAMPLE';
$string['inv:pdf:servicedate'] = 'Date of service';
$string['inv:pdf:taxnumber'] = 'Tax number: {$a}';
$string['inv:pdf:title'] = 'Invoice';
$string['inv:pdf:total'] = 'Total';
$string['inv:postcode'] = 'Postcode';
$string['inv:reference'] = 'Order number or reference';
$string['inv:sample:city'] = 'Sample town';
$string['inv:sample:organisation'] = 'Sample school';
$string['inv:sample:street'] = 'Sample street 1';
$string['inv:sendconfirm'] = '{$a->count} invoices will be sent by email to the participants, each with the invoice as PDF attached. {$a->already} of them were sent before and will be sent again. Selected participants without an invoice ({$a->without}) are skipped.';
$string['inv:sendemail'] = 'Send invoice by email';
$string['inv:sendnoinvoices'] = 'None of the selected participants has an invoice.';
$string['inv:sendnow'] = 'Send {$a} invoices now';
$string['inv:sendqueued'] = '{$a} invoices will be sent by email within the next minutes.';
$string['inv:showlogo'] = 'Show logo';
$string['inv:showlogo_desc'] = 'Print a logo at the top right of the invoices.';
$string['inv:status:cancelled'] = 'Cancelled';
$string['inv:street'] = 'Street and number';
$string['inv:task:sendinvoices'] = 'Send invoices by email';
$string['inv:taxnote'] = 'Note on VAT';
$string['inv:taxnote_default'] = 'Exempt from VAT according to § 4 No. 22 a UStG.';
$string['inv:taxnote_desc'] = 'Printed below the total. Please agree the wording with your tax adviser.';
$string['inv:taxnumber'] = 'Tax number';
$string['inv:taxnumber_desc'] = 'Tax number or VAT ID of the issuer; required on every invoice.';
$string['inv:zipall'] = 'All invoices (ZIP)';
$string['inv:zipfile'] = 'invoices';
$string['invoice'] = 'Invoice';
$string['invoice:download'] = 'Download invoice';
$string['invoice:open'] = 'open';
$string['invoice:paid'] = 'paid';
$string['invoice:pending'] = 'The invoice will be issued by the organisers.';
$string['invoicedate'] = 'Date on the invoice';
$string['invoicedate_desc'] = 'The date of the event (section "Event") is printed on the invoice as date of service.';
$string['invoiceitem'] = 'Participation fee';
$string['invoicenumber'] = 'No. {$a}';
$string['issuermissing'] = 'Invoices cannot be issued yet: name, address, tax number and IBAN of the issuer are missing in the invoice settings of the plugin.';
$string['itemtext'] = 'Text on the invoice';
$string['itemtext_help'] = 'Description of the service on the invoice, for example "Participation fee Moodle conference". The course name and the date are printed below it.';
$string['joinwaitlist'] = 'Join the waiting list';
$string['location'] = 'Location';
$string['location_help'] = 'Venue, for example "Hanover, Congress Centre" or "Online".';
$string['manageevents'] = 'Manage events';
$string['maxseats'] = 'Number of seats';
$string['maxseats_help'] = 'Maximum number of participants. 0 means no limit.';
$string['message:cancelled:body'] = 'Hello {$a->fullname},

your registration for "{$a->event}" on {$a->date} has been cancelled.

Further events: {$a->overview}';
$string['message:cancelled:subject'] = 'Registration cancelled: {$a->event}';
$string['message:full:body'] = 'Hello {$a->fullname},

thank you for confirming your account. Unfortunately, the event "{$a->event}" on {$a->date} was booked out in the meantime, so your registration could not be accepted.

Further events: {$a->overview}';
$string['message:full:subject'] = 'Booked out: {$a->event}';
$string['message:promoted:body'] = 'Hello {$a->fullname},

a seat has become free for "{$a->event}" on {$a->date}. You have moved up from the waiting list and have been enrolled in the event course:
{$a->url}

For events with a fee, you will receive the invoice in a separate email.';
$string['message:promoted:subject'] = 'You have a seat: {$a->event}';
$string['message:registered:body'] = 'Hello {$a->fullname},

your registration for "{$a->event}" on {$a->date} is confirmed. You have been enrolled in the event course:
{$a->url}

For events with a fee, you will receive the invoice in a separate email.';
$string['message:registered:subject'] = 'Registration confirmed: {$a->event}';
$string['message:waitlisted:body'] = 'Hello {$a->fullname},

the event "{$a->event}" on {$a->date} is booked out. You are on the waiting list at position {$a->position}. When a seat becomes free, you move up automatically and are notified.

Your registrations: {$a->overview}';
$string['message:waitlisted:subject'] = 'Waiting list: {$a->event}';
$string['messageprovider:cancelled'] = 'Cancellation of an event registration';
$string['messageprovider:promoted'] = 'Move up from the waiting list';
$string['messageprovider:registration'] = 'Confirmation of an event registration';
$string['migration:done'] = 'Taken over: {$a->events} events, {$a->invoices} invoices, {$a->payments} payments, {$a->certificates} certificates, {$a->registrations} registrations.';
$string['migration:pending'] = 'The plugins "Event invoice" and "Certificate of attendance" still hold {$a} invoices, payments or certificates that are not part of the event registration yet.';
$string['migration:run'] = 'Take over now';
$string['myregistration'] = 'My registration';
$string['nocancel'] = 'Please contact the organisers if you cannot attend.';
$string['nodate'] = 'Date to be announced';
$string['noevents'] = 'There are no events at the moment.';
$string['noregistrations'] = 'No registrations.';
$string['noschools'] = 'The school directory is empty.';
$string['note'] = 'Note';
$string['note_help'] = 'For example dietary requirements or accessibility needs. The organisers can see the note.';
$string['nothingselected'] = 'No participants selected.';
$string['organisation'] = 'School / organisation';
$string['overview'] = 'Event overview';
$string['paid'] = 'Fee';
$string['paid_help'] = 'For events with a fee, participants enter their invoice address when registering. The invoice is created and sent by email right after the registration.';
$string['paid_label'] = 'The event has a fee';
$string['paymentdays'] = 'Payment within (days)';
$string['paymentdays_help'] = 'The due date on the invoice is the date of the invoice plus this number of days.';
$string['pendinghours'] = 'Reserve seat for (hours)';
$string['pendinghours_desc'] = 'How long a seat stays reserved for a new account until it is confirmed by email. Afterwards the registration goes to the waiting list when the account is confirmed.';
$string['pluginname'] = 'Event registration';
$string['postcode'] = 'Postcode';
$string['previewcertificate'] = 'Preview certificate';
$string['previewinvoice'] = 'Preview invoice';
$string['previewspeaker'] = 'Preview speaker certificate';
$string['price'] = 'Fee';
$string['price_help'] = 'Amount in euros, for example 89.50. It is copied into the invoice activity.';
$string['primarynav'] = 'Show in the main menu';
$string['primarynav_desc'] = 'Adds the entry "Events" to the primary navigation for logged-in users.';
$string['privacy:metadata:certs'] = 'Issued certificates of attendance';
$string['privacy:metadata:certs:code'] = 'Code printed on the certificate';
$string['privacy:metadata:certs:timecreated'] = 'Date of issue';
$string['privacy:metadata:certs:timeemailed'] = 'Time the certificate was sent by email';
$string['privacy:metadata:certs:userid'] = 'The participant';
$string['privacy:metadata:enrol'] = 'Registered participants are enrolled in the event course.';
$string['privacy:metadata:events'] = 'Settings of events';
$string['privacy:metadata:events:usermodified'] = 'User who last changed the event';
$string['privacy:metadata:group'] = 'Registered participants are added to the participant group.';
$string['privacy:metadata:invoices'] = 'Issued invoices';
$string['privacy:metadata:invoices:amount'] = 'Amount of the invoice';
$string['privacy:metadata:invoices:cancelledby'] = 'User who cancelled the invoice';
$string['privacy:metadata:invoices:participantname'] = 'Name of the participant printed on the invoice';
$string['privacy:metadata:invoices:timecreated'] = 'Date of the invoice';
$string['privacy:metadata:invoices:timeemailed'] = 'Time the invoice was sent by email';
$string['privacy:metadata:invoices:userid'] = 'The participant the invoice was issued for';
$string['privacy:metadata:message'] = 'Confirmations are sent as messages.';
$string['privacy:metadata:payments'] = 'Received payments';
$string['privacy:metadata:payments:timepaid'] = 'Date of payment';
$string['privacy:metadata:payments:userid'] = 'The participant who paid';
$string['privacy:metadata:payments:usermodified'] = 'User who recorded the payment';
$string['privacy:metadata:regs'] = 'Registrations for events';
$string['privacy:metadata:regs:attended'] = 'Time the attendance was confirmed';
$string['privacy:metadata:regs:attendedby'] = 'User who confirmed the attendance';
$string['privacy:metadata:regs:city'] = 'City of the invoice address';
$string['privacy:metadata:regs:contributions'] = 'Contributions of a speaker printed on the certificate';
$string['privacy:metadata:regs:note'] = 'Note of the participant';
$string['privacy:metadata:regs:organisation'] = 'School or organisation of the invoice address';
$string['privacy:metadata:regs:postcode'] = 'Postcode of the invoice address';
$string['privacy:metadata:regs:recipientname'] = 'Name of the invoice address';
$string['privacy:metadata:regs:recipienttype'] = 'Whether the invoice goes to the person or to an organisation';
$string['privacy:metadata:regs:reference'] = 'Order number or reference for the invoice';
$string['privacy:metadata:regs:role'] = 'Whether the person takes part as participant or as speaker';
$string['privacy:metadata:regs:status'] = 'Status: registered, waiting list or cancelled';
$string['privacy:metadata:regs:street'] = 'Street of the invoice address';
$string['privacy:metadata:regs:timecancelled'] = 'Time of the cancellation';
$string['privacy:metadata:regs:timecreated'] = 'Time of the registration';
$string['privacy:metadata:regs:userid'] = 'The registered user';
$string['privacylink'] = 'privacy notice';
$string['privacyurl'] = 'Privacy notice';
$string['privacyurl_desc'] = 'Link to the privacy notice that participants accept when they register. Without a link, the text is shown without a link.';
$string['promotedcount'] = '{$a} participants moved up from the waiting list.';
$string['publicoverview'] = 'Overview without login';
$string['publicoverview_desc'] = 'Visitors without account can see the events and their pages, also if the site forces users to log in; all other pages still need a login. Link for the login page or your website: {$a}';
$string['recipient'] = 'Invoice recipient';
$string['recipient:organisation'] = 'School / organisation';
$string['recipient:person'] = 'Myself';
$string['recipientname'] = 'Name';
$string['recipienttype'] = 'Invoice to';
$string['recipienttype_help'] = 'Choose "School / organisation" if your school or employer pays the fee, otherwise "Myself".';
$string['reference'] = 'Order number / reference';
$string['reference_help'] = 'If your school or organisation needs an order number or file reference on the invoice, enter it here.';
$string['regend'] = 'Registration deadline';
$string['regend_help'] = 'After this time no one can register.';
$string['register'] = 'Register';
$string['registeredon'] = 'Registered on';
$string['registernow'] = 'Register now';
$string['registrationpage'] = 'Registration page';
$string['registrations'] = 'Registrations';
$string['registrations_help'] = 'All registrations of the event. Select participants and choose an action below the list: confirm attendance (releases the certificate), move up from the waiting list, cancel, issue or send invoices, record payments, download invoices as ZIP or send certificates. The pencil changes address and note of a registration; to correct an issued invoice, cancel it and issue a new one.';
$string['registrationsaved'] = 'The registration has been saved.';
$string['regopen'] = 'Registration';
$string['regopen_help'] = 'Switch the registration on or off. To announce an event before people can register, leave it off ("Registration opens soon") or set "Registration from" ("Registration opens on …").';
$string['regopen_label'] = 'Registration is open';
$string['regrole'] = 'Role in the event';
$string['regrole_help'] = 'Participants take a seat and receive an invoice for paid events. Speakers take no seat, receive no invoice and get a certificate listing their contributions from the day of the event.';
$string['regstart'] = 'Registration from';
$string['regstart_help'] = 'Registration is possible from this time on; until then the overview shows "Registration opens on …". Without a date, it is possible right away.';
$string['regstatus'] = 'Registration';
$string['regstatus:closed'] = 'closed';
$string['regstatus:open'] = 'open';
$string['role'] = 'Role';
$string['role:participant'] = 'Participant';
$string['role:speaker'] = 'Speaker';
$string['role_help'] = 'Role that participants get in the event course.';
$string['school'] = 'School';
$string['school_help'] = 'Choose your school from the directory; its address is used for the invoice. If your school is not in the list, leave the field empty and enter the address below.';
$string['school_none'] = 'Not in the list – enter the address';
$string['schooldeleteconfirm'] = 'Delete the school "{$a}"? Registrations keep their address.';
$string['schooldeleted'] = 'School "{$a}" deleted.';
$string['schoolfile'] = 'CSV file';
$string['schoolfile_help'] = 'First row with the column titles Name, Street, Postcode, City and optionally School number. Separator semicolon, comma or tab; UTF-8 or Windows-1252.';
$string['schoolimport'] = 'Import schools';
$string['schoolname'] = 'Name';
$string['schoolnumber'] = 'School number';
$string['schoolreplace'] = 'Replace';
$string['schoolreplace_help'] = 'Without this option, schools with the same name and city are updated and new ones are added; all others stay.';
$string['schoolreplace_label'] = 'Delete schools that are not in the file';
$string['schools'] = 'School directory';
$string['schools_desc'] = 'Participants of paid events can choose their school from this list; the address is then put on the invoice. Import a CSV file with the columns Name, Street, Postcode, City and optionally School number.';
$string['schoolsimported'] = 'Import finished: {$a->added} added, {$a->updated} updated, {$a->deleted} deleted.';
$string['seats'] = 'Seats';
$string['seats:free'] = '{$a->free} of {$a->max} seats free';
$string['seats:full'] = 'Booked out – {$a} on the waiting list';
$string['seats:unlimited'] = '{$a} registered';
$string['section:certificate'] = 'Certificate of attendance';
$string['section:confirm'] = 'Confirmation';
$string['section:costs'] = 'Fee and invoice';
$string['section:event'] = 'Event';
$string['section:invoice'] = 'Invoice address';
$string['section:personal'] = 'Your details';
$string['section:registration'] = 'Registration';
$string['selfsignup'] = 'New account with the registration';
$string['selfsignup_desc'] = 'Visitors can create an account and register for an event in one form. Uses the email-based self-registration of Moodle with its reCAPTCHA, site policies and password rules; the registration is completed when the account is confirmed by email.';
$string['settings'] = 'Settings';
$string['settings:certificate'] = 'Certificates of attendance';
$string['settings:invoice'] = 'Invoices';
$string['signup:full'] = 'The event is booked out; you will be put on the waiting list.';
$string['signup:header'] = 'Registration for the event';
$string['signup:info'] = 'You register for "{$a->event}" ({$a->date}). The registration is completed when you confirm your account with the link in the email.';
$string['signup:robot'] = 'Please leave this field empty.';
$string['signup:website'] = 'Website';
$string['speakeradded'] = '{$a} has been added as speaker.';
$string['speakergroupname'] = 'Group name for speakers';
$string['speakergroupname_default'] = 'Speakers';
$string['speakergroupname_desc'] = 'Speakers are added to this group in the event course.';
$string['speakerpaidinvoice'] = '{$a} has been added as speaker. The invoice is already marked as paid and has therefore been kept. Cancel it in the registrations list if the fee is refunded.';
$string['speakertitle'] = 'Title of the speaker certificate';
$string['speakertitle_default'] = 'Certificate of contribution as speaker';
$string['speakertitle_help'] = 'Heading of the certificate for speakers. Speakers are added on the registrations page; their certificate lists their contributions and is available from the day of the event.';
$string['stat:attended'] = 'Attended';
$string['stat:cancelled'] = 'Cancelled';
$string['stat:certificates'] = 'Certificates';
$string['stat:invoices'] = 'Invoices';
$string['stat:paid'] = 'Paid';
$string['stat:pending'] = 'Confirmation pending';
$string['stat:registered'] = 'Registered';
$string['stat:speakers'] = 'Speakers';
$string['stat:waitlist'] = 'Waiting list';
$string['status'] = 'Status';
$string['status:announced'] = 'Registration opens soon';
$string['status:cancelled'] = 'Cancelled';
$string['status:closed'] = 'Registration is closed.';
$string['status:full'] = 'The event is booked out.';
$string['status:opensat'] = 'Registration opens on {$a}';
$string['status:pending'] = 'Confirmation pending (seat reserved)';
$string['status:pendingwait'] = 'Confirmation pending';
$string['status:registered'] = 'Registered';
$string['status:registeredon'] = 'You registered on {$a}.';
$string['status:speaker'] = 'You are listed as speaker of this event.';
$string['status:waitlist'] = 'Waiting list';
$string['status:waitlistinfo'] = 'You are on the waiting list at position {$a}. When a seat becomes free, you move up automatically and are notified.';
$string['status:waitlistpos'] = 'Waiting list, position {$a}';
$string['step:certificate'] = 'Certificate of attendance';
$string['step:certificate_desc'] = 'Available here after the organisers have confirmed your attendance or once you have completed the course.';
$string['step:certificate_speaker'] = 'Available here from the day of the event.';
$string['step:course'] = 'Event course';
$string['step:invoice'] = 'Invoice';
$string['street'] = 'Street and number';
$string['task:expirepending'] = 'Release reserved seats of unconfirmed accounts';
$string['termslink'] = 'terms of participation';
$string['termsurl'] = 'Terms and conditions';
$string['termsurl_desc'] = 'Link to the terms of participation. If set, participants must accept them when they register.';
$string['unregend'] = 'Cancellation possible until';
$string['unregend_help'] = 'Until this time participants can cancel their registration themselves. An open invoice is cancelled, a paid one stays for the refund. Without a date, only organisers can cancel registrations.';
$string['visible'] = 'Visible';
$string['visible_help'] = 'Visible events appear in the overview, also when the registration is not open yet: then the card shows "Registration opens soon" or the date from "Registration from". The course itself may still be hidden. Hidden events do not appear; organisers can still open the registration page.';
$string['visible_label'] = 'Show in the event overview';
$string['visitor:account'] = 'I have an account';
$string['visitor:account_desc'] = 'Log in; afterwards you return to this page and fill in the registration.';
$string['visitor:heading'] = 'Register';
$string['visitor:login'] = 'Log in and register';
$string['visitor:new'] = 'I am new here';
$string['visitor:new_desc'] = 'Create your account and register in one form. You will receive an email with a link; clicking it completes the registration.';
$string['visitor:signup'] = 'Create account and register';
$string['visitor:waitlist'] = 'The event is booked out. Your registration goes to the waiting list.';
$string['waitlist'] = 'Waiting list';
$string['waitlist_help'] = 'When all seats are taken, further registrations go onto the waiting list. When a seat becomes free, the first person on the list moves up automatically, is enrolled and receives the invoice.';
$string['waitlist_label'] = 'Use a waiting list when the event is booked out';
$string['withselected'] = 'With selected …';
