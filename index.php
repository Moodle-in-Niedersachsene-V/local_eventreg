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
 * Overview of the events with registration.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// The overview may be public; the login check follows below depending on the settings.
// phpcs:ignore moodle.Files.RequireLogin.Missing
require_once(__DIR__ . '/../../config.php');

use local_eventreg\local\event_manager;
use local_eventreg\local\registration_manager;
use local_eventreg\output\event_card;

$filter = optional_param('filter', 'upcoming', PARAM_ALPHA);
if (!in_array($filter, ['upcoming', 'all', 'free', 'paid', 'mine'], true)) {
    $filter = 'upcoming';
}

// Visitors without account see the overview if it is public.
$visitor = \local_eventreg\local\signup::is_visitor();
if (!$visitor || !\local_eventreg\local\signup::public_overview()) {
    require_login(null, false);
    $visitor = false;
}
$context = context_system::instance();
if (!$visitor) {
    require_capability('local/eventreg:register', $context);
} else if ($filter === 'mine') {
    $filter = 'upcoming';
}

$url = new moodle_url('/local/eventreg/index.php', $filter === 'upcoming' ? [] : ['filter' => $filter]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('events', 'local_eventreg'));
$PAGE->set_heading(get_string('events', 'local_eventreg'));

$now = time();
$today = usergetmidnight($now);
$userid = $visitor ? 0 : (int) $USER->id;
$events = [];
// The filter "mine" also lists events hidden from the overview, e.g. taken over from the former plugins.
foreach (event_manager::get_all($filter !== 'mine') as $event) {
    if (empty($event->coursefound)) {
        continue;
    }
    $own = $userid ? registration_manager::get((int) $event->id, $userid) : null;
    $mine = $own && $own->status !== registration_manager::STATUS_CANCELLED;
    if (!$event->visible && !$mine) {
        continue;
    }
    $past = $event->eventstart && max($event->eventstart, $event->eventend) < $today;
    $show = match ($filter) {
        'upcoming' => !$past,
        'free' => !$past && !$event->paid,
        'paid' => !$past && $event->paid,
        'mine' => $mine,
        default => true,
    };
    if ($show) {
        $events[] = event_card::export($event, $userid, $now);
    }
}

$filters = [];
foreach ($visitor ? ['upcoming', 'free', 'paid', 'all'] : ['upcoming', 'free', 'paid', 'mine', 'all'] as $key) {
    $filters[] = [
        'label' => get_string('filter:' . $key, 'local_eventreg'),
        'url' => (new moodle_url('/local/eventreg/index.php', $key === 'upcoming' ? [] : ['filter' => $key]))->out(false),
        'active' => $key === $filter,
    ];
}

echo $OUTPUT->header();
if (has_capability('local/eventreg:manageevents', $context)) {
    echo html_writer::div(
        html_writer::link(
            new moodle_url('/local/eventreg/manage.php'),
            get_string('manageevents', 'local_eventreg'),
            ['class' => 'btn btn-secondary']
        ),
        'mb-3 text-end'
    );
}
echo $OUTPUT->render_from_template('local_eventreg/overview', [
    'filters' => $filters,
    'events' => $events,
    'hasevents' => !empty($events),
]);
echo $OUTPUT->footer();
