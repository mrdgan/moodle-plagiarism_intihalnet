<?php

namespace plagiarism_intihalnet\service;

defined('MOODLE_INTERNAL') || die();

use plagiarism_intihalnet\api\client;

class result_service {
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
