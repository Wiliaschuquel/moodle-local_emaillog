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
 * Library callbacks for local_emaillog.
 *
 * @package    local_emaillog
 * @copyright  2026
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Called by the core patch in lib/moodlelib.php, right after PHPMailer::send() inside email_to_user().
 *
 * It must never break email sending, so every error is swallowed.
 *
 * @param \moodle_phpmailer $mail The mailer used for this email.
 * @param stdClass $user Recipient.
 * @param stdClass|string $from Sender.
 * @param string $subject
 * @param string $messagetext
 * @param string $messagehtml
 * @param string $attachname
 * @param bool $sent Result of PHPMailer::send().
 * @return bool
 */
function local_emaillog_after_email_send($mail, $user, $from, $subject, $messagetext, $messagehtml, $attachname, $sent) {
    try {
        \local_emaillog\logger::record_send($mail, $user, $from, (string) $subject, (string) $messagetext,
            (string) $messagehtml, (string) $attachname, (bool) $sent);
    } catch (\Throwable $e) {
        debugging('local_emaillog: ' . $e->getMessage(), DEBUG_DEVELOPER);
    }
    return true;
}
