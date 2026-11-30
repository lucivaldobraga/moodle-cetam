<?php
defined('MOODLE_INTERNAL') || die();

class restore_cetamtutor_activity_structure_step extends restore_activity_structure_step {
    private ?int $sourcecontextid = null;

    protected function define_structure() {
        return $this->prepare_activity_structure([
            new restore_path_element('cetamtutor', '/activity/cetamtutor'),
            new restore_path_element('tutorconfiguration', '/activity/cetamtutor/tutorconfiguration'),
        ]);
    }

    protected function process_cetamtutor($data) {
        global $DB;
        $data = (object) $data;
        $data->course = $this->get_courseid();
        unset($data->id);
        $this->apply_activity_instance($DB->insert_record('cetamtutor', $data));
    }

    protected function process_tutorconfiguration($data) {
        $this->sourcecontextid = (int) $data['coursecontextid'];
        $settings = json_decode($data['settingsjson'] ?? '{}', true);
        $key = 'curso_' . $this->get_courseid();
        // Several tutor resources share one course configuration. Preserve existing destination choices.
        if (is_array($settings) && $settings && get_config('local_cetamtutor', $key) === false) {
            $restored = [
                'enabled' => (bool) ($settings['enabled'] ?? true),
                'instruction' => core_text::substr(clean_param($settings['instruction'] ?? '', PARAM_TEXT), 0, 2000),
                'fallback' => core_text::substr(clean_param($settings['fallback'] ?? '', PARAM_TEXT), 0, 500),
            ];
            set_config($key, json_encode($restored, JSON_THROW_ON_ERROR), 'local_cetamtutor');
        }
    }

    protected function after_execute() {
        if ($this->sourcecontextid !== null) {
            $this->add_related_files('local_cetam', 'tutorfontes', null, $this->sourcecontextid);
            $this->add_related_files('local_cetam', 'tutortexto', null, $this->sourcecontextid);
        }
    }
}
