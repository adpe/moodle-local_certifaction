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
 * Plugin strings are defined here.
 *
 * @package     local_certifaction
 * @category    string
 * @copyright   2026 Adrian Perez <me@adrianperez.me>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['anchoringnote'] = 'This document is currently being anchored on the Ethereum blockchain. This may take from a few minutes to several hours. You do not need to wait for this to finish. The document is already valid and can be used immediately.';
$string['certifactionapikey'] = 'API Key';
$string['certifactionapikey_desc'] = 'Please set the API key from <a href="https://app.certifaction.io/settings/api-keys" target="_blank">Certification.io</a>.';
$string['certifactionenabled'] = 'Enable integration';
$string['certifactionsettings'] = 'Certifaction settings';
$string['certifactionsubmission'] = 'Make your documents tamper-proof on the blockchain';
$string['certifactionsubmission_help'] = 'If enabled, the submitted files will be stored tamper-proof and protected against fraud by signing their digital fingerprints on the blockchain.';
$string['checkblockchainanchoring'] = 'Blockchain anchoring';
$string['checkissuerunverified'] = 'Unverified issuer';
$string['checkissuerverified'] = 'Verified issuer';
$string['checkrevoked'] = 'Revoked';
$string['checktamperproof'] = 'Tamper-proof certification';
$string['checkvalid'] = 'Valid (no revocation)';
$string['detailslabel'] = 'Details';
$string['headlineauthenticissuer'] = 'This document is authentic and from a verified issuer.';
$string['headlineinvalid'] = 'This document could not be verified.';
$string['headlinerevoked'] = 'This document has been revoked.';
$string['headlineunknown'] = 'No verification information is available for this document.';
$string['headlineunverifiedissuer'] = 'This document has been registered by an unverified issuer.';
$string['issuedatetime'] = 'Issue date & time';
$string['issuerlabel'] = 'Issuer';
$string['pluginname'] = 'Certifaction';
$string['privacy:metadata:certifaction_api'] = 'Submission files are sent to the Certifaction service so they can be registered (made tamper-proof) on the blockchain.';
$string['privacy:metadata:certifaction_api:file'] = 'The content of the submitted file, sent to Certifaction to be signed and anchored on the blockchain.';
$string['privacy:metadata:certifaction_api:filename'] = 'The name of the submitted file.';
$string['privacy:metadata:certifaction_api:language'] = 'The current language, sent so Certifaction can localise the registration.';
$string['privacy:metadata:local_certifaction_assign'] = 'Per-assignment configuration of the Certifaction integration.';
$string['privacy:metadata:local_certifaction_assign:enabled'] = 'Whether Certifaction registration is enabled for the assignment.';
$string['privacy:metadata:local_certifaction_assign:timecreated'] = 'The time the setting was created.';
$string['privacy:metadata:local_certifaction_assign:timemodified'] = 'The time the setting was last modified.';
$string['privacy:metadata:local_certifaction_assign:usermodified'] = 'The user who last changed the setting.';
$string['privacy:metadata:local_certifaction_files'] = 'Information about each submission file registered on the blockchain.';
$string['privacy:metadata:local_certifaction_files:contenthash'] = 'The content hash of the registered digital original file.';
$string['privacy:metadata:local_certifaction_files:hash'] = 'The on-chain hash anchored on the blockchain for the file.';
$string['privacy:metadata:local_certifaction_files:submissionid'] = 'The submission the registered file belongs to.';
$string['privacy:metadata:local_certifaction_files:timecreated'] = 'The time the file was registered.';
$string['privacy:metadata:local_certifaction_files:timemodified'] = 'The time the registration was last modified.';
$string['privacy:metadata:local_certifaction_files:usermodified'] = 'The user who registered the file.';
$string['registerfailed'] = 'Certifaction did not return a valid document, so the file was not registered. Enable developer debugging to see the API response.';
$string['statuscertified'] = 'Tamper-proof';
$string['statuspending'] = 'Not registered';
$string['verificationunavailable'] = 'This document is not registered with Certifaction yet.';
