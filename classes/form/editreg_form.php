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
 * Form for organisers to correct the invoice address and note of a registration.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class editreg_form extends \moodleform {
    /**
     * Defines the form fields.
     *
     * @return void
     */
    protected function definition() {
        $mform = $this->_form;
        $event = $this->_customdata['event'];

        $mform->addElement('hidden', 'courseid');
        $mform->setType('courseid', PARAM_INT);
        $mform->addElement('hidden', 'userid');
        $mform->setType('userid', PARAM_INT);

        $mform->addElement('static', 'username', get_string('fullname'), s($this->_customdata['fullname']));
        $mform->addElement('text', 'note', get_string('note', 'local_eventreg'), ['size' => 60]);
        $mform->setType('note', PARAM_TEXT);
        $mform->addRule('note', null, 'maxlength', 255, 'client');

        $roles = [];
        foreach (
            [\local_eventreg\local\registration_manager::ROLE_PARTICIPANT,
                \local_eventreg\local\registration_manager::ROLE_SPEAKER] as $role
        ) {
            $roles[$role] = get_string('role:' . $role, 'local_eventreg');
        }
        $mform->addElement('select', 'role', get_string('regrole', 'local_eventreg'), $roles);
        $mform->addHelpButton('role', 'regrole', 'local_eventreg');
        $mform->addElement('textarea', 'contributions', get_string('contributions', 'local_eventreg'), ['rows' => 4, 'cols' => 60]);
        $mform->setType('contributions', PARAM_TEXT);
        $mform->addHelpButton('contributions', 'contributions', 'local_eventreg');
        $mform->hideIf('contributions', 'role', 'neq', \local_eventreg\local\registration_manager::ROLE_SPEAKER);

        if ($event->paid) {
            $mform->addElement('header', 'invoice', get_string('section:invoice', 'local_eventreg'));
            $mform->setExpanded('invoice');
            $types = [];
            foreach (['organisation', 'person'] as $type) {
                $label = get_string('recipient:' . $type, 'local_eventreg');
                $types[] = $mform->createElement('radio', 'recipienttype', '', $label, $type);
            }
            $mform->addGroup($types, 'recipienttypegroup', get_string('recipienttype', 'local_eventreg'), '<br>', false);
            foreach (['organisation', 'recipientname', 'street'] as $field) {
                $mform->addElement('text', $field, get_string($field, 'local_eventreg'), ['size' => 60]);
                $mform->setType($field, PARAM_TEXT);
            }
            $mform->addElement('text', 'postcode', get_string('postcode', 'local_eventreg'), ['size' => 8]);
            $mform->setType('postcode', PARAM_TEXT);
            $mform->addElement('text', 'city', get_string('city'), ['size' => 40]);
            $mform->setType('city', PARAM_TEXT);
            $mform->addElement('text', 'reference', get_string('reference', 'local_eventreg'), ['size' => 30]);
            $mform->setType('reference', PARAM_TEXT);
            $mform->addRule('reference', null, 'maxlength', 100, 'client');
            $mform->addElement('static', 'addresshint', '', get_string('editregistration_hint', 'local_eventreg'));
        }
        $this->add_action_buttons();
    }
}
