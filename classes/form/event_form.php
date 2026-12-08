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
 * Settings of an event: course, registration, date, fee and linked activities.
 *
 * Custom data: event (record or null), courses (options for a new event), invoices and
 * certificates (activities of the course by course module id), roles (options).
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class event_form extends \moodleform {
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

        $mform->addElement('header', 'general', get_string('section:event', 'local_eventreg'));
        if ($event) {
            $mform->addElement('hidden', 'courseid');
            $mform->setType('courseid', PARAM_INT);
            $mform->addElement('static', 'coursename', get_string('course'), s($this->_customdata['coursename']));
        } else {
            $mform->addElement('autocomplete', 'courseid', get_string('course'), [0 => ''] + $this->_customdata['courses']);
            $mform->setType('courseid', PARAM_INT);
            $mform->addRule('courseid', null, 'required', null, 'client');
            $mform->addHelpButton('courseid', 'eventcourse', 'local_eventreg');
        }
        $mform->addElement('date_time_selector', 'eventstart', get_string('eventstart', 'local_eventreg'), ['optional' => true]);
        $mform->addHelpButton('eventstart', 'eventstart', 'local_eventreg');
        $mform->addElement('date_time_selector', 'eventend', get_string('eventend', 'local_eventreg'), ['optional' => true]);
        $mform->addHelpButton('eventend', 'eventend', 'local_eventreg');
        $mform->addElement('text', 'location', get_string('location', 'local_eventreg'), ['size' => 50]);
        $mform->setType('location', PARAM_TEXT);
        $mform->addRule('location', null, 'maxlength', 255, 'client');
        $mform->addHelpButton('location', 'location', 'local_eventreg');
        $mform->addElement('text', 'format', get_string('format', 'local_eventreg'), ['size' => 40]);
        $mform->setType('format', PARAM_TEXT);
        $mform->addRule('format', null, 'maxlength', 100, 'client');
        $mform->addHelpButton('format', 'format', 'local_eventreg');
        $mform->addElement(
            'advcheckbox',
            'visible',
            get_string('visible', 'local_eventreg'),
            get_string('visible_label', 'local_eventreg')
        );
        $mform->addHelpButton('visible', 'visible', 'local_eventreg');
        $mform->setDefault('visible', 1);

        $mform->addElement('header', 'registration', get_string('section:registration', 'local_eventreg'));
        $mform->addElement(
            'advcheckbox',
            'regopen',
            get_string('regopen', 'local_eventreg'),
            get_string('regopen_label', 'local_eventreg')
        );
        $mform->addHelpButton('regopen', 'regopen', 'local_eventreg');
        $mform->setDefault('regopen', 1);
        $mform->addElement('date_time_selector', 'regstart', get_string('regstart', 'local_eventreg'), ['optional' => true]);
        $mform->addHelpButton('regstart', 'regstart', 'local_eventreg');
        $mform->addElement('date_time_selector', 'regend', get_string('regend', 'local_eventreg'), ['optional' => true]);
        $mform->addHelpButton('regend', 'regend', 'local_eventreg');
        $mform->addElement('text', 'maxseats', get_string('maxseats', 'local_eventreg'), ['size' => 6]);
        $mform->setType('maxseats', PARAM_INT);
        $mform->addHelpButton('maxseats', 'maxseats', 'local_eventreg');
        $mform->addElement(
            'advcheckbox',
            'waitlist',
            get_string('waitlist', 'local_eventreg'),
            get_string('waitlist_label', 'local_eventreg')
        );
        $mform->addHelpButton('waitlist', 'waitlist', 'local_eventreg');
        $mform->setDefault('waitlist', 1);
        $mform->addElement('date_time_selector', 'unregend', get_string('unregend', 'local_eventreg'), ['optional' => true]);
        $mform->addHelpButton('unregend', 'unregend', 'local_eventreg');
        $mform->addElement('select', 'roleid', get_string('role'), $this->_customdata['roles']);
        $mform->addHelpButton('roleid', 'role', 'local_eventreg');

        $mform->addElement('header', 'costs', get_string('section:costs', 'local_eventreg'));
        $mform->addElement('advcheckbox', 'paid', get_string('paid', 'local_eventreg'), get_string('paid_label', 'local_eventreg'));
        $mform->addHelpButton('paid', 'paid', 'local_eventreg');
        $mform->addElement('float', 'price', get_string('price', 'local_eventreg'), ['size' => 8]);
        $mform->addHelpButton('price', 'price', 'local_eventreg');
        $mform->setDefault('price', 0);
        $mform->hideIf('price', 'paid', 'notchecked');

        $mform->addElement('text', 'itemtext', get_string('itemtext', 'local_eventreg'), ['size' => 60]);
        $mform->setType('itemtext', PARAM_TEXT);
        $mform->addRule('itemtext', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->setDefault('itemtext', get_string('invoiceitem', 'local_eventreg'));
        $mform->addHelpButton('itemtext', 'itemtext', 'local_eventreg');
        $mform->hideIf('itemtext', 'paid', 'notchecked');
        $mform->addElement(
            'static',
            'invoicedate',
            get_string('invoicedate', 'local_eventreg'),
            s($this->date_text('invoicedate_desc'))
        );
        $mform->hideIf('invoicedate', 'paid', 'notchecked');
        $mform->addElement('text', 'paymentdays', get_string('paymentdays', 'local_eventreg'), ['size' => 4]);
        $mform->setType('paymentdays', PARAM_INT);
        $mform->setDefault('paymentdays', 14);
        $mform->addHelpButton('paymentdays', 'paymentdays', 'local_eventreg');
        $mform->hideIf('paymentdays', 'paid', 'notchecked');
        if (!$this->_customdata['issuercomplete']) {
            $mform->addElement('static', 'issuermissing', '', get_string('issuermissing', 'local_eventreg'));
            $mform->hideIf('issuermissing', 'paid', 'notchecked');
        }

        $mform->addElement('header', 'certificate', get_string('section:certificate', 'local_eventreg'));
        $mform->addElement(
            'advcheckbox',
            'certenabled',
            get_string('certenabled', 'local_eventreg'),
            get_string('certenabled_label', 'local_eventreg')
        );
        $mform->setDefault('certenabled', 1);
        $mform->addHelpButton('certenabled', 'certenabled', 'local_eventreg');
        $mform->addElement('text', 'certtitle', get_string('certtitle', 'local_eventreg'), ['size' => 60]);
        $mform->setType('certtitle', PARAM_TEXT);
        $mform->addRule('certtitle', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->setDefault('certtitle', get_string('certtitle_default', 'local_eventreg'));
        $mform->addHelpButton('certtitle', 'certtitle', 'local_eventreg');
        $mform->hideIf('certtitle', 'certenabled', 'notchecked');
        $mform->addElement('static', 'certdate', get_string('certdate', 'local_eventreg'), s($this->date_text('certdate_desc')));
        $mform->hideIf('certdate', 'certenabled', 'notchecked');
        $mform->addElement('text', 'certscope', get_string('certscope', 'local_eventreg'), ['size' => 60]);
        $mform->setType('certscope', PARAM_TEXT);
        $mform->addRule('certscope', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->addHelpButton('certscope', 'certscope', 'local_eventreg');
        $mform->hideIf('certscope', 'certenabled', 'notchecked');
        $mform->addElement(
            'editor',
            'certtopicseditor',
            get_string('certtopics', 'local_eventreg'),
            ['rows' => 12],
            ['maxfiles' => 0, 'noclean' => false]
        );
        $mform->setType('certtopicseditor', PARAM_RAW);
        $mform->addHelpButton('certtopicseditor', 'certtopics', 'local_eventreg');
        $mform->hideIf('certtopicseditor', 'certenabled', 'notchecked');
        $mform->addElement('text', 'speakertitle', get_string('speakertitle', 'local_eventreg'), ['size' => 60]);
        $mform->setType('speakertitle', PARAM_TEXT);
        $mform->addRule('speakertitle', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->setDefault('speakertitle', get_string('speakertitle_default', 'local_eventreg'));
        $mform->addHelpButton('speakertitle', 'speakertitle', 'local_eventreg');
        $mform->hideIf('speakertitle', 'certenabled', 'notchecked');
        $mform->addElement(
            'advcheckbox',
            'certemail',
            get_string('certemail', 'local_eventreg'),
            get_string('certemail_label', 'local_eventreg')
        );
        $mform->addHelpButton('certemail', 'certemail', 'local_eventreg');
        $mform->hideIf('certemail', 'certenabled', 'notchecked');

        $this->add_action_buttons();
    }

    /**
     * Returns the hint that the date of the event is used, with the current date of a saved event.
     *
     * @param string $identifier String with the hint.
     * @return string Plain text.
     */
    private function date_text(string $identifier): string {
        $event = $this->_customdata['event'];
        $text = get_string($identifier, 'local_eventreg');
        if ($event && $event->eventstart) {
            $text .= ' ' . get_string('datecurrent', 'local_eventreg', \local_eventreg\output\event_card::date_only($event));
        }
        return $text;
    }

    /**
     * Checks the dates, the number of seats and the fee.
     *
     * @param array $data Submitted data.
     * @param array $files Uploaded files.
     * @return array Errors by field.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (empty($data['courseid'])) {
            $errors['courseid'] = get_string('required');
        } else if (empty($data['id'])) {
            if ((int) $data['courseid'] === SITEID) {
                $errors['courseid'] = get_string('error:sitecourse', 'local_eventreg');
            } else if (\local_eventreg\local\event_manager::get_by_course((int) $data['courseid'])) {
                $errors['courseid'] = get_string('error:courseinuse', 'local_eventreg');
            }
        }
        if (!empty($data['eventend']) && empty($data['eventstart'])) {
            $errors['eventstart'] = get_string('error:endwithoutstart', 'local_eventreg');
        } else if (!empty($data['eventend']) && $data['eventend'] < $data['eventstart']) {
            $errors['eventend'] = get_string('error:eventend', 'local_eventreg');
        }
        // Without a date there is nothing to put on invoice and certificate yet: announce only.
        if (!empty($data['regopen']) && empty($data['eventstart'])) {
            $errors['eventstart'] = get_string('error:opennodate', 'local_eventreg');
        }
        if (!empty($data['regstart']) && !empty($data['regend']) && $data['regend'] < $data['regstart']) {
            $errors['regend'] = get_string('error:regend', 'local_eventreg');
        }
        if ((int) ($data['maxseats'] ?? 0) < 0) {
            $errors['maxseats'] = get_string('error:maxseats', 'local_eventreg');
        }
        if (!empty($data['paid']) && (float) ($data['price'] ?? 0) <= 0) {
            $errors['price'] = get_string('error:price', 'local_eventreg');
        }
        if (!empty($data['paid']) && ((int) ($data['paymentdays'] ?? 0) < 0 || (int) ($data['paymentdays'] ?? 0) > 365)) {
            $errors['paymentdays'] = get_string('error:paymentdays', 'local_eventreg');
        }
        return $errors;
    }
}
