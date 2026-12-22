<?php
// CLI validation uses disposable activities and rolls back their database changes.
define('CLI_SCRIPT',true);require '/var/www/html/config.php';
require_once $CFG->dirroot.'/course/lib.php';
$course=$DB->get_record('course',['idnumber'=>'PORTAL-DEMO-VIDEO'],'*',MUST_EXIST);
$qa=json_decode(file_get_contents('/tmp/portal-sala-demo-qa.json'));
if (!$qa || $qa->courseid!=$course->id) {throw new RuntimeException('Crie primeiro as contas fictícias da demo.');}
\core\session\manager::set_user($DB->get_record('user',['id'=>$qa->teacher->id],'*',MUST_EXIST));
function video_check($ok,$label){if(!$ok)throw new RuntimeException($label);echo 'OK: '.$label.PHP_EOL;}
foreach(['https://youtu.be/abcdefghijk','https://www.youtube.com/watch?v=abcdefghijk','<iframe src="https://www.youtube.com/embed/abcdefghijk" onload="alert(1)"></iframe>'] as $src){
    $s=\local_cetambi\lesson_video::source($src);video_check($s['url']==='https://www.youtube-nocookie.com/embed/abcdefghijk','Link/incorporação normalizado sem executar HTML');
}
foreach(['javascript:alert(1)','https://youtube.com.evil.example/embed/abcdefghijk','<iframe src="https://evil.example/"></iframe>','http://vimeo.com/123','https://127.0.0.1/a.mp4'] as $bad){
    $rejected=false;try{\local_cetambi\lesson_video::source($bad);}catch(invalid_parameter_exception $e){$rejected=true;}video_check($rejected,'Origem não suportada rejeitada');
}
$before=$DB->count_records('course_modules',['course'=>$course->id]);$manifest=get_config('local_cetambi','sala_demo_'.$course->id);
$tx=$DB->start_delegated_transaction();
try {
    $data=(object)['name'=>'QA temporário · editor de vídeo','sectionnum'=>1,'description'=>'Texto simples sem HTML.','videosource'=>'link','videolink'=>'https://vimeo.com/123456789'];
    $id=\local_cetambi\lesson_video::save($course,null,$data,null);$cm=get_fast_modinfo($course)->get_cm($id);
    video_check($cm->name===$data->name,'Videoaula criada como atividade Moodle');
    $p=$DB->get_record('page',['id'=>$cm->instance],'*',MUST_EXIST);
    $render=\local_cetambi\lesson_classroom::content($p,$cm->context);
    video_check($render['isvideo']&&str_contains($render['media'],'player.vimeo.com/video/123456789'),'Vídeo incorporado ocupa o player da sala');
    $mapping=json_decode(get_config('local_cetambi','sala_demo_'.$course->id),true);$row=end($mapping['lessons']);
    video_check($DB->record_exists('forum_discussions',['id'=>$row['discussionid']]),'Discussão criada junto com a videoaula');
    $source=get_file_storage()->get_area_files(context_module::instance(370)->id,'mod_page','content',0,'id',false);$mp4=null;
    foreach($source as $file){if($file->get_mimetype()==='video/mp4'){$mp4=$file;break;}}
    video_check((bool)$mp4,'Arquivo real MP4 disponível para teste');
    $extra=get_file_storage()->create_file_from_string(['contextid'=>$cm->context->id,'component'=>'mod_page','filearea'=>'content','itemid'=>0,'filepath'=>'/','filename'=>'preservar.txt'],'Material existente');
    $data->videosource='file';$data->name='QA vídeo atualizado';
    \local_cetambi\lesson_video::save($course,$cm,$data,$mp4);
    $fresh=get_fast_modinfo($course)->get_cm($id);$p=$DB->get_record('page',['id'=>$fresh->instance],'*',MUST_EXIST);
    video_check($p->name===$data->name&&str_contains($p->content,'@@PLUGINFILE@@/video-'),'Troca por MP4 e alteração do título sem HTML');
    video_check(get_file_storage()->file_exists($cm->context->id,'mod_page','content',0,'/','preservar.txt'),'Materiais existentes preservados');
    $saved=$p->content;$data->videosource='keep';$data->description='Nova descrição';
    \local_cetambi\lesson_video::save($course,$fresh,$data,null);
    $p=$DB->get_record('page',['id'=>$fresh->instance],'*',MUST_EXIST);
    video_check(str_contains($p->content,'Nova descrição')&&\local_cetambi\lesson_video::inspect($p->content)['hasmedia'],'Descrição editada mantendo o vídeo');
    $tx->rollback(new RuntimeException('QA_ROLLBACK'));
} catch (Throwable $e) {
    if ($DB->is_transaction_started()) {$tx->rollback($e);}
    if ($e->getMessage()!=='QA_ROLLBACK') {throw $e;}
} finally {rebuild_course_cache($course->id,true);set_config('sala_demo_'.$course->id,$manifest,'local_cetambi');}
video_check($DB->count_records('course_modules',['course'=>$course->id])===$before,'Atividades fictícias desfeitas');
