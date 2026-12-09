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

namespace local_emaillog\task;

use local_emaillog\logger;

/**
 * Warns site administrators when too many emails failed in a time window.
 *
 * @package    local_emaillog
 * @copyright  2026
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class check_failures extends \core\task\scheduled_task {

    /**
     * Task name.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task_checkfailures', 'local_emaillog');
    }

    /**
     * Counts recent failures and notifies admins once per window.
     */
    public function execute() {
        global $DB;

        $threshold = (int) get_config('local_emaillog', 'alertthreshold');
        if ($threshold <= 0) {
            return;
        }
        $minutes = max(5, (int) get_config('local_emaillog', 'alertwindow'));
        $window = $minutes * MINSECS;
        $now = time();
        $lastalert = (int) get_config('local_emaillog', 'lastalert');
        if ($lastalert && ($now - $lastalert) < $window) {
            return;
        }

        $since = $now - $window;
        $count = $DB->count_records_select('local_emaillog', 'status = ? AND timecreated >= ?',
            [logger::STATUS_FAILED, $since]);
        mtrace("local_emaillog: $count failures in the last $minutes minutes (threshold $threshold).");
        if ($count < $threshold) {
            return;
        }

        $last = $DB->get_records_select('local_emaillog', 'status = ? AND timecreated >= ?',
            [logger::STATUS_FAILED, $since], 'timecreated DESC', 'id, errormessage', 0, 1);
        $last = reset($last);
        $url = new \moodle_url('/local/emaillog/index.php',
            ['status' => 0, 'datefrom' => userdate($since, '%Y-%m-%d', 99, false)]);

        $a = (object) [
            'count' => $count,
            'minutes' => $minutes,
            'lasterror' => $last && $last->errormessage ? $last->errormessage : '-',
            'url' => $url->out(false),
            'site' => format_string(get_site()->fullname),
        ];

        foreach (get_admins() as $admin) {
            $message = new \core\message\message();
            $message->component = 'local_emaillog';
            $message->name = 'emailfailures';
            $message->userfrom = \core_user::get_noreply_user();
            $message->userto = $admin;
            $message->subject = get_string('alertsubject', 'local_emaillog', $a);
            $message->fullmessage = get_string('alertbody', 'local_emaillog', $a);
            $message->fullmessageformat = FORMAT_PLAIN;
            $message->fullmessagehtml = nl2br(s($message->fullmessage));
            $message->smallmessage = get_string('alertsmall', 'local_emaillog', $a);
            $message->notification = 1;
            $message->contexturl = $url->out(false);
            $message->contexturlname = get_string('reportname', 'local_emaillog');
            $message->courseid = SITEID;
            message_send($message);
        }
        set_config('lastalert', $now, 'local_emaillog');
    }
}
