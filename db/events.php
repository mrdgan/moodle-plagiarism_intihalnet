<?php

defined('MOODLE_INTERNAL') || die();

$observers = [
    [
        'eventname' => '\\assignsubmission_file\\event\\assessable_uploaded',
        'callback' => '\\plagiarism_intihalnet\\observer::assessable_uploaded',
        'internal' => false,
        'priority' => 9999,
    ],
];
