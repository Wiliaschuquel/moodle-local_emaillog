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
 * English strings.
 *
 * @package    local_emaillog
 * @copyright  2026
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Email log';
$string['reportname'] = 'Email log';
$string['emaillog:view'] = 'View the email log';
$string['emaillog:resend'] = 'Resend logged emails';
$string['messageprovider:emailfailures'] = 'Alert when many emails fail';

// Settings.
$string['patchstatus'] = 'Core patch status';
$string['patchok'] = 'The core patch is applied: every email sent by Moodle is logged, successful or not.';
$string['patchmissing'] = 'The core patch is <strong>not applied</strong> in <code>lib/moodlelib.php</code>. Only failures are being logged. On the server, run: <code>php local/emaillog/cli/apply_patch.php</code> (see README). Re-run it after every Moodle update.';
$string['loggingdisabled'] = 'Logging is disabled in the plugin settings.';
$string['enabled'] = 'Enable logging';
$string['enabled_desc'] = 'Log every email Moodle hands to the mail server.';
$string['storebody'] = 'Store email content';
$string['storebody_desc'] = 'Store the text and HTML body. Required to view the content and to resend. Contains personal data.';
$string['retentiondays'] = 'Keep records for (days)';
$string['retentiondays_desc'] = 'Older records are deleted every night. 0 keeps them forever.';
$string['alerts'] = 'Failure alerts';
$string['alertthreshold'] = 'Alert threshold (failures)';
$string['alertthreshold_desc'] = 'Notify site administrators when at least this many emails fail within the window below. 0 disables alerts.';
$string['alertwindow'] = 'Alert window (minutes)';
$string['alertwindow_desc'] = 'Time window for counting failures. At most one alert is sent per window.';

// Tasks.
$string['task_resend'] = 'Resend logged emails';
$string['task_cleanup'] = 'Delete old email log records';
$string['task_checkfailures'] = 'Check for email failures';

// Report.
$string['sent24h'] = 'Accepted in the last 24h';
$string['failed24h'] = 'Failed in the last 24h';
$string['sent7d'] = 'Accepted in the last 7 days';
$string['failed7d'] = 'Failed in the last 7 days';
$string['datefrom'] = 'From';
$string['dateto'] = 'To';
$string['status_all'] = 'All';
$string['component_all'] = 'All';
$string['statussent'] = 'Accepted by mail server';
$string['statusfailed'] = 'Failed';
$string['statussent_help'] = 'The mail server accepted the email: it left Moodle. Delivery to the inbox depends on the mail server and the recipient provider.';
$string['statusfailed_help'] = 'The email did not leave Moodle. See the error below.';
$string['search'] = 'Search';
$string['search_placeholder'] = 'Email, name, subject, error, ID';
$string['apply'] = 'Filter';
$string['reset'] = 'Clear';
$string['extrafilteractive'] = 'A user or course filter is active. Click "Clear" to remove it.';
$string['col_time'] = 'Date';
$string['col_recipient'] = 'Recipient';
$string['col_type'] = 'Notification type';
$string['col_subject'] = 'Subject';
$string['col_status'] = 'Status';
$string['col_resends'] = 'Resends';
$string['col_error'] = 'Error';
$string['col_smtpid'] = 'Mail server queue ID';
$string['col_messageid'] = 'Message-ID';
$string['col_from'] = 'From';
$string['col_component'] = 'Component';
$string['col_origin'] = 'Origin';
$string['nosubject'] = '(no subject)';
$string['resendof'] = 'Resend of #{$a}';

// Details.
$string['details'] = 'Email';
$string['backtoreport'] = 'Back to email log';
$string['emailchanged'] = 'The user\'s current address is {$a}. A resend goes to the current address.';
$string['allemailsofuser'] = 'All emails of this user';
$string['replyto'] = 'Reply-to';
$string['mailer'] = 'Mailer';
$string['attachment'] = 'Attachment';
$string['attachnotresent'] = '(attachments are not resent)';
$string['requestedby'] = 'Resend requested by';
$string['body'] = 'Content';
$string['bodyhtml'] = 'HTML content';
$string['bodytext'] = 'Plain text content';
$string['bodynotstored'] = 'The content of this email was not stored.';

// Resend.
$string['resendselected'] = 'Resend selected';
$string['resendallfailed'] = 'Resend all failures in this filter ({$a})';
$string['resendhelp'] = 'Resends run in the background (cron) within a few minutes. Each attempt appears as a new row linked to the original. The current profile address of the user is used.';
$string['resendtitle'] = 'Resend emails';
$string['resendconfirm'] = '{$a} email(s) will be resent in the background with their stored content. Continue?';
$string['resendconfirmbutton'] = 'Resend';
$string['resendqueued'] = '{$a} email(s) queued for resending. Refresh this page in a few minutes to see the result.';
$string['noselection'] = 'No email selected.';
$string['toomany'] = 'Too many emails. Narrow the filter to at most {$a}.';
$string['error_nobody'] = 'Not resent: the content of the original email was not stored.';
$string['error_userdeleted'] = 'Not resent: the user was deleted.';
$string['error_usersuspended'] = 'Not resent: the user is suspended or cannot log in.';
$string['error_noaddress'] = 'Not resent: no email address.';
$string['error_blocked'] = 'Not sent: Moodle stopped the email before the mail server (empty or invalid address, deleted user or bounce limit reached).';
$string['error_skipped'] = 'Not sent: Moodle skipped the email ($CFG->noemailever or suspended user).';
$string['error_nopatch'] = 'Moodle reported success, but without the core patch the mail server response is unknown.';

