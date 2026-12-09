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
 * Bulk resend: confirm, then queue background (adhoc) tasks.
 *
 * @package    local_emaillog
 * @copyright  2026
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use core\output\notification;
use local_emaillog\filters;

admin_externalpage_setup('local_emaillog_report', '', null, new moodle_url('/local/emaillog/resend.php'));
require_capability('local/emaillog:resend', context_system::instance());
require_sesskey();

const LOCAL_EMAILLOG_MAX_RESEND = 5000;
const LOCAL_EMAILLOG_CHUNK = 100;

$confirm = optional_param('confirm', 0, PARAM_BOOL);
$allfailed = optional_param('allfailed', 0, PARAM_BOOL);
$idlist = optional_param('idlist', '', PARAM_SEQUENCE);
$ids = optional_param_array('ids', [], PARAM_INT);

$filters = filters::from_request();
$returnurl = new moodle_url('/local/emaillog/index.php', $filters->to_params());

if ($idlist !== '') {
    $ids = explode(',', $idlist);
} else if ($allfailed) {
    [$where, $params] = $filters->get_sql();
    $ids = $DB->get_fieldset_sql("SELECT l.id FROM {local_emaillog} l
                                    LEFT JOIN {user} u ON u.id = l.userid
                                   WHERE $where AND l.status = 0
                                ORDER BY l.id", $params);
}
$ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

if (!$ids) {
    redirect($returnurl, get_string('noselection', 'local_emaillog'), null, notification::NOTIFY_WARNING);
}
if (count($ids) > LOCAL_EMAILLOG_MAX_RESEND) {
    redirect($returnurl, get_string('toomany', 'local_emaillog', LOCAL_EMAILLOG_MAX_RESEND), null,
        notification::NOTIFY_ERROR);
}

if (!$confirm) {
    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string('resendtitle', 'local_emaillog'));
    $params = array_merge($filters->to_params(), ['idlist' => implode(',', $ids), 'confirm' => 1, 'sesskey' => sesskey()]);
    $continue = new single_button(new moodle_url('/local/emaillog/resend.php', $params),
        get_string('resendconfirmbutton', 'local_emaillog'), 'post', single_button::BUTTON_PRIMARY);
    echo $OUTPUT->confirm(get_string('resendconfirm', 'local_emaillog', count($ids)), $continue, $returnurl);
    echo $OUTPUT->footer();
    exit;
}

foreach (array_chunk($ids, LOCAL_EMAILLOG_CHUNK) as $chunk) {
    $task = new \local_emaillog\task\resend_emails();
    $task->set_custom_data(['ids' => $chunk, 'requestedby' => (int) $USER->id]);
    \core\task\manager::queue_adhoc_task($task, true);
}

redirect($returnurl, get_string('resendqueued', 'local_emaillog', count($ids)), null, notification::NOTIFY_SUCCESS);
