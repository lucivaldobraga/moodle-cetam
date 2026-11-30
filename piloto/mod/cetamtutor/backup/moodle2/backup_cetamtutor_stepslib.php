<?php
defined('MOODLE_INTERNAL') || die();

class backup_cetamtutor_activity_structure_step extends backup_activity_structure_step {
    protected function define_structure() {
        $tutor = new backup_nested_element('cetamtutor', ['id'], ['name', 'timemodified']);
        $tutor->set_source_table('cetamtutor', ['id' => backup::VAR_ACTIVITYID]);
        $courseid = $this->get_task()->get_courseid();
        $contextid = context_course::instance($courseid)->id;
        $settings = new backup_nested_element('tutorconfiguration', [], ['coursecontextid', 'settingsjson']);
        $tutor->add_child($settings);
        $settings->set_source_array([[
            'coursecontextid' => $contextid,
            'settingsjson' => get_config('local_cetamtutor', 'curso_' . $courseid) ?: '{}',
        ]]);
        $settings->annotate_files('local_cetam', 'tutorfontes', null, $contextid);
        $settings->annotate_files('local_cetam', 'tutortexto', null, $contextid);
        return $this->prepare_activity_structure($tutor);
    }
}