// Alerts.
$string['alertsubject'] = '[{$a->site}] {$a->count} emails failed in the last {$a->minutes} minutes';
$string['alertbody'] = '{$a->count} emails failed to leave Moodle in the last {$a->minutes} minutes.

Last error: {$a->lasterror}

Email log: {$a->url}';
$string['alertsmall'] = '{$a->count} emails failed in the last {$a->minutes} minutes';

// Monthly limit.
$string['messageprovider:monthlyquota'] = 'Monthly email limit alert';
$string['task_checkquota'] = 'Check the monthly email limit';
$string['monthlyquota'] = 'Monthly email limit';
$string['monthlyquota_desc'] = 'For plans with a contracted number of emails per month. Every logged email counts (accepted + failed, resends included), per calendar month in the site timezone. The report shows the usage bar and administrators get a notification (bell + email) at the warning percentage and again at 100%. Records of the current month are never deleted by the retention cleanup.';
$string['monthlylimit'] = 'Contracted emails per month';
$string['monthlylimit_desc'] = 'Example: 10000. 0 disables the monthly limit.';
$string['monthlywarnpercent'] = 'Warn at (%)';
$string['monthlywarnpercent_desc'] = 'Percentage of the monthly limit that triggers the first alert. The second alert is sent at 100%.';
$string['upgradepercent'] = 'Show "buy more emails" button at (%)';
$string['upgradepercent_desc'] = 'From this usage percentage on, the report shows a WhatsApp button to buy more emails for the current month.';
$string['whatsappnumber'] = 'WhatsApp number to buy more emails';
$string['whatsappnumber_desc'] = 'With country and area code, digits only (example: 5511900000000). Leave empty to hide the button.';
$string['buymore'] = 'Buy more emails on WhatsApp';
$string['buymore_help'] = 'Increase the limit for the current month.';
$string['whatsappmessage'] = 'Hello! I would like to buy more emails for this month on {$a->site} ({$a->wwwroot}). Current usage: {$a->total} of {$a->limit} emails ({$a->percent}%) in {$a->month}.';
$string['quota_title'] = 'Monthly limit ({$a->month}):';
$string['quota_usage'] = '{$a->total} of {$a->limit} emails ({$a->percent}%)';
$string['quota_details'] = 'Accepted: {$a->sent} · Failed: {$a->failed} · Remaining: {$a->remaining}';
$string['quota_warning'] = 'Warning: {$a->percent}% of the monthly limit has been used (alert at {$a->warnpercent}%).';
$string['quota_exceeded'] = 'Monthly limit reached: {$a->total} of {$a->limit} contracted emails.';
$string['quotawarning_subject'] = '[{$a->site}] {$a->percent}% of the monthly email limit used';
$string['quotawarning_body'] = 'The platform has sent {$a->total} of the {$a->limit} contracted emails this month ({$a->percent}%).

Accepted: {$a->sent}
Failed: {$a->failed}
Remaining: {$a->remaining}

Email log: {$a->url}';
$string['quotaexceeded_subject'] = '[{$a->site}] Monthly email limit reached ({$a->total} of {$a->limit})';
$string['quotaexceeded_body'] = 'The platform reached the monthly email limit: {$a->total} of the {$a->limit} contracted emails ({$a->percent}%).

Accepted: {$a->sent}
Failed: {$a->failed}

Moodle keeps sending emails; check the contract with your email provider.

Email log: {$a->url}';

// Privacy.
$string['privacy:metadata:local_emaillog'] = 'Log of emails sent by Moodle.';
$string['privacy:metadata:local_emaillog:userid'] = 'Recipient user.';
$string['privacy:metadata:local_emaillog:toemail'] = 'Address the email was sent to.';
$string['privacy:metadata:local_emaillog:subject'] = 'Email subject.';
$string['privacy:metadata:local_emaillog:bodytext'] = 'Email content (text).';
$string['privacy:metadata:local_emaillog:bodyhtml'] = 'Email content (HTML).';
$string['privacy:metadata:local_emaillog:status'] = 'Whether the mail server accepted the email.';
$string['privacy:metadata:local_emaillog:errormessage'] = 'Error returned when sending failed.';
$string['privacy:metadata:local_emaillog:timecreated'] = 'When the email was sent.';
