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
 * External function and service definitions for local_certifaction.
 *
 * @package     local_certifaction
 * @copyright   2026 Adrian Perez <me@adrianperez.me>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_certifaction_get_submission_status' => [
        'classname' => 'local_certifaction\external\get_submission_status',
        'methodname' => 'execute',
        'description' => 'Returns the Certifaction blockchain status for each submitted file.',
        'type' => 'read',
        'ajax' => true,
    ],
    'local_certifaction_get_file_verification' => [
        'classname' => 'local_certifaction\external\get_file_verification',
        'methodname' => 'execute',
        'description' => 'Returns the Certifaction blockchain verification details for a single submission file.',
        'type' => 'read',
        'ajax' => true,
    ],
];
