<?php
// Focused classroom demonstration, backed by native Moodle pages and forums.
require_once dirname(__DIR__, 3) . '/config.php';
require_once $CFG->libdir . '/completionlib.php';
require_once $CFG->dirroot . '/mod/page/lib.php';
require_once $CFG->dirroot . '/mod/forum/lib.php';
require_once $CFG->dirroot . '/mod/forum/classes/post_form.php';
require_once __DIR__ . '/sala-notas-form.php';
require_once __DIR__ . '/aula-video.php';
$nativecourse=defined('PORTAL_NATIVE_COURSE') && PORTAL_NATIVE_COURSE;
$id = $nativecourse ? (int)$course->id : required_param('id', PARAM_INT);
$course = get_course($id);
if (!$nativecourse) {require_login($course);}
if (isguestuser()) { throw new require_login_exception(); }
$manifest = \local_cetambi\lesson_classroom::manifest($id);
if (!\local_cetambi\lesson_classroom::enabled($course)) { throw new moodle_exception('invalidcourseid'); }
\local_cetambi\game_identity::require_profile($course);
if(\local_cetambi\gamification::enabled($id)&&!optional_param('lesson',0,PARAM_INT)&&!optional_param('ajaxcompletion',0,PARAM_BOOL)&&($_SERVER['REQUEST_METHOD']??'GET')==='GET'){require __DIR__.'/sala-trilha.php';return;}
$modinfo = get_fast_modinfo($course);
$lessons = \local_cetambi\lesson_classroom::lessons($course, $manifest);
if (!$lessons) {require __DIR__.'/sala-vazia.php';if(!$nativecourse){exit;}return;}
$first=\local_cetambi\lesson_classroom::first($course,$lessons);
$cmid = (int)optional_param('lesson', $first, PARAM_INT);
$index = array_search($cmid, array_column($lessons, 'cmid'));
if ($index === false) { throw new moodle_exception('invalidcoursemodule'); }
$lesson = $lessons[$index]; $cm = $modinfo->get_cm($cmid);
if (!$nativecourse) {require_login($course, false, $cm);}
$context = context_module::instance($cmid);
$islive = !empty($lesson['live']);
$viewcap='mod/'.$cm->modname.':view';if(get_capability_info($viewcap)){require_capability($viewcap,$context);}
$url = new moodle_url('/local/portal/sala-demo.php', ['id'=>$id, 'lesson'=>$cmid]);
$viewurl=\local_cetambi\lesson_classroom::url($id,['lesson'=>$cmid]);
if(!$nativecourse && $course->format==='portal' && ($_SERVER['REQUEST_METHOD']??'GET')==='GET' && !optional_param('ajaxcomments',0,PARAM_BOOL) && !optional_param('ajaxcompletion',0,PARAM_BOOL) && optional_param('export','',PARAM_ALPHA)===''){redirect($viewurl);}
if (!$nativecourse) {
$PAGE->set_url($url); $PAGE->set_context($context); $PAGE->set_course($course);
$PAGE->set_pagelayout('base'); $PAGE->add_body_class('portal-lesson-demo');
$PAGE->set_title($lesson['title'] . ' | Portal EaD'); $PAGE->set_heading($course->fullname);
$PAGE->requires->css(\local_cetambi\assets::url('sala-demo.css'));
$PAGE->requires->js(\local_cetambi\assets::url('sala-demo.js'));
$PAGE->requires->css(\local_cetambi\assets::url('game-trail.css'));$PAGE->requires->js(\local_cetambi\assets::url('game-progress.js'));
}
$canedit = has_capability('moodle/course:manageactivities', context_course::instance($id));
$manageurl = new moodle_url('/editmode.php',['setmode'=>1,'context'=>context_course::instance($id)->id,
    'pageurl'=>'/course/view.php?id='.$id.'&manage=1','sesskey'=>sesskey()]);
