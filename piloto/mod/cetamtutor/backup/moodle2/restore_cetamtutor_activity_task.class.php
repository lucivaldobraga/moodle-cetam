<?php
defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/restore_cetamtutor_stepslib.php');

class restore_cetamtutor_activity_task extends restore_activity_task {
    protected function define_my_settings() {
    }

    protected function define_my_steps() {
        $this->add_step(new restore_cetamtutor_activity_structure_step('cetamtutor_structure', 'cetamtutor.xml'));
    }

    public static function define_decode_contents() {
        return [];
    }

    public static function define_decode_rules() {
        return [new restore_decode_rule('CETAMTUTORVIEW', '/mod/cetamtutor/view.php?id=$1', 'course_module')];
    }
}
