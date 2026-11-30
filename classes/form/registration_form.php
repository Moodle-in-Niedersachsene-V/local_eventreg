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
 * Registration for an event: note, invoice address for paid events and consents.
 *
 * Custom data: event (record), schools (options by id), privacyurl, termsurl.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class registration_form extends \moodleform {
    /**
     * Defines the form fields.
     *
     * @return void
     */
    protected function definition() {
        $mform = $this->_form;
        $event = $this->_customdata['event'];

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);

        $mform->addElement('header', 'personal', get_string('section:personal', 'local_eventreg'));
        $mform->addElement('static', 'username', get_string('fullname'), s($this->_customdata['fullname']));
        $mform->addElement('static', 'useremail', get_string('email'), s($this->_customdata['email']));
        $mform->addElement('text', 'institution', get_string('institution', 'local_eventreg'), ['size' => 60]);
        $mform->setType('institution', PARAM_TEXT);
        $mform->addRule('institution', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->setDefault('institution', $this->_customdata['institution']);
        $mform->addHelpButton('institution', 'institution', 'local_eventreg');
        $mform->addElement('text', 'note', get_string('note', 'local_eventreg'), ['size' => 60]);
        $mform->setType('note', PARAM_TEXT);
        $mform->addRule('note', null, 'maxlength', 255, 'client');
        $mform->addHelpButton('note', 'note', 'local_eventreg');

        if ($event->paid) {
            $mform->addElement('header', 'invoice', get_string('section:invoice', 'local_eventreg'));
            $mform->setExpanded('invoice');
            $mform->addElement('static', 'fee', get_string('price', 'local_eventreg'), s($this->_customdata['pricetext']));
            $types = [];
            foreach (['organisation', 'person'] as $type) {
                $label = get_string('recipient:' . $type, 'local_eventreg');
                $types[] = $mform->createElement('radio', 'recipienttype', '', $label, $type);
            }
            $mform->addGroup($types, 'recipienttypegroup', get_string('recipienttype', 'local_eventreg'), '<br>', false);
            $mform->addHelpButton('recipienttypegroup', 'recipienttype', 'local_eventreg');
            $mform->setDefault('recipienttype', 'organisation');

            $schools = $this->_customdata['schools'];
            if ($schools) {
                $mform->addElement('autocomplete', 'schoolid', get_string('school', 'local_eventreg'), [0 => ''] + $schools, [
                    'noselectionstring' => get_string('school_none', 'local_eventreg'),
                ]);
                $mform->setType('schoolid', PARAM_INT);
                $mform->addHelpButton('schoolid', 'school', 'local_eventreg');
                $mform->hideIf('schoolid', 'recipienttype', 'neq', 'organisation');
            }
            $mform->hideIf('institution', 'recipienttype', 'eq', 'organisation');
            if ($schools && $this->_customdata['schoolid']) {
                $mform->setDefault('schoolid', $this->_customdata['schoolid']);
            }
            $mform->addElement('text', 'organisation', get_string('organisation', 'local_eventreg'), ['size' => 60]);
            $mform->setType('organisation', PARAM_TEXT);
            $mform->setDefault('organisation', $this->_customdata['institution']);
            $mform->hideIf('organisation', 'recipienttype', 'neq', 'organisation');
            $mform->addElement('text', 'recipientname', get_string('recipientname', 'local_eventreg'), ['size' => 60]);
            $mform->setType('recipientname', PARAM_TEXT);
            $mform->setDefault('recipientname', $this->_customdata['fullname']);
            $mform->hideIf('recipientname', 'recipienttype', 'neq', 'person');
            $mform->addElement('text', 'street', get_string('street', 'local_eventreg'), ['size' => 60]);
            $mform->setType('street', PARAM_TEXT);
            $mform->addElement('text', 'postcode', get_string('postcode', 'local_eventreg'), ['size' => 8]);
            $mform->setType('postcode', PARAM_TEXT);
            $mform->addElement('text', 'city', get_string('city'), ['size' => 40]);
            $mform->setType('city', PARAM_TEXT);
            if ($schools) {
                // A school from the directory brings its own address.
                foreach (['organisation', 'street', 'postcode', 'city'] as $field) {
                    $mform->hideIf($field, 'schoolid', 'neq', 0);
                }
            }
            $mform->addElement('text', 'reference', get_string('reference', 'local_eventreg'), ['size' => 30]);
            $mform->setType('reference', PARAM_TEXT);
            $mform->addRule('reference', null, 'maxlength', 100, 'client');
            $mform->addHelpButton('reference', 'reference', 'local_eventreg');
            $mform->hideIf('reference', 'recipienttype', 'neq', 'organisation');
        }

        $mform->addElement('header', 'confirm', get_string('section:confirm', 'local_eventreg'));
        $mform->setExpanded('confirm');
        $privacy = $this->_customdata['privacyurl']
            ? \html_writer::link(
                $this->_customdata['privacyurl'],
                get_string('privacylink', 'local_eventreg'),
                ['target' => '_blank']
            )
            : get_string('privacylink', 'local_eventreg');
        $mform->addElement('advcheckbox', 'acceptprivacy', '', get_string('acceptprivacy', 'local_eventreg', $privacy));
        if ($this->_customdata['termsurl']) {
            $terms = \html_writer::link(
                $this->_customdata['termsurl'],
                get_string('termslink', 'local_eventreg'),
                ['target' => '_blank']
            );
            $mform->addElement('advcheckbox', 'acceptterms', '', get_string('acceptterms', 'local_eventreg', $terms));
        }

        $this->add_action_buttons(true, get_string($this->_customdata['full'] ? 'joinwaitlist' : 'registernow', 'local_eventreg'));
    }

    /**
     * Checks the invoice address and the consents.
     *
     * @param array $data Submitted data.
     * @param array $files Uploaded files.
     * @return array Errors by field.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $event = $this->_customdata['event'];
        if ($event->paid) {
            $type = $data['recipienttype'] ?? '';
            if (!in_array($type, ['organisation', 'person'], true)) {
                $errors['recipienttypegroup'] = get_string('required');
            }
            $fromdirectory = $type === 'organisation' && !empty($data['schoolid']);
            $required = $fromdirectory ? [] : ['street', 'postcode', 'city'];
            $required[] = $type === 'person' ? 'recipientname' : ($fromdirectory ? null : 'organisation');
            foreach (array_filter($required) as $field) {
                if (trim($data[$field] ?? '') === '') {
                    $errors[$field] = get_string('required');
                }
            }
        }
        if (empty($data['acceptprivacy'])) {
            $errors['acceptprivacy'] = get_string('error:acceptprivacy', 'local_eventreg');
        }
        if ($this->_customdata['termsurl'] && empty($data['acceptterms'])) {
            $errors['acceptterms'] = get_string('error:acceptterms', 'local_eventreg');
        }
        return $errors;
    }
}
