<?php

namespace plagiarism_intihalnet\service;

defined('MOODLE_INTERNAL') || die();

use context_module;
use plagiarism_intihalnet\api\client;

class submission_service {
    public static function handle_assign_upload(\core\event\base $event): void {
        global $DB;

        if (!get_config('plagiarism_intihalnet', 'enabled')) {
            return;
        }

        $apikey = (string)get_config('plagiarism_intihalnet', 'apikey');
        if ($apikey === '') {
            debugging('plagiarism_intihalnet: API key is missing.', DEBUG_DEVELOPER);
            return;
        }

        $context = $event->get_context();
        if (!$context instanceof context_module) {
            return;
        }

        $cmid = (int)$context->instanceid;
        $cm = get_coursemodule_from_id('assign', $cmid, 0, false, MUST_EXIST);
        $course = get_course($cm->course);
        $assignid = (int)$cm->instance;
        $userid = (int)$event->userid;
        if ($userid <= 0) {
            return;
        }

        $user = $DB->get_record('user', ['id' => $userid], 'id,username,idnumber', MUST_EXIST);
        $studentid = self::resolve_student_id($user);

        $allowedextensions = self::get_allowed_extensions();
        $filehashes = $event->other['pathnamehashes'] ?? [];
        if (empty($filehashes) || !is_array($filehashes)) {
            return;
        }

        $fs = get_file_storage();
        $submitendpoint = (string)get_config('plagiarism_intihalnet', 'submitendpoint');
        $resultendpointbase = (string)get_config('plagiarism_intihalnet', 'resultendpointbase');
        $client = new client($apikey, $submitendpoint, $resultendpointbase);

        foreach ($filehashes as $hash) {
            $file = $fs->get_file_by_hash($hash);
            if (!$file || $file->is_directory()) {
                continue;
            }

            $filename = $file->get_filename();
            if (!self::is_allowed_extension($filename, $allowedextensions)) {
                continue;
            }

            if ($DB->record_exists('plagiarism_intihalnet_sub', ['fileid' => $file->get_id()])) {
                continue;
            }

            $tempfile = self::copy_to_temp_file($file);
            try {
                $response = $client->submit_file(
                    $tempfile,
                    $filename,
                    $studentid,
                    (string)$assignid,
                    (string)$course->id
                );

                $record = (object)[
                    'courseid' => (int)$course->id,
                    'cmid' => (int)$cmid,
                    'assignid' => (int)$assignid,
                    'userid' => (int)$userid,
                    'studentid' => $studentid,
                    'fileid' => (int)$file->get_id(),
                    'filename' => $filename,
                    'contenthash' => $file->get_contenthash(),
                    'submissionid' => $response['submission_id'] ?? null,
                    'status' => self::normalize_status($response['status'] ?? 'queued'),
                    'similarityscore' => null,
                    'reporturl' => null,
                    'estimatedseconds' => isset($response['estimated_seconds']) ? (int)$response['estimated_seconds'] : null,
                    'attemptcount' => 0,
                    'lastchecked' => null,
                    'errormessage' => null,
                    'timecreated' => time(),
                    'timemodified' => time(),
                ];

                $DB->insert_record('plagiarism_intihalnet_sub', $record);
            } catch (\Throwable $e) {
                $record = (object)[
                    'courseid' => (int)$course->id,
                    'cmid' => (int)$cmid,
                    'assignid' => (int)$assignid,
                    'userid' => (int)$userid,
                    'studentid' => $studentid,
                    'fileid' => (int)$file->get_id(),
                    'filename' => $filename,
                    'contenthash' => $file->get_contenthash(),
                    'submissionid' => null,
                    'status' => 'failed',
                    'similarityscore' => null,
                    'reporturl' => null,
                    'estimatedseconds' => null,
                    'attemptcount' => 0,
                    'lastchecked' => null,
                    'errormessage' => substr($e->getMessage(), 0, 65000),
                    'timecreated' => time(),
                    'timemodified' => time(),
                ];

                if (!$DB->record_exists('plagiarism_intihalnet_sub', ['fileid' => $file->get_id()])) {
                    $DB->insert_record('plagiarism_intihalnet_sub', $record);
                }
            } finally {
                @unlink($tempfile);
            }
        }
    }


    private static function normalize_status(string $status): string {
        $status = strtolower(trim($status));
        if ($status === 'process') {
            return 'processing';
        }
        if ($status === '') {
            return 'unknown';
        }
        return $status;
    }

    private static function resolve_student_id(\stdClass $user): string {
        if (!empty($user->idnumber)) {
            return (string)$user->idnumber;
        }
        if (!empty($user->username)) {
            return (string)$user->username;
        }
        return (string)$user->id;
    }

    private static function get_allowed_extensions(): array {
        $raw = (string)get_config('plagiarism_intihalnet', 'filetypes');
        $parts = array_filter(array_map('trim', explode(',', strtolower($raw))));
        return array_values(array_unique($parts));
    }

    private static function is_allowed_extension(string $filename, array $allowedextensions): bool {
        if (empty($allowedextensions)) {
            return true;
        }
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        return in_array($ext, $allowedextensions, true);
    }

    private static function copy_to_temp_file(\stored_file $file): string {
        $tempdir = make_request_directory();
        $tempfile = $tempdir . '/' . $file->get_contenthash() . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $file->get_filename());
        $file->copy_content_to($tempfile);
        return $tempfile;
    }
}
