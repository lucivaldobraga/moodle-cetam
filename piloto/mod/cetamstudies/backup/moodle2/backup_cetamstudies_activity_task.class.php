<?php
defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/backup_cetamstudies_stepslib.php');

class backup_cetamstudies_activity_task extends backup_activity_task {
    protected function define_my_settings() {
    }

    protected function define_my_steps() {
        $this->add_step(new backup_cetamstudies_activity_structure_step('cetamstudies_structure', 'cetamstudies.xml'));
    }

    public static function encode_content_links($content) {
        global $CFG;
        $url = preg_quote($CFG->wwwroot . '/mod/cetamstudies/view.php?id=', '~');
        return preg_replace('~' . $url . '(\d+)~', '\$@CETAMSTUDIESVIEW*$1@\$', $content);
    }
}
