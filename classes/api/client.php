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

namespace plagiarism_intihalnet\api;

use moodle_exception;

/**
 * HTTP client for the intihal.net plagiarism API.
 *
 * @package   plagiarism_intihalnet
 * @copyright 2026 Emre Dogan
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class client {
    /** @var string API key used for authenticating requests. */
    private string $apikey;
    /** @var string URL of the file submission endpoint. */
    private string $submitendpoint;
    /** @var string Base URL used when querying result endpoints. */
    private string $resultendpointbase;

    /**
     * Constructor.
     *
     * @param string $apikey API key.
     * @param string $submitendpoint Submit endpoint URL.
     * @param string $resultendpointbase Result endpoint base URL.
     */
    public function __construct(string $apikey, string $submitendpoint, string $resultendpointbase) {
        $this->apikey = trim($apikey);
        $this->submitendpoint = trim($submitendpoint);
        $this->resultendpointbase = rtrim(trim($resultendpointbase), '/') . '/';
    }

    /**
     * Submits a file to intihal.net for plagiarism checking.
     *
     * @param string $filepath Local path to the file.
     * @param string $filename Original filename.
     * @param string $studentid Student identifier.
     * @param string $assignmentid Assignment identifier.
     * @param string $courseid Course identifier.
     * @return array Decoded JSON response from the API.
     * @throws moodle_exception On cURL error or non-2xx HTTP response.
     */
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

    /**
     * Retrieves the plagiarism result for a given submission.
     *
     * @param string $submissionid Submission identifier returned by the API.
     * @return array Decoded JSON response from the API.
     * @throws moodle_exception On cURL error or non-2xx HTTP response.
     */
    public function get_result(string $submissionid): array {
        return $this->execute('GET', $this->resultendpointbase . rawurlencode($submissionid));
    }

    /**
     * Executes a cURL request and returns the decoded JSON body.
     *
     * @param string $method HTTP method ('GET' or 'POST').
     * @param string $url Request URL.
     * @param array|null $postfields POST fields for multipart/form-data requests.
     * @return array Decoded JSON response.
     * @throws moodle_exception On cURL error, non-2xx HTTP status, or invalid JSON.
     */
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
