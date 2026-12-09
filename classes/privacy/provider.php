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

namespace local_emaillog\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy API (GDPR / LGPD).
 *
 * @package    local_emaillog
 * @copyright  2026
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
        \core_privacy\local\metadata\provider,
        \core_privacy\local\request\plugin\provider,
        \core_privacy\local\request\core_userlist_provider {

    /**
     * Stored data.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_emaillog', [
            'userid' => 'privacy:metadata:local_emaillog:userid',
            'toemail' => 'privacy:metadata:local_emaillog:toemail',
            'subject' => 'privacy:metadata:local_emaillog:subject',
            'bodytext' => 'privacy:metadata:local_emaillog:bodytext',
            'bodyhtml' => 'privacy:metadata:local_emaillog:bodyhtml',
            'status' => 'privacy:metadata:local_emaillog:status',
            'errormessage' => 'privacy:metadata:local_emaillog:errormessage',
            'timecreated' => 'privacy:metadata:local_emaillog:timecreated',
        ], 'privacy:metadata:local_emaillog');
        return $collection;
    }

    /**
     * Contexts with data of the user (always the system context).
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        global $DB;
        $contextlist = new contextlist();
        if ($DB->record_exists('local_emaillog', ['userid' => $userid])) {
            $contextlist->add_system_context();
        }
        return $contextlist;
    }

    /**
     * Users with data in the context.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist) {
        if (!$userlist->get_context() instanceof \context_system) {
            return;
        }
        $userlist->add_from_sql('userid', 'SELECT userid FROM {local_emaillog} WHERE userid > 0', []);
    }

    /**
     * Exports the emails sent to the user.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof \context_system) {
                continue;
            }
            $rows = $DB->get_records('local_emaillog', ['userid' => $userid], 'timecreated ASC',
                'id, toemail, subject, status, errormessage, timecreated');
            $emails = [];
            foreach ($rows as $row) {
                $emails[] = (object) [
                    'toemail' => $row->toemail,
                    'subject' => $row->subject,
                    'status' => $row->status ? 'sent' : 'failed',
                    'errormessage' => $row->errormessage,
                    'timecreated' => transform::datetime($row->timecreated),
                ];
            }
            writer::with_context($context)->export_data([get_string('pluginname', 'local_emaillog')],
                (object) ['emails' => $emails]);
        }
    }

    /**
     * Deletes everything in the context.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        if ($context instanceof \context_system) {
            $DB->delete_records('local_emaillog');
        }
    }

    /**
     * Deletes the data of one user.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof \context_system) {
                $DB->delete_records('local_emaillog', ['userid' => $contextlist->get_user()->id]);
            }
        }
    }

    /**
     * Deletes the data of several users.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;
        if (!$userlist->get_context() instanceof \context_system) {
            return;
        }
        $userids = $userlist->get_userids();
        if ($userids) {
            [$insql, $params] = $DB->get_in_or_equal($userids);
            $DB->delete_records_select('local_emaillog', "userid $insql", $params);
        }
    }
}
