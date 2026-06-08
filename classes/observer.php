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

use local_certifaction\utils;

/**
 * Event observer for local_certifaction.
 *
 * @package     local_certifaction
 * @copyright   2026 Adrian Perez <me@adrianperez.me>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class local_certifaction_observer {
    /**
     * Register the submitted assignment files when a submission is made.
     *
     * @param \mod_assign\event\assessable_submitted $event The submission event.
     */
    public static function assignsubmission_submitted(\mod_assign\event\assessable_submitted $event) {
        if (!get_config('local_certifaction', 'certifactionenabled')) {
            return;
        }

        (new utils())->event_handler($event);
    }
}
