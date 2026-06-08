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

namespace local_certifaction;

use core\hook\output\after_standard_main_region_html_generation;

/**
 * Hook callbacks for local_certifaction.
 *
 * @package     local_certifaction
 * @copyright   2026 Adrian Perez <me@adrianperez.me>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * On the assignment view and grading pages, load the JavaScript that injects a
     * blockchain status badge next to each submitted file (plagiarism-score style).
     *
     * There is no server-side hook inside the assign submission file tree, so the
     * badge is added client-side via an AJAX call to the per-file status service.
     * This covers the student submission status page (mod-assign-view) and the
     * teacher's submissions table / grader (mod-assign-grading, mod-assign-grader).
     *
     * @param after_standard_main_region_html_generation $hook
     */
    public static function add_submission_status(after_standard_main_region_html_generation $hook): void {
        global $PAGE, $DB;

        // Only on the assignment view and grading pages.
        if (!in_array($PAGE->pagetype, ['mod-assign-view', 'mod-assign-grading', 'mod-assign-grader'], true)) {
            return;
        }

        // Only when the integration is enabled globally.
        if (!get_config('local_certifaction', 'certifactionenabled')) {
            return;
        }

        $cm = $PAGE->cm;
        if (!$cm || $cm->modname !== 'assign') {
            return;
        }

        // Only when Certifaction is enabled for this assignment.
        $enabled = $DB->get_record(utils::ASSIGN_TABLE, ['cmid' => $cm->id]);
        if (empty($enabled) || empty($enabled->enabled)) {
            return;
        }

        $PAGE->requires->js_call_amd('local_certifaction/filestatus', 'init', [(int) $cm->id]);
    }
}
