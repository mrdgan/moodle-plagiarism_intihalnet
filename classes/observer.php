<?php

namespace plagiarism_intihalnet;

defined('MOODLE_INTERNAL') || die();

class observer {
    public static function assessable_uploaded(\assignsubmission_file\event\assessable_uploaded $event): void {
        \plagiarism_intihalnet\service\submission_service::handle_assign_upload($event);
    }
}
