<?php
defined('MOODLE_INTERNAL') || die();
if (optional_param('manage',0,PARAM_BOOL) || isguestuser()) {
    require $CFG->dirroot.'/course/format/topics/format.php';
} else {
    define('PORTAL_NATIVE_COURSE',true);
    (static function($nativecourseobject) {
        global $CFG,$DB,$USER,$PAGE,$OUTPUT,$COURSE,$SESSION;
        $course=$nativecourseobject;
        require $CFG->dirroot.'/local/cetambi/sala-demo.php';
    })($course);
}
