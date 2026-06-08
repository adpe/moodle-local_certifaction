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
 * Library functions for local_certifaction.
 *
 * @package     local_certifaction
 * @copyright   2026 Adrian Perez <me@adrianperez.me>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_certifaction\utils;

/**
 * Inject the Certifaction settings into all assign module settings forms.
 *
 * @param moodleform $formwrapper The moodle quickforms wrapper object.
 * @param MoodleQuickForm $mform The actual form object (required to modify the form).
 */
function local_certifaction_coursemodule_standard_elements($formwrapper, $mform) {
    global $DB;

    if (!get_config('local_certifaction', 'certifactionenabled')) {
        return;
    }

    // Certifaction only applies to assignment submissions.
    $current = $formwrapper->get_current();
    if (empty($current->modulename) || $current->modulename !== 'assign') {
        return;
    }

    $name = get_string('certifactionsubmission', 'local_certifaction');

    $mform->addElement('header', 'certifcationsection', get_string('pluginname', 'local_certifaction'));
    $mform->addElement('selectyesno', 'certifactionsubmission', $name);
    $mform->addHelpButton('certifactionsubmission', 'certifactionsubmission', 'local_certifaction');

    // When editing an existing assignment, default to its saved value. New assignments fall back
    // to the site-wide admin default and lock that the assignment form applies for this field.
    if (
        ($cm = $formwrapper->get_coursemodule())
            && ($config = $DB->get_record(utils::ASSIGN_TABLE, ['cmid' => $cm->id]))
    ) {
        $mform->setDefault('certifactionsubmission', $config->enabled);
    }
}

/**
 * Hook to save Certifaction specific settings on an assign settings page.
 *
 * @param stdClass $data
 * @param stdClass $course
 */
function local_certifaction_coursemodule_edit_post_actions($data, $course) {
    global $DB, $USER;

    if (!get_config('local_certifaction', 'certifactionenabled')) {
        return $data;
    }

    if (!isset($data->certifactionsubmission)) {
        return $data;
    }

    $record = $DB->get_record(utils::ASSIGN_TABLE, ['cmid' => $data->coursemodule]);
    if (!$record) {
        $record = new stdClass();
        $record->cmid = $data->coursemodule;
        $record->enabled = $data->certifactionsubmission;
        $record->usermodified = $USER->id;
        $record->timecreated = $record->timemodified = time();

        $DB->insert_record(utils::ASSIGN_TABLE, $record);

        return $data;
    }

    if ((int) $record->enabled !== (int) $data->certifactionsubmission) {
        $record->enabled = $data->certifactionsubmission;
        $record->usermodified = $USER->id;
        $record->timemodified = time();

        $DB->update_record(utils::ASSIGN_TABLE, $record);
    }

    return $data;
}