if ($canedit && ($_SERVER['REQUEST_METHOD']??'GET')==='GET' && empty($lesson['discussionid'])
    && \local_cetambi\lesson_discussion::ensure_material($course,$cm)) {
    $manifest=\local_cetambi\lesson_classroom::manifest($id);$modinfo=get_fast_modinfo($course);
    $lessons=\local_cetambi\lesson_classroom::lessons($course,$manifest);$index=array_search($cmid,array_column($lessons,'cmid'));
    $lesson=$lessons[$index];$cm=$modinfo->get_cm($cmid);
}
$forumcm = !empty($lesson['forumcmid']) && isset($modinfo->get_cms()[$lesson['forumcmid']]) ? $modinfo->get_cm($lesson['forumcmid']) : null;
$forumcontext = $forumcm ? context_module::instance($forumcm->id) : null;
$forum = $forumcm ? $DB->get_record('forum', ['id'=>$forumcm->instance,'course'=>$id]) : null;
$discussion = $forum ? $DB->get_record('forum_discussions', ['id'=>$lesson['discussionid'],'forum'=>$forum->id,'course'=>$id]) : null;
$canview = $discussion && $forumcm->uservisible && has_capability('mod/forum:viewdiscussion', $forumcontext)
    && forum_user_can_see_discussion($forum,$discussion,$forumcontext);
