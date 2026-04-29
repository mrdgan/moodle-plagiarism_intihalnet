<?php

namespace plagiarism_intihalnet\task;

defined('MOODLE_INTERNAL') || die();

class poll_results extends \core\task\scheduled_task {
    public function get_name(): string {
        return get_string('task_poll_results', 'plagiarism_intihalnet');
    }

    public function execute() {
        $limit = (int)get_config('plagiarism_intihalnet', 'pollbatchsize');
        if ($limit <= 0) {
            $limit = 100;
        }

        \plagiarism_intihalnet\service\result_service::poll_pending_records($limit);
    }
}
