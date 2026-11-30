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
 * Downloads the certificate of attendance as PDF.
 *
 * Participants issue their certificate with the first download, so the request needs a session
 * key. Organisers can download certificates that were already issued.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_eventreg\certificate\certificate_pdf;
use local_eventreg\certificate\issue_manager;
use local_eventreg\local\event_manager;

require(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);
$userid = optional_param('userid', 0, PARAM_INT);

$event = event_manager::get($id);
$course = get_course($event->courseid);
require_login($course, false);
$context = context_course::instance($course->id);
require_sesskey();

if (!$userid || $userid == $USER->id) {
    if (isguestuser() || !issue_manager::can_receive($event, (int) $USER->id)) {
        throw new moodle_exception('cert:notavailable', 'local_eventreg');
    }
    $user = $USER;
    $issue = issue_manager::issue($event, (int) $USER->id);
} else {
    require_capability('local/eventreg:manageregistrations', $context);
    $issue = issue_manager::get((int) $event->id, $userid);
    if (!$issue) {
        throw new moodle_exception('cert:error:noissue', 'local_eventreg');
    }
    $user = core_user::get_user($userid, '*', MUST_EXIST);
}

$pdf = certificate_pdf::build($event, $course, $user, $issue, $context);
send_file($pdf, certificate_pdf::filename($event, $user), 0, 0, true, true, 'application/pdf');
