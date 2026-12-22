<?php
defined('MOODLE_INTERNAL') || die();
require_once $CFG->libdir.'/formslib.php';
final class local_cetambi_lesson_video_form extends moodleform {
    public function definition(): void {
        $m=$this->_form;$c=$this->_customdata;
        foreach(['id'=>$c['course']->id,'lesson'=>$c['cmid']] as $key=>$value) {$m->addElement('hidden',$key,$value);$m->setType($key,PARAM_INT);}
        $m->addElement('text','name','Título da aula',['maxlength'=>255]);$m->setType('name',PARAM_TEXT);$m->addRule('name','Informe o título.','required',null,'client');
        $m->addElement('select','sectionnum','Módulo / seção',$c['sections']);$m->setType('sectionnum',PARAM_INT);
        if ($c['cmid']) {$m->hardFreeze('sectionnum');}
        $choices=['file'=>'Enviar arquivo MP4','link'=>'Colar link ou incorporação'];
        if ($c['hasmedia']) {$choices=['keep'=>'Manter o vídeo atual']+$choices;}
        $m->addElement('select','videosource','Vídeo',$choices);$m->setDefault('videosource',$c['hasmedia']?'keep':'file');
        $m->addElement('filepicker','videofile','Arquivo MP4',null,['accepted_types'=>['.mp4'],'maxbytes'=>$c['maxbytes']]);
        $m->hideIf('videofile','videosource','neq','file');
        $m->addElement('textarea','videolink','Link do vídeo',['rows'=>3,'placeholder'=>'Cole o link do YouTube, Vimeo ou MP4. Também aceita a incorporação do YouTube/Vimeo.']);$m->setType('videolink',PARAM_RAW_TRIMMED);
        $m->hideIf('videolink','videosource','neq','link');
        $m->addElement('textarea','description','Descrição (opcional)',['rows'=>4]);$m->setType('description',PARAM_TEXT);
        $this->add_action_buttons(true,$c['cmid']?'Salvar alterações':'Adicionar videoaula');
    }
    public function validation($data,$files): array {
        $errors=parent::validation($data,$files);
        if ($data['videosource']==='file') {
            global $USER;
            // get_new_filename() calls is_validated(); invoking it here recurses into validation().
            $draftid=(int)($data['videofile']??0);
            $files=$draftid?get_file_storage()->get_area_files(context_user::instance($USER->id)->id,'user','draft',$draftid,'id DESC',false):[];
            if (!$files) {$errors['videofile']='Selecione um arquivo MP4.';}
            else if (count($files)>1) {$errors['videofile']='Envie um vídeo por aula.';}
        }
        if ($data['videosource']==='link') {
            try {\local_cetambi\lesson_video::source($data['videolink']??'');}
            catch (Throwable $e) {$errors['videolink']=$e->debuginfo?:'Use um link válido do YouTube, Vimeo ou MP4.';}
        }
        return $errors;
    }
}
