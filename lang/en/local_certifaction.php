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
$string['registerfailed'] = 'Certifaction did not return a valid document, so the file was not registered. Enable developer debugging to see the API response.';
$string['statuscertified'] = 'Tamper-proof';
$string['statuspending'] = 'Not registered';
$string['verificationunavailable'] = 'This document is not registered with Certifaction yet.';
