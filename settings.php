<?php

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('plagiarism_intihalnet', get_string('pluginname', 'plagiarism_intihalnet'));

    $settings->add(new admin_setting_configcheckbox(
        'plagiarism_intihalnet/enabled',
        get_string('enabled', 'plagiarism_intihalnet'),
        get_string('enabled_desc', 'plagiarism_intihalnet'),
        1
    ));

    $settings->add(new admin_setting_configpasswordunmask(
        'plagiarism_intihalnet/apikey',
        get_string('apikey', 'plagiarism_intihalnet'),
        get_string('apikey_desc', 'plagiarism_intihalnet'),
        ''
    ));

    $settings->add(new admin_setting_configtext(
        'plagiarism_intihalnet/submitendpoint',
        get_string('submitendpoint', 'plagiarism_intihalnet'),
        get_string('submitendpoint_desc', 'plagiarism_intihalnet'),
        'https://app.intihal.net/api/lms/submit',
        PARAM_URL
    ));

    $settings->add(new admin_setting_configtext(
        'plagiarism_intihalnet/resultendpointbase',
        get_string('resultendpointbase', 'plagiarism_intihalnet'),
        get_string('resultendpointbase_desc', 'plagiarism_intihalnet'),
        'https://app.intihal.net/api/lms/result/',
        PARAM_URL
    ));

    $settings->add(new admin_setting_configtext(
        'plagiarism_intihalnet/pollbatchsize',
        get_string('pollbatchsize', 'plagiarism_intihalnet'),
        get_string('pollbatchsize_desc', 'plagiarism_intihalnet'),
        100,
        PARAM_INT
    ));

    $settings->add(new admin_setting_configtext(
        'plagiarism_intihalnet/maxattempts',
        get_string('maxattempts', 'plagiarism_intihalnet'),
        get_string('maxattempts_desc', 'plagiarism_intihalnet'),
        50,
        PARAM_INT
    ));

    $settings->add(new admin_setting_configtext(
        'plagiarism_intihalnet/filetypes',
        get_string('filetypes', 'plagiarism_intihalnet'),
        get_string('filetypes_desc', 'plagiarism_intihalnet'),
        'pdf,doc,docx',
        PARAM_TEXT
    ));

    $ADMIN->add('plagiarism', $settings);
}
