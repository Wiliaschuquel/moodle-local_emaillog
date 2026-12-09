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
 * Monthly sending limit (contracted emails per calendar month).
 *
 * Every logged email counts: accepted + failed, resends included.
 *
 * @package    local_emaillog
 * @copyright  2026
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class quota {

    /** Below the warning percentage. */
    const LEVEL_OK = 0;

    /** Reached the warning percentage. */
    const LEVEL_WARNING = 1;

    /** Reached or passed the monthly limit. */
    const LEVEL_EXCEEDED = 2;

    /**
     * Contracted emails per month (0 = no limit).
     *
     * @return int
     */
    public static function limit(): int {
        return max(0, (int) get_config('local_emaillog', 'monthlylimit'));
    }

    /**
     * Warning percentage (1-100).
     *
     * @return int
     */
    public static function warn_percent(): int {
        $percent = get_config('local_emaillog', 'monthlywarnpercent');
        $percent = $percent === false ? 80 : (int) $percent;
        return min(100, max(1, $percent));
    }

    /**
     * Usage percentage from which the "buy more emails" button is shown (1-100).
     *
     * @return int
     */
    public static function upgrade_percent(): int {
        $percent = get_config('local_emaillog', 'upgradepercent');
        $percent = $percent === false ? 90 : (int) $percent;
        return min(100, max(1, $percent));
    }

    /**
     * WhatsApp link to buy more emails, with a prefilled message.
     *
     * @param \stdClass $a Usage values already formatted for display.
     * @return \moodle_url|null null when no number is configured.
     */
    public static function whatsapp_url(\stdClass $a): ?\moodle_url {
        $number = get_config('local_emaillog', 'whatsappnumber');
        $number = preg_replace('/\D/', '', $number === false ? '' : (string) $number);
        if ($number === '') {
            return null;
        }
        $a = clone $a;
        $a->site = format_string(get_site()->fullname);
        $a->wwwroot = (new \moodle_url('/'))->out(false);
        return new \moodle_url('https://wa.me/' . $number, ['text' => get_string('whatsappmessage', 'local_emaillog', $a)]);
    }

    /**
     * Start of the current calendar month, in the site timezone.
     *
     * @param int|null $now
     * @return int
     */
    public static function month_start(?int $now = null): int {
        $date = new \DateTime('@' . ($now ?? time()));
        $date->setTimezone(\core_date::get_server_timezone_object());
        $date->setDate((int) $date->format('Y'), (int) $date->format('n'), 1);
        $date->setTime(0, 0, 0);
        return $date->getTimestamp();
    }

    /**
     * Month key (YYYY-MM) in the site timezone.
     *
     * @param int|null $now
     * @return string
     */
    public static function month_key(?int $now = null): string {
        $date = new \DateTime('@' . ($now ?? time()));
        $date->setTimezone(\core_date::get_server_timezone_object());
        return $date->format('Y-m');
    }

    /**
     * Current month usage.
     *
     * @return \stdClass|null null when no limit is set.
     */
    public static function usage(): ?\stdClass {
        global $DB;
        $limit = self::limit();
        if (!$limit) {
            return null;
        }
        $start = self::month_start();
        $counts = $DB->get_records_sql_menu("SELECT status, COUNT(1)
                                               FROM {local_emaillog}
                                              WHERE timecreated >= ?
                                           GROUP BY status", [$start]);
        $sent = (int) ($counts[logger::STATUS_SENT] ?? 0);
        $failed = (int) ($counts[logger::STATUS_FAILED] ?? 0);
        $total = $sent + $failed;
        $percent = (int) floor($total * 100 / $limit);

        if ($total >= $limit) {
            $level = self::LEVEL_EXCEEDED;
        } else if ($percent >= self::warn_percent()) {
            $level = self::LEVEL_WARNING;
        } else {
            $level = self::LEVEL_OK;
        }

        return (object) [
            'limit' => $limit,
            'sent' => $sent,
            'failed' => $failed,
            'total' => $total,
            'remaining' => max(0, $limit - $total),
            'percent' => $percent,
            'warnpercent' => self::warn_percent(),
            'level' => $level,
            'monthstart' => $start,
            'month' => userdate($start, '%B/%Y', \core_date::get_server_timezone()),
        ];
    }
}
