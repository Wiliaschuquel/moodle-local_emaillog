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
 * Report filters (read from the request, turned into SQL).
 *
 * @package    local_emaillog
 * @copyright  2026
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class filters {

    /** @var string Y-m-d */
    public $datefrom = '';
    /** @var string Y-m-d */
    public $dateto = '';
    /** @var string '' all, '1' sent, '0' failed */
    public $status = '';
    /** @var string Free text */
    public $q = '';
    /** @var string Component */
    public $component = '';
    /** @var int Recipient user id */
    public $userid = 0;
    /** @var int Course id */
    public $courseid = 0;

    /**
     * Reads the filters from the request.
     *
     * @return self
     */
    public static function from_request(): self {
        $f = new self();
        $f->datefrom = self::clean_date(optional_param('datefrom', '', PARAM_RAW_TRIMMED));
        $f->dateto = self::clean_date(optional_param('dateto', '', PARAM_RAW_TRIMMED));
        $status = optional_param('status', '', PARAM_ALPHANUM);
        $f->status = in_array($status, ['0', '1'], true) ? $status : '';
        $f->q = optional_param('q', '', PARAM_TEXT);
        $f->component = optional_param('component', '', PARAM_COMPONENT);
        $f->userid = optional_param('userid', 0, PARAM_INT);
        $f->courseid = optional_param('courseid', 0, PARAM_INT);
        return $f;
    }

    /**
     * Accepts only Y-m-d.
     *
     * @param string $value
     * @return string
     */
    protected static function clean_date(string $value): string {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : '';
    }

    /**
     * Y-m-d to timestamp in the user's timezone.
     *
     * @param string $date
     * @param bool $endofday
     * @return int
     */
    protected static function to_timestamp(string $date, bool $endofday): int {
        [$y, $m, $d] = array_map('intval', explode('-', $date));
        $time = make_timestamp($y, $m, $d, 0, 0, 0);
        return $endofday ? $time + DAYSECS - 1 : $time;
    }

    /**
     * Non-empty filters as URL params.
     *
     * @return array
     */
    public function to_params(): array {
        $params = [
            'datefrom' => $this->datefrom,
            'dateto' => $this->dateto,
            'status' => $this->status,
            'q' => $this->q,
            'component' => $this->component,
            'userid' => $this->userid ?: '',
            'courseid' => $this->courseid ?: '',
        ];
        return array_filter($params, function($v) {
            return $v !== '' && $v !== null;
        });
    }

    /**
     * WHERE clause for "{local_emaillog} l LEFT JOIN {user} u".
     *
     * @return array [sql, params]
     */
    public function get_sql(): array {
        global $DB;
        $where = ['1 = 1'];
        $params = [];

        if ($this->datefrom !== '') {
            $where[] = 'l.timecreated >= :datefrom';
            $params['datefrom'] = self::to_timestamp($this->datefrom, false);
        }
        if ($this->dateto !== '') {
            $where[] = 'l.timecreated <= :dateto';
            $params['dateto'] = self::to_timestamp($this->dateto, true);
        }
        if ($this->status !== '') {
            $where[] = 'l.status = :status';
            $params['status'] = (int) $this->status;
        }
        if ($this->component !== '') {
            $where[] = 'l.component = :component';
            $params['component'] = $this->component;
        }
        if ($this->userid) {
            $where[] = 'l.userid = :userid';
            $params['userid'] = $this->userid;
        }
        if ($this->courseid) {
            $where[] = 'l.courseid = :courseid';
            $params['courseid'] = $this->courseid;
        }
        if ($this->q !== '') {
            $like = [];
            $fields = ['l.toemail', 'l.subject', 'l.smtpid', 'l.messageid', 'l.errormessage', 'u.firstname', 'u.lastname'];
            foreach ($fields as $i => $field) {
                $like[] = $DB->sql_like($field, ':q' . $i, false, false);
                $params['q' . $i] = '%' . $DB->sql_like_escape($this->q) . '%';
            }
            $where[] = '(' . implode(' OR ', $like) . ')';
        }
        return [implode(' AND ', $where), $params];
    }
}
