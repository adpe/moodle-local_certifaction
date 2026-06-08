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
 * Privacy Subsystem implementation for local_certifaction.
 *
 * @package     local_certifaction
 * @copyright   2026 Adrian Perez <me@adrianperez.me>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_certifaction\privacy;

use context;
use context_module;
use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy Subsystem for local_certifaction.
 *
 * The plugin stores the blockchain registration of assignment submission files
 * (local_certifaction_files, keyed to a submission and therefore to its author)
 * and the per-assignment enable setting (local_certifaction_assign). It also
 * transmits submitted files to the Certifaction service during registration.
 *
 * @package     local_certifaction
 * @copyright   2026 Adrian Perez <me@adrianperez.me>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Returns metadata about this plugin's data.
     *
     * @param collection $collection The initialised collection to add items to.
     * @return collection A listing of user data stored through this system.
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_certifaction_files', [
            'submissionid' => 'privacy:metadata:local_certifaction_files:submissionid',
            'contenthash' => 'privacy:metadata:local_certifaction_files:contenthash',
            'hash' => 'privacy:metadata:local_certifaction_files:hash',
            'usermodified' => 'privacy:metadata:local_certifaction_files:usermodified',
            'timecreated' => 'privacy:metadata:local_certifaction_files:timecreated',
            'timemodified' => 'privacy:metadata:local_certifaction_files:timemodified',
        ], 'privacy:metadata:local_certifaction_files');

        $collection->add_database_table('local_certifaction_assign', [
            'enabled' => 'privacy:metadata:local_certifaction_assign:enabled',
            'usermodified' => 'privacy:metadata:local_certifaction_assign:usermodified',
            'timecreated' => 'privacy:metadata:local_certifaction_assign:timecreated',
            'timemodified' => 'privacy:metadata:local_certifaction_assign:timemodified',
        ], 'privacy:metadata:local_certifaction_assign');

        $collection->link_external_location('certifaction_api', [
            'file' => 'privacy:metadata:certifaction_api:file',
            'filename' => 'privacy:metadata:certifaction_api:filename',
            'language' => 'privacy:metadata:certifaction_api:language',
        ], 'privacy:metadata:certifaction_api');

        return $collection;
    }

    /**
     * Get the list of contexts that contain user information for the specified user.
     *
     * @param int $userid The user to search.
     * @return contextlist The contexts in which data is held for the user.
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();

        // Registered files for submissions the user authored, or that the user registered.
        $sql = "SELECT ctx.id
                  FROM {local_certifaction_files} cf
                  JOIN {assign_submission} sub ON sub.id = cf.submissionid
                  JOIN {modules} m ON m.name = 'assign'
                  JOIN {course_modules} cm ON cm.instance = sub.assignment AND cm.module = m.id
                  JOIN {context} ctx ON ctx.instanceid = cm.id AND ctx.contextlevel = :modulelevel
                 WHERE sub.userid = :userid OR cf.usermodified = :usermodified";
        $contextlist->add_from_sql($sql, [
            'modulelevel' => CONTEXT_MODULE,
            'userid' => $userid,
            'usermodified' => $userid,
        ]);

        // Per-assignment setting the user configured.
        $sql = "SELECT ctx.id
                  FROM {local_certifaction_assign} ca
                  JOIN {context} ctx ON ctx.instanceid = ca.cmid AND ctx.contextlevel = :modulelevel
                 WHERE ca.usermodified = :userid";
        $contextlist->add_from_sql($sql, [
            'modulelevel' => CONTEXT_MODULE,
            'userid' => $userid,
        ]);

        return $contextlist;
    }

    /**
     * Get the list of users who have data within a context.
     *
     * @param userlist $userlist The userlist containing the list of users who have data in this context/plugin combination.
     */
    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();
        if (!$context instanceof context_module) {
            return;
        }

        // Authors of, and users who registered, files in this assignment.
        $sql = "SELECT sub.userid, cf.usermodified
                  FROM {local_certifaction_files} cf
                  JOIN {assign_submission} sub ON sub.id = cf.submissionid
                  JOIN {modules} m ON m.name = 'assign'
                  JOIN {course_modules} cm ON cm.instance = sub.assignment AND cm.module = m.id
                 WHERE cm.id = :cmid";
        $params = ['cmid' => $context->instanceid];
        $userlist->add_from_sql('userid', $sql, $params);
        $userlist->add_from_sql('usermodified', $sql, $params);

        // The user who configured the assignment setting.
        $sql = "SELECT ca.usermodified
                  FROM {local_certifaction_assign} ca
                 WHERE ca.cmid = :cmid";
        $userlist->add_from_sql('usermodified', $sql, ['cmid' => $context->instanceid]);
    }

    /**
     * Export all user data for the specified user, in the specified contexts.
     *
     * @param approved_contextlist $contextlist The approved contexts to export information for.
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;

        $user = $contextlist->get_user();
        $subcontext = [get_string('pluginname', 'local_certifaction')];

        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof context_module) {
                continue;
            }
            $cmid = $context->instanceid;
            $assignid = $DB->get_field('course_modules', 'instance', ['id' => $cmid], MUST_EXIST);

            // The user's registered submission files.
            $sql = "SELECT cf.id, cf.submissionid, cf.contenthash, cf.hash, cf.usermodified,
                           cf.timecreated, cf.timemodified
                      FROM {local_certifaction_files} cf
                      JOIN {assign_submission} sub ON sub.id = cf.submissionid
                     WHERE sub.assignment = :assignid AND (sub.userid = :userid OR cf.usermodified = :usermodified)
                  ORDER BY cf.id";
            $records = $DB->get_records_sql($sql, [
                'assignid' => $assignid,
                'userid' => $user->id,
                'usermodified' => $user->id,
            ]);

            $data = [];
            if ($records) {
                $data['files'] = array_values(array_map(function ($record) {
                    return (object) [
                        'submissionid' => $record->submissionid,
                        'contenthash' => $record->contenthash,
                        'hash' => $record->hash,
                        'timecreated' => transform::datetime($record->timecreated),
                        'timemodified' => transform::datetime($record->timemodified),
                    ];
                }, $records));
            }

            // The per-assignment setting, if this user configured it.
            $setting = $DB->get_record('local_certifaction_assign', ['cmid' => $cmid, 'usermodified' => $user->id]);
            if ($setting) {
                $data['setting'] = (object) [
                    'enabled' => transform::yesno($setting->enabled),
                    'timecreated' => transform::datetime($setting->timecreated),
                    'timemodified' => transform::datetime($setting->timemodified),
                ];
            }

            if ($data) {
                writer::with_context($context)->export_data($subcontext, (object) $data);
            }
        }
    }

    /**
     * Delete all data for all users in the specified context.
     *
     * @param context $context The specific context to delete data for.
     */
    public static function delete_data_for_all_users_in_context(context $context): void {
        global $DB;

        if (!$context instanceof context_module) {
            return;
        }
        $cmid = $context->instanceid;
        $assignid = $DB->get_field('course_modules', 'instance', ['id' => $cmid]);
        if ($assignid) {
            $DB->delete_records_select(
                'local_certifaction_files',
                'submissionid IN (SELECT id FROM {assign_submission} WHERE assignment = :assignid)',
                ['assignid' => $assignid]
            );
        }
        $DB->delete_records('local_certifaction_assign', ['cmid' => $cmid]);
    }

    /**
     * Delete all user data for the specified user, in the specified contexts.
     *
     * Only the user's blockchain file registrations are removed. The per-assignment
     * enable setting is course configuration shared by all participants and is not
     * erased on an individual user request.
     *
     * @param approved_contextlist $contextlist The approved contexts and user to delete information for.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;

        $userid = $contextlist->get_user()->id;

        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof context_module) {
                continue;
            }
            $assignid = $DB->get_field('course_modules', 'instance', ['id' => $context->instanceid]);
            if (!$assignid) {
                continue;
            }
            $DB->delete_records_select(
                'local_certifaction_files',
                'submissionid IN (SELECT id FROM {assign_submission} WHERE assignment = :assignid AND userid = :userid)
                     OR (usermodified = :usermodified
                         AND submissionid IN (SELECT id FROM {assign_submission} WHERE assignment = :assignid2))',
                [
                    'assignid' => $assignid,
                    'userid' => $userid,
                    'usermodified' => $userid,
                    'assignid2' => $assignid,
                ]
            );
        }
    }

    /**
     * Delete multiple users within a single context.
     *
     * @param approved_userlist $userlist The approved context and user information to delete information for.
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        global $DB;

        $context = $userlist->get_context();
        if (!$context instanceof context_module) {
            return;
        }
        $assignid = $DB->get_field('course_modules', 'instance', ['id' => $context->instanceid]);
        if (!$assignid) {
            return;
        }

        $userids = $userlist->get_userids();
        if (!$userids) {
            return;
        }
        [$insql, $inparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'usr');
        [$insql2, $inparams2] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'mod');

        $select = "submissionid IN (
                       SELECT id FROM {assign_submission} WHERE assignment = :assignid AND userid $insql
                   )
                   OR (usermodified $insql2
                       AND submissionid IN (SELECT id FROM {assign_submission} WHERE assignment = :assignid2))";
        $params = array_merge(
            ['assignid' => $assignid, 'assignid2' => $assignid],
            $inparams,
            $inparams2
        );
        $DB->delete_records_select('local_certifaction_files', $select, $params);
    }
}
