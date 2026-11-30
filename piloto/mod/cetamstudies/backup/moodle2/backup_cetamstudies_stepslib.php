<?php
defined('MOODLE_INTERNAL') || die();
class backup_cetamstudies_activity_structure_step extends backup_activity_structure_step {
    protected function define_structure() {
        $activity = new backup_nested_element('cetamstudies', ['id'], ['name', 'timemodified']);
        $activity->set_source_table('cetamstudies', ['id' => backup::VAR_ACTIVITYID]);
        return $this->prepare_activity_structure($activity);
    }
}
