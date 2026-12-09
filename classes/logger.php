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
 * Writes the email log.
 *
 * @package    local_emaillog
 * @copyright  2026
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class logger {

    /** Email was not accepted by the mail server (or never reached it). */
    const STATUS_FAILED = 0;

    /** Email was accepted by the mail server. */
    const STATUS_SENT = 1;

    /** Table name. */
    const TABLE = 'local_emaillog';

    /**
     * Values forced into the next log rows (used by the resend task).
     * @var array|null
     */
    public static $override = null;

    /**
     * Id of the last row written in this request.
     * @var int|null
     */
    public static $lastid = null;

    /**
     * Is the plugin installed and logging enabled?
     *
     * @return bool
     */
    public static function is_enabled(): bool {
        if (during_initial_install() || get_config('local_emaillog', 'version') === false) {
            return false;
        }
        $enabled = get_config('local_emaillog', 'enabled');
        return $enabled === false || !empty($enabled);
    }

    /**
     * Should the email body be stored?
     *
     * @return bool
     */
    public static function store_body(): bool {
        $store = get_config('local_emaillog', 'storebody');
        return $store === false || !empty($store);
    }

    /**
     * Records one email after PHPMailer::send().
     *
     * @param \PHPMailer\PHPMailer\PHPMailer $mail
     * @param \stdClass $user
     * @param \stdClass|string $from
     * @param string $subject
     * @param string $text
     * @param string $html
     * @param string $attachname
     * @param bool $sent
     * @return int|null New row id.
     */
    public static function record_send($mail, $user, $from, string $subject, string $text, string $html,
            string $attachname, bool $sent): ?int {
        if (!self::is_enabled()) {
            return null;
        }

        $rec = [
            'userid' => (is_object($user) && !empty($user->id) && $user->id > 0) ? (int) $user->id : 0,
            'toemail' => self::first_address($mail->getToAddresses()) ?: (is_object($user) ? ($user->email ?? '') : ''),
            'fromuserid' => (is_object($from) && isset($from->id)) ? (int) $from->id : 0,
            'fromemail' => (string) $mail->From,
            'fromname' => (string) $mail->FromName,
            'replyto' => self::first_address($mail->getReplyToAddresses()),
            'subject' => $subject,
            'mailer' => (string) $mail->Mailer,
            'status' => $sent ? self::STATUS_SENT : self::STATUS_FAILED,
            'errormessage' => $sent ? null : (string) $mail->ErrorInfo,
            'messageid' => (string) $mail->getLastMessageID(),
            'smtpid' => $sent ? self::smtp_transaction_id($mail) : null,
            'attachname' => $attachname !== '' ? $attachname : null,
        ];
        if (self::store_body()) {
            $rec['bodytext'] = $text;
            $rec['bodyhtml'] = $html;
        }
        $rec = array_merge($rec, self::detect_origin());

        return self::insert($rec);
    }

    /**
     * Inserts a row, applying the current override and truncating long values.
     *
     * @param array $data
     * @return int
     */
    public static function insert(array $data): int {
        global $DB;

        if (!empty(self::$override)) {
            $data = array_merge($data, self::$override);
        }
        $limits = ['toemail' => 255, 'fromemail' => 255, 'fromname' => 255, 'replyto' => 255, 'subject' => 1333,
            'component' => 100, 'notification' => 100, 'origin' => 255, 'messageid' => 255, 'smtpid' => 255,
            'mailer' => 20, 'attachname' => 255];
        foreach ($limits as $field => $max) {
            if (isset($data[$field]) && $data[$field] !== null) {
                $data[$field] = \core_text::substr((string) $data[$field], 0, $max);
            }
        }
        $data['timecreated'] = time();
        self::$lastid = (int) $DB->insert_record(self::TABLE, (object) $data);
        return self::$lastid;
    }

    /**
     * First address of a PHPMailer address list.
     *
     * @param array $list
     * @return string|null
     */
    protected static function first_address(array $list): ?string {
        if (empty($list)) {
            return null;
        }
        $first = reset($list);
        return is_array($first) ? (string) $first[0] : (string) $first;
    }

    /**
     * Queue id given by the SMTP server, e.g. "250 2.0.0 Ok: queued as ABC123" gives "ABC123".
     *
     * @param \PHPMailer\PHPMailer\PHPMailer $mail
     * @return string|null
     */
    protected static function smtp_transaction_id($mail): ?string {
        if ($mail->Mailer !== 'smtp' || !method_exists($mail, 'getSMTPInstance')) {
            return null;
        }
        $smtp = $mail->getSMTPInstance();
        if (!method_exists($smtp, 'getLastTransactionID')) {
            return null;
        }
        $id = $smtp->getLastTransactionID();
        return (is_string($id) && $id !== '') ? trim($id) : null;
    }

    /**
     * Finds out who asked Moodle to send this email.
     *
     * @return array component, notification, courseid, origin
     */
    public static function detect_origin(): array {
        $result = ['component' => null, 'notification' => null, 'courseid' => 0, 'origin' => null];
        $trace = debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT, 80);

        // Notifications sent through the Message API (message_send()).
        foreach ($trace as $frame) {
            if (($frame['function'] ?? '') === 'send_message' && ($frame['class'] ?? '') === 'message_output_email'
                    && !empty($frame['args'][0]) && is_object($frame['args'][0])) {
                $eventdata = $frame['args'][0];
                $result['component'] = !empty($eventdata->component) ? (string) $eventdata->component : null;
                $result['notification'] = !empty($eventdata->name) ? (string) $eventdata->name : null;
                $result['courseid'] = !empty($eventdata->courseid) ? (int) $eventdata->courseid : 0;
                $result['origin'] = 'message_send';
                return $result;
            }
        }

        // Direct calls to email_to_user() (password reset, confirmation, plugins...).
        $count = count($trace);
        for ($i = 0; $i < $count; $i++) {
            if (($trace[$i]['function'] ?? '') === 'email_to_user' && empty($trace[$i]['class'])) {
                $file = $trace[$i]['file'] ?? '';
                $caller = $trace[$i + 1] ?? null;
                if ($caller) {
                    $function = !empty($caller['class']) ? $caller['class'] . '::' . $caller['function'] : $caller['function'];
                } else {
                    $function = basename($file);
                }
                $result['component'] = self::component_from_file($file);
                $result['notification'] = $function;
                $result['origin'] = self::relative_path($file) . ':' . ($trace[$i]['line'] ?? 0);
                return $result;
            }
        }
        return $result;
    }

    /**
     * Maps a file path to its frankenstyle component.
     *
     * @param string $file
     * @return string
     */
    public static function component_from_file(string $file): string {
        $file = str_replace('\\', '/', $file);
        $best = 'core';
        $bestlen = 0;

        foreach (\core_component::get_plugin_types() as $type => $dir) {
            $dir = str_replace('\\', '/', $dir);
            $len = strlen($dir);
            if ($len > $bestlen && strpos($file, $dir . '/') === 0) {
                $name = strtok(substr($file, $len + 1), '/');
                if ($name !== false && substr($name, -4) !== '.php') {
                    $best = $type . '_' . $name;
                    $bestlen = $len;
                }
            }
        }
        foreach (\core_component::get_core_subsystems() as $name => $dir) {
            if (empty($dir)) {
                continue;
            }
            $dir = str_replace('\\', '/', $dir);
            $len = strlen($dir);
            if ($len > $bestlen && strpos($file, $dir . '/') === 0) {
                $best = 'core_' . $name;
                $bestlen = $len;
            }
        }
        return $best;
    }

    /**
     * Path relative to dirroot.
     *
     * @param string $file
     * @return string
     */
    protected static function relative_path(string $file): string {
        global $CFG;
        $file = str_replace('\\', '/', $file);
        $root = str_replace('\\', '/', $CFG->dirroot);
        return strpos($file, $root) === 0 ? substr($file, strlen($root)) : $file;
    }

    /**
     * Human readable notification type for a log row.
     *
     * @param \stdClass $row
     * @return string
     */
    public static function type_label(\stdClass $row): string {
        if (!empty($row->component) && !empty($row->notification) && ($row->origin ?? '') === 'message_send') {
            $key = 'messageprovider:' . $row->notification;
            $sm = get_string_manager();
            if ($sm->string_exists($key, $row->component)) {
                return get_string($key, $row->component);
            }
        }
        if (!empty($row->notification)) {
            return $row->notification;
        }
        return !empty($row->component) ? $row->component : '-';
    }

    /**
     * Is the core patch present in lib/moodlelib.php?
     *
     * @return bool
     */
    public static function patch_installed(): bool {
        return patcher::is_applied();
    }
}
