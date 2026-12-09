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

namespace local_emaillog\task;

use local_emaillog\resender;

/**
 * Background resend of a batch of emails.
 *
 * @package    local_emaillog
 * @copyright  2026
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class resend_emails extends \core\task\adhoc_task {

    /**
     * Task name.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task_resend', 'local_emaillog');
    }

    /**
     * Resends every id of the batch.
     */
    public function execute() {
        $data = $this->get_custom_data();
        $ids = array_map('intval', (array) ($data->ids ?? []));
        $requestedby = (int) ($data->requestedby ?? 0);
        $ok = 0;
        $failed = 0;
        foreach ($ids as $id) {
            try {
                if (resender::resend($id, $requestedby)) {
                    $ok++;
                } else {
                    $failed++;
                }
            } catch (\Throwable $e) {
                $failed++;
                mtrace("local_emaillog: resend of #$id failed: " . $e->getMessage());
            }
        }
        mtrace("local_emaillog: resent $ok, failed $failed.");
    }
}