$canpost = $canview && forum_user_can_post($forum, $discussion, $USER, $forumcm, $course, $forumcontext);
if (optional_param('ajaxcompletion',0,PARAM_BOOL)) {
    require_sesskey();header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
    echo json_encode(\local_cetambi\lesson_classroom::completion($course)+['game'=>\local_cetambi\gamification::payload($course)]);exit;
}
if (optional_param('ajaxcomments',0,PARAM_BOOL)) {
    require_sesskey();
    if (!$canview) { http_response_code(403);exit; }
    header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
    echo json_encode(['html'=>\local_cetambi\lesson_discussion::render($forum,$discussion,$forumcm,$canpost)],JSON_HEX_TAG|JSON_HEX_AMP);exit;
}
$notesform = new local_cetambi_lesson_notes_form($url, ['courseid'=>$id,'cmid'=>$cmid], 'post', '', ['class'=>'ld-notes-form','id'=>'ld-notes-form']);
$notesform->set_data(\local_cetambi\lesson_notes::prepare($cmid));
$export = optional_param('export', '', PARAM_ALPHA);
if ($export !== '') {
    require_sesskey();
    \local_cetambi\lesson_notes::download($cmid,$export,$lesson['title'],$course->fullname);
    exit;
}
$completion = new completion_info($course);
if (!$nativecourse && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_sesskey();
    $action = required_param('action', PARAM_ALPHA);
    if ($action === 'notes') {
        try {
            $data = $notesform->get_data();
            if (!$data) { throw new invalid_parameter_exception('Revise suas anotações e tente novamente.'); }
            \local_cetambi\lesson_notes::save($cmid,$data);
            if (optional_param('ajax',0,PARAM_BOOL)) {
                header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
                echo json_encode(['success'=>true,'saved'=>userdate(time(),'%H:%M')]);exit;
            }
            redirect(new moodle_url($viewurl,[],'notes'));
        } catch (Throwable $e) {
            if (!optional_param('ajax',0,PARAM_BOOL)) { throw $e; }
            http_response_code(400);header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
            echo json_encode(['success'=>false,'message'=>'Não foi possível salvar. Confira o tamanho das imagens e tente novamente.']);exit;
        }
    }
    if ($action === 'complete') {
        $cancomplete = is_enrolled(context_course::instance($id), $USER, '', true) || is_siteadmin();
        if (!$cancomplete || $cm->completion != COMPLETION_TRACKING_MANUAL) {
            throw new required_capability_exception($context, 'moodle/course:isincompletionreports', 'nopermissions', '');
        }
        $state = optional_param('undo', 0, PARAM_BOOL) ? COMPLETION_INCOMPLETE : COMPLETION_COMPLETE;
        if ($state === COMPLETION_COMPLETE) {
            $viewed = !empty($SESSION->portal_viewed_cms[$id][$cmid])
                || $DB->record_exists('local_cetambi_lesson_use', ['userid' => $USER->id, 'courseid' => $id, 'cmid' => $cmid])
                || ($DB->get_manager()->table_exists('logstore_standard_log') && $DB->record_exists('logstore_standard_log', [
                    'userid' => $USER->id, 'courseid' => $id, 'contextlevel' => CONTEXT_MODULE, 'contextinstanceid' => $cmid, 'action' => 'viewed',
                ]));
            if (!$viewed) {
                if (optional_param('ajax', 0, PARAM_BOOL)) {
                    http_response_code(422);
                    header('Content-Type: application/json; charset=utf-8');
                    header('Cache-Control: no-store');
                    echo json_encode(['success' => false, 'message' => 'Visualize a atividade antes de marcar como concluída.']);
                    exit;
                }
                throw new invalid_parameter_exception('Visualize a atividade antes de marcar como concluída.');
            }
        }
        $completion->update_state($cm, $state);
        if(optional_param('ajax',0,PARAM_BOOL)){header('Content-Type: application/json');header('Cache-Control: no-store');echo json_encode(['success'=>true]+\local_cetambi\lesson_classroom::completion($course)+['game'=>\local_cetambi\gamification::payload($course)]);exit;}
        redirect($viewurl);
    }
    if ($action === 'like') {
        if (!$canview) { throw new required_capability_exception($forumcontext, 'mod/forum:viewdiscussion', 'nopermissions', ''); }
        $postid = required_param('postid', PARAM_INT);
        $targetpost = $DB->get_record('forum_posts', ['id' => $postid, 'discussion' => $discussion->id, 'deleted' => 0]);
        if (!$targetpost || !forum_user_can_see_post($forum, $discussion, $targetpost, $USER, $forumcm)) {
            throw new invalid_parameter_exception('Comentário não encontrado.');
        }
        $like = \local_cetambi\lesson_discussion::toggle_like($id, $postid, (int)$USER->id);
        if (optional_param('ajax', 0, PARAM_BOOL)) {
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            echo json_encode(['success' => true, 'liked' => $like['liked'], 'count' => $like['count'],
                'html' => \local_cetambi\lesson_discussion::render($forum, $discussion, $forumcm, $canpost)], JSON_HEX_TAG | JSON_HEX_AMP);
            exit;
        }
        redirect(new moodle_url($viewurl, [], 'discussion'));
    }
    if ($action !== 'comment' || !$canpost) { throw new required_capability_exception($forumcontext,'mod/forum:replypost','nopermissions',''); }
    forum_check_throttling($forum, $forumcm);
    $message = \local_cetambi\lesson_discussion::sanitize_html(required_param('message', PARAM_RAW));
    if ($message === '') { throw new invalid_parameter_exception('Escreva uma mensagem antes de enviar.'); }
    $parentid = optional_param('parentid', 0, PARAM_INT);
    if ($parentid && $DB->record_exists('forum_posts', ['id' => $parentid, 'discussion' => $discussion->id, 'deleted' => 0])) {
        $parent = $parentid;
    } else {
        $parent = (int)$discussion->firstpost;
    }
    $post = (object)['discussion'=>$discussion->id,'parent'=>$parent,'subject'=>'Re: '.$discussion->name,
        'message'=>$message,'messageformat'=>FORMAT_HTML,'messagetrust'=>0,'itemid'=>0,
        'attachments'=>0,'mailnow'=>0,'forum'=>$forum->id,'course'=>$id];
    $postid = forum_add_new_post($post, null);
    $event = \mod_forum\event\post_created::create(['context'=>$forumcontext,'objectid'=>$postid,
        'other'=>['discussionid'=>$discussion->id,'forumid'=>$forum->id,'forumtype'=>$forum->type]]);
    $event->add_record_snapshot('forum_posts', $DB->get_record('forum_posts',['id'=>$postid], '*', MUST_EXIST));
    $event->add_record_snapshot('forum_discussions', $discussion); $event->trigger();
    if (optional_param('ajax',0,PARAM_BOOL)) {
        header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
        echo json_encode(['success'=>true,'html'=>\local_cetambi\lesson_discussion::render($forum,$discussion,$forumcm,$canpost)],JSON_HEX_TAG|JSON_HEX_AMP);exit;
    }
    redirect(new moodle_url($viewurl, [], 'discussion'));
}
$isnative=!in_array($cm->modname,['page','label','url','resource'],true);
$page = $cm->modname==='page' ? $DB->get_record('page', ['id'=>$cm->instance,'course'=>$id], '*', MUST_EXIST) : null;
$SESSION->portal_viewed_cms[$id][$cmid] = time();
if ($islive) {
    $room = local_cetambi_video_room($cm);
    if (!$room || !local_cetambi_can_join_video($course)) { throw new moodle_exception('nopermissions','error'); }
    $content=['media'=>'<iframe class="ld-live-iframe" title="Videoconferência da aula" src="'.s((new moodle_url('/local/portal/entrar-aula.php',['id'=>$cmid,'classroom'=>1]))->out(false)).'" allow="camera; microphone; fullscreen; display-capture; autoplay" allowfullscreen></iframe>', 'description'=>'','isvideo'=>true];
    $nativeurl = $DB->get_record('url',['id'=>$cm->instance],'*',MUST_EXIST);
    \mod_url\event\course_module_viewed::create(['context'=>$context,'objectid'=>$cm->instance])->trigger();
} else if ($cm->modname==='resource') {
    require_once $CFG->dirroot.'/mod/resource/lib.php';
    $res = $DB->get_record('resource', ['id'=>$cm->instance,'course'=>$id], '*', MUST_EXIST);
    resource_view($res, $course, $cm, $context);
    $files = get_file_storage()->get_area_files($context->id, 'mod_resource', 'content', 0, 'sortorder DESC, id ASC', false);
    $mainfile = reset($files);
    if ($mainfile && $mainfile->get_mimetype() === 'application/pdf') {
        $inlineurl = moodle_url::make_pluginfile_url($context->id, 'mod_resource', 'content', $res->revision, $mainfile->get_filepath(), $mainfile->get_filename(), false);
        $viewer = '<iframe class="ld-native-iframe ld-pdf-iframe" title="'.s($cm->name).'" src="'.s($inlineurl->out(false)).'#toolbar=1&navpanes=0&view=FitH"></iframe>';
        $content = ['media' => $viewer, 'description' => format_text($res->intro, $res->introformat, ['context' => $context]), 'isvideo' => true];
        $isnative = true;
    } else {
        $nativeframe = new moodle_url($cm->url, ['portalframe' => 1]);
        $content = ['media' => '<iframe class="ld-native-iframe" title="'.s($cm->name).'" src="'.s($nativeframe->out(false)).'" allowfullscreen></iframe>', 'description' => '', 'isvideo' => true];
        $isnative = true;
    }
} else if ($cm->modname==='label') {
    $label=$DB->get_record('label',['id'=>$cm->instance,'course'=>$id],'*',MUST_EXIST);
    $html=file_rewrite_pluginfile_urls($label->intro,'pluginfile.php',$context->id,'mod_label','intro',0);
    $content=\local_cetambi\lesson_classroom::content((object)['content'=>$html,'contentformat'=>$label->introformat,'revision'=>0],$context);
    $completion->set_module_viewed($cm);
} else if ($cm->modname==='url') {
    require_once $CFG->dirroot.'/mod/url/lib.php';
    $resource=$DB->get_record('url',['id'=>$cm->instance,'course'=>$id],'*',MUST_EXIST);url_view($resource,$course,$cm,$context);
    try {$source=\local_cetambi\lesson_video::source($resource->externalurl);$content=['media'=>\local_cetambi\lesson_video::media($source),'description'=>format_text($resource->intro,$resource->introformat,['context'=>$context]),'isvideo'=>true];}
    catch(invalid_parameter_exception $e){$content=['media'=>html_writer::link($resource->externalurl,'Abrir material',['class'=>'ld-button ld-primary','target'=>'_blank','rel'=>'noopener noreferrer']),'description'=>'','isvideo'=>false];}
} else if ($isnative) {
    $nativeframe=new moodle_url($cm->url,['portalframe'=>1]);
    $content=['media'=>'<iframe class="ld-native-iframe'.($cm->modname==='youtubewpt'?' ld-video-activity-frame':'').'" title="'.s($cm->name).'" src="'.s($nativeframe->out(false)).'" allow="fullscreen; autoplay; encrypted-media; picture-in-picture" allowfullscreen></iframe>','description'=>'','isvideo'=>true];
} else {
    page_view($page, $course, $cm, $context);
    $content = \local_cetambi\lesson_classroom::content($page,$context);
}
$materials = \local_cetambi\lesson_classroom::materials($course,$cm,$page);
$embed = $content['media'];
$editlessonurl=$page && $content['isvideo'] ? new moodle_url('/local/portal/sala-video.php',['id'=>$id,'lesson'=>$cmid]) : new moodle_url('/course/modedit.php',['update'=>$cmid,'return'=>1,'advanced'=>1]);
$progress=\local_cetambi\lesson_classroom::completion($course);
$states=$progress['states'];$done=$progress['done'];$tracked=$progress['tracked'];$percent=$progress['percent'];
$link = static fn($row) => \local_cetambi\lesson_classroom::url($id,['lesson'=>$row['cmid']]);
if (!$nativecourse) {echo $OUTPUT->header();}
?>
<div class="ld-shell <?=\local_cetambi\gamification::enabled($id)?'ld-game-classroom':''?>" data-lesson-id="<?=$cmid?>" data-use-url="<?=new moodle_url('/local/portal/aula-uso.php',['id'=>$id,'cmid'=>$cmid,'sesskey'=>sesskey()])?>" data-completion-url="<?=new moodle_url($url,['ajaxcompletion'=>1,'sesskey'=>sesskey()])?>" data-note-state="saved" data-resume-key="<?=s('portal-video:'.$USER->id.':'.$id.':'.$cmid)?>">
<header class="ld-topbar"><div class="ld-topbar-inner">
 <div class="ld-breadcrumb"><span><?=s(preg_replace('/^Sala de demonstração\s*[·–—-]\s*/u','',$course->fullname))?></span></div>
 <div class="ld-header-actions"><a class="ld-button ld-content-link" href="#ld-course-content">Conteúdo</a><button type="button" class="ld-button ld-focus-btn" data-study-fullscreen aria-pressed="false">Modo foco</button><button type="button" class="ld-button ld-theme-toggle" data-ld-theme aria-label="Ativar modo claro">Modo claro</button>
 <?php if ($canedit): ?><a class="ld-button" href="<?=$manageurl?>">Editar sala</a><?php endif; ?>
 </div>
