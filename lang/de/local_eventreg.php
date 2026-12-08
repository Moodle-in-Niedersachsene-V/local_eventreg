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
 * German strings for local_eventreg.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['acceptprivacy'] = 'Ich habe die {$a} gelesen und bin mit der Verarbeitung meiner Angaben für die Veranstaltung einverstanden.';
$string['acceptterms'] = 'Ich akzeptiere die {$a}.';
$string['action:admit'] = 'Von der Warteliste nachrücken';
$string['action:attend'] = 'Anwesenheit bestätigen (Bescheinigung freigeben)';
$string['action:cancel'] = 'Anmeldung stornieren';
$string['action:issueinvoice'] = 'Rechnung erstellen';
$string['action:sendcert'] = 'Bescheinigung per E-Mail senden';
$string['action:unattend'] = 'Anwesenheit zurücknehmen';
$string['actiongroup:certificate'] = 'Bescheinigung';
$string['actiongroup:invoice'] = 'Rechnung';
$string['actiongroup:registration'] = 'Anmeldung';
$string['addevent'] = 'Veranstaltung anlegen';
$string['addspeaker'] = 'Referent*in hinzufügen';
$string['addspeaker_help'] = 'Referent*innen benötigen ein Konto auf dieser Website. Geben Sie die E-Mail-Adresse dieses Kontos ein. Referent*innen kommen in die Referent*innen-Gruppe des Kurses, belegen keinen Platz und erhalten keine Rechnung. Ihre Bescheinigung nennt ihre Beiträge und steht ab dem Veranstaltungstag ohne Anwesenheitsbestätigung bereit.';
$string['addspeaker_intro'] = 'Referent*innen belegen keinen Platz und erhalten keine Rechnung. Ihre Teilnahmebescheinigung nennt die unten eingetragenen Beiträge und steht ab dem Veranstaltungstag bereit.';
$string['attendance'] = 'Teilnahme';
$string['attendance_help'] = 'Die Anmeldung wird automatisch bestätigt: Teilnehmende erhalten bei der Anmeldung eine Bestätigung per E-Mail. Am Veranstaltungstag oder danach markieren Sie die Anwesenden und wählen „Anwesenheit bestätigen (Bescheinigung freigeben)“; damit wird die Teilnahmebescheinigung freigegeben und, wenn in der Veranstaltung eingestellt, versendet. Vor dem Veranstaltungstag ist das nicht möglich. „Von der Warteliste nachrücken“ nimmt Wartende auch dann auf, wenn alle Plätze belegt sind. „Rechnung erstellen“ erstellt Rechnungen für Anmeldungen mit vollständiger Anschrift, die noch keine haben.';
$string['attended'] = 'Teilgenommen';
$string['attended:speaker'] = 'als Referent*in';
$string['cancelconfirm'] = 'Möchten Sie Ihre Anmeldung für „{$a}“ wirklich stornieren?';
$string['cancelconfirm_bulk'] = 'Die Anmeldung von {$a} Teilnehmenden stornieren? Sie werden aus dem Kurs ausgetragen, offene Rechnungen werden storniert.';
$string['cancelinvoiceconfirm'] = 'Rechnung {$a} stornieren? Die Nummer bleibt vergeben; danach können Sie eine neue Rechnung erstellen.';
$string['cancelled'] = 'Die Anmeldung wurde storniert.';
$string['cancelled_paid'] = 'Die Rechnung ist bereits bezahlt; die Organisator/innen melden sich wegen der Erstattung.';
$string['cancelregistration'] = 'Anmeldung stornieren';
$string['canceluntil'] = 'möglich bis {$a}';
$string['cert:defaultcerttitle'] = 'Teilnahmebescheinigung';
$string['cert:downloadcertificate'] = 'Bescheinigung herunterladen';
$string['cert:emailbody'] = 'Hallo {$a->firstname},

im Anhang finden Sie Ihre Teilnahmebescheinigung für „{$a->course}“.

