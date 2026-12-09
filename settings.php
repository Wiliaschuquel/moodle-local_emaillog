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
 * Admin settings and report page.
 *
 * @package    local_emaillog
 * @copyright  2026
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $ADMIN->add('reports', new admin_externalpage('local_emaillog_report',
        get_string('reportname', 'local_emaillog'),
        new moodle_url('/local/emaillog/index.php'),
        'local/emaillog:view'));

    $settings = new admin_settingpage('local_emaillog', get_string('pluginname', 'local_emaillog'));

    if ($ADMIN->fulltree) {
        $applied = \local_emaillog\patcher::is_applied();
        $status = html_writer::div(
            get_string($applied ? 'patchok' : 'patchmissing', 'local_emaillog'),
            'alert ' . ($applied ? 'alert-success' : 'alert-warning'));
        $settings->add(new admin_setting_heading('local_emaillog/patchstatus',
            get_string('patchstatus', 'local_emaillog'), $status));

        $settings->add(new admin_setting_configcheckbox('local_emaillog/enabled',
            get_string('enabled', 'local_emaillog'), get_string('enabled_desc', 'local_emaillog'), 1));

        $settings->add(new admin_setting_configcheckbox('local_emaillog/storebody',
            get_string('storebody', 'local_emaillog'), get_string('storebody_desc', 'local_emaillog'), 1));

        $settings->add(new admin_setting_configtext('local_emaillog/retentiondays',
            get_string('retentiondays', 'local_emaillog'), get_string('retentiondays_desc', 'local_emaillog'),
            90, PARAM_INT));

        $settings->add(new admin_setting_heading('local_emaillog/monthlyquota',
            get_string('monthlyquota', 'local_emaillog'), get_string('monthlyquota_desc', 'local_emaillog')));

        $settings->add(new admin_setting_configtext('local_emaillog/monthlylimit',
            get_string('monthlylimit', 'local_emaillog'), get_string('monthlylimit_desc', 'local_emaillog'),
            0, PARAM_INT));

        $settings->add(new admin_setting_configtext('local_emaillog/monthlywarnpercent',
            get_string('monthlywarnpercent', 'local_emaillog'), get_string('monthlywarnpercent_desc', 'local_emaillog'),
            80, PARAM_INT));

        $settings->add(new admin_setting_configtext('local_emaillog/upgradepercent',
            get_string('upgradepercent', 'local_emaillog'), get_string('upgradepercent_desc', 'local_emaillog'),
            90, PARAM_INT));

        $settings->add(new admin_setting_configtext('local_emaillog/whatsappnumber',
            get_string('whatsappnumber', 'local_emaillog'), get_string('whatsappnumber_desc', 'local_emaillog'),
            '', '/^\+?[0-9 ()-]*$/'));

        $settings->add(new admin_setting_heading('local_emaillog/alerts',
            get_string('alerts', 'local_emaillog'), ''));

        $settings->add(new admin_setting_configtext('local_emaillog/alertthreshold',
            get_string('alertthreshold', 'local_emaillog'), get_string('alertthreshold_desc', 'local_emaillog'),
            10, PARAM_INT));

        $settings->add(new admin_setting_configtext('local_emaillog/alertwindow',
            get_string('alertwindow', 'local_emaillog'), get_string('alertwindow_desc', 'local_emaillog'),
            60, PARAM_INT));
    }

    $ADMIN->add('localplugins', $settings);
}
