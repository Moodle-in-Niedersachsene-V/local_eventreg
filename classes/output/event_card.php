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

namespace local_eventreg\output;

use local_eventreg\local\event_manager;
use local_eventreg\local\registration_manager;
use stdClass;

/**
 * Data of an event as shown to participants: in the overview and on the registration page.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class event_card {
    /**
     * Returns the template data of an event for a user.
     *
     * @param stdClass $event Event record with course fields fullname and summary.
     * @param int $userid Viewing user.
     * @param int $now Time.
     * @return array Template data.
     */
    public static function export(stdClass $event, int $userid, int $now): array {
        $context = \context_course::instance($event->courseid);
        $registered = registration_manager::count_registered((int) $event->id);
        $waiting = count(registration_manager::waitlist((int) $event->id));
        $own = registration_manager::get((int) $event->id, $userid);
        $ownstatus = $own ? $own->status : '';
        $open = event_manager::is_open($event, $now);
        $active = in_array($ownstatus, ['registered', 'waitlist', 'pending', 'pendingwait'], true);
        $full = $event->maxseats && $registered >= $event->maxseats;

        if (!$event->maxseats) {
            $seats = get_string('seats:unlimited', 'local_eventreg', $registered);
        } else if ($full) {
            $seats = get_string('seats:full', 'local_eventreg', $waiting);
        } else {
            $seats = get_string('seats:free', 'local_eventreg', (object) [
                'free' => $event->maxseats - $registered,
                'max' => $event->maxseats,
            ]);
        }

        $url = new \moodle_url('/local/eventreg/register.php', ['id' => $event->id]);
        $dateformat = get_string('strftimedatefullshort', 'langconfig');
        $past = $event->eventstart && max($event->eventstart, $event->eventend) < $now;
        if ($open || $past) {
            $statustext = get_string('status:closed', 'local_eventreg');
        } else if ($event->regopen && $event->regstart > $now) {
            $statustext = get_string('status:opensat', 'local_eventreg', userdate($event->regstart, $dateformat));
        } else if (!$event->regopen) {
            $statustext = get_string('status:announced', 'local_eventreg');
        } else {
            $statustext = get_string('status:closed', 'local_eventreg');
        }
        return [
            'id' => (int) $event->id,
            'title' => format_string($event->fullname, true, ['context' => $context]),
            'format' => format_string($event->format, true, ['context' => $context]),
            'month' => $event->eventstart ? userdate($event->eventstart, '%b') : '',
            'day' => $event->eventstart ? userdate($event->eventstart, '%d') : '',
            'when' => self::when($event),
            'location' => format_string($event->location, true, ['context' => $context]),
            'seats' => $seats,
            'fill' => $event->maxseats ? min(100, (int) round(100 * $registered / $event->maxseats)) : 0,
            'hasbar' => (bool) $event->maxseats,
            'deadline' => $event->regend ? userdate($event->regend, get_string('strftimedatefullshort', 'langconfig')) : '',
            'price' => self::price($event),
            'paid' => (bool) $event->paid,
            'url' => $url->out(false),
            'courseurl' => (new \moodle_url('/course/view.php', ['id' => $event->courseid]))->out(false),
            'canregister' => $open && !$full && !$active,
            'canwaitlist' => $open && $full && $event->waitlist && !$active,
            'isregistered' => $ownstatus === registration_manager::STATUS_REGISTERED,
            'iswaiting' => $ownstatus === registration_manager::STATUS_WAITLIST,
            'position' => $ownstatus === registration_manager::STATUS_WAITLIST ? registration_manager::waitlist_position($own) : 0,
            'isclosed' => !$open && !$active,
            'statustext' => $statustext,
            'upcomingreg' => !$open && !$past && (!$event->regopen || $event->regstart > $now),
            'isfullclosed' => $open && $full && !$event->waitlist && !$active,
        ];
    }

    /**
     * Returns date and time of the event as one line.
     *
     * @param stdClass $event Event record.
     * @return string Date line.
     */
    public static function when(stdClass $event): string {
        if (!$event->eventstart) {
            return get_string('nodate', 'local_eventreg');
        }
        // A time of 0:00 means that only the day is known, as in events taken over from the former plugins.
        $withtime = userdate($event->eventstart, '%H%M') !== '0000'
            || ($event->eventend && userdate($event->eventend, '%H%M') !== '0000');
        $format = get_string($withtime ? 'strftimedaydatetime' : 'strftimedaydate', 'langconfig');
        $start = userdate($event->eventstart, $format);
        if (!$event->eventend) {
            return $start;
        }
        $sameday = userdate($event->eventstart, '%Y%m%d') === userdate($event->eventend, '%Y%m%d');
        if ($sameday && !$withtime) {
            return $start;
        }
        $end = userdate($event->eventend, $sameday ? get_string('strftimetime', 'langconfig') : $format);
        return $start . ' – ' . $end;
    }

    /**
     * Returns the day or the days of the event without times, as on the certificate.
     *
     * @param stdClass $event Event record.
     * @return string Date, for example 24.11.2026 or 24.11.2026 – 25.11.2026.
     */
    public static function date_only(stdClass $event): string {
        $format = get_string('strftimedatefullshort', 'langconfig');
        $start = userdate($event->eventstart, $format);
        if ($event->eventend && userdate($event->eventend, '%Y%m%d') !== userdate($event->eventstart, '%Y%m%d')) {
            return $start . ' – ' . userdate($event->eventend, $format);
        }
        return $start;
    }

    /**
     * Returns the fee as text.
     *
     * @param stdClass $event Event record.
     * @return string Fee or "free of charge".
     */
    public static function price(stdClass $event): string {
        if (!$event->paid) {
            return get_string('free', 'local_eventreg');
        }
        return format_float((float) $event->price, 2) . ' €';
    }
}
