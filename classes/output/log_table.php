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

namespace local_emaillog\output;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/tablelib.php');

use html_writer;
use local_emaillog\filters;
use local_emaillog\logger;
use moodle_url;

/**
 * Email log table.
 *
 * @package    local_emaillog
 * @copyright  2026
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class log_table extends \table_sql {

    /** @var bool */
    protected $canresend;

    /**
     * Constructor.
     *
     * @param filters $filters
     * @param moodle_url $baseurl
     * @param string $download Dataformat requested, or ''.
     * @param bool $canresend
     */
    public function __construct(filters $filters, moodle_url $baseurl, string $download, bool $canresend) {
        parent::__construct('local_emaillog_log');
        $this->canresend = $canresend;

        $this->is_downloading($download, 'emaillog_' . date('Ymd_His'), get_string('reportname', 'local_emaillog'));
        $downloading = $this->is_downloading();

        $columns = [];
        $headers = [];
        if ($canresend && !$downloading) {
            $columns[] = 'select';
            $headers[] = html_writer::checkbox('selectall', 1, false, '',
                ['id' => 'emaillog-selectall', 'title' => get_string('selectall')]);
        }
        $columns = array_merge($columns, ['timecreated', 'recipient', 'type', 'subject', 'course', 'status', 'resends']);
        $headers = array_merge($headers, [
            get_string('col_time', 'local_emaillog'),
            get_string('col_recipient', 'local_emaillog'),
            get_string('col_type', 'local_emaillog'),
            get_string('col_subject', 'local_emaillog'),
            get_string('course'),
            get_string('col_status', 'local_emaillog'),
            get_string('col_resends', 'local_emaillog'),
        ]);
        if ($downloading) {
            $columns = array_merge($columns, ['errormessage', 'smtpid', 'messageid', 'fromemail', 'component', 'origin']);
            $headers = array_merge($headers, [
                get_string('col_error', 'local_emaillog'),
                get_string('col_smtpid', 'local_emaillog'),
                get_string('col_messageid', 'local_emaillog'),
                get_string('col_from', 'local_emaillog'),
                get_string('col_component', 'local_emaillog'),
                get_string('col_origin', 'local_emaillog'),
            ]);
        }
        $this->define_columns($columns);
        $this->define_headers($headers);
        $this->define_baseurl($baseurl);
        $this->sortable(true, 'timecreated', SORT_DESC);
        $this->no_sorting('select');
        $this->no_sorting('type');
        $this->collapsible(false);
        $this->set_attribute('class', 'generaltable table-sm local-emaillog-table');

        [$where, $params] = $filters->get_sql();
        $userfields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
        $fields = "l.id, l.timecreated, l.userid, l.toemail, l.toemail AS recipient, l.fromemail, l.subject,
                   l.component, l.notification, l.origin, l.courseid, c.shortname AS course, l.status,
                   l.errormessage, l.smtpid, l.messageid, l.resendof, l.attachname,
                   (SELECT COUNT(1) FROM {local_emaillog} r WHERE r.resendof = l.id) AS resends, $userfields";
        $from = "{local_emaillog} l
                 LEFT JOIN {user} u ON u.id = l.userid
                 LEFT JOIN {course} c ON c.id = l.courseid";
        $this->set_sql($fields, $from, $where, $params);
        $this->set_count_sql("SELECT COUNT(1) FROM $from WHERE $where", $params);
    }

    /**
     * Row checkbox. It belongs to the bulk form outside the table (HTML5 "form" attribute).
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_select($row) {
        return html_writer::empty_tag('input', ['type' => 'checkbox', 'name' => 'ids[]', 'value' => $row->id,
            'class' => 'emaillog-select', 'form' => 'emaillog-bulk', 'aria-label' => '#' . $row->id]);
    }

    /**
     * Date.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_timecreated($row) {
        return userdate($row->timecreated, '%d/%m/%Y %H:%M:%S');
    }

    /**
     * Recipient name + address.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_recipient($row) {
        $hasname = $row->userid > 0 && isset($row->firstname);
        if ($this->is_downloading()) {
            return $hasname ? fullname($row) . ' <' . $row->toemail . '>' : (string) $row->toemail;
        }
        $email = html_writer::tag('small', s($row->toemail), ['class' => 'text-muted d-block']);
        if (!$hasname) {
            return $email;
        }
        $link = html_writer::link(new moodle_url('/user/profile.php', ['id' => $row->userid]), fullname($row));
        return $link . $email;
    }

    /**
     * Notification type.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_type($row) {
        $label = logger::type_label($row);
        if ($this->is_downloading()) {
            return $label;
        }
        $component = $row->component ? html_writer::tag('small', s($row->component), ['class' => 'text-muted d-block']) : '';
        return s($label) . $component;
    }

    /**
     * Subject linked to the details page.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_subject($row) {
        $subject = (string) $row->subject;
        if ($this->is_downloading()) {
            return $subject;
        }
        $text = $subject !== '' ? shorten_text($subject, 80) : get_string('nosubject', 'local_emaillog');
        $link = html_writer::link(new moodle_url('/local/emaillog/view.php', ['id' => $row->id]), s($text),
            ['title' => $subject]);
        if (!empty($row->attachname)) {
            $link .= ' ' . html_writer::tag('span', '📎', ['title' => s($row->attachname)]);
        }
        return $link;
    }

    /**
     * Course.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_course($row) {
        if (empty($row->courseid) || $row->courseid == SITEID || empty($row->course)) {
            return '-';
        }
        if ($this->is_downloading()) {
            return $row->course;
        }
        return html_writer::link(new moodle_url('/course/view.php', ['id' => $row->courseid]), s($row->course));
    }

    /**
     * Status badge + error.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_status($row) {
        $sent = (int) $row->status === logger::STATUS_SENT;
        $label = get_string($sent ? 'statussent' : 'statusfailed', 'local_emaillog');
        if ($this->is_downloading()) {
            return $label;
        }
        $out = html_writer::tag('span', $label, ['class' => 'badge ' . ($sent ? 'badge-success' : 'badge-danger')]);
        if (!$sent && !empty($row->errormessage)) {
            $out .= html_writer::tag('small', s(shorten_text($row->errormessage, 90)),
                ['class' => 'text-danger d-block', 'title' => $row->errormessage]);
        }
        if (!empty($row->resendof)) {
            $out .= html_writer::tag('small', html_writer::link(
                new moodle_url('/local/emaillog/view.php', ['id' => $row->resendof]),
                get_string('resendof', 'local_emaillog', $row->resendof)), ['class' => 'd-block']);
        }
        return $out;
    }

    /**
     * Number of resends.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_resends($row) {
        return $row->resends ? (string) $row->resends : ($this->is_downloading() ? '0' : '-');
    }

    /**
     * Download-only columns: plain values.
     *
     * @param string $column
     * @param \stdClass $row
     * @return string
     */
    public function other_cols($column, $row) {
        return isset($row->$column) ? (string) $row->$column : '';
    }
}