Sie können sie jederzeit erneut auf dieser Seite herunterladen:
{$a->url}';
$string['cert:emailsubject'] = 'Ihre Teilnahmebescheinigung: {$a->course}';
$string['cert:error:emailfailed'] = 'Die E-Mail an {$a} konnte nicht gesendet werden.';
$string['cert:error:invalidlogo'] = 'Das in den Website-Einstellungen hochgeladene Logo ist kein PNG- oder JPEG-Bild.';
$string['cert:error:noissue'] = 'Für diese Person wurde keine Bescheinigung ausgestellt.';
$string['cert:logo'] = 'Logo auf der Bescheinigung';
$string['cert:logo_desc'] = 'PNG- oder JPEG-Bild, das oben mittig auf jede Bescheinigung gedruckt wird, zum Beispiel das Logo Ihrer Schule. Ohne Bild wird das Logo von Moodle in Niedersachsen e. V. gedruckt. Am besten eignet sich ein Bild im Querformat mit transparentem Hintergrund; es wird auf höchstens 60 mm × 24 mm verkleinert.';
$string['cert:nonready'] = 'Keine der ausgewählten Personen kann die Bescheinigung schon erhalten.';
$string['cert:notavailable'] = 'Die Bescheinigung ist für Sie nicht verfügbar.';
$string['cert:pdf:after'] = 'teilgenommen hat.';
$string['cert:pdf:afterspeaker'] = 'als Referent*in mitgewirkt hat.';
$string['cert:pdf:before'] = 'Hiermit wird bescheinigt, dass';
$string['cert:pdf:between'] = 'an der Veranstaltung';
$string['cert:pdf:betweenspeaker'] = 'an der Veranstaltung';
$string['cert:pdf:code'] = 'Bescheinigungs-Code: {$a}';
$string['cert:pdf:contributions'] = 'Beiträge';
$string['cert:pdf:dateformat'] = '%d.%m.%Y';
$string['cert:pdf:dateformatday'] = '%d.';
$string['cert:pdf:dateformatdaymonth'] = '%d.%m.';
$string['cert:pdf:eventday'] = 'am {$a}';
$string['cert:pdf:eventdays'] = 'vom {$a->start} bis {$a->end}';
$string['cert:pdf:issuedon'] = 'Ausgestellt am {$a}';
$string['cert:pdf:preview'] = 'VORSCHAU';
$string['cert:pdf:scope'] = 'Umfang: {$a}';
$string['cert:pdf:topics'] = 'Inhalte';
$string['cert:readynotissued'] = 'Bereit, noch nicht abgerufen';
$string['cert:samplecontributions'] = 'Vortrag: Beispielvortrag
Workshop: Beispielworkshop';
$string['cert:sendconfirm'] = 'Die Bescheinigung wird per E-Mail an {$a->count} Teilnehmende gesendet. {$a->without} ausgewählte Personen können sie noch nicht erhalten und werden übersprungen.';
$string['cert:sendnow'] = '{$a} Bescheinigungen senden';
$string['cert:sendqueued'] = 'Die Bescheinigungen werden versendet.';
$string['cert:showlogo'] = 'Logo anzeigen';
$string['cert:showlogo_desc'] = 'Druckt ein Logo oben auf die Bescheinigungen.';
$string['cert:tasksendcertificates'] = 'Teilnahmebescheinigungen per E-Mail senden';
$string['certdate'] = 'Datum auf der Bescheinigung';
$string['certdate_desc'] = 'Das Datum der Veranstaltung (Abschnitt „Veranstaltung“) steht auf der Bescheinigung, bei mehrtägigen Veranstaltungen vom ersten bis zum letzten Tag.';
$string['certemail'] = 'Per E-Mail senden';
$string['certemail_help'] = 'Die Bescheinigung wird direkt nach der Anwesenheitsbestätigung oder dem Kursabschluss als PDF-Anhang versendet. Auf der Seite „Meine Anmeldung“ kann sie jederzeit heruntergeladen werden.';
$string['certemail_label'] = 'Bescheinigung per E-Mail senden, sobald sie bereitsteht';
$string['certenabled'] = 'Bescheinigung';
$string['certenabled_help'] = 'Die Bescheinigung steht bereit, sobald die Organisator/innen die Anwesenheit in der Anmeldeliste bestätigt haben oder Moodle den Kurs für die Person als abgeschlossen markiert.';
$string['certenabled_label'] = 'Teilnehmende erhalten eine Teilnahmebescheinigung';
$string['certificate'] = 'Bescheinigung';
$string['certscope'] = 'Umfang';
$string['certscope_help'] = 'Optional, zum Beispiel „6 Zeitstunden“ oder „2 Tage“. Steht unter dem Datum.';
$string['certtitle'] = 'Titel der Bescheinigung';
$string['certtitle_default'] = 'Teilnahmebescheinigung';
$string['certtitle_help'] = 'Überschrift auf der Bescheinigung.';
$string['certtopics'] = 'Inhalte';
$string['certtopics_help'] = 'Themen der Veranstaltung, die auf der Bescheinigung stehen. Absätze, Listen, fett, kursiv und unterstrichen bleiben erhalten; Bilder, Links und Tabellen werden entfernt.';
$string['contributions'] = 'Beiträge';
$string['contributions_help'] = 'Ein Beitrag pro Zeile, z. B. „Vortrag: Moodle in der Schule“ und „Workshop: H5P-Inhalte erstellen“. Die Zeilen werden auf die Referent*innen-Bescheinigung gedruckt.';
$string['coursedeleted'] = 'Gelöschter Kurs (Veranstaltung {$a})';
$string['date'] = 'Datum';
$string['datecurrent'] = 'Aktuell: {$a}.';
$string['deadline'] = 'Anmeldeschluss {$a}';
$string['defaultrole'] = 'Standard (Teilnehmer/in)';
$string['delete:archive'] = '{$a} Rechnungen als ZIP herunterladen';
$string['delete:archivedon'] = 'Alle Rechnungen wurden am {$a} als ZIP-Datei heruntergeladen.';
$string['delete:archiveinfo'] = 'Laden Sie alle Rechnungen der Veranstaltung, auch stornierte, als ZIP-Datei herunter und legen Sie sie ab, zum Beispiel im Buchungsprogramm. Danach ist das Löschen möglich.';
$string['delete:changedsince'] = 'Nach dem letzten Herunterladen haben sich Rechnungen oder Zahlungen geändert. Bitte die ZIP-Datei erneut herunterladen.';
$string['delete:confirmarchive'] = 'Ich habe die ZIP-Datei mit den Rechnungen gesichert (zum Beispiel im Buchungsprogramm).';
$string['delete:keeps'] = 'Der Kurs mit Einschreibungen und Gruppen bleibt erhalten; löschen Sie ihn bei Bedarf separat.';
$string['delete:reload'] = 'Laden Sie diese Seite nach dem Herunterladen neu.';
$string['delete:reloadlink'] = 'Seite neu laden';
$string['delete:removes'] = 'Gelöscht werden {$a->registrations} Anmeldungen, {$a->invoices} Rechnungen, {$a->payments} Zahlungen und {$a->certificates} Bescheinigungen.';
$string['delete:step1'] = '1. Rechnungen sichern';
$string['delete:step2'] = '2. Veranstaltung löschen';
$string['deleteevent'] = 'Veranstaltung löschen';
$string['deleteevent_help'] = 'Löscht die Veranstaltung mit allen Anmeldungen, Rechnungen, Zahlungen und Bescheinigungen aus Moodle. Der Kurs mit Einschreibungen und Gruppen bleibt erhalten. Rechnungen müssen zehn Jahre aufbewahrt werden: Bei einer Veranstaltung mit Rechnungen laden Sie hier zuerst alle Rechnungen als ZIP-Datei herunter und legen sie ab, zum Beispiel im Buchungsprogramm. Gelöscht werden kann nur, wenn sich danach nichts mehr geändert hat.';
$string['done:attendance'] = 'Teilnahme für {$a} Teilnehmende geändert.';
$string['done:cancelled'] = '{$a} Anmeldungen storniert.';
$string['done:issued'] = '{$a} Rechnungen erstellt.';
$string['done:noaddress'] = '{$a} ohne vollständige Rechnungsanschrift wurden übersprungen.';
$string['done:registered'] = 'Sie sind angemeldet. Sie erhalten eine Bestätigung per E-Mail.';
$string['done:waitlisted'] = 'Die Veranstaltung ist ausgebucht; Sie stehen auf der Warteliste. Sie werden benachrichtigt, wenn Sie nachrücken.';
$string['editevent'] = 'Veranstaltung bearbeiten';
$string['editregistration'] = 'Anmeldung bearbeiten';
$string['editregistration_hint'] = 'Änderungen gelten für Rechnungen, die ab jetzt erstellt werden. Eine bereits ausgestellte Rechnung stornieren Sie in der Liste und erstellen sie neu.';
$string['error:acceptprivacy'] = 'Bitte stimmen Sie den Datenschutzhinweisen zu.';
$string['error:acceptterms'] = 'Bitte akzeptieren Sie die Teilnahmebedingungen.';
$string['error:alreadyregistered'] = 'Sie sind für diese Veranstaltung bereits angemeldet.';
$string['error:attendancetooearly'] = 'Die Anwesenheit kann ab dem Tag der Veranstaltung bestätigt werden.';
$string['error:attendancetooearly_date'] = 'Die Anwesenheit kann ab dem Tag der Veranstaltung ({$a}) bestätigt werden. Die Anmeldung selbst wird bei der Anmeldung automatisch bestätigt.';
$string['error:busy'] = 'Gerade werden viele Anmeldungen verarbeitet. Bitte versuchen Sie es noch einmal.';
$string['error:closed'] = 'Die Anmeldung für diese Veranstaltung ist geschlossen.';
$string['error:confirmarchive'] = 'Bitte bestätigen Sie, dass die Rechnungen gesichert sind.';
$string['error:courseinuse'] = 'Für diesen Kurs gibt es bereits eine Veranstaltung.';
$string['error:endwithoutstart'] = 'Bitte auch den Beginn eintragen oder das Ende ausschalten.';
$string['error:eventend'] = 'Das Ende muss nach dem Beginn liegen.';
$string['error:full'] = 'Die Veranstaltung ist ausgebucht.';
$string['error:maxseats'] = 'Die Anzahl der Plätze darf nicht negativ sein.';
$string['error:nocancel'] = 'Die Anmeldung kann hier nicht mehr storniert werden. Bitte wenden Sie sich an die Organisator/innen.';
$string['error:noevent'] = 'Dieser Kurs ist keine Veranstaltung mit Anmeldung.';
$string['error:nomanual'] = 'Die Einschreibemethode „Manuelle Einschreibung“ ist nicht verfügbar.';
$string['error:noregistration'] = 'Für diese Person gibt es keine Anmeldung.';
$string['error:noschools'] = 'In der Datei wurden keine Schulen gefunden. Prüfen Sie die Spaltentitel.';
$string['error:notarchived'] = 'Laden Sie vor dem Löschen alle Rechnungen der Veranstaltung als ZIP-Datei herunter.';
$string['error:notavailable'] = 'Diese Veranstaltung ist nicht verfügbar.';
$string['error:nouseremail'] = 'Zu dieser E-Mail-Adresse gibt es kein oder mehr als ein Konto. Die Referentin bzw. der Referent benötigt zuerst ein Konto auf dieser Website.';
$string['error:opennodate'] = 'Um die Anmeldung zu öffnen, braucht die Veranstaltung ein Datum. Zum Ankündigen ohne Datum die Anmeldung ausschalten.';
$string['error:paymentdays'] = 'Geben Sie eine Anzahl Tage zwischen 0 und 365 ein.';
$string['error:price'] = 'Geben Sie eine Gebühr größer als 0 ein.';
$string['error:regend'] = 'Der Anmeldeschluss muss nach dem Anmeldebeginn liegen.';
$string['error:sitecourse'] = 'Die Startseite kann keine Veranstaltung sein.';
$string['eventattendanceupdated'] = 'Teilnahme geändert';
$string['eventcertificateissued'] = 'Bescheinigung ausgestellt';
$string['eventcertificatesent'] = 'Bescheinigung versendet';
$string['eventcourse'] = 'Veranstaltungskurs';
$string['eventcourse_help'] = 'In diesen Kurs werden die Teilnehmenden eingeschrieben. Jeder Kurs kann eine Veranstaltung haben. Der Kursname ist der Titel der Veranstaltung; das Datum gehört nicht in den Kursnamen, es wird unten eingetragen.';
$string['eventdeleted'] = 'Die Veranstaltung „{$a}“ wurde gelöscht.';
$string['eventend'] = 'Ende / letzter Tag';
$string['eventend_help'] = 'Ende der Veranstaltung. Bei mehrtägigen Veranstaltungen zeigt die Bescheinigung den Zeitraum vom ersten bis zum letzten Tag. Eine Uhrzeit 0:00 wird nicht angezeigt.';
$string['eventeventdeleted'] = 'Veranstaltung gelöscht';
$string['eventeventupdated'] = 'Veranstaltung gespeichert';
$string['eventinvoicecancelled'] = 'Rechnung storniert';
$string['eventinvoicecreated'] = 'Rechnung erstellt';
$string['eventinvoicesent'] = 'Rechnung versendet';
$string['eventpaymentupdated'] = 'Zahlung geändert';
$string['eventreg:manageevents'] = 'Veranstaltungen verwalten';
$string['eventreg:manageregistrations'] = 'Anmeldungen einer Veranstaltung verwalten';
$string['eventreg:manageschools'] = 'Schulverzeichnis verwalten';
$string['eventreg:register'] = 'Für Veranstaltungen anmelden';
$string['eventregistrationcancelled'] = 'Veranstaltungsanmeldung storniert';
$string['eventregistrationcreated'] = 'Veranstaltungsanmeldung angelegt';
$string['events'] = 'Veranstaltungen';
$string['eventsaved'] = 'Die Veranstaltung wurde gespeichert.';
$string['eventstart'] = 'Datum der Veranstaltung (Beginn)';
$string['eventstart_help'] = 'Tag und Uhrzeit, an dem die Veranstaltung beginnt. Das Datum wird nur hier eingetragen: Es steht auf der Rechnung als Leistungsdatum und auf der Teilnahmebescheinigung. Bitte nicht zusätzlich in den Kursnamen schreiben. Steht der Termin noch nicht fest, schalten Sie das Datum aus; die Übersicht zeigt dann „Termin folgt“. Die Anmeldung lässt sich erst öffnen, wenn ein Datum eingetragen ist.';
$string['exportcsv'] = 'CSV herunterladen';
$string['filter'] = 'Filter';
$string['filter:active'] = 'Angemeldet und Warteliste';
$string['filter:all'] = 'Alle';
$string['filter:cancelled'] = 'Storniert';
$string['filter:free'] = 'Kostenfrei';
$string['filter:mine'] = 'Meine Anmeldungen';
$string['filter:paid'] = 'Kostenpflichtig';
$string['filter:registered'] = 'Angemeldete Teilnehmende';
$string['filter:speaker'] = 'Referent*innen';
$string['filter:upcoming'] = 'Kommende';
$string['filter:waitlist'] = 'Warteliste';
$string['format'] = 'Art der Veranstaltung';
$string['format_help'] = 'Kurze Angabe über dem Titel, zum Beispiel „Tagung“, „Workshop“ oder „Online-Seminar“.';
$string['free'] = 'Kostenfrei';
$string['gotocourse'] = 'Zum Veranstaltungskurs';
$string['groupname'] = 'Name der Teilnehmergruppe';
$string['groupname_default'] = 'Teilnehmer';
$string['groupname_desc'] = 'Angemeldete Teilnehmende kommen im Veranstaltungskurs in eine Gruppe mit diesem Namen. Die Gruppe wird bei Bedarf angelegt.';
$string['hidden'] = 'verborgen';
$string['import:action:create'] = 'Anmelden';
$string['import:action:update'] = 'Aktualisieren';
$string['import:apply'] = '{$a} Zeilen übernehmen';
$string['import:done'] = 'Import abgeschlossen: {$a->registered} angemeldet, {$a->created} Rechnungen erstellt, {$a->paid} Zahlungen eingetragen, {$a->failed} fehlgeschlagen.';
$string['import:error:nouser'] = 'Kein Nutzerkonto mit dieser E-Mail-Adresse.';
$string['import:errorsinfo'] = 'Zeilen mit Fehlern werden übersprungen. Korrigieren Sie sie in der Datei und importieren Sie erneut.';
$string['import:note:invoice'] = 'Bereits angemeldet; die Rechnung wird erstellt.';
$string['import:note:new'] = 'Wird angemeldet, eingeschrieben und in die Gruppe aufgenommen.';
$string['import:note:newinvoice'] = 'Wird angemeldet, eingeschrieben und in die Gruppe aufgenommen; die Rechnung wird erstellt.';
$string['import:note:noaddress'] = 'Keine Rechnung: Schule oder Anschrift unvollständig.';
$string['import:note:nothing'] = 'Bereits angemeldet, nichts zu ändern.';
$string['import:note:payment'] = 'Bereits angemeldet; die Zahlung wird eingetragen.';
$string['import:sendinvoices'] = 'Neue Rechnungen sofort per E-Mail senden';
$string['import:step1info'] = 'Optional: Laden Sie die Liste der bisherigen Anmeldungen als Vorlage herunter, ergänzen Sie weitere Personen und tragen Sie Schule, Anschrift und Zahlungsdatum ein.';
$string['import:summary'] = '{$a->rows} Zeilen: {$a->create} neue Anmeldungen, {$a->update} Aktualisierungen, {$a->none} ohne Änderung, {$a->error} Fehler; {$a->invoices} Rechnungen werden erstellt.';
$string['importparticipants'] = 'Teilnehmende importieren';
$string['importparticipants_help'] = 'Meldet Teilnehmende aus einer Liste (Excel oder CSV) an: E-Mail-Adresse und bei kostenpflichtigen Veranstaltungen Schule, Anschrift und Zahlungsdatum. Personen werden über ihre E-Mail-Adresse gefunden und brauchen ein Nutzerkonto. Neue Teilnehmende werden eingeschrieben und in die Gruppe aufgenommen, bei vollständiger Anschrift wird die Rechnung erstellt und Zahlungen werden eingetragen. In der Regel melden sich Teilnehmende selbst an; der Import ist für anderswo gesammelte Listen gedacht.';
$string['institution'] = 'Schule / Institution';
$string['institution_help'] = 'Optional. Wird aus dem Profilfeld „Institution“ übernommen und dort wieder gespeichert.';
$string['inv:accountholder'] = 'Kontoinhaber';
$string['inv:accountholder_desc'] = 'Leer lassen, um den Namen des Rechnungsstellers zu verwenden.';
$string['inv:bankheading'] = 'Bankverbindung';
$string['inv:bankname'] = 'Bank';
$string['inv:bic'] = 'BIC';
$string['inv:cancelinvoice'] = 'Stornieren';
$string['inv:cancellednumber'] = '{$a} (storniert)';
$string['inv:contact'] = 'Kontakt';
$string['inv:contact_desc'] = 'Optional. E-Mail-Adresse oder Telefonnummer für die Fußzeile, zum Beispiel „kasse@example.org“.';
$string['inv:contactline'] = 'Ansprechperson in der Anschrift';
$string['inv:contactline:attention'] = '„z. Hd.“ und Name';
$string['inv:contactline:name'] = 'Nur Name';
$string['inv:contactline:none'] = 'Nicht drucken (nur Schule)';
$string['inv:contactline_desc'] = 'Bei Rechnungen an eine Schule oder Einrichtung: ob die Ansprechperson in der Anschrift unter dem Namen der Schule gedruckt wird. Die teilnehmende Person steht immer in der Rechnungsposition. Gilt für jeden Download, auch für bereits ausgestellte Rechnungen.';
$string['inv:datepaid'] = 'Bezahlt am';
$string['inv:downloadzip'] = 'Rechnungen herunterladen (ZIP)';
$string['inv:email:body'] = 'Guten Tag {$a->fullname},

