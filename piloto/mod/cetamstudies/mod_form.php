<?php
defined('MOODLE_INTERNAL') || die();
require_once($CFG->dirroot . '/course/moodleform_mod.php');

class mod_cetamstudies_mod_form extends moodleform_mod {
    public function definition() {
        $form = $this->_form;
        $form->addElement('header', 'general', get_string('general', 'form'));
        $form->addElement('text', 'name', get_string('name'));
        $form->setType('name', PARAM_TEXT);
        $form->setDefault('name', get_string('modulename', 'mod_cetamstudies'));
        $form->addRule('name', null, 'required', null, 'client');
        $form->addRule('name', null, 'maxlength', 255, 'client');
        $this->standard_coursemodule_elements();
        $this->add_action_buttons();
    }
}
