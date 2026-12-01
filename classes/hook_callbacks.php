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

namespace local_eventreg;

/**
 * Hook callbacks of local_eventreg.
 *
 * @package    local_eventreg
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * Adds "Events" to the primary navigation, if switched on in the settings.
     *
     * @param \core\hook\navigation\primary_extend $hook Hook.
     * @return void
     */
    public static function primary_extend(\core\hook\navigation\primary_extend $hook): void {
        if (!get_config('local_eventreg', 'primarynav')) {
            return;
        }
        if (\local_eventreg\local\signup::is_visitor() && !\local_eventreg\local\signup::public_overview()) {
            return;
        }
        $hook->get_primaryview()->add(
            get_string('events', 'local_eventreg'),
            new \moodle_url('/local/eventreg/index.php'),
            \navigation_node::TYPE_CUSTOM,
            null,
            'local_eventreg'
        );
    }
}
