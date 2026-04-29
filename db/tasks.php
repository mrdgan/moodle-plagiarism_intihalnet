<?php

defined('MOODLE_INTERNAL') || die();

$tasks = [
    [
        'classname' => '\\plagiarism_intihalnet\\task\\poll_results',
        'blocking' => 0,
        'minute' => '*/5',
        'hour' => '*',
        'day' => '*',
        'dayofweek' => '*',
        'month' => '*'
    ],
];
