<?php
define('CLI_SCRIPT', true);
require '/var/www/html/config.php';
foreach ($DB->get_records_select('course', 'id > 1', [], 'id', 'id,fullname,shortname,enablecompletion,showgrades,visible') as $course) {
    $result = ['course' => $course, 'grades' => [], 'completion' => [], 'restrictions' => []];
    $result['grades'] = array_values($DB->get_records('grade_items', ['courseid' => $course->id], 'id',
        'id,itemtype,itemmodule,iteminstance,itemname,grademin,grademax,gradepass,needsupdate'));
    $result['completion'] = array_values($DB->get_records('course_completion_criteria', ['course' => $course->id]));
    foreach ($DB->get_records('course_modules', ['course' => $course->id], 'id', 'id,availability,completion,completiongradeitemnumber') as $cm) {
        if ($cm->availability) { $result['restrictions'][] = $cm; }
    }
    echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
}
echo 'MYCOURSES=' . get_config('core', 'enablemycourses') . "\n";
echo 'HOME=' . get_config('core', 'defaulthomepage') . "\n";
