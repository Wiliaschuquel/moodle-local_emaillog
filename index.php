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
 * Email log report.
 *
 * @package    local_emaillog
 * @copyright  2026
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_emaillog\filters;
use local_emaillog\logger;

$download = optional_param('download', '', PARAM_ALPHA);
$filters = filters::from_request();
$baseurl = new moodle_url('/local/emaillog/index.php', $filters->to_params());

admin_externalpage_setup('local_emaillog_report', '', $filters->to_params());
$context = context_system::instance();
require_capability('local/emaillog:view', $context);
$canresend = has_capability('local/emaillog:resend', $context);

$table = new \local_emaillog\output\log_table($filters, $baseurl, $download, $canresend);
if ($table->is_downloading()) {
    $table->out(50, false);
    exit;
}

$str = function(string $id, $a = null) {
    return get_string($id, 'local_emaillog', $a);
};

echo $OUTPUT->header();
echo $OUTPUT->heading($str('reportname'));

// Patch status.
if (!logger::patch_installed()) {
    echo $OUTPUT->notification($str('patchmissing'), \core\output\notification::NOTIFY_WARNING);
}
if (!logger::is_enabled()) {
    echo $OUTPUT->notification($str('loggingdisabled'), \core\output\notification::NOTIFY_WARNING);
}

// Monthly limit.
if ($usage = \local_emaillog\quota::usage()) {
    $fmt = function(int $n): string {
        return number_format($n, 0, ',', '.');
    };
    $a = (object) [
        'month' => $usage->month,
        'total' => $fmt($usage->total),
        'limit' => $fmt($usage->limit),
        'percent' => $usage->percent,
        'sent' => $fmt($usage->sent),
        'failed' => $fmt($usage->failed),
        'remaining' => $fmt($usage->remaining),
        'warnpercent' => $usage->warnpercent,
    ];
    if ($usage->level === \local_emaillog\quota::LEVEL_EXCEEDED) {
        $color = 'danger';
        $message = $str('quota_exceeded', $a);
    } else if ($usage->level === \local_emaillog\quota::LEVEL_WARNING) {
        $color = 'warning';
        $message = $str('quota_warning', $a);
    } else {
        $color = 'success';
        $message = '';
    }
    $bar = html_writer::div('', "progress-bar bg-$color", [
        'role' => 'progressbar',
        'style' => 'width:' . min(100, $usage->percent) . '%',
        'aria-valuenow' => min(100, $usage->percent),
        'aria-valuemin' => 0,
        'aria-valuemax' => 100,
    ]);
    $box = html_writer::div(html_writer::tag('strong', $str('quota_title', $a)) . ' ' .
        html_writer::span($str('quota_usage', $a), 'ml-1'), 'mb-1');
    $box .= html_writer::div($bar, 'progress mb-1', ['style' => 'height:12px']);
    $box .= html_writer::div($str('quota_details', $a), 'small text-muted');
    if ($message) {
        $box .= html_writer::div($message, 'mt-2 font-weight-bold');
    }
    // From the upgrade percentage on: button to buy more emails for the current month on WhatsApp.
    if ($usage->percent >= \local_emaillog\quota::upgrade_percent() && ($wa = \local_emaillog\quota::whatsapp_url($a))) {
        $box .= html_writer::div(
            html_writer::link($wa, $str('buymore'), [
                'class' => 'btn btn-success',
                'target' => '_blank',
                'rel' => 'noopener noreferrer',
            ]) . html_writer::span($str('buymore_help'), 'small ml-2'),
            'mt-2 d-flex flex-wrap align-items-center');
    }
    $boxclass = $message ? "alert alert-$color" : 'border rounded p-3';
    echo html_writer::div($box, "$boxclass mb-3", $message ? ['role' => 'alert'] : []);
}

// Summary cards.
$now = time();
$cards = [
    ['sent24h', logger::STATUS_SENT, $now - DAYSECS, 'success'],
    ['failed24h', logger::STATUS_FAILED, $now - DAYSECS, 'danger'],
    ['sent7d', logger::STATUS_SENT, $now - 7 * DAYSECS, 'success'],
    ['failed7d', logger::STATUS_FAILED, $now - 7 * DAYSECS, 'danger'],
];
echo html_writer::start_div('row mb-3');
foreach ($cards as [$label, $status, $since, $color]) {
    $count = $DB->count_records_select('local_emaillog', 'status = ? AND timecreated >= ?', [$status, $since]);
    $params = ['status' => $status, 'datefrom' => userdate($since, '%Y-%m-%d', 99, false)];
    $body = html_writer::div(number_format($count, 0, ',', '.'), "h3 mb-0 text-$color") .
        html_writer::div($str($label), 'small text-muted');
    echo html_writer::div(html_writer::link(new moodle_url('/local/emaillog/index.php', $params),
        html_writer::div($body, 'card-body py-2'), ['class' => 'card text-decoration-none']), 'col-6 col-md-3 mb-2');
}
echo html_writer::end_div();

