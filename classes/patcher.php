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
 * Applies / reverts / checks the small patch in lib/moodlelib.php (email_to_user()).
 *
 * @package    local_emaillog
 * @copyright  2026
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class patcher {

    /** Marker written in moodlelib.php. */
    const MARKER = 'LOCAL_EMAILLOG_PATCH_BEGIN';

    /** @var bool|null */
    protected static $applied = null;

    /**
     * Path to lib/moodlelib.php.
     *
     * @return string
     */
    public static function target(): string {
        global $CFG;
        return $CFG->libdir . '/moodlelib.php';
    }

    /**
     * The code that replaces "if ($mail->send()) {".
     *
     * @return string
     */
    public static function patch_code(): string {
        return
            "    // " . self::MARKER . " (local_emaillog). Revert: php local/emaillog/cli/apply_patch.php --revert\n" .
            "    \$localemaillogsent = \$mail->send();\n" .
            "    component_callback('local_emaillog', 'after_email_send',\n" .
            "        [\$mail, \$user, \$from, \$subject, \$messagetext, \$messagehtml, \$attachname, \$localemaillogsent]);\n" .
            "    // LOCAL_EMAILLOG_PATCH_END\n" .
            "    if (\$localemaillogsent) {\n";
    }

    /**
     * Is the patch present?
     *
     * @param bool $refresh Re-read the file.
     * @return bool
     */
    public static function is_applied(bool $refresh = false): bool {
        if (self::$applied === null || $refresh) {
            $content = @file_get_contents(self::target());
            self::$applied = $content !== false && strpos($content, self::MARKER) !== false;
        }
        return self::$applied;
    }

    /**
     * Applies the patch.
     *
     * @return string Result message (English, for CLI).
     * @throws \moodle_exception
     */
    public static function apply(): string {
        $file = self::target();
        $content = file_get_contents($file);
        if (strpos($content, self::MARKER) !== false) {
            return 'Patch already applied: ' . $file;
        }
        $pattern = '/^    if \(\$mail->send\(\)\) \{\r?\n/m';
        $matches = preg_match_all($pattern, $content);
        if ($matches !== 1) {
            throw new \moodle_exception('error', 'error', '', null,
                "Expected exactly one line '    if (\$mail->send()) {' in $file, found $matches. Apply the patch manually (see README).");
        }
        $code = self::patch_code();
        self::write($file, preg_replace_callback($pattern, function() use ($code) {
            return $code;
        }, $content, 1));
        self::$applied = true;
        return 'Patch applied to ' . $file . ' (backup: ' . $file . '.emaillog-bak)';
    }

    /**
     * Removes the patch.
     *
     * @return string
     */
    public static function revert(): string {
        $file = self::target();
        $content = file_get_contents($file);
        if (strpos($content, self::MARKER) === false) {
            return 'Patch is not applied: ' . $file;
        }
        $pattern = '/^    \/\/ ' . self::MARKER . '.*?^    if \(\$localemaillogsent\) \{\r?\n/ms';
        $new = preg_replace_callback($pattern, function() {
            return "    if (\$mail->send()) {\n";
        }, $content, 1);
        if ($new === null || $new === $content) {
            throw new \moodle_exception('error', 'error', '', null, 'Could not find the patch block. Revert it manually.');
        }
        self::write($file, $new);
        self::$applied = false;
        return 'Patch removed from ' . $file;
    }

    /**
     * Writes the file with a backup.
     *
     * @param string $file
     * @param string $content
     */
    protected static function write(string $file, string $content): void {
        if (!is_writable($file)) {
            throw new \moodle_exception('error', 'error', '', null,
                "$file is not writable by this user. Run the script as the web server user or root.");
        }
        copy($file, $file . '.emaillog-bak');
        if (file_put_contents($file, $content) === false) {
            throw new \moodle_exception('error', 'error', '', null, "Could not write $file");
        }
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($file, true);
        }
    }
}