im Anhang erhalten Sie die Rechnung {$a->number} über {$a->amount} für „{$a->course}“.

{$a->paymentnote}

Sie können die Rechnung jederzeit auch in Moodle herunterladen:
{$a->url}

Mit freundlichen Grüßen
{$a->issuer}';
$string['inv:email:subject'] = 'Rechnung {$a->number}: {$a->course}';
$string['inv:emailed'] = 'Per E-Mail versendet';
$string['inv:emailedon'] = '(bereits versendet am {$a})';
$string['inv:error:alreadycancelled'] = 'Die Rechnung wurde bereits storniert.';
$string['inv:error:alreadyissued'] = 'Für Sie wurde bereits eine Rechnung ausgestellt.';
$string['inv:error:invalidlogo'] = 'Das in den Website-Einstellungen hochgeladene Logo ist kein PNG- oder JPEG-Bild.';
$string['inv:error:issuermissing'] = 'Rechnungen können noch nicht ausgestellt werden, weil die Angaben zum Rechnungssteller in den Website-Einstellungen unvollständig sind.';
$string['inv:error:noinvoice'] = 'Die Rechnung existiert nicht.';
$string['inv:error:numberlock'] = 'Es konnte keine Rechnungsnummer vergeben werden. Bitte versuchen Sie es gleich noch einmal.';
$string['inv:error:paiddate'] = 'Geben Sie ein gültiges Zahlungsdatum ein.';
$string['inv:error:zip'] = 'Die ZIP-Datei konnte nicht erstellt werden.';
$string['inv:iban'] = 'IBAN';
$string['inv:iban_desc'] = 'Konto für Überweisungen; steht in der Fußzeile und in der Zahlungsaufforderung.';
$string['inv:import:action:error'] = 'Nicht importiert';
$string['inv:import:action:none'] = 'Keine Änderung';
$string['inv:import:address'] = 'Anschrift';
$string['inv:import:again'] = 'Andere Datei hochladen';
$string['inv:import:check'] = 'Datei prüfen';
$string['inv:import:error:ambiguous'] = 'Mehrere Teilnehmende verwenden diese E-Mail-Adresse.';
$string['inv:import:error:date'] = 'Das Zahlungsdatum „{$a}“ ist ungültig. Bitte im Format 31.12.2026 angeben oder die Zelle leer lassen.';
$string['inv:import:error:duplicate'] = 'Diese Person steht bereits in Zeile {$a}.';
$string['inv:import:error:filetype'] = 'Bitte eine Excel-Datei (.xlsx) oder eine CSV-Datei hochladen.';
$string['inv:import:error:noemail'] = 'Die E-Mail-Adresse fehlt.';
$string['inv:import:error:noemailcolumn'] = 'Es wurde keine Spalte mit E-Mail-Adressen gefunden. Die Datei braucht eine Spalte mit der Überschrift „E-Mail“ (oder „E-Mail-Adresse“) und den E-Mail-Adressen der Teilnehmenden. Gefundene Überschriften in der ersten Zeile: {$a}';
$string['inv:import:error:nofile'] = 'Die hochgeladene Datei wurde nicht gefunden. Bitte erneut hochladen.';
$string['inv:import:error:read'] = 'Die Datei konnte nicht gelesen werden.';
$string['inv:import:file'] = 'Ausgefüllte Liste';
$string['inv:import:file_help'] = 'Excel-Datei (.xlsx) oder CSV-Datei mit den Spaltenüberschriften in der ersten Zeile. Pflicht ist die Spalte „E-Mail“. Für eine Rechnung werden zusätzlich die Spalten Schule, Straße, PLZ und Ort benötigt. In die Spalte „Bezahlt am“ kommt das Zahlungsdatum, zum Beispiel 15.11.2026; leer lassen oder „offen“ eintragen, wenn noch nicht bezahlt wurde. Weitere Spalten werden ignoriert.';
$string['inv:import:line'] = 'Zeile';
$string['inv:import:open'] = 'offen';
$string['inv:import:result'] = 'Ergebnis';
$string['inv:import:school'] = 'Schule';
$string['inv:import:step1'] = 'Schritt 1: Liste herunterladen';
$string['inv:import:step2'] = 'Schritt 2: Ausgefüllte Liste hochladen';
$string['inv:import:step2info'] = 'Es wird noch nichts gespeichert: Zuerst sehen Sie, was mit jeder Zeile passiert.';
$string['inv:import:step3'] = 'Schritt 3: Prüfen und übernehmen';
$string['inv:import:template'] = 'Liste herunterladen';
$string['inv:import:template_help'] = 'Teilnehmende, die bereits eine Rechnung haben, stehen mit der Anschrift dieser Rechnung in der Liste. Ihre Rechnung wird durch den Import nicht verändert; übernommen wird nur ein Zahlungsdatum.';
$string['inv:import:templatefile'] = 'Rechnungsdaten';
$string['inv:invoicecancelled'] = 'Die Rechnung {$a} wurde storniert.';
$string['inv:issueraddress'] = 'Anschrift';
$string['inv:issueraddress_desc'] = 'Straße sowie PLZ und Ort des Rechnungsstellers, je eine Zeile.';
$string['inv:issuerheading'] = 'Rechnungssteller';
$string['inv:issuerheading_desc'] = 'Diese Angaben stehen auf jeder Rechnung. Rechnungen können erst ausgestellt werden, wenn Name, Anschrift, Steuernummer und IBAN eingetragen sind.';
$string['inv:issuername'] = 'Name des Rechnungsstellers';
$string['inv:issuername_desc'] = 'Zum Beispiel der Name des Vereins.';
$string['inv:layoutheading'] = 'Nummerierung und Gestaltung';
$string['inv:logo'] = 'Logo auf der Rechnung';
$string['inv:logo_desc'] = 'PNG- oder JPEG-Bild, das oben rechts auf jede Rechnung gedruckt wird. Ohne Bild wird das Logo von Moodle in Niedersachsen e. V. gedruckt. Es wird auf höchstens 55 mm × 22 mm verkleinert.';
$string['inv:markedpaid'] = 'Zahlung für {$a} Person(en) eingetragen.';
$string['inv:markedunpaid'] = 'Zahlung für {$a} Person(en) entfernt.';
$string['inv:markpaid'] = 'Als bezahlt markieren';
$string['inv:markpaid_help'] = 'Wählen Sie Teilnehmende in der Tabelle aus, dann die Aktion und das Zahlungsdatum, und klicken Sie auf „Ausführen“. Sie können Personen auch schon als bezahlt markieren, bevor sie eine Rechnung anfordern: Auf der Rechnung steht dann, dass der Betrag eingegangen ist. Ohne eingetragene Zahlung fordert die Rechnung zur Überweisung auf das Konto des Rechnungsstellers auf.';
$string['inv:markunpaid'] = 'Zahlung entfernen';
$string['inv:numberprefix'] = 'Präfix der Rechnungsnummern';
$string['inv:numberprefix_desc'] = 'Steht vor Jahr und laufender Nummer, zum Beispiel ergibt „RE-“ die Nummer RE-2026-0001. Nur Buchstaben, Ziffern, - _ und /, höchstens 15 Zeichen. Die Nummern laufen je Kalenderjahr über die ganze Website fortlaufend.';
$string['inv:pdf:amount'] = 'Betrag';
$string['inv:pdf:attention'] = 'z. Hd. {$a}';
$string['inv:pdf:bic'] = 'BIC: {$a}';
$string['inv:pdf:cancelled'] = 'STORNIERT';
$string['inv:pdf:closing'] = 'Vielen Dank für Ihre Teilnahme.';
$string['inv:pdf:date'] = 'Rechnungsdatum';
$string['inv:pdf:description'] = 'Beschreibung';
$string['inv:pdf:due'] = 'Zahlbar bis';
$string['inv:pdf:eventdate'] = 'Datum der Veranstaltung: {$a}';
$string['inv:pdf:iban'] = 'IBAN: {$a}';
$string['inv:pdf:money'] = '{$a} €';
$string['inv:pdf:number'] = 'Rechnungsnr.';
$string['inv:pdf:paid'] = 'Der Rechnungsbetrag ist am {$a} dankend eingegangen.';
$string['inv:pdf:participant'] = 'Teilnehmer/in: {$a}';
$string['inv:pdf:payby'] = 'Bitte überweisen Sie den Betrag bis zum {$a->date} unter Angabe der Rechnungsnummer {$a->number} auf das unten genannte Konto.';
$string['inv:pdf:position'] = 'Pos.';
$string['inv:pdf:reference'] = 'Ihr Zeichen';
$string['inv:pdf:sample'] = 'MUSTER';
$string['inv:pdf:servicedate'] = 'Leistungsdatum';
$string['inv:pdf:taxnumber'] = 'Steuernummer: {$a}';
$string['inv:pdf:title'] = 'Rechnung';
$string['inv:pdf:total'] = 'Gesamtbetrag';
$string['inv:postcode'] = 'PLZ';
$string['inv:reference'] = 'Bestellnummer oder Zeichen';
$string['inv:sample:city'] = 'Musterstadt';
$string['inv:sample:organisation'] = 'Musterschule';
$string['inv:sample:street'] = 'Musterstraße 1';
$string['inv:sendconfirm'] = '{$a->count} Rechnungen werden per E-Mail an die Teilnehmenden gesendet, jeweils mit der Rechnung als PDF-Anhang. Davon wurden {$a->already} bereits früher versendet und werden erneut gesendet. Ausgewählte Teilnehmende ohne Rechnung ({$a->without}) werden übersprungen.';
$string['inv:sendemail'] = 'Rechnung per E-Mail senden';
$string['inv:sendnoinvoices'] = 'Keine der ausgewählten Personen hat eine Rechnung.';
$string['inv:sendnow'] = '{$a} Rechnungen jetzt senden';
$string['inv:sendqueued'] = '{$a} Rechnungen werden in den nächsten Minuten per E-Mail versendet.';
$string['inv:showlogo'] = 'Logo anzeigen';
$string['inv:showlogo_desc'] = 'Druckt ein Logo oben rechts auf die Rechnungen.';
$string['inv:status:cancelled'] = 'Storniert';
$string['inv:street'] = 'Straße und Hausnummer';
$string['inv:task:sendinvoices'] = 'Rechnungen per E-Mail senden';
$string['inv:taxnote'] = 'Hinweis zur Umsatzsteuer';
$string['inv:taxnote_default'] = 'Gemäß § 4 Nr. 22 Buchst. a UStG von der Umsatzsteuer befreit.';
$string['inv:taxnote_desc'] = 'Steht unter dem Gesamtbetrag. Bitte den Wortlaut mit der Steuerberatung abstimmen.';
$string['inv:taxnumber'] = 'Steuernummer';
$string['inv:taxnumber_desc'] = 'Steuernummer oder USt-IdNr. des Rechnungsstellers; Pflichtangabe auf jeder Rechnung.';
$string['inv:zipall'] = 'Alle Rechnungen (ZIP)';
$string['inv:zipfile'] = 'Rechnungen';
$string['invoice'] = 'Rechnung';
$string['invoice:download'] = 'Rechnung herunterladen';
$string['invoice:open'] = 'offen';
$string['invoice:paid'] = 'bezahlt';
$string['invoice:pending'] = 'Die Rechnung wird von den Organisator/innen ausgestellt.';
$string['invoicedate'] = 'Datum auf der Rechnung';
$string['invoicedate_desc'] = 'Das Datum der Veranstaltung (Abschnitt „Veranstaltung“) steht auf der Rechnung als Leistungsdatum.';
$string['invoiceitem'] = 'Teilnahmegebühr';
$string['invoicenumber'] = 'Nr. {$a}';
$string['issuermissing'] = 'Rechnungen können noch nicht ausgestellt werden: Name, Anschrift, Steuernummer und IBAN des Rechnungsstellers fehlen in den Rechnungseinstellungen des Plugins.';
$string['itemtext'] = 'Text auf der Rechnung';
$string['itemtext_help'] = 'Beschreibung der Leistung auf der Rechnung, zum Beispiel „Teilnahmegebühr Moodle-Tagung“. Kursname und Datum stehen darunter.';
$string['joinwaitlist'] = 'Auf die Warteliste';
$string['location'] = 'Ort';
$string['location_help'] = 'Veranstaltungsort, zum Beispiel „Hannover, Congress Centrum“ oder „Online“.';
$string['manageevents'] = 'Veranstaltungen verwalten';
$string['maxseats'] = 'Anzahl Plätze';
$string['maxseats_help'] = 'Höchstzahl der Teilnehmenden. 0 bedeutet unbegrenzt.';
$string['message:cancelled:body'] = 'Hallo {$a->fullname},

