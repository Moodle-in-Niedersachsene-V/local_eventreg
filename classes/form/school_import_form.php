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

namespace local_eventreg\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Import of the directory of schools from a CSV file.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class school_import_form extends \moodleform {
    /**
     * Defines the form fields.
     *
     * @return void
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('filepicker', 'schoolfile', get_string('schoolfile', 'local_eventreg'), null, [
            'accepted_types' => ['.csv', '.txt'],
            'maxbytes' => 5 * 1024 * 1024,
        ]);
        $mform->addRule('schoolfile', null, 'required', null, 'client');
        $mform->addHelpButton('schoolfile', 'schoolfile', 'local_eventreg');
        $mform->addElement(
            'advcheckbox',
            'replace',
            get_string('schoolreplace', 'local_eventreg'),
            get_string('schoolreplace_label', 'local_eventreg')
        );
        $mform->addHelpButton('replace', 'schoolreplace', 'local_eventreg');
        $this->add_action_buttons(false, get_string('import'));
    }
}
