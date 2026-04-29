<?php

defined('MOODLE_INTERNAL') || die();

class plagiarism_plugin_intihalnet extends plagiarism_plugin {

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

    public function save_form_elements($data) {
        return;
    }

    public function get_form_elements_module($mform, $context, $modulename, $cm) {
        return false;
    }

    public function is_enabled() {
        return (bool)get_config('plagiarism_intihalnet', 'enabled');
    }
}
