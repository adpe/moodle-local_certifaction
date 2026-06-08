# Blockchain Certifaction [![Moodle Plugin CI](https://github.com/adpe/moodle-local_certifaction/actions/workflows/moodle-ci.yml/badge.svg)](https://github.com/adpe/moodle-local_certifaction/actions/workflows/moodle-ci.yml)

Makes assignment submission files tamper-proof by registering their digital
fingerprints on the blockchain through the
[Certifaction](https://certifaction.io) API.

When a student submits an assignment, the plugin uploads each PDF submission to
the Certifaction API, which returns a "digital original" (the document with an
embedded salt and claim key) whose fingerprint is signed and anchored on the
Ethereum blockchain. The plugin then replaces the stored submission with that
digital original and records its on-chain hash, so the file a teacher or student
downloads is the one that verifies. Teachers and students can later check,
directly from the submission page, that a file is authentic and has not been
altered.

Note that the submitted file content is sent to the Certifaction service
(`api.certifaction.io`) as part of registration; it does not stay solely within
Moodle.

## Features ##

* Automatically registers assignment submission files with Certifaction when a
  student submits (via the `assessable_submitted` event).
* Adds a per-file status badge (*Tamper-proof* / *Not registered*) next to each
  submitted file on the submission and grading pages.
* Provides an on-demand verification panel showing the registration status,
  issuer verification, blockchain anchoring state and revocation status.

## Requirements ##

* A Certifaction account and API key
  (<https://app.certifaction.io/settings/api-keys>).

## Installing via uploaded ZIP file ##

1. Log in to your Moodle site as an admin and go to _Site administration >
   Plugins > Install plugins_.
2. Upload the ZIP file with the plugin code. You should only be prompted to add
   extra details if your plugin type is not automatically detected.
3. Check the plugin validation report and finish the installation.

## Installing manually ##

The plugin can be also installed by putting the contents of this directory to

    {your/moodle/dirroot}/local/certifaction

Afterwards, log in to your Moodle site as an admin and go to _Site administration
> Notifications_ to complete the installation.

Alternatively, you can run

    $ php admin/cli/upgrade.php

to complete the installation from the command line.

## Configuration ##

Go to _Site administration > Plugins > Local plugins > Certifaction settings_
and:

1. Tick **Enable integration**.
2. Paste your Certifaction **API Key**.

The per-assignment **Make your documents tamper-proof on the blockchain**
setting (under the assignment submission settings) controls whether submissions
for a given assignment are registered.

## License ##

2026 Adrian Perez <me@adrianperez.me>

This program is free software: you can redistribute it and/or modify it under
the terms of the GNU General Public License as published by the Free Software
Foundation, either version 3 of the License, or (at your option) any later
version.

This program is distributed in the hope that it will be useful, but WITHOUT ANY
WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A
PARTICULAR PURPOSE.  See the GNU General Public License for more details.

You should have received a copy of the GNU General Public License along with
this program.  If not, see <http://www.gnu.org/licenses/>.
