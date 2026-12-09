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
 * Event observers.
 *
 * @package    local_emaillog
 * @copyright  2026
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class observer {

    /**
     * Fallback: logs failures from the core event while the core patch is missing.
     * When the patch is applied the failure is already logged with full details.
     *
     * @param \core\event\email_failed $event
     */
    public static function email_failed(\core\event\email_failed $event): void {
        global $DB;
        try {
            if (!logger::is_enabled() || logger::patch_installed()) {
                return;
            }
            $other = $event->other ?? [];
            $userid = (int) ($event->relateduserid ?? 0);
            $email = $userid > 0 ? $DB->get_field('user', 'email', ['id' => $userid]) : '';
            $data = [
                'userid' => max(0, $userid),
                'toemail' => $email ?: null,
                'fromuserid' => (int) ($event->userid ?? 0),
                'subject' => $other['subject'] ?? null,
                'status' => logger::STATUS_FAILED,
                'errormessage' => $other['errorinfo'] ?? null,
                'origin' => 'event:email_failed',
            ];
            if (logger::store_body()) {
                $data['bodytext'] = $other['message'] ?? null;
            }
            $data = array_merge($data, array_filter(logger::detect_origin(), function($v) {
                return $v !== null && $v !== 0;
            }));
            logger::insert($data);
        } catch (\Throwable $e) {
            debugging('local_emaillog: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }
}
