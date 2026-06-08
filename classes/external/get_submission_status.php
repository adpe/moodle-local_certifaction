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

namespace local_certifaction\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_certifaction\utils;

/**
 * Returns the Certifaction blockchain status for each file of the current user's latest submission.
 *
 * @package     local_certifaction
 * @copyright   2026 Adrian Perez <me@adrianperez.me>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_submission_status extends external_api {
    /**
     * Describes the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'Course module id of the assignment'),
        ]);
    }

    /**
     * Returns the per-file blockchain status of the relevant submissions.
     *
     * Students see their own latest submission; users who can grade see every learner's
     * latest submission. Each file is keyed by its submission id (the file area item id)
     * so the same file name belonging to different learners can be told apart.
     *
     * @param int $cmid Course module id of the assignment.
     * @return array
     */
    public static function execute(int $cmid): array {
        global $DB, $USER;

        ['cmid' => $cmid] = self::validate_parameters(self::execute_parameters(), ['cmid' => $cmid]);

        $cm = get_coursemodule_from_id('assign', $cmid, 0, false, MUST_EXIST);
        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/assign:view', $context);

        $files = [];

        // Integration must be enabled globally and for this assignment.
        if (!get_config('local_certifaction', 'certifactionenabled')) {
            return ['files' => $files];
        }
        $enabled = $DB->get_record(utils::ASSIGN_TABLE, ['cmid' => $cm->id]);
        if (empty($enabled) || empty($enabled->enabled)) {
            return ['files' => $files];
        }

        // Graders see all latest submissions; everyone else only their own.
        if (has_capability('mod/assign:grade', $context)) {
            $submissions = $DB->get_records(
                'assign_submission',
                ['assignment' => $cm->instance, 'latest' => 1]
            );
        } else {
            $submissions = $DB->get_records(
                'assign_submission',
                ['assignment' => $cm->instance, 'userid' => $USER->id, 'latest' => 1]
            );
        }
        if (!$submissions) {
            return ['files' => $files];
        }

        // Fetch the per-file records for all of those submissions in one query and index them
        // by "submissionid|contenthash" for quick lookup.
        [$insql, $params] = $DB->get_in_or_equal(array_keys($submissions));
        $hashrecords = $DB->get_records_select(utils::FILES_TABLE, "submissionid $insql", $params);
        $certified = [];
        foreach ($hashrecords as $hashrecord) {
            $certified[$hashrecord->submissionid . '|' . $hashrecord->contenthash] = true;
        }

        $fs = get_file_storage();
        foreach ($submissions as $submission) {
            $areafiles = $fs->get_area_files(
                $context->id,
                'assignsubmission_file',
                utils::FILE_FILEAREA,
                $submission->id,
                'id',
                false
            );
            foreach ($areafiles as $file) {
                $files[] = [
                    'itemid' => (int) $submission->id,
                    'filename' => $file->get_filename(),
                    'certified' => isset($certified[$submission->id . '|' . $file->get_contenthash()]),
                ];
            }
        }

        return ['files' => $files];
    }

    /**
     * Describes the return value.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'files' => new external_multiple_structure(
                new external_single_structure([
                    'itemid' => new external_value(PARAM_INT, 'The submission id (file area item id)'),
                    'filename' => new external_value(PARAM_FILE, 'The submission file name'),
                    'certified' => new external_value(PARAM_BOOL, 'Whether the file is registered on the blockchain'),
                ])
            ),
        ]);
    }
}
