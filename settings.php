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

/**
 * Admin settings for the intihal.net plagiarism plugin.
 *
 * @package   plagiarism_intihalnet
 * @copyright 2026 Emre Dogan
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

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
