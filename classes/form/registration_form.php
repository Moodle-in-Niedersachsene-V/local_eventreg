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
        self::add_event_fields($mform, $this->_customdata, '');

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
        $errors = array_merge($errors, self::validate_event_fields($data, $this->_customdata['event'], ''));
        if (empty($data['acceptprivacy'])) {
            $errors['acceptprivacy'] = get_string('error:acceptprivacy', 'local_eventreg');
        }
        if ($this->_customdata['termsurl'] && empty($data['acceptterms'])) {
            $errors['acceptterms'] = get_string('error:acceptterms', 'local_eventreg');
        }
        return $errors;
    }

    /**
     * Adds institution, note and, for events with a fee, the invoice address to a form.
     *
     * Used by this form and by the sign-up form of new accounts, where the prefix keeps the
     * names apart from the fields of the user profile.
     *
     * @param \MoodleQuickForm $mform Form.
     * @param array $options event, schools, schoolid, institution, fullname, pricetext.
     * @param string $prefix Prefix of the field names.
     * @return void
     */
    public static function add_event_fields(\MoodleQuickForm $mform, array $options, string $prefix): void {
        $event = $options['event'];
        $p = $prefix;

        $mform->addElement('text', $p . 'institution', get_string('institution', 'local_eventreg'), ['size' => 60]);
        $mform->setType($p . 'institution', PARAM_TEXT);
        $mform->addRule($p . 'institution', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->setDefault($p . 'institution', $options['institution']);
        $mform->addHelpButton($p . 'institution', 'institution', 'local_eventreg');
        $mform->addElement('text', $p . 'note', get_string('note', 'local_eventreg'), ['size' => 60]);
        $mform->setType($p . 'note', PARAM_TEXT);
        $mform->addRule($p . 'note', null, 'maxlength', 255, 'client');
        $mform->addHelpButton($p . 'note', 'note', 'local_eventreg');

        if (!$event->paid) {
            return;
        }
        $mform->addElement('header', $p . 'invoice', get_string('section:invoice', 'local_eventreg'));
        $mform->setExpanded($p . 'invoice');
        $mform->addElement('static', $p . 'fee', get_string('price', 'local_eventreg'), s($options['pricetext']));
        $types = [];
        foreach (['organisation', 'person'] as $type) {
            $label = get_string('recipient:' . $type, 'local_eventreg');
            $types[] = $mform->createElement('radio', $p . 'recipienttype', '', $label, $type);
        }
        $mform->addGroup($types, $p . 'recipienttypegroup', get_string('recipienttype', 'local_eventreg'), '<br>', false);
        $mform->addHelpButton($p . 'recipienttypegroup', 'recipienttype', 'local_eventreg');
        $mform->setDefault($p . 'recipienttype', 'organisation');

        $schools = $options['schools'];
        if ($schools) {
            $mform->addElement('autocomplete', $p . 'schoolid', get_string('school', 'local_eventreg'), [0 => ''] + $schools, [
                'noselectionstring' => get_string('school_none', 'local_eventreg'),
            ]);
            $mform->setType($p . 'schoolid', PARAM_INT);
            $mform->addHelpButton($p . 'schoolid', 'school', 'local_eventreg');
            $mform->hideIf($p . 'schoolid', $p . 'recipienttype', 'neq', 'organisation');
            if (!empty($options['schoolid'])) {
                $mform->setDefault($p . 'schoolid', $options['schoolid']);
            }
        }
        $mform->hideIf($p . 'institution', $p . 'recipienttype', 'eq', 'organisation');
        $mform->addElement('text', $p . 'organisation', get_string('organisation', 'local_eventreg'), ['size' => 60]);
        $mform->setType($p . 'organisation', PARAM_TEXT);
        $mform->setDefault($p . 'organisation', $options['institution']);
        $mform->hideIf($p . 'organisation', $p . 'recipienttype', 'neq', 'organisation');
        $mform->addElement('text', $p . 'recipientname', get_string('recipientname', 'local_eventreg'), ['size' => 60]);
        $mform->setType($p . 'recipientname', PARAM_TEXT);
        $mform->setDefault($p . 'recipientname', $options['fullname']);
        $mform->hideIf($p . 'recipientname', $p . 'recipienttype', 'neq', 'person');
        $mform->addElement('text', $p . 'street', get_string('street', 'local_eventreg'), ['size' => 60]);
        $mform->setType($p . 'street', PARAM_TEXT);
        $mform->addElement('text', $p . 'postcode', get_string('postcode', 'local_eventreg'), ['size' => 8]);
        $mform->setType($p . 'postcode', PARAM_TEXT);
        $mform->addElement('text', $p . 'city', get_string('city'), ['size' => 40]);
        $mform->setType($p . 'city', PARAM_TEXT);
        if ($schools) {
            // A school from the directory brings its own address.
            foreach (['organisation', 'street', 'postcode', 'city'] as $field) {
                $mform->hideIf($p . $field, $p . 'schoolid', 'neq', 0);
            }
        }
        $mform->addElement('text', $p . 'reference', get_string('reference', 'local_eventreg'), ['size' => 30]);
        $mform->setType($p . 'reference', PARAM_TEXT);
        $mform->addRule($p . 'reference', null, 'maxlength', 100, 'client');
        $mform->addHelpButton($p . 'reference', 'reference', 'local_eventreg');
        $mform->hideIf($p . 'reference', $p . 'recipienttype', 'neq', 'organisation');
    }

    /**
     * Checks the invoice address of the fields added by add_event_fields().
     *
     * @param array $data Submitted data.
     * @param \stdClass $event Event record.
     * @param string $prefix Prefix of the field names.
     * @return array Errors by field.
     */
    public static function validate_event_fields(array $data, \stdClass $event, string $prefix): array {
        $errors = [];
        if (!$event->paid) {
            return $errors;
        }
        $p = $prefix;
        $type = $data[$p . 'recipienttype'] ?? '';
        if (!in_array($type, ['organisation', 'person'], true)) {
            $errors[$p . 'recipienttypegroup'] = get_string('required');
        }
        $fromdirectory = $type === 'organisation' && !empty($data[$p . 'schoolid']);
        $required = $fromdirectory ? [] : ['street', 'postcode', 'city'];
        $required[] = $type === 'person' ? 'recipientname' : ($fromdirectory ? null : 'organisation');
        foreach (array_filter($required) as $field) {
            if (trim($data[$p . $field] ?? '') === '') {
                $errors[$p . $field] = get_string('required');
            }
        }
        return $errors;
    }

    /**
     * Returns the submitted event fields without prefix, with the address of a chosen school.
     *
     * @param \stdClass $data Submitted data.
     * @param \stdClass $event Event record.
     * @param string $prefix Prefix of the field names.
     * @return \stdClass institution, note, recipienttype, organisation, recipientname, street, postcode, city, reference.
     */
    public static function event_data(\stdClass $data, \stdClass $event, string $prefix): \stdClass {
        $result = new \stdClass();
        foreach (
            ['institution', 'note', 'recipienttype', 'organisation', 'recipientname', 'street', 'postcode', 'city',
                'reference', 'schoolid'] as $field
        ) {
            $result->$field = $data->{$prefix . $field} ?? '';
        }
        if ($event->paid && $result->recipienttype === 'organisation' && !empty($result->schoolid)) {
            $school = \local_eventreg\local\school_directory::get((int) $result->schoolid);
            if ($school) {
                $result->organisation = $school->name;
                $result->street = $school->street;
                $result->postcode = $school->postcode;
                $result->city = $school->city;
            }
        }
        $institution = trim((string) $result->institution);
        if ($event->paid && $result->recipienttype === 'organisation') {
            $institution = trim((string) $result->organisation);
        }
        $result->institution = $institution;
        return $result;
    }
}
