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
 * Form to add a speaker of an event by the email address of an existing account.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class addspeaker_form extends \moodleform {
    /**
     * Defines the form fields.
     *
     * @return void
     */
    protected function definition() {
        $mform = $this->_form;

        $mform->addElement('hidden', 'courseid');
        $mform->setType('courseid', PARAM_INT);

        $mform->addElement('static', 'addspeakerintro', '', get_string('addspeaker_intro', 'local_eventreg'));
        $mform->addElement('text', 'email', get_string('email'), ['size' => 50]);
        $mform->setType('email', PARAM_RAW_TRIMMED);
        $mform->addRule('email', null, 'required', null, 'client');
        $mform->addHelpButton('email', 'addspeaker', 'local_eventreg');

        $mform->addElement('textarea', 'contributions', get_string('contributions', 'local_eventreg'), ['rows' => 4, 'cols' => 60]);
        $mform->setType('contributions', PARAM_TEXT);
        $mform->addRule('contributions', null, 'required', null, 'client');
        $mform->addHelpButton('contributions', 'contributions', 'local_eventreg');

        $this->add_action_buttons(true, get_string('addspeaker', 'local_eventreg'));
    }

    /**
     * Checks that exactly one active account has the given email address.
     *
     * @param array $data Submitted data.
     * @param array $files Uploaded files.
     * @return array Errors by field.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (!self::find_user((string) $data['email'])) {
            $errors['email'] = get_string('error:nouseremail', 'local_eventreg');
        }
        if (trim(\local_eventreg\local\registration_manager::clean_contributions((string) $data['contributions'])) === '') {
            $errors['contributions'] = get_string('required');
        }
        return $errors;
    }

    /**
     * Finds the single active, confirmed account with this email address.
     *
     * @param string $email Email address.
     * @return \stdClass|null User record or null if none or several exist.
     */
    public static function find_user(string $email): ?\stdClass {
        global $CFG, $DB;

        $email = trim($email);
        if ($email === '' || !validate_email($email)) {
            return null;
        }
        $select = $DB->sql_equal('email', ':email', false) . ' AND deleted = 0 AND suspended = 0 AND mnethostid = :host';
        $users = $DB->get_records_select('user', $select, ['email' => $email, 'host' => $CFG->mnet_localhost_id], 'id', 'id', 0, 2);
        if (count($users) !== 1) {
            return null;
        }
        $user = reset($users);
        return isguestuser((int) $user->id) ? null : $user;
    }
}
