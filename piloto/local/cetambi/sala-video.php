<?php
require_once dirname(__DIR__,3).'/config.php';
require_once __DIR__.'/sala-video-form.php';
$id=required_param('id',PARAM_INT);$cmid=optional_param('lesson',0,PARAM_INT);
$course=get_course($id);require_login($course);
$context=context_course::instance($id);require_capability('moodle/course:manageactivities',$context);
if (!\local_cetambi\lesson_classroom::enabled($course)) {throw new moodle_exception('invalidcourseid');}
$info=get_fast_modinfo($course);$cm=$cmid?$info->get_cm($cmid):null;
if ($cm && $cm->modname!=='page') {throw new invalid_parameter_exception('Selecione uma videoaula.');}
if ($cm) {require_capability('moodle/course:manageactivities',$cm->context);}
$page=$cm?$DB->get_record('page',['id'=>$cm->instance,'course'=>$id],'*',MUST_EXIST):null;
$current=\local_cetambi\lesson_video::inspect($page->content??'<p></p>');
$url=new moodle_url('/local/portal/sala-video.php',['id'=>$id,'lesson'=>$cmid]);
$back=\local_cetambi\lesson_classroom::url($id,$cmid?['lesson'=>$cmid]:[]);
$PAGE->set_url($url);$PAGE->set_context($context);$PAGE->set_course($course);$PAGE->set_pagelayout('base');
$PAGE->add_body_class('portal-video-editor');$PAGE->requires->css(new moodle_url('/portal-assets/lesson-editor.css',['v'=>1]));
$PAGE->set_title($cm?'Editar videoaula':'Adicionar videoaula');$PAGE->set_heading($course->fullname);
$sections=[];foreach($info->get_section_info_all() as $section) {if ($section->uservisible || $cm?->sectionnum===$section->section) {$sections[$section->section]=get_section_name($course,$section);}}
$maxbytes=get_max_upload_file_size($CFG->maxbytes,$course->maxbytes);
$form=new local_cetambi_lesson_video_form($url,['course'=>$course,'cmid'=>$cmid,'sections'=>$sections,'hasmedia'=>$current['hasmedia'],'maxbytes'=>$maxbytes]);
$form->set_data((object)['name'=>$page->name??'','sectionnum'=>$cm?$cm->sectionnum:(array_key_first($sections)??0),'description'=>$current['description'],'videolink'=>$current['url']]);
if ($form->is_cancelled()) {redirect($back);}
if ($data=$form->get_data()) {
    require_sesskey();$upload=null;
    if ($data->videosource==='file') {
        $files=get_file_storage()->get_area_files(context_user::instance($USER->id)->id,'user','draft',(int)$data->videofile,'id',false);
        $upload=$files?reset($files):null;
    }
    $saved=\local_cetambi\lesson_video::save($course,$cm,$data,$upload);
    redirect(\local_cetambi\lesson_classroom::url($id,['lesson'=>$saved]),'Videoaula salva.',null,\core\output\notification::NOTIFY_SUCCESS);
}
echo $OUTPUT->header();echo html_writer::link($back,'Voltar à sala',['class'=>'video-editor-back']);
echo $OUTPUT->heading($cm?'Editar videoaula':'Adicionar videoaula',1);
echo html_writer::tag('p','Envie um arquivo MP4 ou cole um link do YouTube, Vimeo ou MP4.',['class'=>'video-editor-intro']);
$form->display();echo $OUTPUT->footer();
