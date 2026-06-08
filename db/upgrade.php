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
 * Upgrade steps for local_certifaction.
 *
 * @package     local_certifaction
 * @copyright   2026 Adrian Perez <me@adrianperez.me>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Execute local_certifaction upgrade from the given old version.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_local_certifaction_upgrade($oldversion) {
    global $DB;

    $dbman = $DB->get_manager();

    if ($oldversion < 2026060707) {
        // Replace the overloaded "config" table with two purpose-built tables and start fresh.
        $oldtable = new xmldb_table('local_certifaction_config');
        if ($dbman->table_exists($oldtable)) {
            $dbman->drop_table($oldtable);
        }

        // Per-assignment setting.
        $assign = new xmldb_table('local_certifaction_assign');
        $assign->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $assign->add_field('cmid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $assign->add_field('enabled', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $assign->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $assign->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $assign->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $assign->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $assign->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
        $assign->add_index('uq_certifaction_assign_cmid', XMLDB_INDEX_UNIQUE, ['cmid']);
        if (!$dbman->table_exists($assign)) {
            $dbman->create_table($assign);
        }

        // Per-file registration.
        $files = new xmldb_table('local_certifaction_files');
        $files->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $files->add_field('submissionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $files->add_field('contenthash', XMLDB_TYPE_CHAR, '40', null, XMLDB_NOTNULL, null, null);
        $files->add_field('hash', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $files->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $files->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $files->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $files->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $files->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
        $files->add_index('uq_certifaction_files', XMLDB_INDEX_UNIQUE, ['submissionid', 'contenthash']);
        if (!$dbman->table_exists($files)) {
            $dbman->create_table($files);
        }

        upgrade_plugin_savepoint(true, 2026060707, 'local', 'certifaction');
    }

    return true;
}