Ihre Anmeldung für „{$a->event}“ am {$a->date} wurde storniert.

Weitere Veranstaltungen: {$a->overview}';
$string['message:cancelled:subject'] = 'Anmeldung storniert: {$a->event}';
$string['message:full:body'] = 'Hallo {$a->fullname},

vielen Dank für die Bestätigung Ihres Kontos. Leider ist die Veranstaltung „{$a->event}“ am {$a->date} inzwischen ausgebucht, daher konnte Ihre Anmeldung nicht angenommen werden.

Weitere Veranstaltungen: {$a->overview}';
$string['message:full:subject'] = 'Ausgebucht: {$a->event}';
$string['message:promoted:body'] = 'Hallo {$a->fullname},

für „{$a->event}“ am {$a->date} ist ein Platz frei geworden. Sie sind von der Warteliste nachgerückt und wurden in den Veranstaltungskurs eingeschrieben:
{$a->url}

Bei kostenpflichtigen Veranstaltungen erhalten Sie die Rechnung mit einer separaten E-Mail.';
$string['message:promoted:subject'] = 'Sie haben einen Platz: {$a->event}';
$string['message:registered:body'] = 'Hallo {$a->fullname},

Ihre Anmeldung für „{$a->event}“ am {$a->date} ist bestätigt. Sie wurden in den Veranstaltungskurs eingeschrieben:
{$a->url}

