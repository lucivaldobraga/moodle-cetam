<?php
defined('MOODLE_INTERNAL') || die();
require_once $CFG->dirroot.'/course/format/topics/lib.php';
/** Native Moodle course format; activities, grades and editing remain native. */
class format_portal extends format_topics {
    public function uses_course_index() {return optional_param('manage',0,PARAM_BOOL);}
}

/** Native inline section editing must resolve against this course format. */
function format_portal_inplace_editable($itemtype,$itemid,$newvalue) {
    global $DB,$CFG;
    require_once $CFG->dirroot.'/course/lib.php';
    if(in_array($itemtype,['sectionname','sectionnamenl'],true)) {
        $section=$DB->get_record_sql('SELECT s.* FROM {course_sections} s JOIN {course} c ON c.id=s.course WHERE s.id=? AND c.format=?',[$itemid,'portal'],MUST_EXIST);
        return course_get_format($section->course)->inplace_editable_update_section_name($section,$itemtype,$newvalue);
    }
}
