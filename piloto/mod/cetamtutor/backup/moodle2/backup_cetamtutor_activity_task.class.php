<?php
defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/backup_cetamtutor_stepslib.php');

class backup_cetamtutor_activity_task extends backup_activity_task {
    protected function define_my_settings() {
    }

    protected function define_my_steps() {
        $this->add_step(new backup_cetamtutor_activity_structure_step('cetamtutor_structure', 'cetamtutor.xml'));
    }

    public static function encode_content_links($content) {
        global $CFG;
        $url = preg_quote($CFG->wwwroot . '/mod/cetamtutor/view.php?id=', '~');
        return preg_replace('~' . $url . '(\d+)~', '\$@CETAMTUTORVIEW*$1@\$', $content);
    }
}
