<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Plagiarism plugin class for intihal.net.
 *
 * @package   plagiarism_intihalnet
 * @copyright 2026 Emre Dogan
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class plagiarism_plugin_intihalnet extends plagiarism_plugin {
    /**
     * Returns an HTML string showing the plagiarism status link for a file.
     *
     * @param array $linkarray Array containing at least a 'file' key with a stored_file instance.
     * @return string HTML output or empty string.
     */
    public function get_links($linkarray) {
        global $DB;

        if (!get_config('plagiarism_intihalnet', 'enabled')) {
            return '';
        }

        $file = $linkarray['file'] ?? null;
        if (!$file instanceof stored_file) {
            return '';
        }

        $record = $DB->get_record('plagiarism_intihalnet_sub', ['fileid' => $file->get_id()]);
        if (!$record) {
            return '';
        }

        if ($record->status === 'completed' && $record->similarityscore !== null) {
            $score = format_float((float)$record->similarityscore, 2) . '%';
            if (!empty($record->reporturl)) {
                return html_writer::link(
                    $record->reporturl,
                    get_string('similarityscore', 'plagiarism_intihalnet') . ': ' . $score,
                    ['target' => '_blank', 'rel' => 'noopener noreferrer']
                );
            }
            return get_string('similarityscore', 'plagiarism_intihalnet') . ': ' . $score;
        }

        $statusstr = get_string($record->status, 'plagiarism_intihalnet', null, true);
        if (!$statusstr || $statusstr === '[[' . $record->status . ']]') {
            $statusstr = s($record->status);
        }
        return get_string('pluginname', 'plagiarism_intihalnet') . ': ' . $statusstr;
    }

    /**
     * Saves plugin form elements (no-op for this plugin).
     *
     * @param \stdClass $data Form data.
     */
    public function save_form_elements($data) {
        return;
    }

    /**
     * Returns plugin-specific form elements for the module settings form.
     *
     * @param \MoodleQuickForm $mform The form object.
     * @param \context $context The current context.
     * @param string $modulename The module name.
     * @param \stdClass $cm The course module object.
     * @return bool False as this plugin has no per-module settings.
     */
    public function get_form_elements_module($mform, $context, $modulename, $cm) {
        return false;
    }

    /**
     * Returns whether the plugin is currently enabled.
     *
     * @return bool True if enabled.
     */
    public function is_enabled() {
        return (bool)get_config('plagiarism_intihalnet', 'enabled');
    }
}
