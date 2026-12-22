<?php
namespace local_cetambi;
defined('MOODLE_INTERNAL') || die();
/** Native activities and branded PDFs backing teacher curation. */
final class classroom_materials {
    public static bool $editing_question=false;

    /** Remove the generated review prompt while preserving teacher-authored content. */
    public static function clear_review_notice(\stdClass $item): bool {
        global $DB;
        $activity = get_coursemodule_from_id(null, $item->cmid, $item->courseid);
        $field = ['page' => 'content', 'assign' => 'intro'][$activity->modname ?? ''] ?? null;
        if ($field === null) {
            return false;
        }

        $html = $DB->get_field($activity->modname, $field, ['id' => $activity->instance], MUST_EXIST);
        $notice = 'Material gerado com auxílio de IA. Revisão docente necessária.';
        $reviewed = preg_replace(
            '~<p\b[^>]*>\s*(?:<strong>\s*)?' . preg_quote($notice, '~') . '\s*(?:</strong>\s*)?</p>~u',
            '',
            $html
        );
        if ($reviewed === null || $reviewed === $html) {
            return false;
        }
        $DB->set_field($activity->modname, $field, $reviewed, ['id' => $activity->instance]);
        return true;
    }
    public static function pdf(\stdClass $job,array $input,array $output,string $kind): string {
        global $CFG,$USER;
        $dir=make_request_directory();$logo=$CFG->dirroot.'/portal-assets/portal-ead-logo.png';
        foreach(get_file_storage()->get_area_files(\context_system::instance()->id,'local_cetambi','ebooklogo',0,'id',false) as $file){if(in_array($file->get_mimetype(),['image/png','image/jpeg'],true)){$logo=$dir.'/logo.png';$file->copy_content_to($logo);break;}}
        $course=get_course($job->courseid);$author=\core_user::get_user($job->userid);
        $payload=['title'=>$course->fullname,'school'=>get_config('local_cetambi','ebookinstitution')?:get_site()->fullname,'author'=>fullname($author),
            'level'=>['introductory'=>'Introdutório','intermediate'=>'Intermediário','advanced'=>'Avançado'][$input['level']]??'Avançado',
            'logo'=>$logo,'pages'=>$output['pages']??[],'questions'=>$output['plan']['questions'],'kind'=>$kind];
        $json=$dir.'/material.json';$path=$dir.'/material.pdf';file_put_contents($json,json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
        exec('/usr/bin/timeout --kill-after=3s 60s /usr/bin/python3 '.escapeshellarg(dirname(__DIR__).'/ai-material-pdf.py').' '.escapeshellarg($json).' '.escapeshellarg($path).' 2>&1',$lines,$code);
        if($code!==0||!is_file($path))throw new \RuntimeException('A diagramação não coube nas páginas previstas. Revise o material antes de publicar.');
        return $path;
    }
    public static function item(\stdClass $job,string $kind,string $title,int $section,int $cmid,array $payload=[]): void {
        global $DB;$now=time();$DB->insert_record('local_cetambi_ai_items',(object)['jobid'=>$job->id,'courseid'=>$job->courseid,'userid'=>$job->userid,
            'sectionnum'=>$section,'kind'=>$kind,'title'=>$title,'cmid'=>$cmid,'status'=>'pending','payload'=>json_encode($payload,JSON_UNESCAPED_UNICODE),'timecreated'=>$now,'timemodified'=>$now]);
    }
    public static function lesson_html(array $lesson,array $pages): string {
        $html='<p class="ai-disclaimer"><strong>Material gerado com auxílio de IA. Revisão docente necessária.</strong></p><h2>Objetos de aprendizagem</h2><p>'.nl2br(s($lesson['objects'])).'</p><h2>Metodologia</h2><p>'.nl2br(s($lesson['methodology'])).'</p>';
        foreach($pages as $page){$html.='<h2>'.s($page['heading']).'</h2><p>'.nl2br(s($page['text'])).'</p><h3>Exemplo resolvido</h3><p>'.nl2br(s($page['example'])).'</p><h3>Pratique</h3><p>'.nl2br(s($page['practice'])).'</p>';}
        return $html?:'<p>'.s($lesson['summary']).'</p>';
    }
    public static function build(\stdClass $job,array $input,array $output): void {
        global $DB,$CFG,$USER;
        require_once $CFG->dirroot.'/course/lib.php';require_once $CFG->dirroot.'/course/modlib.php';require_once $CFG->libdir.'/resourcelib.php';require_once dirname(__DIR__).'/turma-atividades.php';require_once $CFG->dirroot.'/mod/forum/lib.php';
        if($DB->record_exists('local_cetambi_ai_items',['jobid'=>$job->id]))return;
        $book=$input['materials']!=='questions'?self::pdf($job,$input,$output,'book'):null;
        $questions=$input['materials']!=='book'?self::pdf($job,$input,$output,'questions'):null;
        $course=get_course($job->courseid);$tx=$DB->start_delegated_transaction();$manifest=lesson_classroom::manifest($course->id);$points=[];$offset=0;foreach(get_fast_modinfo($course)->get_cms() as $existing)$offset=max($offset,(int)$existing->sectionnum);
        course_create_sections_if_missing($course,range(0,$offset+count($output['plan']['lessons'])+1));
        foreach($output['plan']['lessons'] as $index=>$lesson){$section=$offset+$index+1;$sectionrecord=get_fast_modinfo($course)->get_section_info($section,MUST_EXIST);course_update_section($course,$sectionrecord,['name'=>$lesson['title']]);
            $pages=array_values(array_filter($output['pages']??[],static fn($p)=>(int)$p['lesson']===$index));
            $html=self::lesson_html($lesson,$pages);if(!$pages)$html.='<h2>Estudo da aula</h2><p>'.nl2br(s($lesson['summary'])).'</p>';
            $page=\local_cetambi_add_activity($course,'page',$section,['name'=>$lesson['title'],'content'=>$html,'contentformat'=>FORMAT_HTML,'display'=>RESOURCELIB_DISPLAY_AUTO,'printintro'=>0,'printlastmodified'=>0,'visible'=>0,'completion'=>COMPLETION_TRACKING_MANUAL,'completionview'=>0]);
            self::item($job,'lesson',$lesson['title'],$section,$page->coursemodule,['lesson'=>$index]);$points[$page->coursemodule]=10;
            $practice=\local_cetambi_add_activity($course,'page',$section,['name'=>'Desafio · '.$lesson['title'],'content'=>'<p><strong>Proposta gerada com auxílio de IA.</strong></p><h2>Desafio da aula</h2><p>'.nl2br(s($lesson['activity'])).'</p><h2>Compartilhe sua reflexão</h2><p>'.s($lesson['reflection']).'</p>','contentformat'=>FORMAT_HTML,'display'=>RESOURCELIB_DISPLAY_AUTO,'printintro'=>0,'printlastmodified'=>0,'visible'=>0,'completion'=>COMPLETION_TRACKING_MANUAL,'completionview'=>0]);
            self::item($job,'practice','Desafio · '.$lesson['title'],$section,$practice->coursemodule);$points[$practice->coursemodule]=20;
            foreach([$page->coursemodule=>$lesson['title'],$practice->coursemodule=>'Desafio · '.$lesson['title']] as $id=>$materialtitle){
            $forum=\local_cetambi_add_activity($course,'forum',$section,['name'=>'Discussão · '.$materialtitle,'type'=>'general','intro'=>'','introformat'=>FORMAT_HTML,'forcesubscribe'=>FORUM_DISALLOWSUBSCRIBE,'trackingtype'=>FORUM_TRACKING_OPTIONAL,'assessed'=>0,'scale'=>0,'maxattachments'=>0,'maxbytes'=>0,'visible'=>0,'completion'=>COMPLETION_TRACKING_NONE]);
            $discussion=forum_add_discussion((object)['course'=>$course->id,'forum'=>$forum->instance,'name'=>'Discussão da aula','message'=>'<p>'.s($lesson['reflection']).'</p>','messageformat'=>FORMAT_HTML,'messagetrust'=>0,'mailnow'=>0,'groupid'=>-1,'timestart'=>0,'timeend'=>0]);
            $DB->set_field('forum_posts','mailed',FORUM_MAILED_SUCCESS,['discussion'=>$discussion]);
            self::item($job,'discussion','Discussão · '.$lesson['title'],$section,$forum->coursemodule);
            $manifest['lessons'][]=['cmid'=>$id,'forumcmid'=>$forum->coursemodule,'discussionid'=>$discussion,'duration'=>''];
            }
            $diaryid=$DB->insert_record('local_cetambi_diary',(object)['courseid'=>$course->id,'cmid'=>$page->coursemodule,'userid'=>$job->userid,'title'=>$lesson['title'],'plannedstart'=>$course->startdate+$index*WEEKSECS,'duration'=>HOURSECS,'state'=>'planned','content'=>$lesson['objects'],'privatenotes'=>'','timecreated'=>time(),'timemodified'=>time()]);school_diary::sync($DB->get_record('local_cetambi_diary',['id'=>$diaryid],'*',MUST_EXIST));
        }
        $quiz=self::quiz($course,$output['plan']['questions'],$offset+count($output['plan']['lessons'])+1);self::item($job,'quiz','Questionário de aprendizagem',$offset+count($output['plan']['lessons'])+1,$quiz['cmid'],['questionids'=>$quiz['questionids']]);$points[$quiz['cmid']]=50;
        foreach(['book'=>$book,'questions'=>$questions] as $kind=>$path){if(!$path)continue;$draft=file_get_unused_draft_itemid();$name=$kind==='book'?'apostila.pdf':'caderno-de-questoes.pdf';
            get_file_storage()->create_file_from_pathname(['contextid'=>\context_user::instance($USER->id)->id,'component'=>'user','filearea'=>'draft','itemid'=>$draft,'filepath'=>'/','filename'=>$name,'userid'=>$USER->id],$path);
            $title=$kind==='book'?'Apostila institucional':'Caderno de questões';$resource=\local_cetambi_add_activity($course,'resource',0,['name'=>$title,'display'=>RESOURCELIB_DISPLAY_EMBED,'files'=>$draft,'printintro'=>0,'showsize'=>0,'showtype'=>0,'showdate'=>0,'visible'=>0,'completion'=>COMPLETION_TRACKING_MANUAL,'completionview'=>0]);
            self::item($job,$kind,$title,0,$resource->coursemodule,['filename'=>$name]);$points[$resource->coursemodule]=10;
        }
        set_config('sala_demo_'.$course->id,json_encode($manifest,JSON_UNESCAPED_UNICODE),'local_cetambi');
        if($input['gamified'])gamification::configure($course,$points);
        $tx->allow_commit();rebuild_course_cache($course->id,true);
    }
    public static function quiz(\stdClass $course,array $questions,int $section): array {
        global $CFG;require_once $CFG->dirroot.'/mod/quiz/locallib.php';require_once $CFG->libdir.'/questionlib.php';
        $fields=['name'=>'Questionário de aprendizagem','grade'=>10,'sumgrades'=>0,'quizpassword'=>'','subnet'=>'','browsersecurity'=>'','timeopen'=>0,'timeclose'=>0,'duedate'=>0,'timelimit'=>0,'attempts'=>0,'preferredbehaviour'=>'deferredfeedback','overduehandling'=>'autosubmit','navmethod'=>QUIZ_NAVMETHOD_FREE,'grademethod'=>QUIZ_GRADEHIGHEST,'questionsperpage'=>1,'shuffleanswers'=>1,'visible'=>0,'completion'=>COMPLETION_TRACKING_AUTOMATIC,'completionusegrade'=>1,'completiongradeitemnumber'=>0,'completionpassgrade'=>1,'completionview'=>0,'introeditor'=>['text'=>'<p>Questões geradas com auxílio de IA. Aprovação docente obrigatória antes da publicação.</p>','format'=>FORMAT_HTML,'itemid'=>0]];
        foreach(['during','immediately','open','closed'] as $period)foreach(['attempt','maxmarks','marks'] as $key)$fields[$key.$period]=1;
        $module=\local_cetambi_add_activity($course,'quiz',$section,$fields);$settings=\mod_quiz\quiz_settings::create($module->instance);$context=\context_module::instance($module->coursemodule);$category=question_get_default_category($context->id,true);$ids=[];
        $editor=static fn($value)=>['text'=>s($value),'format'=>FORMAT_HTML,'itemid'=>0];
        foreach($questions as $index=>$q){$fractions=[];foreach($q['answers'] as $answerindex=>$answer)$fractions[]=$answerindex===$q['correct']?1:0;
            $question=\question_bank::get_qtype('multichoice')->save_question((object)['qtype'=>'multichoice'],(object)['category'=>$category->id.','.$context->id,'name'=>'Questão '.($index+1),'questiontext'=>$editor($q['question']),'generalfeedback'=>$editor($q['explanation']),'defaultmark'=>1,'status'=>\core_question\local\bank\question_version_status::QUESTION_STATUS_READY,'answer'=>array_map($editor,$q['answers']),'fraction'=>$fractions,'feedback'=>array_map($editor,array_fill(0,4,'')),'single'=>1,'answernumbering'=>'abc','shuffleanswers'=>1,'correctfeedback'=>$editor($q['explanation']),'partiallycorrectfeedback'=>$editor(''),'incorrectfeedback'=>$editor($q['explanation'])]);
            quiz_add_quiz_question($question->id,$settings->get_quiz(),0,1);$ids[]=$question->id;
        }
        $settings->get_grade_calculator()->recompute_quiz_sumgrades();
        global $DB;$grade=$DB->get_record('grade_items',['courseid'=>$course->id,'itemtype'=>'mod','itemmodule'=>'quiz','iteminstance'=>$module->instance,'itemnumber'=>0]);if($grade){$grade->gradepass=6;$DB->update_record('grade_items',$grade);}
        return ['cmid'=>$module->coursemodule,'questionids'=>$ids];
    }
    public static function publish(int $jobid): void {
        global $DB,$USER;$job=$DB->get_record('local_cetambi_ai_jobs',['id'=>$jobid],'*',MUST_EXIST);$context=\context_course::instance($job->courseid);
        require_capability('moodle/course:manageactivities',$context);require_capability('moodle/course:update',$context);
        if($job->status!=='review'||$DB->record_exists_select('local_cetambi_ai_items','jobid=? AND status NOT IN (?,?)',[$jobid,'approved','rejected']))throw new \invalid_parameter_exception('Revise todos os materiais antes de publicar.');
        $items=$DB->get_records('local_cetambi_ai_items',['jobid'=>$jobid,'status'=>'approved']);if(!$items)throw new \invalid_parameter_exception('Aprove pelo menos um material.');
        require_once $GLOBALS['CFG']->dirroot.'/course/lib.php';$tx=$DB->start_delegated_transaction();
        foreach($items as $item){if(!empty(json_decode($item->payload,true)['native_stale']))throw new \invalid_parameter_exception('Sincronize as questões e o caderno antes de publicar.');$cm=get_coursemodule_from_id(null,$item->cmid,$job->courseid,false,MUST_EXIST);set_coursemodule_visible($cm->id,1);}
        update_course((object)['id'=>$job->courseid,'visible'=>1]);$job->status='published';$job->reviewerid=$USER->id;$job->reviewedat=time();$DB->update_record('local_cetambi_ai_jobs',$job);foreach($DB->get_records('local_cetambi_diary',['courseid'=>$job->courseid]) as $diary)school_diary::sync($diary);classroom_ai::audit($jobid,'published');$tx->allow_commit();
    }
    public static function revise_question(\stdClass $job,int $index,array $q): void {
        global $DB,$CFG;require_once $CFG->libdir.'/questionlib.php';
        $output=json_decode($job->outputdata,true);$input=json_decode($job->inputdata,true);if(!isset($output['plan']['questions'][$index]))throw new \invalid_parameter_exception('Questão inválida.');
        foreach(array_merge([$q['question'],$q['explanation']],$q['answers']) as $value)if(!is_string($value)||trim($value)===''||\core_text::strlen($value)>5000)throw new \invalid_parameter_exception('Preencha o enunciado, as alternativas e o gabarito comentado.');
        $output['plan']['questions'][$index]=$q;classroom_ai::validate_plan($output['plan'],$input['lessons']);$item=$DB->get_record('local_cetambi_ai_items',['jobid'=>$job->id,'kind'=>'quiz'],'*',MUST_EXIST);$payload=json_decode($item->payload,true);$cm=get_coursemodule_from_id('quiz',$item->cmid,$job->courseid,false,MUST_EXIST);$category=question_get_default_category(\context_module::instance($cm->id)->id,true);
        $workbook=$DB->get_record('local_cetambi_ai_items',['jobid'=>$job->id,'kind'=>'questions']);$pdf=$workbook?self::pdf($job,$input,$output,'questions'):null;
        $old=$DB->get_record('question',['id'=>$payload['questionids'][$index]],'*',MUST_EXIST);$editor=static fn($value)=>['text'=>s($value),'format'=>FORMAT_HTML,'itemid'=>0];$fractions=[];foreach($q['answers'] as $i=>$answer)$fractions[]=$i===$q['correct']?1:0;$tx=$DB->start_delegated_transaction();
        self::$editing_question=true;try{$saved=\question_bank::get_qtype('multichoice')->save_question($old,(object)['category'=>$category->id.','.$category->contextid,'name'=>'Questão '.($index+1),'questiontext'=>$editor($q['question']),'generalfeedback'=>$editor($q['explanation']),'defaultmark'=>1,'status'=>\core_question\local\bank\question_version_status::QUESTION_STATUS_READY,'answer'=>array_map($editor,$q['answers']),'fraction'=>$fractions,'feedback'=>array_map($editor,array_fill(0,4,'')),'single'=>1,'answernumbering'=>'abc','shuffleanswers'=>1,'correctfeedback'=>$editor($q['explanation']),'partiallycorrectfeedback'=>$editor(''),'incorrectfeedback'=>$editor($q['explanation'])]);}finally{self::$editing_question=false;}
        $payload['native_stale']=false;$payload['questionids'][$index]=$saved->id;$item->payload=json_encode($payload);$DB->update_record('local_cetambi_ai_items',$item);self::invalidate($item);if($workbook)self::replace_pdf($workbook,$pdf);$job->outputdata=json_encode($output,JSON_UNESCAPED_UNICODE);$job->status='review';$DB->update_record('local_cetambi_ai_jobs',$job);classroom_ai::audit($job->id,'question_revised',$item->id,['question'=>$index+1]);$tx->allow_commit();
    }
    public static function replace_pdf(\stdClass $item,string $path): void {
        global $DB,$USER;
        $cm=get_coursemodule_from_id('resource',$item->cmid,$item->courseid,false,MUST_EXIST);$ctx=\context_module::instance($cm->id);$storage=get_file_storage();$payload=json_decode($item->payload,true);
        $old=$storage->get_file($ctx->id,'mod_resource','content',0,'/',$payload['filename']);
        $new=$storage->create_file_from_pathname(['contextid'=>$ctx->id,'component'=>'mod_resource','filearea'=>'content','itemid'=>0,'filepath'=>'/','filename'=>'revision-'.bin2hex(random_bytes(6)).'.pdf','userid'=>$USER->id],$path);
        if($old)$old->delete();$new->rename('/',$payload['filename']);$payload['native_stale']=false;$item->payload=json_encode($payload);$DB->update_record('local_cetambi_ai_items',$item);$DB->set_field('resource','revision',(int)$DB->get_field('resource','revision',['id'=>$cm->instance])+1,['id'=>$cm->instance]);
        self::invalidate($item);rebuild_course_cache($item->courseid,true);
    }
    public static function invalidate(\stdClass $item): void {
        global $DB;$item->status='pending';$item->reviewerid=0;$item->reviewedat=0;$item->timemodified=time();$DB->update_record('local_cetambi_ai_items',$item);
        require_once $GLOBALS['CFG']->dirroot.'/course/lib.php';set_coursemodule_visible($item->cmid,0);
        $DB->set_field('local_cetambi_ai_jobs','status','review',['id'=>$item->jobid]);
    }
    public static function revise_page(\stdClass $job,int $index,array $values): void {
        global $DB,$CFG;require_once $CFG->dirroot.'/course/modlib.php';
        $input=json_decode($job->inputdata,true);$output=json_decode($job->outputdata,true);if(!isset($output['pages'][$index]))throw new \invalid_parameter_exception('Página inválida.');
        foreach(['heading','text','example','practice'] as $field){$value=clean_param($values[$field]??'',PARAM_TEXT);if(trim($value)===''||\core_text::strlen($value)>18000)throw new \invalid_parameter_exception('Preencha os campos e reduza o tamanho da página.');$output['pages'][$index][$field]=$value;}
        if(!$DB->record_exists('local_cetambi_ai_items',['jobid'=>$job->id]))throw new \invalid_parameter_exception('Conclua a geração antes de editar a apostila.');
        $path=self::pdf($job,$input,$output,'book');$tx=$DB->start_delegated_transaction();
        foreach($DB->get_records('local_cetambi_ai_items',['jobid'=>$job->id]) as $item){
            if($item->kind==='book')self::replace_pdf($item,$path);
            if($item->kind==='lesson'){$payload=json_decode($item->payload,true);if((int)$payload['lesson']!==(int)$output['pages'][$index]['lesson'])continue;
                $cm=get_coursemodule_from_id('page',$item->cmid,$job->courseid,false,MUST_EXIST);[,,,$data]=get_moduleinfo_data($cm,get_course($job->courseid));$old=lesson_video::inspect($data->content);
                $pages=array_values(array_filter($output['pages'],static fn($p)=>(int)$p['lesson']===(int)$payload['lesson']));
                $data->page=['text'=>$old['media'].self::lesson_html($output['plan']['lessons'][$payload['lesson']],$pages),'format'=>FORMAT_HTML,'itemid'=>0];update_moduleinfo($cm,$data,get_course($job->courseid));self::invalidate($item);
            }
        }
        $job->outputdata=json_encode($output,JSON_UNESCAPED_UNICODE);$job->status='review';$DB->update_record('local_cetambi_ai_jobs',$job);classroom_ai::audit($job->id,'page_revised',0,['page'=>$index+3]);$tx->allow_commit();
    }
}
