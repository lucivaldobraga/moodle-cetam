<?php
defined('MOODLE_INTERNAL') || die();
require_once $CFG->libdir.'/formslib.php';
final class local_cetambi_lesson_notes_form extends moodleform {
    public function definition(): void {
        $form=$this->_form;
        foreach(['id'=>$this->_customdata['courseid'],'lesson'=>$this->_customdata['cmid']] as $name=>$value){
            $form->addElement('hidden',$name,$value);$form->setType($name,PARAM_INT);
        }
        $form->addElement('hidden','action','notes');$form->setType('action',PARAM_ALPHA);
        $form->addElement('editor','notes_editor','Minhas anotações',['rows'=>18],\local_cetambi\lesson_notes::options());
        $form->setType('notes_editor',PARAM_RAW);
        $form->addElement('submit','savenotes','Salvar');
    }
}
