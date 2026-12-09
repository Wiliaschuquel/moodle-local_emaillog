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

namespace local_emaillog;

/**
 * Resends a logged email with its stored content. Every attempt becomes a new log row linked to the original.
 *
 * @package    local_emaillog
 * @copyright  2026
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class resender {

    /**
     * Resends one email.
     *
     * The current profile address of the user is used, so a corrected address gets the email.
     *
     * @param int $id Log row id.
     * @param int $requestedby User who asked for the resend.
     * @return bool True when the mail server accepted it.
     */
    public static function resend(int $id, int $requestedby = 0): bool {
        global $DB;

        $rec = $DB->get_record(logger::TABLE, ['id' => $id]);
        if (!$rec) {
            return false;
        }

        logger::$override = [
            'resendof' => $rec->resendof ?: $rec->id,
            'requestedby' => $requestedby,
            'component' => $rec->component,
            'notification' => $rec->notification,
            'courseid' => (int) $rec->courseid,
            'origin' => $rec->origin,
        ];
        logger::$lastid = null;

        try {
            $fail = function(string $error) use ($rec): bool {
                logger::insert([
                    'userid' => (int) $rec->userid,
                    'toemail' => $rec->toemail,
                    'subject' => $rec->subject,
                    'status' => logger::STATUS_FAILED,
                    'errormessage' => $error,
                ]);
                return false;
            };

            if (empty($rec->bodytext) && empty($rec->bodyhtml)) {
                return $fail(get_string('error_nobody', 'local_emaillog'));
            }

            $user = null;
            if ($rec->userid > 0) {
                $user = \core_user::get_user($rec->userid);
                if (!$user || !empty($user->deleted)) {
                    return $fail(get_string('error_userdeleted', 'local_emaillog'));
                }
                if (!empty($user->suspended) || $user->auth === 'nologin') {
                    return $fail(get_string('error_usersuspended', 'local_emaillog'));
                }
            } else {
                if (empty($rec->toemail)) {
                    return $fail(get_string('error_noaddress', 'local_emaillog'));
                }
                $user = clone \core_user::get_noreply_user();
                $user->email = $rec->toemail;
                $user->emailstop = 0;
                $user->mailformat = 1;
            }

            $from = null;
            if ($rec->fromuserid > 0) {
                $from = \core_user::get_user($rec->fromuserid);
                if ($from && !empty($from->deleted)) {
                    $from = null;
                }
            } else if ((int) $rec->fromuserid === \core_user::SUPPORT_USER) {
                $from = \core_user::get_support_user();
            }
            if (!$from) {
                $from = \core_user::get_noreply_user();
            }

            $result = email_to_user($user, $from, (string) $rec->subject, (string) $rec->bodytext,
                (string) $rec->bodyhtml, '', '', true, (string) $rec->replyto);

            if (logger::$lastid === null) {
                // email_to_user() returned before reaching the mail server, or the core patch is missing.
                if (!$result) {
                    return $fail(get_string('error_blocked', 'local_emaillog'));
                }
                if (logger::patch_installed()) {
                    return $fail(get_string('error_skipped', 'local_emaillog'));
                }
                logger::insert([
                    'userid' => (int) $rec->userid,
                    'toemail' => $user->email,
                    'subject' => $rec->subject,
                    'status' => logger::STATUS_SENT,
                    'errormessage' => get_string('error_nopatch', 'local_emaillog'),
                ]);
            }
            return (bool) $result;
        } finally {
            logger::$override = null;
        }
    }
}