Bei kostenpflichtigen Veranstaltungen erhalten Sie die Rechnung mit einer separaten E-Mail.';
$string['message:registered:subject'] = 'Anmeldung bestätigt: {$a->event}';
$string['message:waitlisted:body'] = 'Hallo {$a->fullname},

die Veranstaltung „{$a->event}“ am {$a->date} ist ausgebucht. Sie stehen auf Platz {$a->position} der Warteliste. Wird ein Platz frei, rücken Sie automatisch nach und werden benachrichtigt.

Ihre Anmeldungen: {$a->overview}';
$string['message:waitlisted:subject'] = 'Warteliste: {$a->event}';
$string['messageprovider:cancelled'] = 'Stornierung einer Veranstaltungsanmeldung';
$string['messageprovider:promoted'] = 'Nachrücken von der Warteliste';
$string['messageprovider:registration'] = 'Bestätigung einer Veranstaltungsanmeldung';
$string['migration:done'] = 'Übernommen: {$a->events} Veranstaltungen, {$a->invoices} Rechnungen, {$a->payments} Zahlungen, {$a->certificates} Bescheinigungen, {$a->registrations} Anmeldungen.';
$string['migration:pending'] = 'In den Plugins „Veranstaltungsrechnung“ und „Teilnahmebescheinigung“ liegen noch {$a} Rechnungen, Zahlungen oder Bescheinigungen, die noch nicht in die Veranstaltungsanmeldung übernommen sind.';
$string['migration:run'] = 'Jetzt übernehmen';
$string['myregistration'] = 'Meine Anmeldung';
$string['nocancel'] = 'Bitte wenden Sie sich an die Organisator/innen, wenn Sie nicht teilnehmen können.';
$string['nodate'] = 'Termin folgt';
$string['noevents'] = 'Zurzeit gibt es keine Veranstaltungen.';
$string['noregistrations'] = 'Keine Anmeldungen.';
$string['noschools'] = 'Das Schulverzeichnis ist leer.';
$string['note'] = 'Hinweis';
$string['note_help'] = 'Zum Beispiel Ernährungswünsche oder Bedarf an Barrierefreiheit. Die Organisator/innen sehen den Hinweis.';
$string['nothingselected'] = 'Keine Teilnehmenden ausgewählt.';
$string['organisation'] = 'Schule / Einrichtung';
$string['overview'] = 'Veranstaltungsübersicht';
$string['paid'] = 'Gebühr';
$string['paid_help'] = 'Bei kostenpflichtigen Veranstaltungen geben die Teilnehmenden bei der Anmeldung ihre Rechnungsanschrift an. Die Rechnung wird direkt nach der Anmeldung erstellt und per E-Mail versendet.';
$string['paid_label'] = 'Die Veranstaltung ist kostenpflichtig';
$string['paymentdays'] = 'Zahlungsziel (Tage)';
$string['paymentdays_help'] = 'Das Fälligkeitsdatum auf der Rechnung ist das Rechnungsdatum plus diese Anzahl Tage.';
$string['pendinghours'] = 'Platz reservieren für (Stunden)';
$string['pendinghours_desc'] = 'So lange bleibt ein Platz für ein neues Konto reserviert, bis es per E-Mail bestätigt ist. Danach kommt die Anmeldung bei der Bestätigung auf die Warteliste.';
$string['pluginname'] = 'Veranstaltungsanmeldung';
$string['postcode'] = 'PLZ';
$string['previewcertificate'] = 'Vorschau Bescheinigung';
$string['previewinvoice'] = 'Vorschau Rechnung';
$string['previewspeaker'] = 'Vorschau Referent*innen-Bescheinigung';
$string['price'] = 'Gebühr';
$string['price_help'] = 'Betrag in Euro, zum Beispiel 89,50. Er wird in die Rechnungsaktivität übernommen.';
$string['primarynav'] = 'Im Hauptmenü anzeigen';
$string['primarynav_desc'] = 'Fügt für angemeldete Nutzer/innen den Eintrag „Veranstaltungen“ in die Hauptnavigation ein.';
$string['privacy:metadata:certs'] = 'Ausgestellte Teilnahmebescheinigungen';
$string['privacy:metadata:certs:code'] = 'Code auf der Bescheinigung';
$string['privacy:metadata:certs:timecreated'] = 'Ausstellungsdatum';
$string['privacy:metadata:certs:timeemailed'] = 'Zeitpunkt des E-Mail-Versands';
$string['privacy:metadata:certs:userid'] = 'Die teilnehmende Person';
$string['privacy:metadata:enrol'] = 'Angemeldete werden in den Veranstaltungskurs eingeschrieben.';
$string['privacy:metadata:events'] = 'Einstellungen der Veranstaltungen';
$string['privacy:metadata:events:usermodified'] = 'Person, die die Veranstaltung zuletzt geändert hat';
$string['privacy:metadata:group'] = 'Angemeldete werden in die Teilnehmergruppe aufgenommen.';
$string['privacy:metadata:invoices'] = 'Ausgestellte Rechnungen';
$string['privacy:metadata:invoices:amount'] = 'Rechnungsbetrag';
$string['privacy:metadata:invoices:cancelledby'] = 'Person, die die Rechnung storniert hat';
$string['privacy:metadata:invoices:participantname'] = 'Name der Person auf der Rechnung';
$string['privacy:metadata:invoices:timecreated'] = 'Rechnungsdatum';
$string['privacy:metadata:invoices:timeemailed'] = 'Zeitpunkt des E-Mail-Versands';
$string['privacy:metadata:invoices:userid'] = 'Die Person, für die die Rechnung ausgestellt wurde';
$string['privacy:metadata:message'] = 'Bestätigungen werden als Mitteilungen versendet.';
$string['privacy:metadata:payments'] = 'Zahlungseingänge';
$string['privacy:metadata:payments:timepaid'] = 'Zahlungsdatum';
$string['privacy:metadata:payments:userid'] = 'Die Person, die bezahlt hat';
$string['privacy:metadata:payments:usermodified'] = 'Person, die die Zahlung eingetragen hat';
$string['privacy:metadata:regs'] = 'Anmeldungen zu Veranstaltungen';
$string['privacy:metadata:regs:attended'] = 'Zeitpunkt der Anwesenheitsbestätigung';
$string['privacy:metadata:regs:attendedby'] = 'Person, die die Teilnahme bestätigt hat';
$string['privacy:metadata:regs:city'] = 'Ort der Rechnungsanschrift';
$string['privacy:metadata:regs:contributions'] = 'Beiträge von Referent*innen, die auf die Bescheinigung gedruckt werden';
$string['privacy:metadata:regs:note'] = 'Hinweis der Person';
$string['privacy:metadata:regs:organisation'] = 'Schule oder Einrichtung der Rechnungsanschrift';
$string['privacy:metadata:regs:postcode'] = 'PLZ der Rechnungsanschrift';
$string['privacy:metadata:regs:recipientname'] = 'Name der Rechnungsanschrift';
$string['privacy:metadata:regs:recipienttype'] = 'Ob die Rechnung an die Person oder an eine Einrichtung geht';
$string['privacy:metadata:regs:reference'] = 'Bestellnummer oder Aktenzeichen für die Rechnung';
$string['privacy:metadata:regs:role'] = 'Ob die Person als Teilnehmer*in oder als Referent*in mitwirkt';
$string['privacy:metadata:regs:status'] = 'Status: angemeldet, Warteliste oder storniert';
$string['privacy:metadata:regs:street'] = 'Straße der Rechnungsanschrift';
$string['privacy:metadata:regs:timecancelled'] = 'Zeitpunkt der Stornierung';
$string['privacy:metadata:regs:timecreated'] = 'Zeitpunkt der Anmeldung';
$string['privacy:metadata:regs:userid'] = 'Die angemeldete Person';
$string['privacylink'] = 'Datenschutzhinweise';
$string['privacyurl'] = 'Datenschutzhinweise';
$string['privacyurl_desc'] = 'Link zu den Datenschutzhinweisen, die bei der Anmeldung bestätigt werden. Ohne Link erscheint der Text ohne Verlinkung.';
$string['promotedcount'] = '{$a} Teilnehmende von der Warteliste nachgerückt.';
$string['publicoverview'] = 'Übersicht ohne Login';
$string['publicoverview_desc'] = 'Besucher/innen ohne Konto sehen die Veranstaltungen und ihre Seiten, auch wenn die Website eine Anmeldung erzwingt; alle anderen Seiten brauchen weiterhin einen Login. Link für die Anmeldeseite oder Ihre Webseite: {$a}';
$string['recipient'] = 'Rechnungsempfänger';
$string['recipient:organisation'] = 'Schule / Einrichtung';
$string['recipient:person'] = 'Mich selbst';
$string['recipientname'] = 'Name';
$string['recipienttype'] = 'Rechnung an';
$string['recipienttype_help'] = 'Wählen Sie „Schule / Einrichtung“, wenn Ihre Schule oder Ihr Arbeitgeber die Gebühr bezahlt, sonst „Mich selbst“.';
$string['reference'] = 'Bestellnummer / Aktenzeichen';
$string['reference_help'] = 'Wenn Ihre Schule oder Einrichtung eine Bestellnummer oder ein Aktenzeichen auf der Rechnung braucht, tragen Sie es hier ein.';
$string['regend'] = 'Anmeldeschluss';
$string['regend_help'] = 'Nach diesem Zeitpunkt ist keine Anmeldung mehr möglich.';
$string['register'] = 'Anmelden';
$string['registeredon'] = 'Angemeldet am';
$string['registernow'] = 'Jetzt anmelden';
$string['registrationpage'] = 'Anmeldeseite';
$string['registrations'] = 'Anmeldungen';
$string['registrations_help'] = 'Alle Anmeldungen der Veranstaltung. Wählen Sie Teilnehmende aus und darunter eine Aktion: Anwesenheit bestätigen (gibt die Bescheinigung frei), von der Warteliste nachrücken, stornieren, Rechnungen erstellen oder senden, Zahlungen eintragen, Rechnungen als ZIP herunterladen oder Bescheinigungen senden. Mit dem Stift ändern Sie Anschrift und Hinweis einer Anmeldung; eine ausgestellte Rechnung korrigieren Sie, indem Sie sie stornieren und neu erstellen.';
$string['registrationsaved'] = 'Die Anmeldung wurde gespeichert.';
$string['regopen'] = 'Anmeldung';
$string['regopen_help'] = 'Schaltet die Anmeldung ein oder aus. Um eine Veranstaltung anzukündigen, bevor man sich anmelden kann, lassen Sie sie aus („Anmeldung folgt“) oder setzen „Anmeldung ab“ („Anmeldung ab …“).';
$string['regopen_label'] = 'Anmeldung ist geöffnet';
$string['regrole'] = 'Rolle in der Veranstaltung';
$string['regrole_help'] = 'Teilnehmende belegen einen Platz und erhalten bei kostenpflichtigen Veranstaltungen eine Rechnung. Referent*innen belegen keinen Platz, erhalten keine Rechnung und ab dem Veranstaltungstag eine Bescheinigung mit ihren Beiträgen.';
$string['regstart'] = 'Anmeldung ab';
$string['regstart_help'] = 'Ab diesem Zeitpunkt ist die Anmeldung möglich; bis dahin zeigt die Übersicht „Anmeldung ab …“. Ohne Datum sofort.';
$string['regstatus'] = 'Anmeldung';
$string['regstatus:closed'] = 'geschlossen';
$string['regstatus:open'] = 'geöffnet';
$string['role'] = 'Rolle';
$string['role:participant'] = 'Teilnehmer*in';
$string['role:speaker'] = 'Referent*in';
$string['role_help'] = 'Rolle, die Teilnehmende im Veranstaltungskurs erhalten.';
$string['school'] = 'Schule';
$string['school_help'] = 'Wählen Sie Ihre Schule aus dem Verzeichnis; deren Anschrift wird für die Rechnung verwendet. Steht Ihre Schule nicht in der Liste, lassen Sie das Feld leer und tragen die Anschrift darunter ein.';
$string['school_none'] = 'Nicht in der Liste – Anschrift eintragen';
$string['schooldeleteconfirm'] = 'Die Schule „{$a}“ löschen? Bestehende Anmeldungen behalten ihre Anschrift.';
$string['schooldeleted'] = 'Schule „{$a}“ gelöscht.';
$string['schoolfile'] = 'CSV-Datei';
$string['schoolfile_help'] = 'Erste Zeile mit den Spaltentiteln Name, Straße, PLZ, Ort und optional Schulnummer. Trennzeichen Semikolon, Komma oder Tabulator; UTF-8 oder Windows-1252.';
$string['schoolimport'] = 'Schulen importieren';
$string['schoolname'] = 'Name';
$string['schoolnumber'] = 'Schulnummer';
$string['schoolreplace'] = 'Ersetzen';
$string['schoolreplace_help'] = 'Ohne diese Option werden Schulen mit gleichem Namen und Ort aktualisiert und neue ergänzt; alle anderen bleiben erhalten.';
$string['schoolreplace_label'] = 'Schulen löschen, die nicht in der Datei stehen';
$string['schools'] = 'Schulverzeichnis';
$string['schools_desc'] = 'Teilnehmende kostenpflichtiger Veranstaltungen können ihre Schule aus dieser Liste wählen; die Anschrift kommt dann auf die Rechnung. Importieren Sie eine CSV-Datei mit den Spalten Name, Straße, PLZ, Ort und optional Schulnummer.';
$string['schoolsimported'] = 'Import abgeschlossen: {$a->added} hinzugefügt, {$a->updated} aktualisiert, {$a->deleted} gelöscht.';
$string['seats'] = 'Plätze';
$string['seats:free'] = '{$a->free} von {$a->max} Plätzen frei';
$string['seats:full'] = 'Ausgebucht – {$a} auf der Warteliste';
$string['seats:unlimited'] = '{$a} angemeldet';
$string['section:certificate'] = 'Teilnahmebescheinigung';
$string['section:confirm'] = 'Bestätigung';
$string['section:costs'] = 'Gebühr und Rechnung';
$string['section:event'] = 'Veranstaltung';
$string['section:invoice'] = 'Rechnungsanschrift';
$string['section:personal'] = 'Ihre Angaben';
$string['section:registration'] = 'Anmeldung';
$string['selfsignup'] = 'Neues Konto mit der Anmeldung';
$string['selfsignup_desc'] = 'Besucher/innen können in einem Formular ein Konto anlegen und sich für eine Veranstaltung anmelden. Nutzt die E-Mail-basierte Selbstregistrierung von Moodle mit reCAPTCHA, Richtlinien und Kennwortregeln; die Anmeldung wird abgeschlossen, sobald das Konto per E-Mail bestätigt ist.';
$string['settings'] = 'Einstellungen';
$string['settings:certificate'] = 'Teilnahmebescheinigungen';
$string['settings:invoice'] = 'Rechnungen';
$string['signup:full'] = 'Die Veranstaltung ist ausgebucht; Sie kommen auf die Warteliste.';
$string['signup:header'] = 'Anmeldung zur Veranstaltung';
$string['signup:info'] = 'Sie melden sich für „{$a->event}“ ({$a->date}) an. Die Anmeldung ist abgeschlossen, sobald Sie Ihr Konto mit dem Link in der E-Mail bestätigen.';
$string['signup:robot'] = 'Bitte lassen Sie dieses Feld leer.';
$string['signup:website'] = 'Webseite';
$string['speakeradded'] = '{$a} wurde als Referent*in eingetragen.';
$string['speakergroupname'] = 'Gruppenname für Referent*innen';
$string['speakergroupname_default'] = 'Referent*innen';
$string['speakergroupname_desc'] = 'Referent*innen werden im Veranstaltungskurs in diese Gruppe eingetragen.';
$string['speakerpaidinvoice'] = '{$a} wurde als Referent*in eingetragen. Die Rechnung ist bereits als bezahlt markiert und wurde deshalb nicht storniert. Stornieren Sie sie in der Anmeldeliste, wenn der Beitrag erstattet wird.';
$string['speakertitle'] = 'Titel der Referent*innen-Bescheinigung';
$string['speakertitle_default'] = 'Bescheinigung über die Mitwirkung als Referent*in';
$string['speakertitle_help'] = 'Überschrift der Bescheinigung für Referent*innen. Referent*innen werden in der Anmeldeliste eingetragen; ihre Bescheinigung nennt ihre Beiträge und steht ab dem Veranstaltungstag bereit.';
$string['stat:attended'] = 'Teilgenommen';
$string['stat:cancelled'] = 'Storniert';
$string['stat:certificates'] = 'Bescheinigungen';
$string['stat:invoices'] = 'Rechnungen';
$string['stat:paid'] = 'Bezahlt';
$string['stat:pending'] = 'Bestätigung ausstehend';
$string['stat:registered'] = 'Angemeldet';
$string['stat:speakers'] = 'Referent*innen';
$string['stat:waitlist'] = 'Warteliste';
$string['status'] = 'Status';
$string['status:announced'] = 'Anmeldung folgt';
$string['status:cancelled'] = 'Storniert';
$string['status:closed'] = 'Die Anmeldung ist geschlossen.';
$string['status:full'] = 'Die Veranstaltung ist ausgebucht.';
$string['status:opensat'] = 'Anmeldung ab {$a}';
$string['status:pending'] = 'Bestätigung ausstehend (Platz reserviert)';
$string['status:pendingwait'] = 'Bestätigung ausstehend';
$string['status:registered'] = 'Angemeldet';
$string['status:registeredon'] = 'Sie haben sich am {$a} angemeldet.';
$string['status:speaker'] = 'Sie sind als Referent*in dieser Veranstaltung eingetragen.';
$string['status:waitlist'] = 'Warteliste';
$string['status:waitlistinfo'] = 'Sie stehen auf Platz {$a} der Warteliste. Wird ein Platz frei, rücken Sie automatisch nach und werden benachrichtigt.';
$string['status:waitlistpos'] = 'Warteliste, Platz {$a}';
$string['step:certificate'] = 'Teilnahmebescheinigung';
$string['step:certificate_desc'] = 'Hier verfügbar, sobald die Organisator/innen Ihre Anwesenheit bestätigt haben oder Sie den Kurs abgeschlossen haben.';
$string['step:certificate_speaker'] = 'Hier verfügbar ab dem Veranstaltungstag.';
$string['step:course'] = 'Veranstaltungskurs';
$string['step:invoice'] = 'Rechnung';
$string['street'] = 'Straße und Hausnummer';
$string['task:expirepending'] = 'Reservierte Plätze unbestätigter Konten freigeben';
$string['termslink'] = 'Teilnahmebedingungen';
$string['termsurl'] = 'Teilnahmebedingungen';
$string['termsurl_desc'] = 'Link zu den Teilnahmebedingungen. Wenn gesetzt, müssen sie bei der Anmeldung akzeptiert werden.';
$string['unregend'] = 'Abmeldung möglich bis';
$string['unregend_help'] = 'Bis zu diesem Zeitpunkt können sich Teilnehmende selbst abmelden. Eine offene Rechnung wird storniert, eine bezahlte bleibt für die Erstattung bestehen. Ohne Datum können nur Organisator/innen Anmeldungen stornieren.';
$string['visible'] = 'Sichtbar';
$string['visible_help'] = 'Sichtbare Veranstaltungen erscheinen in der Übersicht, auch wenn die Anmeldung noch nicht geöffnet ist: Dann steht auf der Karte „Anmeldung folgt“ oder das Datum aus „Anmeldung ab“. Der Kurs selbst darf noch verborgen sein. Verborgene Veranstaltungen erscheinen nicht; Organisator/innen können die Anmeldeseite trotzdem öffnen.';
$string['visible_label'] = 'In der Veranstaltungsübersicht anzeigen';
$string['visitor:account'] = 'Ich habe ein Konto';
$string['visitor:account_desc'] = 'Loggen Sie sich ein; danach kommen Sie auf diese Seite zurück und füllen die Anmeldung aus.';
$string['visitor:heading'] = 'Anmelden';
$string['visitor:login'] = 'Einloggen und anmelden';
$string['visitor:new'] = 'Ich bin neu hier';
$string['visitor:new_desc'] = 'Legen Sie Ihr Konto an und melden Sie sich im selben Formular an. Sie erhalten eine E-Mail mit einem Link; mit einem Klick darauf ist die Anmeldung abgeschlossen.';
$string['visitor:signup'] = 'Konto anlegen und anmelden';
$string['visitor:waitlist'] = 'Die Veranstaltung ist ausgebucht. Ihre Anmeldung kommt auf die Warteliste.';
$string['waitlist'] = 'Warteliste';
$string['waitlist_help'] = 'Sind alle Plätze belegt, kommen weitere Anmeldungen auf die Warteliste. Wird ein Platz frei, rückt die erste Person automatisch nach, wird eingeschrieben und erhält die Rechnung.';
$string['waitlist_label'] = 'Warteliste verwenden, wenn die Veranstaltung ausgebucht ist';
$string['withselected'] = 'Mit Auswahl …';
