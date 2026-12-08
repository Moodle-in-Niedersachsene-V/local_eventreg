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
 * Upgrade steps of local_eventreg.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrades the plugin.
 *
 * @param int $oldversion Installed version.
 * @return bool True on success.
 */
function xmldb_local_eventreg_upgrade($oldversion) {
    global $CFG, $DB;

    $dbman = $DB->get_manager();

    if ($oldversion < 2026113001) {
        // Invoices and certificates are part of this plugin now, the links to activities go.
        $table = new xmldb_table('local_eventreg_events');
        foreach (['invoicecmid', 'certcmid'] as $name) {
            $field = new xmldb_field($name);
            if ($dbman->field_exists($table, $field)) {
                $dbman->drop_field($table, $field);
            }
        }
        $fields = [
            new xmldb_field('itemtext', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, '', 'price'),
            new xmldb_field('paymentdays', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '14', 'itemtext'),
            new xmldb_field('certenabled', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1', 'paymentdays'),
            new xmldb_field('certtitle', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, '', 'certenabled'),
            new xmldb_field('certscope', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, '', 'certtitle'),
            new xmldb_field('certtopics', XMLDB_TYPE_TEXT, null, null, null, null, null, 'certscope'),
            new xmldb_field('certtopicsformat', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '1', 'certtopics'),
            new xmldb_field('certemail', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'certtopicsformat'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        foreach (['local_eventreg_invoices', 'local_eventreg_payments', 'local_eventreg_certs'] as $name) {
            if (!$dbman->table_exists($name)) {
                $dbman->install_one_table_from_xmldb_file($CFG->dirroot . '/local/eventreg/db/install.xml', $name);
            }
        }
        \local_eventreg\local\migration::run();
        upgrade_plugin_savepoint(true, 2026113001, 'local', 'eventreg');
    }

    if ($oldversion < 2026113002) {
        // Take over the last day of events over several days from the former certificate activity.
        \local_eventreg\local\migration::run();
        upgrade_plugin_savepoint(true, 2026113002, 'local', 'eventreg');
    }

    if ($oldversion < 2026113003) {
        // Events can be deleted once their invoices have been saved as ZIP file.
        $table = new xmldb_table('local_eventreg_events');
        $field = new xmldb_field('timearchived', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'certemail');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_plugin_savepoint(true, 2026113003, 'local', 'eventreg');
    }

    if ($oldversion < 2026113010) {
        // Speakers: role and contributions of a registration, title of their certificate.
        $table = new xmldb_table('local_eventreg_regs');
        $fields = [
            new xmldb_field('role', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'participant', 'status'),
            new xmldb_field('contributions', XMLDB_TYPE_TEXT, null, null, null, null, null, 'role'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        $table = new xmldb_table('local_eventreg_events');
        $field = new xmldb_field('speakertitle', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, '', 'certemail');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_plugin_savepoint(true, 2026113010, 'local', 'eventreg');
    }

    if ($oldversion < 2026113012) {
        // Registrations taken over from mod_participationcert: attendance on the day of the event,
        // registration date from the first enrolment instead of the date of the takeover.
        \local_eventreg\local\migration::fix_dates();
        upgrade_plugin_savepoint(true, 2026113012, 'local', 'eventreg');
    }

    return true;
}
