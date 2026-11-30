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
 * Directory of schools with their addresses for the invoice address.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_eventreg\local\school_directory;

$delete = optional_param('delete', 0, PARAM_INT);
$download = optional_param('download', 0, PARAM_BOOL);

require_login(null, false);
admin_externalpage_setup('local_eventreg_schools');
$url = new moodle_url('/local/eventreg/schools.php');

if ($delete) {
    require_sesskey();
    $school = school_directory::get($delete);
    if ($school) {
        school_directory::delete($delete);
        redirect(
            $url,
            get_string('schooldeleted', 'local_eventreg', format_string($school->name)),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }
    redirect($url);
}

if ($download) {
    $columns = [
        'name' => get_string('schoolname', 'local_eventreg'),
        'street' => get_string('street', 'local_eventreg'),
        'postcode' => get_string('postcode', 'local_eventreg'),
        'city' => get_string('city'),
        'schoolnumber' => get_string('schoolnumber', 'local_eventreg'),
    ];
    $rows = [];
    foreach (school_directory::get_all() as $school) {
        $rows[] = [
            'name' => $school->name,
            'street' => $school->street,
            'postcode' => $school->postcode,
            'city' => $school->city,
            'schoolnumber' => $school->schoolnumber,
        ];
    }
    \core\dataformat::download_data(clean_filename(get_string('schools', 'local_eventreg')), 'csv', $columns, $rows);
    exit;
}

$form = new \local_eventreg\form\school_import_form($url);
if ($data = $form->get_data()) {
    $content = $form->get_file_content('schoolfile');
    $schools = $content === false ? [] : school_directory::parse_csv($content);
    if (!$schools) {
        redirect($url, get_string('error:noschools', 'local_eventreg'), null, \core\output\notification::NOTIFY_ERROR);
    }
    $result = school_directory::import($schools, !empty($data->replace));
    redirect(
        $url,
        get_string('schoolsimported', 'local_eventreg', $result),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

echo $OUTPUT->header();
echo html_writer::tag('p', get_string('schools_desc', 'local_eventreg'));

$schools = school_directory::get_all();
if ($schools) {
    echo html_writer::div(
        html_writer::link(
            new moodle_url($url, ['download' => 1]),
            get_string('exportcsv', 'local_eventreg'),
            ['class' => 'btn btn-secondary']
        ),
        'mb-3'
    );
    $table = new html_table();
    $table->attributes['class'] = 'generaltable table-sm';
    $table->head = [
        get_string('schoolname', 'local_eventreg'),
        get_string('street', 'local_eventreg'),
        get_string('postcode', 'local_eventreg'),
        get_string('city'),
        get_string('schoolnumber', 'local_eventreg'),
        get_string('actions'),
    ];
    foreach ($schools as $school) {
        $deletebutton = new single_button(
            new moodle_url($url, ['delete' => $school->id, 'sesskey' => sesskey()]),
            get_string('delete'),
            'post',
            single_button::BUTTON_SECONDARY
        );
        $deletebutton->add_confirm_action(get_string('schooldeleteconfirm', 'local_eventreg', format_string($school->name)));
        $table->data[] = [
            s($school->name),
            s($school->street),
            s($school->postcode),
            s($school->city),
            s($school->schoolnumber),
            $OUTPUT->render($deletebutton),
        ];
    }
    echo html_writer::table($table);
} else {
    echo $OUTPUT->notification(get_string('noschools', 'local_eventreg'), 'info');
}

echo $OUTPUT->heading(get_string('schoolimport', 'local_eventreg'), 3);
$form->display();
echo $OUTPUT->footer();
