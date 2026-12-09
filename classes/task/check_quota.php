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

use local_emaillog\quota;

/**
 * Notifies site administrators when the monthly sending limit is near or reached.
 *
 * One notification per level per month: one at the warning percentage, one at 100%.
 *
 * @package    local_emaillog
 * @copyright  2026
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class check_quota extends \core\task\scheduled_task {

    /**
     * Task name.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task_checkquota', 'local_emaillog');
    }

    /**
     * Checks the usage and sends the notification once per level and month.
     */
    public function execute() {
        $usage = quota::usage();
        if (!$usage) {
            return;
        }
        mtrace("local_emaillog: {$usage->total} of {$usage->limit} emails this month ({$usage->percent}%).");
        if ($usage->level === quota::LEVEL_OK) {
            return;
        }

        // Stored as "YYYY-MM:level" so a new month starts again from zero.
        $month = quota::month_key();
        $notified = (string) get_config('local_emaillog', 'quotanotified');
        $notifiedlevel = 0;
        if (strpos($notified, $month . ':') === 0) {
            $notifiedlevel = (int) substr($notified, strlen($month) + 1);
        }
        if ($usage->level <= $notifiedlevel) {
            return;
        }

        $exceeded = $usage->level === quota::LEVEL_EXCEEDED;
        $url = new \moodle_url('/local/emaillog/index.php');
        $a = clone $usage;
        $a->site = format_string(get_site()->fullname);
        $a->url = $url->out(false);
        $a->total = number_format($usage->total, 0, ',', '.');
        $a->limit = number_format($usage->limit, 0, ',', '.');
        $a->sent = number_format($usage->sent, 0, ',', '.');
        $a->failed = number_format($usage->failed, 0, ',', '.');
        $a->remaining = number_format($usage->remaining, 0, ',', '.');
        $prefix = $exceeded ? 'quotaexceeded' : 'quotawarning';

        foreach (get_admins() as $admin) {
            $message = new \core\message\message();
            $message->component = 'local_emaillog';
            $message->name = 'monthlyquota';
            $message->userfrom = \core_user::get_noreply_user();
            $message->userto = $admin;
            $message->subject = get_string($prefix . '_subject', 'local_emaillog', $a);
            $message->fullmessage = get_string($prefix . '_body', 'local_emaillog', $a);
            $message->fullmessageformat = FORMAT_PLAIN;
            $message->fullmessagehtml = nl2br(s($message->fullmessage));
            $message->smallmessage = $message->subject;
            $message->notification = 1;
            $message->contexturl = $url->out(false);
            $message->contexturlname = get_string('reportname', 'local_emaillog');
            $message->courseid = SITEID;
            message_send($message);
        }
        set_config('quotanotified', $month . ':' . $usage->level, 'local_emaillog');
        mtrace('local_emaillog: monthly limit notification sent (' . $prefix . ').');
    }
}
