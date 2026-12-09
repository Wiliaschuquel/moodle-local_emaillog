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
 * Applies, checks or reverts the core patch in lib/moodlelib.php.
 *
 * @package    local_emaillog
 * @copyright  2026
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$options, $unrecognized] = cli_get_params(
    ['check' => false, 'revert' => false, 'help' => false],
    ['c' => 'check', 'r' => 'revert', 'h' => 'help']
);

if ($options['help']) {
    echo "Core patch for local_emaillog (lib/moodlelib.php, email_to_user()).

Options:
  (none)        Apply the patch
  -c, --check   Only show whether the patch is applied
  -r, --revert  Remove the patch
  -h, --help    This help

Example:
  sudo -u www-data php local/emaillog/cli/apply_patch.php
";
    exit(0);
}

$applied = \local_emaillog\patcher::is_applied(true);

if ($options['check']) {
    cli_writeln($applied ? 'OK: patch is applied.' : 'MISSING: patch is NOT applied.');
    exit($applied ? 0 : 1);
}

try {
    if ($options['revert']) {
        cli_writeln(\local_emaillog\patcher::revert());
    } else {
        cli_writeln(\local_emaillog\patcher::apply());
    }
    cli_writeln('If PHP OPcache has validate_timestamps=0, restart PHP-FPM / Apache now.');
} catch (\moodle_exception $e) {
    cli_error($e->debuginfo ?: $e->getMessage());
}
