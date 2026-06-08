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

use Certifaction\Api\File;
use Certifaction\Client;
use kornrunner\Keccak;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../vendor/autoload.php');

/**
 * Certifaction blockchain integration helpers.
 *
 * @package     local_certifaction
 * @copyright   2026 Adrian Perez <me@adrianperez.me>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class utils {
    /** @var string Per-assignment Certifaction setting table. */
    const ASSIGN_TABLE = 'local_certifaction_assign';

    /** @var string Per-file Certifaction registration table. */
    const FILES_TABLE = 'local_certifaction_files';

    /** @var string The assignsubmission_file file area (value of ASSIGNSUBMISSION_FILE_FILEAREA). */
    const FILE_FILEAREA = 'submission_files';

    /**
     * Register every file of a just-submitted assignment submission on the blockchain.
     *
     * @param \core\event\base $event The assessable_submitted event.
     */
    public function event_handler($event) {
        global $DB;

        if (!$event instanceof \mod_assign\event\assessable_submitted) {
            return;
        }

        $eventdata = $event->get_data();

        $cm = get_coursemodule_from_id('assign', $eventdata['contextinstanceid']);
        if (!$cm) {
            return;
        }

        // Only act when Certifaction is enabled for this particular assignment.
        $enabled = $DB->get_record(self::ASSIGN_TABLE, ['cmid' => $cm->id]);
        if (empty($enabled->enabled)) {
            return;
        }

        $apikey = get_config('local_certifaction', 'certifactionapikey');
        if (empty($apikey)) {
            debugging('local_certifaction: no API key configured, skipping registration.', DEBUG_DEVELOPER);
            return;
        }

        $submissionid = $eventdata['objectid'];
        $modulecontext = \context_module::instance($cm->id);

        $fs = get_file_storage();
        $files = $fs->get_area_files(
            $modulecontext->id,
            'assignsubmission_file',
            self::FILE_FILEAREA,
            $submissionid,
            'id',
            false
        );

        foreach ($files as $file) {
            // A failure for one file must not abort the submission nor block the others.
            try {
                $this->register_file($file, $submissionid, $modulecontext, $apikey);
            } catch (\Throwable $e) {
                debugging('local_certifaction: failed to register submission file "' .
                        $file->get_filename() . '": ' . $e->getMessage(), DEBUG_DEVELOPER);
            }
        }
    }

    /**
     * Register a single submission file on the blockchain.
     *
     * Certifaction's verifiable artifact is the "digital original" it returns from register
     * (the file with an embedded salt and claim key); only that file's hash is anchored
     * on-chain. We therefore replace the original submission file content with the digital
     * original, so the file a teacher/student downloads is the one that verifies. The new
     * content hash is recorded so the assignment pages can report it as tamper-proof.
     *
     * @param \stored_file $file The submitted file.
     * @param int $submissionid The assign_submission id (used as the file area item id).
     * @param \context $modulecontext The assignment module context.
     * @param string $apikey The Certifaction API key.
     */
    protected function register_file(\stored_file $file, int $submissionid, \context $modulecontext, string $apikey): void {
        global $DB, $USER;

        // This exact file content has already been registered, so there is nothing to do.
        // Each file has its own record (keyed by submission id + content hash) - we never merge
        // files together. Once registered, the file in the area is the digital original whose
        // hash is stored, so this also stops us re-registering it on a later resubmission.
        if (
            $DB->record_exists(
                self::FILES_TABLE,
                ['submissionid' => $submissionid, 'contenthash' => $file->get_contenthash()]
            )
        ) {
            return;
        }

        // Certifaction only processes PDFs. Check the magic bytes (not the extension) so
        // we skip non-PDF submissions and fake .pdf files instead of hitting the API.
        if (strncmp($file->get_content(), '%PDF', 4) !== 0) {
            return;
        }

        // The Client authenticates via the Authorization header built from the API key.
        $client = new Client('https://api.certifaction.io', $apikey);
        $blockchain = new File($client);

        $lang = strtok(current_language(), '_');
        $saltedfile = $blockchain->register($file->get_content(), $lang, $file->get_filename(), 'register');

        // The endpoint must return the digital original (a PDF). Anything else (an error body,
        // JSON, an empty response) means the registration failed. Log the raw response so the
        // cause (e.g. wrong auth header or an unexpected response shape) is visible, then fail
        // loudly instead of storing a hash computed from junk that will never validate.
        if (!is_string($saltedfile) || strncmp($saltedfile, '%PDF', 4) !== 0) {
            debugging('local_certifaction: unexpected register response (expected a PDF document): '
                    . shorten_text((string) $saltedfile, 500, true), DEBUG_DEVELOPER);
            throw new \moodle_exception('registerfailed', 'local_certifaction');
        }

        // Replace the submission file content with the digital original, preserving its
        // identity (same area, item, path, name and ownership) so it stays the submission.
        $fileinfo = [
            'contextid' => $file->get_contextid(),
            'component' => $file->get_component(),
            'filearea' => $file->get_filearea(),
            'itemid' => $file->get_itemid(),
            'filepath' => $file->get_filepath(),
            'filename' => $file->get_filename(),
            'userid' => $file->get_userid(),
            'author' => $file->get_author(),
            'license' => $file->get_license(),
            'source' => $file->get_source(),
            'sortorder' => $file->get_sortorder(),
            'timecreated' => $file->get_timecreated(),
            'timemodified' => $file->get_timemodified(),
        ];

        $fs = get_file_storage();
        $file->delete();
        $newfile = $fs->create_file_from_string($fileinfo, $saltedfile);

        // Store this file's on-chain hash in its own record, keyed by submission id and the
        // digital original's content hash. One record per uploaded file; nothing is merged.
        $record = new \stdClass();
        $record->submissionid = $submissionid;
        $record->contenthash = $newfile->get_contenthash();
        $record->hash = '0x' . Keccak::hash($saltedfile, 256);
        $record->usermodified = $USER->id;
        $record->timecreated = $record->timemodified = time();
        $DB->insert_record(self::FILES_TABLE, $record);
    }

    /**
     * Look up the blockchain verification details for a single on-chain hash.
     *
     * @param string $hash The on-chain (0x...) hash to verify.
     * @param string $apikey The Certifaction API key.
     * @return mixed The decoded verify response (may throw on transport errors).
     */
    public function verify_hash(string $hash, string $apikey) {
        $client = new Client('https://api.certifaction.io', $apikey);
        $blockchain = new File($client);

        return $blockchain->verify($hash);
    }
}
