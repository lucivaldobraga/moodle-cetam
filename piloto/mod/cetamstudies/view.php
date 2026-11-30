<?php
require_once(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);
[$course, $cm] = get_course_and_cm_from_cmid($id, 'cetamstudies');
require_login($course, true, $cm);
redirect(new moodle_url('/local/cetam-estudos.php', ['course' => $course->id]));
