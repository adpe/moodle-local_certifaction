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
use core_external\external_single_structure;
use core_external\external_value;
use local_certifaction\utils;

/**
 * Returns the Certifaction blockchain verification details for a single submission file.
 *
 * @package     local_certifaction
 * @copyright   2026 Adrian Perez <me@adrianperez.me>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_file_verification extends external_api {
    /**
     * Describes the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'Course module id of the assignment'),
            'itemid' => new external_value(PARAM_INT, 'The submission id (file area item id)'),
            'filename' => new external_value(PARAM_FILE, 'The submission file name'),
        ]);
    }

    /**
     * Verify a single file against the Certifaction blockchain and return the details.
     *
     * @param int $cmid Course module id of the assignment.
     * @param int $itemid The submission id.
     * @param string $filename The file name.
     * @return array
     */
    public static function execute(int $cmid, int $itemid, string $filename): array {
        global $DB, $USER;

        [
            'cmid' => $cmid,
            'itemid' => $itemid,
            'filename' => $filename,
        ] = self::validate_parameters(self::execute_parameters(), [
            'cmid' => $cmid,
            'itemid' => $itemid,
            'filename' => $filename,
        ]);

        $cm = get_coursemodule_from_id('assign', $cmid, 0, false, MUST_EXIST);
        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/assign:view', $context);

        $notfound = [
            'found' => false,
            'level' => 'danger',
            'levelsuccess' => false,
            'levelwarning' => false,
            'leveldanger' => true,
            'headline' => get_string('headlineunknown', 'local_certifaction'),
            'registered' => false,
            'issuerverified' => false,
            'anchored' => false,
            'anchoring' => false,
            'revoked' => false,
            'hasdate' => false,
            'registeredatformatted' => '',
            'hasissuer' => false,
            'issuertitle' => '',
        ];

        // The submission must belong to this assignment; non-graders may only verify their own.
        $submission = $DB->get_record(
            'assign_submission',
            ['id' => $itemid, 'assignment' => $cm->instance],
            '*',
            MUST_EXIST
        );
        if ($submission->userid != $USER->id && !has_capability('mod/assign:grade', $context)) {
            require_capability('mod/assign:grade', $context);
        }

        // Find the file and its stored on-chain hash.
        $fs = get_file_storage();
        $file = $fs->get_file(
            $context->id,
            'assignsubmission_file',
            utils::FILE_FILEAREA,
            $itemid,
            '/',
            $filename
        );
        if (!$file) {
            return $notfound;
        }

        $record = $DB->get_record(
            utils::FILES_TABLE,
            ['submissionid' => $itemid, 'contenthash' => $file->get_contenthash()]
        );
        if (!$record) {
            return $notfound;
        }

        $apikey = get_config('local_certifaction', 'certifactionapikey');
        if (empty($apikey)) {
            return $notfound;
        }

        try {
            $verify = (new utils())->verify_hash($record->hash, $apikey);
        } catch (\Throwable $e) {
            debugging('local_certifaction: verify failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return $notfound;
        }

        if (!is_object($verify)) {
            return $notfound;
        }

        $filedata = isset($verify->file) && is_object($verify->file) ? $verify->file : null;
        $status = $filedata && isset($filedata->status) ? (string) $filedata->status : '';

        $verified = !empty($verify->verified);
        $onblockchain = !empty($verify->on_blockchain);
        $revoked = !empty($verify->revoked) || $status === 'revoked';

        // The certification is tamper-proof when the API reports it verified. It is "anchored"
        // once the Ethereum transaction is confirmed (on_blockchain); until then it is still
        // being anchored (status "registering"), but already valid and usable.
        $registered = $verified;
        $anchored = $onblockchain;
        $anchoring = $verified && !$onblockchain && !$revoked;

        // Issuer details: prefer the (non-deprecated) events.issuer data, falling back to the
        // deprecated flat issuer_* fields. The latest register/certify event holds the issuer.
        $latestregister = null;
        $events = isset($verify->events) && is_array($verify->events) ? $verify->events : [];
        foreach ($events as $event) {
            if (empty($event->scope) || !in_array($event->scope, ['register', 'certify'], true)) {
                continue;
            }
            if ($latestregister === null || ($event->date ?? '') > ($latestregister->date ?? '')) {
                $latestregister = $event;
            }
        }

        $registeredat = 0;
        if ($latestregister !== null && isset($latestregister->issuer) && is_object($latestregister->issuer)) {
            $issuer = $latestregister->issuer;
            // A verified issuer carries a "verified_by" entity.
            $issuerverified = !empty($issuer->verified_by);
            $issuername = !empty($issuer->name) ? (string) $issuer->name
                    : (!empty($issuer->email) ? (string) $issuer->email : '');
            if (!empty($latestregister->date)) {
                $registeredat = strtotime($latestregister->date);
            }
        } else {
            $issuerverified = !empty($verify->issuer_verified);
            $issuername = isset($verify->issuer_title) ? (string) $verify->issuer_title : '';
            if ($issuername === '' && isset($verify->issuer_name)) {
                $issuername = (string) $verify->issuer_name;
            }
        }
        if ($registeredat === 0 && $filedata && isset($filedata->registered_at)) {
            $registeredat = strtotime($filedata->registered_at);
        }

        // Overall level and headline, mirroring the Certifaction verify widget.
        if (!$registered) {
            $level = 'danger';
            $headline = get_string('headlineinvalid', 'local_certifaction');
        } else if ($revoked) {
            $level = 'danger';
            $headline = get_string('headlinerevoked', 'local_certifaction');
        } else if ($issuerverified) {
            $level = 'success';
            $headline = get_string('headlineauthenticissuer', 'local_certifaction');
        } else {
            $level = 'warning';
            $headline = get_string('headlineunverifiedissuer', 'local_certifaction');
        }

        return [
            'found' => true,
            'level' => $level,
            'levelsuccess' => $level === 'success',
            'levelwarning' => $level === 'warning',
            'leveldanger' => $level === 'danger',
            'headline' => $headline,
            'registered' => $registered,
            'issuerverified' => $issuerverified,
            'anchored' => $anchored,
            'anchoring' => $anchoring,
            'revoked' => $revoked,
            'hasdate' => $registeredat > 0,
            'registeredatformatted' => $registeredat > 0
                    ? userdate($registeredat, get_string('strftimedatetimeaccurate', 'langconfig')) : '',
            'hasissuer' => $issuername !== '',
            'issuertitle' => $issuername,
        ];
    }

    /**
     * Describes the return value.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'found' => new external_value(PARAM_BOOL, 'Whether verification data is available'),
            'level' => new external_value(PARAM_ALPHA, 'Overall level: success, warning or danger'),
            'levelsuccess' => new external_value(PARAM_BOOL, 'Level is success'),
            'levelwarning' => new external_value(PARAM_BOOL, 'Level is warning'),
            'leveldanger' => new external_value(PARAM_BOOL, 'Level is danger'),
            'headline' => new external_value(PARAM_TEXT, 'The headline message'),
            'registered' => new external_value(PARAM_BOOL, 'Certification is registered'),
            'issuerverified' => new external_value(PARAM_BOOL, 'Issuer identity is verified'),
            'anchored' => new external_value(PARAM_BOOL, 'Confirmed (anchored) on the blockchain'),
            'anchoring' => new external_value(PARAM_BOOL, 'Currently being anchored on the blockchain'),
            'revoked' => new external_value(PARAM_BOOL, 'Certification has been revoked'),
            'hasdate' => new external_value(PARAM_BOOL, 'A registration date is available'),
            'registeredatformatted' => new external_value(PARAM_TEXT, 'Formatted registration date/time'),
            'hasissuer' => new external_value(PARAM_BOOL, 'An issuer title is available'),
            'issuertitle' => new external_value(PARAM_TEXT, 'The issuer title'),
        ]);
    }
}