</div></header>
<?php $gamepreview=\local_cetambi\gamification::enabled($id)?\local_cetambi\gamification::snapshot($course):null; ?>
<?php if($gamepreview && !$gamepreview['participant'] && $course->idnumber==='PORTAL-GAME-DEMO-20261210'): ?>
<form class="ld-demo-participation" method="post" action="<?=new moodle_url('/local/portal/game-demo.php',['id'=>$id])?>"><input type="hidden" name="sesskey" value="<?=sesskey()?>"><input type="hidden" name="lesson" value="<?=$cmid?>"><span><strong>Prévia de professor</strong>Teste como aluno para registrar conclusão e pontos.</span><button class="ld-button ld-primary" type="submit">Testar como aluno</button></form>
<?php elseif($gamepreview && is_role_switched($id) && $course->idnumber==='PORTAL-GAME-DEMO-20261210'): ?>
<form class="ld-demo-participation" method="post" action="<?=new moodle_url('/local/portal/game-demo.php',['id'=>$id])?>"><input type="hidden" name="sesskey" value="<?=sesskey()?>"><input type="hidden" name="returnrole" value="1"><span>Você está testando a aula como aluno.</span><button class="ld-button" type="submit">Voltar ao meu papel normal</button></form>
<?php endif; ?>
<?php
$hasabout = $content['isvideo'] && trim(strip_tags($content['description'])) !== '';
$defaulttab = $hasabout ? 'about' : ($canview ? 'discussion' : (count($materials)?'materials':'notes'));
$sectionlabel=get_section_name($course,$modinfo->get_section_info($cm->sectionnum));
$activitylabel=$islive?'Aula ao vivo':($page&&$content['isvideo']?'Videoaula':($cm->modname==='page'&&preg_match('/^(desafio|prática|exercício)\b/iu',$lesson['title'])?'Atividade prática':get_string('modulename',$cm->modname)));
$pendingcompletion=$cm->modname==='quiz'?'Conclua o questionário':'Conclusão automática';
if($cm->modname==='quiz'&&$DB->get_field('grade_items','gradepass',['courseid'=>$id,'itemtype'=>'mod','itemmodule'=>'quiz','iteminstance'=>$cm->instance,'itemnumber'=>0])>0)$pendingcompletion='Aprovação necessária';
?>
<main class="ld-grid ld-grid--two">
 <div class="ld-main">
  <div class="ld-heading"><div><span class="ld-eyebrow"><?=s($activitylabel)?> <span aria-hidden="true">·</span> <?=s($sectionlabel)?></span><h1><?=s($lesson['title'])?></h1></div><?php if ($canedit): ?><a class="ld-edit-lesson" href="<?=$editlessonurl?>">Editar aula</a><?php endif; ?></div>
  <section class="ld-player <?=$content['isvideo']?'':'ld-content-page'?> <?=$islive?'ld-live-player':''?> <?=$isnative?'ld-native-player':''?>" aria-label="Conteúdo da aula"><?=$embed?></section>
  <div class="ld-actions">
   <nav aria-label="Navegação entre aulas" class="ld-pagination">
    <div class="ld-actions-left">
     <?php $cancomplete = is_enrolled(context_course::instance($id), $USER, '', true) || is_siteadmin(); ?>
     <?php if ($cancomplete && $cm->completion == COMPLETION_TRACKING_MANUAL): ?>
     <form class="ld-completion-form" method="post" action="<?=$url?>"><input type="hidden" name="sesskey" value="<?=sesskey()?>"><input type="hidden" name="action" value="complete"><input type="hidden" name="undo" value="<?=(int)$states[$cmid]?>"><button class="ld-button ld-completion-toggle <?=$states[$cmid]?'is-complete':''?>" type="submit" title="<?=$states[$cmid]?'Desmarcar conclusão':'Marcar esta aula como concluída'?>"><?=$states[$cmid]?'Concluído':'Marcar como concluído'?></button></form>
     <?php elseif ($cancomplete && $cm->completion == COMPLETION_TRACKING_AUTOMATIC): ?>
     <span class="ld-completion-pill <?=!empty($states[$cmid])?'is-complete':''?>" data-completion-auto data-pending-label="<?=s($pendingcompletion)?>"><?=!empty($states[$cmid])?'Concluído':s($pendingcompletion)?></span>
     <?php endif; ?>
     <?php if ($islive): ?><button type="button" class="ld-button" data-share-lesson="<?=s($url->out(false))?>">Copiar link da aula</button><?php endif; ?>
    </div>
    <div class="ld-nav-pair">
     <?php if ($index>0): ?><a class="ld-button" href="<?=$link($lessons[$index-1])?>">Anterior</a><?php endif; ?>
     <?php if ($index<count($lessons)-1): ?><a class="ld-button" href="<?=$link($lessons[$index+1])?>">Próxima</a><?php else: ?><a class="ld-button" href="<?=$CFG->wwwroot?>/course/view.php?id=<?=$id?>">Atividades</a><?php endif; ?>
    </div>
   </nav>
  </div>

  <div class="ld-tabs-wrap" data-ld-tabs data-default-tab="<?=$defaulttab?>">
   <div class="ld-tabs-bar" role="tablist" aria-label="Recursos da aula">
    <?php if ($hasabout): ?><button type="button" class="ld-tab-btn <?=$defaulttab==='about'?'is-active':''?>" role="tab" data-ld-tab="about" aria-selected="<?=$defaulttab==='about'?'true':'false'?>" aria-controls="ld-panel-about">Sobre a aula</button><?php endif; ?>
    <button type="button" class="ld-tab-btn <?=$defaulttab==='materials'?'is-active':''?>" role="tab" data-ld-tab="materials" aria-selected="<?=$defaulttab==='materials'?'true':'false'?>" aria-controls="ld-materials">Materiais da aula <span class="ld-material-count"><?=count($materials)?></span></button>
    <?php if ($canview): ?><button type="button" class="ld-tab-btn <?=$defaulttab==='discussion'?'is-active':''?>" role="tab" data-ld-tab="discussion" aria-selected="<?=$defaulttab==='discussion'?'true':'false'?>" aria-controls="discussion">Discussão</button><?php endif; ?>
    <button type="button" class="ld-tab-btn" role="tab" data-ld-tab="notes" aria-selected="false" aria-controls="notes">Minhas anotações</button>
    <button type="button" class="ld-tab-btn" role="tab" data-ld-tab="progress" aria-selected="false" aria-controls="ld-panel-progress" hidden>Acompanhamento</button>
   </div>

   <?php if ($hasabout): ?>
   <section class="ld-panel ld-about ld-tab-panel" id="ld-panel-about" role="tabpanel" data-ld-tab-panel="about" <?=$defaulttab==='about'?'':'hidden'?>><?=$content['description']?></section>
   <?php endif; ?>

   <section class="ld-panel ld-materials-panel ld-tab-panel" id="ld-materials" role="tabpanel" data-ld-tab-panel="materials" <?=$defaulttab==='materials'?'':'hidden'?> aria-label="Materiais da aula">
    <?php if (!$materials): ?><p>Nenhum material adicionado.</p><?php endif; ?>
    <?php foreach ($materials as $material): ?><a class="ld-material-item" href="<?=$material['url']?>"><span class="ld-material-kind"><?=s($material['type'])?></span><span><?=s($material['name'])?></span></a><?php endforeach; ?>
    <?php if ($canedit): ?><a class="ld-button" href="<?=new moodle_url('/course/mod.php',['id'=>$id,'section'=>$cm->sectionnum,'add'=>'resource'])?>">Adicionar material</a><?php endif; ?>
   </section>

   <?php if($canview): ?>
   <section class="ld-panel ld-tab-panel" id="discussion" role="tabpanel" data-ld-tab-panel="discussion" <?=$defaulttab==='discussion'?'':'hidden'?> aria-labelledby="discussion-heading">
    <h2 id="discussion-heading" class="sr-only">Discussão da aula</h2>
    <div id="ld-comments" data-comments-url="<?=new moodle_url($url,['ajaxcomments'=>1,'sesskey'=>sesskey()])?>" data-like-url="<?=$url?>" data-sesskey="<?=sesskey()?>" aria-live="polite" aria-relevant="additions"><?=\local_cetambi\lesson_discussion::render($forum,$discussion,$forumcm,$canpost)?></div>
    <?php if ($canpost): ?><form class="ld-comment-form" method="post" action="<?=$url?>#discussion">
     <input type="hidden" name="sesskey" value="<?=sesskey()?>">
     <input type="hidden" name="action" value="comment">
     <input type="hidden" name="parentid" value="0" data-reply-parent>
     <div class="ld-reply-banner" data-reply-banner hidden><span data-reply-label>Respondendo comentário</span><button type="button" class="ld-reply-cancel" data-reply-cancel>Cancelar resposta</button></div>
     <div class="ld-rich-toolbar" role="toolbar" aria-label="Formatar comentário">
      <button type="button" data-rich-cmd="bold" title="Negrito" aria-label="Negrito"><strong>B</strong></button>
      <button type="button" data-rich-cmd="italic" title="Itálico" aria-label="Itálico"><em>I</em></button>
      <button type="button" data-rich-cmd="underline" title="Sublinhar" aria-label="Sublinhar"><u>U</u></button>
      <button type="button" data-rich-cmd="insertUnorderedList" title="Lista com marcadores" aria-label="Lista com marcadores">• Lista</button>
      <button type="button" data-rich-cmd="insertOrderedList" title="Lista numerada" aria-label="Lista numerada">1. Lista</button>
      <button type="button" data-rich-cmd="blockquote" title="Citação" aria-label="Citação">“ ”</button>
      <button type="button" data-rich-cmd="code" title="Código" aria-label="Código">&lt;/&gt;</button>
      <button type="button" data-rich-cmd="link" title="Inserir link" aria-label="Inserir link">Link</button>
      <button type="button" data-rich-cmd="removeFormat" title="Limpar formatação" aria-label="Limpar formatação">Limpar</button>
     </div>
     <label for="ld-message">Sua mensagem</label>
     <div class="ld-rich-editor" data-rich-editor contenteditable="true" role="textbox" aria-multiline="true" aria-label="Escreva sua dúvida ou comentário" data-placeholder="Escreva sua dúvida, comentário ou resposta…"></div>
     <textarea id="ld-message" name="message" rows="3" maxlength="16000" placeholder="Escreva sua dúvida ou comentário" class="ld-rich-fallback"></textarea>
     <div class="ld-comment-submit-row"><span class="ld-comment-status" role="status" aria-live="polite"></span><button class="ld-button ld-primary" type="submit">Enviar comentário</button></div>
    </form><?php endif; ?>
   </section>
   <?php endif; ?>

   <section class="ld-panel ld-notes-panel ld-tab-panel" id="notes" role="tabpanel" data-ld-tab-panel="notes" hidden aria-label="Anotações particulares">
    <div class="ld-notes-body">
     <div class="ld-notes-header-row">
      <span class="ld-notes-private">Anotações privadas desta aula · salvamento automático</span>
      <div class="ld-note-exports">
       <span role="status" aria-live="polite" data-ld-save-status class="ld-save-pill">Salvo</span>
       <button type="button" class="ld-button" data-note-export-toggle popovertarget="ld-note-export-menu" popovertargetaction="toggle" aria-expanded="false" aria-controls="ld-note-export-menu">Exportar</button>
       <nav class="ld-export-menu" id="ld-note-export-menu" popover="auto" aria-label="Formatos de exportação">
        <a class="ld-button" data-note-export href="<?=new moodle_url($url,['export'=>'docx','sesskey'=>sesskey()])?>"><span class="ld-export-type">W</span><span>Word (.docx)</span></a>
        <a class="ld-button" data-note-export href="<?=new moodle_url($url,['export'=>'pdf','sesskey'=>sesskey()])?>"><span class="ld-export-type ld-export-pdf">PDF</span><span>PDF (.pdf)</span></a>
       </nav>
      </div>
     </div>
     <div class="ld-note-toolbar" role="toolbar" aria-label="Formatar anotações">
      <select data-note-format aria-label="Estilo do texto"><option value="p">Texto</option><option value="h2">Título</option><option value="h3">Subtítulo</option></select>
      <button type="button" data-note-command="Bold" aria-label="Negrito" title="Negrito" disabled><strong>B</strong></button>
      <button type="button" data-note-command="Italic" aria-label="Itálico" title="Itálico" disabled><em>I</em></button>
      <button type="button" data-note-command="Underline" aria-label="Sublinhar" title="Sublinhar" disabled><u>U</u></button>
      <button type="button" data-note-command="InsertUnorderedList" aria-label="Lista" title="Lista" disabled>☷</button>
      <button type="button" data-note-image aria-label="Adicionar imagem" title="Adicionar imagem" disabled><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8" cy="8" r="1.5"/><path d="m3 17 5-5 4 4 4-5 5 6"/></svg></button>
     </div>
     <?php $notesform->display(); ?>
    </div>
   </section>

   <section class="ld-panel ld-tab-panel" id="ld-panel-progress" role="tabpanel" data-ld-tab-panel="progress" hidden aria-label="Acompanhamento nesta aula">
    <div id="ld-progress-slot"></div>
   </section>
  </div>
 </div>
 <aside class="ld-sidebar" id="ld-course-content" tabindex="-1" aria-label="Conteúdo do curso"><div class="ld-sidebar-head"><h2>Conteúdo do curso</h2><?php if(\local_cetambi\gamification::enabled($id)): ?><a class="ld-game-back" href="<?=\local_cetambi\lesson_classroom::url($id)?>">Missões e ranking</a><?php endif; ?><?=\local_cetambi\gamification::render($course)?><div class="ld-progress-label"><strong data-progress-percent><?=$percent?>% concluído</strong><span data-progress-count><?=$done?> de <?=$tracked?> atividades</span></div><progress value="<?=$done?>" max="<?=max(1,$tracked)?>" aria-label="Progresso das aulas"></progress></div>
  <?php foreach ($modinfo->get_sections() as $sectionnum=>$activityids): $sectioninfo=$modinfo->get_section_info($sectionnum); if (!$sectioninfo->uservisible) {continue;} $visibleitems=[];foreach($activityids as $activityid){$activity=$modinfo->get_cm($activityid);if($activity->uservisible && ($activity->url || $activity->modname==='label') && !\local_cetambi\lesson_classroom::is_discussion($activity,$manifest)){$visibleitems[]=$activity;}} if (!$visibleitems){continue;} ?>
  <details class="ld-module" <?=(int)$cm->sectionnum === (int)$sectionnum?'open':''?>><summary><?=s(get_section_name($course,$sectioninfo))?></summary><ol>
   <?php foreach ($visibleitems as $activity): $pos=array_search($activity->id,array_column($lessons,'cmid')); $activityurl=$pos!==false?$link($lessons[$pos]):$activity->url; $active=(int)$activity->id===$cmid;$iscomplete=!empty($states[$activity->id]);$istracked=$activity->completion!=COMPLETION_TRACKING_NONE; ?>
   <li><a class="ld-lesson <?=$active?'is-active':''?> <?=$iscomplete?'is-complete':''?> <?=$istracked?'is-tracked':''?>" data-activity-id="<?=$activity->id?>" href="<?=$activityurl?>" <?=$active?'aria-current="page"':''?>><span class="ld-type-icon" aria-hidden="true"><?=\local_cetambi\lesson_classroom::icon($activity)?></span><span class="ld-lesson-title"><?php if ($active): ?><span class="ld-current-label" aria-hidden="true">Em exibição</span><?php endif; ?><strong><?=format_string($activity->name)?></strong><small><?=$pos!==false&&$lessons[$pos]['duration']!==''?s($lessons[$pos]['duration']):s(get_string('modulename',$activity->modname))?></small><?php if ($istracked): ?><small class="ld-completion-status"><?=$iscomplete?'Concluído':'Pendente'?></small><?php endif; ?></span><?php if ($istracked): ?><span class="ld-lesson-mark" aria-hidden="true"><?php if ($iscomplete): ?><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="m5 12 4 4L19 6"/></svg><?php else: ?><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="12" r="8"/></svg><?php endif; ?></span><?php endif; ?></a></li>
   <?php endforeach; ?>
  </ol></details><?php endforeach; ?>
  <?php if ($canedit): ?><a class="ld-button ld-add-content" href="<?=new moodle_url('/local/portal/sala-video.php',['id'=>$id])?>">Adicionar videoaula</a><a class="ld-button ld-add-content" href="<?=$manageurl?>">Outros conteúdos</a><a class="ld-button ld-add-content" href="<?=new moodle_url('/local/portal/agendar-aula.php',['id'=>$id])?>">Agendar aula ao vivo</a><?php endif; ?>
 </aside>
</main></div>
<?php if (!$nativecourse) {echo $OUTPUT->footer();}
