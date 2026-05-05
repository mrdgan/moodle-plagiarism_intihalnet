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

namespace plagiarism_intihalnet\service;

use plagiarism_intihalnet\api\client;

/**
 * Service for polling pending plagiarism results from intihal.net.
 *
 * @package   plagiarism_intihalnet
 * @copyright 2026 Emre Dogan
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class result_service {
    /**
     * Polls intihal.net for results on all pending submission records.
     *
     * @param int $limit Maximum number of records to process in one run.
     */
    public static function poll_pending_records(int $limit = 100): void {
        global $DB;

        if (!get_config('plagiarism_intihalnet', 'enabled')) {
            return;
        }

        $apikey = (string)get_config('plagiarism_intihalnet', 'apikey');
        if ($apikey === '') {
            return;
        }

        $submitendpoint = (string)get_config('plagiarism_intihalnet', 'submitendpoint');
        $resultendpointbase = (string)get_config('plagiarism_intihalnet', 'resultendpointbase');
        $maxattempts = (int)get_config('plagiarism_intihalnet', 'maxattempts');
        $client = new client($apikey, $submitendpoint, $resultendpointbase);

        $pendingstatuses = ['queued', 'processing', 'unknown'];
        [$insql, $params] = $DB->get_in_or_equal($pendingstatuses, SQL_PARAMS_NAMED, 'st');
        $sql = "status $insql AND submissionid IS NOT NULL";
        $records = $DB->get_records_select('plagiarism_intihalnet_sub', $sql, $params, 'timemodified ASC', '*', 0, $limit);

        foreach ($records as $record) {
            $record->attemptcount = (int)$record->attemptcount + 1;
            $record->lastchecked = time();
            $record->timemodified = time();

            if ($maxattempts > 0 && $record->attemptcount > $maxattempts) {
                $record->status = 'failed';
                $record->errormessage = 'Maximum polling attempts exceeded';
                $DB->update_record('plagiarism_intihalnet_sub', $record);
                continue;
            }

            try {
                $result = $client->get_result((string)$record->submissionid);
                $record->status = self::normalize_status($result['status'] ?? 'unknown');
                $record->similarityscore = isset($result['similarity_score']) ? (float)$result['similarity_score'] : null;
                $record->reporturl = $result['report_url'] ?? null;
                $record->errormessage = null;
                $DB->update_record('plagiarism_intihalnet_sub', $record);
            } catch (\Throwable $e) {
                $record->errormessage = substr($e->getMessage(), 0, 65000);
                $DB->update_record('plagiarism_intihalnet_sub', $record);
            }
        }
    }

    /**
     * Normalises a raw API status string to a known internal value.
     *
     * @param string $status Raw status string from the API.
     * @return string Normalised status string.
     */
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
}