// Filters form (GET).
$components = $DB->get_fieldset_sql("SELECT DISTINCT component FROM {local_emaillog}
                                      WHERE component IS NOT NULL ORDER BY component");
$componentoptions = ['' => $str('component_all')];
foreach ($components as $component) {
    $componentoptions[$component] = $component;
}
$statusoptions = ['' => $str('status_all'), '1' => $str('statussent'), '0' => $str('statusfailed')];

$field = function(string $label, string $input) {
    return html_writer::div(html_writer::tag('label', $label, ['class' => 'small mb-0 d-block']) . $input, 'mr-2 mb-2');
};
$form = html_writer::start_tag('form', ['method' => 'get', 'action' => $baseurl->out_omit_querystring(),
    'class' => 'form-inline align-items-end mb-3 p-2 border rounded']);
$form .= $field($str('datefrom'), html_writer::empty_tag('input', ['type' => 'date', 'name' => 'datefrom',
    'value' => $filters->datefrom, 'class' => 'form-control form-control-sm']));
$form .= $field($str('dateto'), html_writer::empty_tag('input', ['type' => 'date', 'name' => 'dateto',
    'value' => $filters->dateto, 'class' => 'form-control form-control-sm']));
$form .= $field($str('col_status'), html_writer::select($statusoptions, 'status', $filters->status, false,
    ['class' => 'custom-select custom-select-sm']));
$form .= $field($str('col_component'), html_writer::select($componentoptions, 'component', $filters->component, false,
    ['class' => 'custom-select custom-select-sm']));
$form .= $field($str('search'), html_writer::empty_tag('input', ['type' => 'text', 'name' => 'q', 'value' => $filters->q,
    'placeholder' => $str('search_placeholder'), 'class' => 'form-control form-control-sm', 'size' => 28]));
if ($filters->userid) {
    $form .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'userid', 'value' => $filters->userid]);
}
if ($filters->courseid) {
    $form .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'courseid', 'value' => $filters->courseid]);
}
$form .= html_writer::div(
    html_writer::tag('button', $str('apply'), ['type' => 'submit', 'class' => 'btn btn-primary btn-sm mr-1']) .
    html_writer::link(new moodle_url('/local/emaillog/index.php'), $str('reset'), ['class' => 'btn btn-secondary btn-sm']),
    'mb-2');
$form .= html_writer::end_tag('form');
echo $form;

if ($filters->userid || $filters->courseid) {
    echo html_writer::div($str('extrafilteractive'), 'alert alert-info py-1 small');
}

// Table.
$table->out(50, true);

// Bulk resend.
if ($canresend) {
    $hidden = '';
    foreach (array_merge($filters->to_params(), ['sesskey' => sesskey()]) as $name => $value) {
        $hidden .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => $name, 'value' => $value]);
    }
    $resendurl = (new moodle_url('/local/emaillog/resend.php'))->out(false);

    echo html_writer::start_div('d-flex flex-wrap mt-3');
    echo html_writer::tag('form', $hidden . html_writer::tag('button', $str('resendselected'),
        ['type' => 'submit', 'class' => 'btn btn-primary mr-2 mb-2']),
        ['id' => 'emaillog-bulk', 'method' => 'post', 'action' => $resendurl]);

    [$where, $params] = $filters->get_sql();
    $failedcount = $DB->count_records_sql("SELECT COUNT(1) FROM {local_emaillog} l
                                             LEFT JOIN {user} u ON u.id = l.userid
                                            WHERE $where AND l.status = 0", $params);
    if ($failedcount) {
        echo html_writer::tag('form', $hidden .
            html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'allfailed', 'value' => 1]) .
            html_writer::tag('button', $str('resendallfailed', $failedcount),
                ['type' => 'submit', 'class' => 'btn btn-outline-danger mb-2']),
            ['method' => 'post', 'action' => $resendurl]);
    }
    echo html_writer::end_div();
    echo html_writer::div($str('resendhelp'), 'small text-muted');

    $PAGE->requires->js_amd_inline("
        require([], function() {
            var all = document.getElementById('emaillog-selectall');
            if (all) {
                all.addEventListener('change', function() {
                    document.querySelectorAll('input.emaillog-select').forEach(function(cb) {
                        cb.checked = all.checked;
                    });
                });
            }
        });
    ");
}

echo $OUTPUT->footer();
