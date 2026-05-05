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
 * Report page showing plagiarism submission records for intihal.net.
 *
 * @package   plagiarism_intihalnet
 * @copyright 2026 Emre Dogan
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

$courseid = optional_param('courseid', 0, PARAM_INT);
$cmid = optional_param('cmid', 0, PARAM_INT);
$userid = optional_param('userid', 0, PARAM_INT);

if ($courseid) {
    require_login($courseid);
    $course = get_course($courseid);
    $context = context_course::instance($courseid);
    require_capability('plagiarism/intihalnet:viewallreports', $context);
    $PAGE->set_context($context);
    $PAGE->set_course($course);
    $PAGE->set_url(new moodle_url('/plagiarism/intihalnet/report.php', ['courseid' => $courseid]));
    $PAGE->set_title(get_string('reports', 'plagiarism_intihalnet'));
    $PAGE->set_heading(format_string($course->fullname));

    $params = ['courseid' => $courseid];
    $wheres = ['courseid = :courseid'];
    if ($cmid) {
        $params['cmid'] = $cmid;
        $wheres[] = 'cmid = :cmid';
    }
    if ($userid) {
        $params['userid'] = $userid;
        $wheres[] = 'userid = :userid';
    }

    $sql = implode(' AND ', $wheres);
    $records = $DB->get_records_select('plagiarism_intihalnet_sub', $sql, $params, 'timecreated DESC');
} else {
    require_login();
    $context = context_system::instance();
    require_capability('moodle/site:config', $context);
    $PAGE->set_context($context);
    $PAGE->set_url(new moodle_url('/plagiarism/intihalnet/report.php'));
    $PAGE->set_title(get_string('reports', 'plagiarism_intihalnet'));
    $PAGE->set_heading(get_string('reports', 'plagiarism_intihalnet'));
    $records = $DB->get_records('plagiarism_intihalnet_sub', null, 'timecreated DESC', '*', 0, 200);
}

echo $OUTPUT->header();

echo html_writer::tag('h3', get_string('reports', 'plagiarism_intihalnet'));

if (!$records) {
    echo html_writer::div(get_string('nostatusrecords', 'plagiarism_intihalnet'));
    echo $OUTPUT->footer();
    exit;
}

$table = new html_table();
$table->head = [
    get_string('submissionid', 'plagiarism_intihalnet'),
    get_string('filename', 'plagiarism_intihalnet'),
    get_string('student', 'plagiarism_intihalnet'),
    get_string('assignment', 'plagiarism_intihalnet'),
    get_string('status', 'plagiarism_intihalnet'),
    get_string('similarityscore', 'plagiarism_intihalnet'),
    get_string('lastchecked', 'plagiarism_intihalnet'),
    get_string('viewreport', 'plagiarism_intihalnet'),
];

foreach ($records as $record) {
    $student = $DB->get_field('user', 'username', ['id' => $record->userid]) ?: (string)$record->userid;
    $assignname = $DB->get_field('assign', 'name', ['id' => $record->assignid]) ?: (string)$record->assignid;
    $status = get_string($record->status, 'plagiarism_intihalnet', null, true);
    if ($status === '[[' . $record->status . ']]') {
        $status = s($record->status);
    }
    $reportlink = '-';
    if (!empty($record->reporturl)) {
        $reportlink = html_writer::link(
            $record->reporturl,
            get_string('viewreport', 'plagiarism_intihalnet'),
            ['target' => '_blank', 'rel' => 'noopener']
        );
    }

    $table->data[] = [
        s((string)$record->submissionid),
        s($record->filename),
        s($student),
        s($assignname),
        s($status),
        $record->similarityscore !== null ? format_float((float)$record->similarityscore, 2) . '%' : '-',
        !empty($record->lastchecked) ? userdate($record->lastchecked) : '-',
        $reportlink,
    ];
}

echo html_writer::table($table);
echo $OUTPUT->footer();
