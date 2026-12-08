# Event registration (local_eventreg)

Registration, invoices and certificates of attendance for events, in one plugin. Each event is a
Moodle course. Participants register on a central overview page, are enrolled in the course and
added to a participant group. For events with a fee, the invoice is issued and sent by email right
after the registration. After the event, the organisers confirm the attendance, which releases the
certificate of attendance.

The plugin replaces the former plugins mod_eventinvoice (event invoice) and mod_participationcert
(certificate of attendance) and takes over their data.

Maintained by **Moodle in Niedersachsen e. V.**

## Features

### Registration
- Overview page *Events* (optional entry in the main menu) with cards: date, location, type of event,
  free seats with progress bar, deadline and fee. Filters: upcoming, free of charge, with fee,
  my registrations, all.
- Registration page with course summary, school or institution (taken from the profile field
  *Institution* and saved there again), note, invoice address (school from the school directory,
  other organisation or private person, order number) and consent to privacy notice and terms.
- Seats and **automatic waiting list**: when a seat becomes free, the first person on the list moves
  up, is enrolled, receives the invoice and a message.
- **Self-cancellation** until a deadline per event. Open invoices are cancelled; paid invoices stay
  for the refund.
- Enrolment through *Manual enrolments* with a role per event, and a participant group.
- **Participant import** from Excel or CSV (email, school, address, date of payment), for lists
  collected elsewhere. People are found by email address.
- Page *My registration* (also in the course navigation) with status, invoice download and
  certificate download.

### Visitors without account
- With *Overview without login* (default on), the events and their pages are visible without login
  (not on sites that force a login).
- On the page of an event, visitors choose *Log in and register* or *Create account and register*.
  The second uses the sign-up form of Moodle, extended with the registration fields (school, note,
  invoice address). Moodle's own checks stay: reCAPTCHA, site policies, password rules, profile fields.
- The registration is stored as *Confirmation pending*. A free seat is reserved for 24 hours
  (setting). When the person confirms the account with the link in the email, Moodle logs them in and
  the registration is completed: enrolment, group, invoice and confirmation. Moodle returns them to
  the event, also if the link is opened on another device.
- Not confirmed in time: the seat is released (ad-hoc task, no scheduled task); a later confirmation
  leads to the waiting list. Unconfirmed accounts deleted by Moodle remove their registration.
- Requires the email-based self-registration of Moodle.

### Invoices
- Issuer, tax number, tax exemption note, bank details, number prefix, contact line and logo in the
  plugin settings. Invoice numbers are consecutive per year across the site.
- Invoice to the school / organisation or to the participant, with order number. Every invoice keeps
  its own copy of address, service, amount and dates.
- Bulk actions in the list of registrations: issue invoices, send by email (with confirmation),
  record and remove payments with date, download invoices as ZIP. Cancel single invoices;
  correct the address with *Edit registration* and issue a new invoice.
- The invoice states the payment request or, after payment, the receipt of the amount.

### Certificates of attendance
- Per event: title, scope, contents (rich text) and sending by email.
- Released when the organisers confirm the attendance, or when Moodle marks the course as completed.
- Fixed A4 layout with logo, date of the event and random code; the first download issues it.
- Previews of invoice and certificate for organisers.

### Speakers
- Organisers add speakers in the registrations list ("Add speaker") by the email address of an existing account, or switch a registration to the role "Speaker" with the edit icon.
- Each speaker gets one or more contributions, one per line (e.g. "Talk: …" and "Workshop: …"); they are printed on the speaker certificate.
- Speakers take no seat, receive no invoice (an open invoice is cancelled, a paid one is kept with a warning) and cannot cancel themselves. They are put into their own course group (setting "Group name for speakers").
- The speaker certificate has its own title (event setting) and is available from the day of the event without attendance confirmation. With "Send by email" it is sent on that day by an ad-hoc task.
- The participant import does not create speakers.

### Deleting events
- *Manage events* > bin icon deletes an event with registrations, invoices, payments and certificates;
  the course with enrolments and groups stays.
- For an event with invoices, all invoices (cancelled ones included) must first be downloaded as ZIP
  file on the delete page, and nothing may change afterwards. The ZIP file is the copy to keep for
  ten years, for example in the accounting software.
- Events of deleted courses are listed as "Deleted course" and can be deleted the same way.

### General
- Messages (email and notification) for registration, waiting list, moving up and cancellation.
- Events for registration, cancellation, attendance, invoices, payments and certificates.
- Privacy API: export and deletion; invoices are retained and only unlinked from the user account.
- School directory with CSV import and export.
- Help icons for all settings.

## Requirements

- Moodle 5.0 or later (5.x)
- PHP 8.2, 8.3 or 8.4
- MariaDB, MySQL or PostgreSQL

## Installation

1. Unpack the ZIP into `local/eventreg` (Moodle 5.1 and later: `public/local/eventreg`).
2. Run the upgrade under *Site administration > Notifications*.
3. Fill in *Site administration > Plugins > Local plugins > Event registration > Invoices*
   (name, address, tax number and IBAN are required for invoices).

## Taking over mod_eventinvoice and mod_participationcert

If the former plugins are installed, the installation or upgrade copies their settings, logos,
invoices, payments and issued certificates. Each course with one of the activities becomes a hidden,
closed event; participants with an invoice, payment or certificate get a registration (without a
new enrolment). Invoice numbers and certificate codes stay the same and the numbering continues.
If data is added to the old plugins later, *Manage events* offers to take it over again; records
copied before are skipped.

Afterwards, uninstall mod_eventinvoice and mod_participationcert under *Site administration >
Plugins > Plugins overview*. Do not issue new invoices in the old plugin after the takeover.

## Use

1. Create the course of the event. Leave the date out of the course name.
2. *Manage events > Add event*: course, date, location, seats, waiting list, deadlines, fee with
   text and payment term, certificate with title, scope and contents.
3. Participants register under *Events*.
4. After the event, open *Registrations* in the course, select the participants who attended and
   choose *Confirm attendance (release certificate)*. This is possible from the day of the event.

## Capabilities

| Capability | Default | Purpose |
|---|---|---|
| local/eventreg:register | Authenticated user | Register for events |
| local/eventreg:manageevents | Manager | Create and edit events |
| local/eventreg:manageregistrations | Teacher, Manager (course) | Registrations, invoices, payments, certificates, import |
| local/eventreg:manageschools | Manager | School directory |

## Data and privacy

Per registration the plugin stores status, note, invoice address, order number and the times of
registration, cancellation and attendance confirmation. Invoices are accounting records and are
retained (Art. 17 (3) (b) GDPR with German tax law): a deletion request removes the link to the user
account, the invoice stays. Payments, registrations and certificates are deleted. Deleting a course
deletes registrations and certificates; invoices and payments stay.

The school or institution entered at the registration is saved in the user's profile field
*Institution*.

## Security notes

- All changing actions require POST and a session key; cancellations and sending ask for confirmation.
- A database lock per event prevents two registrations from taking the last seat; a site-wide lock
  keeps invoice numbers without gaps or duplicates.
- Form input is cleaned as plain text and limited in length; all output is escaped.
- Participants see only their own registration, invoices and certificate.
- Certificate contents are reduced to simple formatting before printing; uploaded logos are limited
  to PNG and JPEG and checked as images.
- Imports read at most 2,000 rows (participants) or 10,000 rows (schools).

## License

GNU GPL v3 or later. See <https://www.gnu.org/copyleft/gpl.html>.
