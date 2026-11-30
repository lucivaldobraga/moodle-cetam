<?php
defined('MOODLE_INTERNAL') || die();
class restore_cetamstudies_activity_structure_step extends restore_activity_structure_step {
    protected function define_structure() {
        return $this->prepare_activity_structure([new restore_path_element('cetamstudies', '/activity/cetamstudies')]);
    }
    protected function process_cetamstudies($data) {
        global $DB;
        $data = (object) $data;
        $data->course = $this->get_courseid();
        unset($data->id);
        $this->apply_activity_instance($DB->insert_record('cetamstudies', $data));
    }
}
