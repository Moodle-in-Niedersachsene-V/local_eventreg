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
 * Site administration pages of local_eventreg.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig || has_capability('local/eventreg:manageevents', context_system::instance())) {
    $ADMIN->add('localplugins', new admin_category('local_eventreg_category', new lang_string('pluginname', 'local_eventreg')));

    $ADMIN->add('local_eventreg_category', new admin_externalpage(
        'local_eventreg_manage',
        new lang_string('manageevents', 'local_eventreg'),
        new moodle_url('/local/eventreg/manage.php'),
        'local/eventreg:manageevents'
    ));
    $ADMIN->add('local_eventreg_category', new admin_externalpage(
        'local_eventreg_schools',
        new lang_string('schools', 'local_eventreg'),
        new moodle_url('/local/eventreg/schools.php'),
        'local/eventreg:manageschools'
    ));

    $page = new admin_settingpage('local_eventreg_settings', new lang_string('settings', 'local_eventreg'));
    if ($ADMIN->fulltree) {
        $page->add(new admin_setting_configcheckbox(
            'local_eventreg/primarynav',
            new lang_string('primarynav', 'local_eventreg'),
            new lang_string('primarynav_desc', 'local_eventreg'),
            1
        ));
        $page->add(new admin_setting_configcheckbox(
            'local_eventreg/publicoverview',
            new lang_string('publicoverview', 'local_eventreg'),
            new lang_string('publicoverview_desc', 'local_eventreg', (new moodle_url('/local/eventreg/index.php'))->out(false)),
            1
        ));
        $page->add(new admin_setting_configcheckbox(
            'local_eventreg/selfsignup',
            new lang_string('selfsignup', 'local_eventreg'),
            new lang_string('selfsignup_desc', 'local_eventreg'),
            1
        ));
        $page->add(new admin_setting_configtext(
            'local_eventreg/pendinghours',
            new lang_string('pendinghours', 'local_eventreg'),
            new lang_string('pendinghours_desc', 'local_eventreg'),
            24,
            PARAM_INT
        ));
        $page->add(new admin_setting_configtext(
            'local_eventreg/groupname',
            new lang_string('groupname', 'local_eventreg'),
            new lang_string('groupname_desc', 'local_eventreg'),
            new lang_string('groupname_default', 'local_eventreg'),
            PARAM_TEXT
        ));
        $page->add(new admin_setting_configtext(
            'local_eventreg/speakergroupname',
            new lang_string('speakergroupname', 'local_eventreg'),
            new lang_string('speakergroupname_desc', 'local_eventreg'),
            get_string('speakergroupname_default', 'local_eventreg'),
            PARAM_TEXT
        ));
        $page->add(new admin_setting_configtext(
            'local_eventreg/privacyurl',
            new lang_string('privacyurl', 'local_eventreg'),
            new lang_string('privacyurl_desc', 'local_eventreg'),
            '',
            PARAM_URL
        ));
        $page->add(new admin_setting_configtext(
            'local_eventreg/termsurl',
            new lang_string('termsurl', 'local_eventreg'),
            new lang_string('termsurl_desc', 'local_eventreg'),
            '',
            PARAM_URL
        ));
    }
    $ADMIN->add('local_eventreg_category', $page);

    // Issuer, bank details and layout of the invoices.
    $page = new admin_settingpage('local_eventreg_invoice', new lang_string('settings:invoice', 'local_eventreg'));
    if ($ADMIN->fulltree) {
        $page->add(new admin_setting_heading(
            'local_eventreg/issuerheading',
            new lang_string('inv:issuerheading', 'local_eventreg'),
            new lang_string('inv:issuerheading_desc', 'local_eventreg')
        ));
        $page->add(new admin_setting_configtext(
            'local_eventreg/issuername',
            new lang_string('inv:issuername', 'local_eventreg'),
            new lang_string('inv:issuername_desc', 'local_eventreg'),
            'Moodle in Niedersachsen e. V.',
            PARAM_TEXT
        ));
        $page->add(new admin_setting_configtextarea(
            'local_eventreg/issueraddress',
            new lang_string('inv:issueraddress', 'local_eventreg'),
            new lang_string('inv:issueraddress_desc', 'local_eventreg'),
            '',
            PARAM_TEXT,
            40,
            3
        ));
        $page->add(new admin_setting_configtext(
            'local_eventreg/taxnumber',
            new lang_string('inv:taxnumber', 'local_eventreg'),
            new lang_string('inv:taxnumber_desc', 'local_eventreg'),
            '',
            PARAM_TEXT
        ));
        $page->add(new admin_setting_configtext(
            'local_eventreg/contact',
            new lang_string('inv:contact', 'local_eventreg'),
            new lang_string('inv:contact_desc', 'local_eventreg'),
            '',
            PARAM_TEXT
        ));
        $page->add(new admin_setting_configtextarea(
            'local_eventreg/taxnote',
            new lang_string('inv:taxnote', 'local_eventreg'),
            new lang_string('inv:taxnote_desc', 'local_eventreg'),
            get_string('inv:taxnote_default', 'local_eventreg'),
            PARAM_TEXT,
            60,
            3
        ));
        $page->add(new admin_setting_heading(
            'local_eventreg/bankheading',
            new lang_string('inv:bankheading', 'local_eventreg'),
            ''
        ));
        $page->add(new admin_setting_configtext(
            'local_eventreg/accountholder',
            new lang_string('inv:accountholder', 'local_eventreg'),
            new lang_string('inv:accountholder_desc', 'local_eventreg'),
            '',
            PARAM_TEXT
        ));
        $page->add(new admin_setting_configtext(
            'local_eventreg/bankname',
            new lang_string('inv:bankname', 'local_eventreg'),
            '',
            '',
            PARAM_TEXT
        ));
        $page->add(new admin_setting_configtext(
            'local_eventreg/iban',
            new lang_string('inv:iban', 'local_eventreg'),
            new lang_string('inv:iban_desc', 'local_eventreg'),
            '',
            PARAM_TEXT
        ));
        $page->add(new admin_setting_configtext(
            'local_eventreg/bic',
            new lang_string('inv:bic', 'local_eventreg'),
            '',
            '',
            PARAM_ALPHANUM
        ));
        $page->add(new admin_setting_heading(
            'local_eventreg/layoutheading',
            new lang_string('inv:layoutheading', 'local_eventreg'),
            ''
        ));
        $page->add(new admin_setting_configtext(
            'local_eventreg/numberprefix',
            new lang_string('inv:numberprefix', 'local_eventreg'),
            new lang_string('inv:numberprefix_desc', 'local_eventreg'),
            'RE-',
            '/^[A-Za-z0-9\-_\/]{0,15}$/'
        ));
        $pdf = \local_eventreg\invoice\invoice_pdf::class;
        $page->add(new admin_setting_configselect(
            'local_eventreg/contactline',
            new lang_string('inv:contactline', 'local_eventreg'),
            new lang_string('inv:contactline_desc', 'local_eventreg'),
            $pdf::CONTACT_NONE,
            [
                $pdf::CONTACT_NONE => new lang_string('inv:contactline:none', 'local_eventreg'),
                $pdf::CONTACT_NAME => new lang_string('inv:contactline:name', 'local_eventreg'),
                $pdf::CONTACT_ATTENTION => new lang_string('inv:contactline:attention', 'local_eventreg'),
            ]
        ));
        $page->add(new admin_setting_configcheckbox(
            'local_eventreg/invoiceshowlogo',
            new lang_string('inv:showlogo', 'local_eventreg'),
            new lang_string('inv:showlogo_desc', 'local_eventreg'),
            1
        ));
        $page->add(new admin_setting_configstoredfile(
            'local_eventreg/invoicelogo',
            new lang_string('inv:logo', 'local_eventreg'),
            new lang_string('inv:logo_desc', 'local_eventreg'),
            'invoicelogo',
            0,
            ['maxfiles' => 1, 'accepted_types' => ['.png', '.jpg', '.jpeg'], 'maxbytes' => 2 * 1024 * 1024]
        ));
    }
    $ADMIN->add('local_eventreg_category', $page);

    // Logo of the certificates of attendance.
    $page = new admin_settingpage('local_eventreg_certificate', new lang_string('settings:certificate', 'local_eventreg'));
    if ($ADMIN->fulltree) {
        $page->add(new admin_setting_configcheckbox(
            'local_eventreg/certshowlogo',
            new lang_string('cert:showlogo', 'local_eventreg'),
            new lang_string('cert:showlogo_desc', 'local_eventreg'),
            1
        ));
        $page->add(new admin_setting_configstoredfile(
            'local_eventreg/certlogo',
            new lang_string('cert:logo', 'local_eventreg'),
            new lang_string('cert:logo_desc', 'local_eventreg'),
            'certlogo',
            0,
            ['maxfiles' => 1, 'accepted_types' => ['.png', '.jpg', '.jpeg'], 'maxbytes' => 2 * 1024 * 1024]
        ));
    }
    $ADMIN->add('local_eventreg_category', $page);
}
