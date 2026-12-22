<?php
// CLI only. Creates one hidden demonstration; never updates an existing real course.
define('CLI_SCRIPT', true);
require '/var/www/html/config.php';
require_once $CFG->dirroot.'/course/lib.php';
require_once $CFG->dirroot.'/course/modlib.php';
require_once $CFG->libdir.'/resourcelib.php';
require_once $CFG->libdir.'/completionlib.php';
require_once $CFG->dirroot.'/mod/forum/lib.php';
require_once $CFG->dirroot.'/user/lib.php';
set_exception_handler(function(Throwable $e) { echo get_class($e).': '.$e->getMessage().' at '.$e->getFile().':'.$e->getLine().PHP_EOL; foreach($e->getTrace() as $frame){echo ($frame['file']??'').':'.($frame['line']??'').' '.($frame['function']??'').PHP_EOL;} exit(1); });
\core\session\manager::set_user(get_admin());
if (in_array('--cleanupqa', $argv, true)) {
    $file='/tmp/portal-sala-demo-qa.json';
    if (is_file($file)) {
        $qa=json_decode(file_get_contents($file));
        foreach (['teacher','student'] as $key) {
            if (!isset($qa->$key)) { continue; }
            $u=$DB->get_record('user',['id'=>$qa->$key->id]);
            if ($u && str_starts_with($u->username,'demoqa_') && $u->emailstop) { delete_user($u); }
        }
        if (!empty($qa->courseid)) {
            unassign_capability('moodle/course:viewhiddencourses', $qa->studentroleid, context_course::instance($qa->courseid)->id);
        }
        unlink($file);
    }
    echo "Contas temporárias removidas.\n"; exit;
}
$source='/tmp/portal-sala-demo-media';
if (!is_readable($source.'/lessons.json')) { throw new RuntimeException('Materiais não estão legíveis para o usuário do Moodle.'); }
$course=$DB->get_record('course',['idnumber'=>'PORTAL-DEMO-VIDEO']);
if (!$course || !get_config('local_cetambi','sala_demo_'.$course->id)) {
    if ($course && ($DB->count_records('course_modules',['course'=>$course->id]) > 1 || $DB->count_records('page',['course'=>$course->id]) > 0)) { throw new RuntimeException('Sala incompleta já tem atividades; revisar.'); }
    if (!$course) {
    $category=core_course_category::get_default();
    $course=create_course((object)['category'=>$category->id,'fullname'=>'Sala de demonstração · Matemática prática',
        'shortname'=>'DEMO-VIDEO-PORTAL','idnumber'=>'PORTAL-DEMO-VIDEO','visible'=>0,'format'=>'topics',
        'numsections'=>3,'enablecompletion'=>1,'summary'=>'Uma sala demonstrativa com videoaulas, materiais e discussão integrada.','summaryformat'=>FORMAT_HTML]);
    }
    course_create_sections_if_missing($course,[0,1,2,3]);
    $add=function($plugin,$section,$fields)use($course){
        [,,,,$data]=prepare_new_moduleinfo_data($course,$plugin,$section);
        foreach($fields as $key=>$value){$data->$key=$value;}return add_moduleinfo($data,$course);
    };
    $tx=$DB->start_delegated_transaction();
    try {
        $manifest=['lessons'=>[]];
        $lessons=json_decode(file_get_contents($source.'/lessons.json'),true,512,JSON_THROW_ON_ERROR);
        foreach($lessons as $i=>$row){
            $section=$i+1;
            $s=$DB->get_record('course_sections',['course'=>$course->id,'section'=>$section], '*', MUST_EXIST);
            course_update_section($course,$s,['name'=>sprintf('%02d · %s',$section,$row['title'])]);
            $page=$add('page',$section,['name'=>$row['title'],'content'=>'<p>Videoaula de demonstração.</p>',
                'contentformat'=>FORMAT_HTML,'display'=>RESOURCELIB_DISPLAY_AUTO,'printintro'=>0,'printlastmodified'=>0,
                'completion'=>COMPLETION_TRACKING_MANUAL,'completionview'=>0]);
            $ctx=context_module::instance($page->coursemodule);
            foreach(['aula.mp4'=>'aula-'.$section.'.mp4','capa.jpg'=>'aula-'.$section.'.jpg','legendas.vtt'=>'aula-'.$section.'.vtt',
                'caderno-de-pratica.pdf'=>'caderno-de-pratica.pdf'] as $name=>$file){
                get_file_storage()->create_file_from_pathname(['contextid'=>$ctx->id,'component'=>'mod_page','filearea'=>'content',
                    'itemid'=>0,'filepath'=>'/','filename'=>$name,'userid'=>$USER->id,'license'=>'allrightsreserved'], $source.'/'.$file);
            }
            $content='<video controls playsinline poster="@@PLUGINFILE@@/capa.jpg"><source src="@@PLUGINFILE@@/aula.mp4" type="video/mp4">'
                .'<track src="@@PLUGINFILE@@/legendas.vtt" kind="captions" srclang="pt-BR" label="Português"></video>'
                .'<p>'.s($row['description']).'</p><p><a href="@@PLUGINFILE@@/caderno-de-pratica.pdf" target="_blank" rel="noopener">Caderno de prática (PDF)</a></p>';
            $DB->set_field('page','content',$content,['id'=>$page->instance]);
            $forum=$add('forum',$section,['name'=>'Discussão · '.$row['title'],'type'=>'general','intro'=>'<p>Dúvidas e comentários desta aula.</p>',
                'introformat'=>FORMAT_HTML,'forcesubscribe'=>FORUM_DISALLOWSUBSCRIBE,'trackingtype'=>FORUM_TRACKING_OPTIONAL,
                'assessed'=>0,'scale'=>0,'maxattachments'=>0,'maxbytes'=>0,'completion'=>COMPLETION_TRACKING_NONE]);
            $discussion=(object)['course'=>$course->id,'forum'=>$forum->instance,'name'=>'Vamos conversar sobre esta aula',
                'message'=>'<p><strong>Discussão de demonstração.</strong> Qual etapa do exemplo você gostaria de revisar? Escreva sua dúvida ou explique como encontrou a resposta.</p>',
                'messageformat'=>FORMAT_HTML,'messagetrust'=>0,'mailnow'=>0,'groupid'=>-1,'timestart'=>0,'timeend'=>0];
            $discussionid=forum_add_discussion($discussion);
            $DB->set_field('forum_posts','mailed',FORUM_MAILED_SUCCESS,['discussion'=>$discussionid]);
            $manifest['lessons'][]=$row+['cmid'=>$page->coursemodule,'forumcmid'=>$forum->coursemodule,'discussionid'=>$discussionid];
        }
        set_config('sala_demo_'.$course->id,json_encode($manifest,JSON_UNESCAPED_UNICODE),'local_cetambi');
        $tx->allow_commit();
    } catch(Throwable $e){ $tx->rollback($e); }
    $url=new moodle_url('/local/portal/sala-demo.php',['id'=>$course->id]);
    $s=$DB->get_record('course_sections',['course'=>$course->id,'section'=>0]);
    course_update_section($course,$s,['summary'=>'','summaryformat'=>FORMAT_HTML]);
    rebuild_course_cache($course->id,true);
}
if (!get_config('local_cetambi','sala_demo_'.$course->id)) { throw new RuntimeException('Curso incompleto: revisar antes de repetir.'); }
if (in_array('--qa',$argv,true) && !file_exists('/tmp/portal-sala-demo-qa.json')){
    $plugin=enrol_get_plugin('manual');$instances=enrol_get_instances($course->id,false);$instance=null;
    foreach($instances as $candidate){if($candidate->enrol==='manual'){$instance=$candidate;break;}}
    if(!$instance){$instanceid=$plugin->add_default_instance($course);$instance=$DB->get_record('enrol',['id'=>$instanceid], '*', MUST_EXIST);}
    $qa=['courseid'=>$course->id];
    foreach(['teacher'=>'editingteacher','student'=>'student'] as $key=>$archetype){
        $username='demoqa_'.$key.'_'.bin2hex(random_bytes(4));$password=bin2hex(random_bytes(16)).'!aA7';
        $uid=user_create_user((object)['username'=>$username,'password'=>$password,'auth'=>'manual','confirmed'=>1,
            'firstname'=>$key==='teacher'?'Professor':'Estudante','lastname'=>'Demonstração','email'=>$username.'@example.invalid',
            'emailstop'=>1,'mnethostid'=>$CFG->mnet_localhost_id]);
        $role=$DB->get_record('role',['shortname'=>$archetype], '*', MUST_EXIST);
        $plugin->enrol_user($instance,$uid,$role->id);
        $qa[$key]=['id'=>$uid,'username'=>$username,'password'=>$password];
        if($key==='student'){
            $qa['studentroleid']=$role->id;
            assign_capability('moodle/course:viewhiddencourses', CAP_ALLOW, $role->id, context_course::instance($course->id)->id);
        }
    }
    file_put_contents('/tmp/portal-sala-demo-qa.json',json_encode($qa));chmod('/tmp/portal-sala-demo-qa.json',0600);
}
echo json_encode(['courseid'=>$course->id,'hidden'=>!(bool)$course->visible,'url'=>(new moodle_url('/local/portal/sala-demo.php',['id'=>$course->id]))->out(false)],JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT)."\n";
