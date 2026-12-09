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
 * Details of one logged email.
 *
 * @package    local_emaillog
 * @copyright  2026
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_emaillog\logger;

$id = required_param('id', PARAM_INT);

admin_externalpage_setup('local_emaillog_report', '', null, new moodle_url('/local/emaillog/view.php', ['id' => $id]));
require_capability('local/emaillog:view', context_system::instance());

$rec = $DB->get_record('local_emaillog', ['id' => $id], '*', MUST_EXIST);
$str = function(string $key, $a = null) {
    return get_string($key, 'local_emaillog', $a);
};

$PAGE->navbar->add('#' . $rec->id);

echo $OUTPUT->header();
echo $OUTPUT->heading($str('details') . ' #' . $rec->id);
echo html_writer::link(new moodle_url('/local/emaillog/index.php'), '« ' . $str('backtoreport'), ['class' => 'd-block mb-3']);

$sent = (int) $rec->status === logger::STATUS_SENT;
$status = html_writer::tag('span', $str($sent ? 'statussent' : 'statusfailed'),
    ['class' => 'badge ' . ($sent ? 'badge-success' : 'badge-danger')]);
$status .= html_writer::tag('div', $str($sent ? 'statussent_help' : 'statusfailed_help'), ['class' => 'small text-muted']);

$recipient = s($rec->toemail);
if ($rec->userid && ($user = $DB->get_record('user', ['id' => $rec->userid]))) {
    $recipient = html_writer::link(new moodle_url('/user/profile.php', ['id' => $user->id]), fullname($user)) .
        ' &lt;' . s($rec->toemail) . '&gt;';
    if ($user->email !== $rec->toemail) {
        $recipient .= html_writer::div($str('emailchanged', s($user->email)), 'small text-warning');
    }
    $recipient .= html_writer::div(html_writer::link(new moodle_url('/local/emaillog/index.php', ['userid' => $user->id]),
        $str('allemailsofuser')), 'small');
}

$course = '-';
if ($rec->courseid && $rec->courseid != SITEID && ($c = $DB->get_record('course', ['id' => $rec->courseid], 'id, fullname'))) {
    $course = html_writer::link(new moodle_url('/course/view.php', ['id' => $c->id]), format_string($c->fullname));
}

$rows = [
    [$str('col_time'), userdate($rec->timecreated, '%d/%m/%Y %H:%M:%S')],
    [$str('col_status'), $status],
    [$str('col_error'), $rec->errormessage ? html_writer::tag('pre', s($rec->errormessage), ['class' => 'text-danger mb-0']) : '-'],
    [$str('col_recipient'), $recipient],
    [$str('col_from'), s(trim($rec->fromname . ' <' . $rec->fromemail . '>'))],
    [$str('replyto'), $rec->replyto ? s($rec->replyto) : '-'],
    [$str('col_subject'), s($rec->subject)],
    [$str('col_type'), s(logger::type_label($rec))],
    [$str('col_component'), s($rec->component ?? '-')],
    [$str('col_origin'), s($rec->origin ?? '-')],
    [get_string('course'), $course],
    [$str('col_smtpid'), $rec->smtpid ? html_writer::tag('code', s($rec->smtpid)) : '-'],
    [$str('col_messageid'), $rec->messageid ? html_writer::tag('code', s($rec->messageid)) : '-'],
    [$str('mailer'), s($rec->mailer ?? '-')],
    [$str('attachment'), $rec->attachname ? s($rec->attachname) . ' ' .
        html_writer::tag('small', $str('attachnotresent'), ['class' => 'text-muted']) : '-'],
];
if ($rec->requestedby && ($requester = $DB->get_record('user', ['id' => $rec->requestedby]))) {
    $rows[] = [$str('requestedby'), fullname($requester)];
}

$table = new html_table();
$table->attributes['class'] = 'generaltable table-sm';
$table->colclasses = ['font-weight-bold text-nowrap', ''];
$table->data = $rows;
echo html_writer::table($table);

// Original / resends.
if ($rec->resendof) {
    echo html_writer::div(html_writer::link(new moodle_url('/local/emaillog/view.php', ['id' => $rec->resendof]),
        $str('resendof', $rec->resendof)), 'alert alert-info');
}
$resends = $DB->get_records('local_emaillog', ['resendof' => $rec->id], 'timecreated ASC',
    'id, timecreated, status, errormessage, toemail');
if ($resends) {
    echo $OUTPUT->heading($str('col_resends'), 4);
    $list = [];
    foreach ($resends as $r) {
        $ok = (int) $r->status === logger::STATUS_SENT;
        $list[] = html_writer::link(new moodle_url('/local/emaillog/view.php', ['id' => $r->id]), '#' . $r->id) . ' — ' .
            userdate($r->timecreated, '%d/%m/%Y %H:%M:%S') . ' — ' . s($r->toemail) . ' — ' .
            html_writer::tag('span', $str($ok ? 'statussent' : 'statusfailed'),
                ['class' => 'badge ' . ($ok ? 'badge-success' : 'badge-danger')]) .
            ($ok ? '' : ' ' . html_writer::tag('small', s($r->errormessage), ['class' => 'text-danger']));
    }
    echo html_writer::alist($list);
}

// Body.
echo $OUTPUT->heading($str('body'), 4);
if (empty($rec->bodyhtml) && empty($rec->bodytext)) {
    echo html_writer::div($str('bodynotstored'), 'alert alert-secondary');
} else {
    if (!empty($rec->bodyhtml)) {
        // Sandboxed iframe: no scripts, no access to Moodle.
        echo html_writer::tag('iframe', '', ['sandbox' => '', 'srcdoc' => $rec->bodyhtml, 'title' => $str('bodyhtml'),
            'style' => 'width:100%;height:480px;border:1px solid #dee2e6;background:#fff', 'class' => 'mb-3']);
    }
    if (!empty($rec->bodytext)) {
        echo print_collapsible_region_start('', 'local-emaillog-text', $str('bodytext'), '', true, true);
        echo html_writer::tag('pre', s($rec->bodytext), ['style' => 'white-space:pre-wrap']);
        echo print_collapsible_region_end(true);
    }
}

echo $OUTPUT->footer();
