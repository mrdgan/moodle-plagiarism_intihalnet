<?php

namespace plagiarism_intihalnet\api;

defined('MOODLE_INTERNAL') || die();

use moodle_exception;

class client {
    private string $apikey;
    private string $submitendpoint;
    private string $resultendpointbase;

    public function __construct(string $apikey, string $submitendpoint, string $resultendpointbase) {
        $this->apikey = trim($apikey);
        $this->submitendpoint = trim($submitendpoint);
        $this->resultendpointbase = rtrim(trim($resultendpointbase), '/') . '/';
    }

    public function submit_file(
        string $filepath,
        string $filename,
        string $studentid,
        string $assignmentid,
        string $courseid
    ): array {
        if (!is_readable($filepath)) {
            throw new moodle_exception('File path is not readable: ' . $filepath);
        }

        $mimetype = function_exists('mime_content_type') ? mime_content_type($filepath) : 'application/octet-stream';
        $postfields = [
            'file' => new \CURLFile($filepath, $mimetype ?: 'application/octet-stream', $filename),
            'student_id' => $studentid,
            'assignment_id' => $assignmentid,
            'course_id' => $courseid,
        ];

        return $this->execute('POST', $this->submitendpoint, $postfields);
    }

    public function get_result(string $submissionid): array {
        return $this->execute('GET', $this->resultendpointbase . rawurlencode($submissionid));
    }

    private function execute(string $method, string $url, ?array $postfields = null): array {
        $ch = curl_init();
        $options = [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTPHEADER => [
                'X-Api-Key: ' . $this->apikey,
                'Accept: application/json',
            ],
            CURLOPT_CONNECTTIMEOUT => 20,
            CURLOPT_TIMEOUT => 180,
        ];

        if ($method === 'POST') {
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = $postfields;
        }

        curl_setopt_array($ch, $options);
        $response = curl_exec($ch);
        $httpcode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($response === false || $error !== '') {
            throw new moodle_exception('cURL error: ' . $error);
        }

        $data = json_decode($response, true);
        if ($httpcode < 200 || $httpcode >= 300) {
            $message = is_array($data) && !empty($data['message']) ? $data['message'] : ('HTTP ' . $httpcode);
            throw new moodle_exception('Remote API error: ' . $message);
        }

        if (!is_array($data)) {
            throw new moodle_exception('Invalid JSON response from intihal.net');
        }

        return $data;
    }
}
