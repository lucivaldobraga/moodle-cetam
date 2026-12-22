<?php
namespace local_cetambi;
defined('MOODLE_INTERNAL') || die();
/** Personal progress comes only from native completion and grades. */
final class gamification {
 public const DEFAULT_POINTS=['page'=>10,'resource'=>10,'url'=>10,'folder'=>10,'quiz'=>50,'assign'=>20,'lesson'=>20,'scorm'=>20,'h5pactivity'=>20,'youtubewpt'=>10];
 public static function config(int $id):array{return json_decode(get_config('local_cetambi','game_'.$id)?:'{}',true)?:[];}
 public static function enabled(int $id):bool{$g=self::config($id);return array_key_exists('enabled',$g)?(bool)$g['enabled']:!empty($g['points']);}
 public static function configure(\stdClass $course,array $points=[]):void{
  global $CFG;require_once $CFG->dirroot.'/course/lib.php';$ctx=\context_course::instance($course->id);require_capability('moodle/course:manageactivities',$ctx);
  if(!$course->enablecompletion){require_capability('moodle/course:update',$ctx);update_course((object)['id'=>$course->id,'enablecompletion'=>1]);}
  $old=self::config($course->id);set_config('game_'.$course->id,json_encode(array_replace($old,['enabled'=>true,'version'=>2,'points'=>$points?:($old['points']??[]),'defaults'=>array_replace(self::DEFAULT_POINTS,$old['defaults']??[])]),JSON_UNESCAPED_UNICODE),'local_cetambi');
 }
 public static function snapshot(\stdClass $course):array{
  global $CFG,$DB,$USER;require_once $CFG->libdir.'/completionlib.php';$g=self::config($course->id);if(!self::enabled($course->id))return ['enabled'=>false];
  $ctx=\context_course::instance($course->id);$edit=has_capability('moodle/course:manageactivities',$ctx);$completion=new \completion_info($course);
  $participant=!isguestuser()&&is_enrolled($ctx,$USER,'',true)&&$completion->is_enabled()&&$completion->is_tracked_user($USER->id);
  $info=get_fast_modinfo($course);$defaults=array_replace(self::DEFAULT_POINTS,$g['defaults']??[]);
  $grades=$DB->get_records_sql('SELECT gi.iteminstance,gi.gradepass,gg.finalgrade FROM {grade_items} gi LEFT JOIN {grade_grades} gg ON gg.itemid=gi.id AND gg.userid=? WHERE gi.courseid=? AND gi.itemtype=? AND gi.itemmodule=? AND gi.itemnumber=0',[$USER->id,$course->id,'mod','quiz']);
  $items=[];$sections=[];$supports=[];$earned=0;$maximum=0;$done=0;$total=0;$passed=0;$drafts=0;$manifest=lesson_classroom::manifest($course->id);
  foreach($info->get_sections() as $num=>$ids){$section=$info->get_section_info($num);
   foreach($ids as $id){$cm=$info->get_cm($id);if(lesson_classroom::is_discussion($cm,$manifest)||in_array($cm->modname,['forum','label','simplecertificate','customcert']))continue;
    $draft=!$cm->visible||!$section->visible;if($draft&&!$edit)continue;$future=!$section->available&&!empty($section->availableinfo)&&empty($cm->availability);if(!$cm->uservisible&&!$cm->is_visible_on_course_page()&&!$edit&&!$future)continue;if($future&&!$edit){$access=new \core_availability\info_module($cm);if(!$access->filter_user_list([$USER->id=>$USER]))continue;}
    $locked=!$cm->uservisible||!$cm->available;$tracking=(int)$cm->completion!==COMPLETION_TRACKING_NONE&&$completion->is_enabled();$xp=$tracking?max(0,min(1000,(int)($g['points'][$id]??$defaults[$cm->modname]??0))):0;
    if(!$xp){if(!$draft&&$cm->uservisible&&in_array($cm->modname,['resource','folder','book','url','page']))$supports[]=['id'=>(int)$id,'name'=>$cm->name,'url'=>lesson_classroom::url($course->id,['lesson'=>$id])->out(false)];continue;}
    $state=$participant&&!$draft?(int)$completion->get_data($cm,true,$USER->id)->completionstate:0;$complete=in_array($state,[COMPLETION_COMPLETE,COMPLETION_COMPLETE_PASS],true);$failed=$state===COMPLETION_COMPLETE_FAIL;
    if($cm->modname==='quiz'){$grade=$grades[$cm->instance]??null;$complete=$complete&&$grade&&(float)$grade->gradepass>0&&$grade->finalgrade!==null&&(float)$grade->finalgrade+0.00001>=(float)$grade->gradepass;$failed=$failed||($grade&&$grade->finalgrade!==null&&(float)$grade->gradepass>0&&(float)$grade->finalgrade+0.00001<(float)$grade->gradepass);if($complete)$passed++;}
    $drafts+=(int)$draft;$maximum+=$xp;$total++;$done+=(int)$complete;$earned+=$complete?$xp:0;$status=$draft?'draft':($complete?'complete':($locked?'locked':($failed?'retry':'ready')));
    $item=['id'=>(int)$id,'name'=>($future&&!$edit?'Atividade da próxima missão':$cm->name),'xp'=>$xp,'section'=>(int)$num,'status'=>$status,'manual'=>(int)$cm->completion===COMPLETION_TRACKING_MANUAL,'type'=>$cm->modname,'url'=>$locked&&!$edit?null:lesson_classroom::url($course->id,['lesson'=>$id])->out(false),'icon'=>lesson_classroom::icon($cm)];$items[$id]=$item;
    $sections[$num]??=['name'=>get_section_name($course,$section),'items'=>[]];$sections[$num]['items'][]=$item;
   }
  }
  $levels=game_rewards::levels($course);$thresholds=array_column($levels,'at');$names=array_column($levels,'name');$percent=$maximum?min(100,(int)floor(100*$earned/$maximum)):0;$level=0;foreach($thresholds as $i=>$threshold)if($maximum&&$percent>=$threshold)$level=$i;
  $next=null;foreach($items as $item)if(in_array($item['status'],['ready','retry'],true)){$next=$item;break;}
  return ['enabled'=>true,'participant'=>$participant,'canedit'=>$edit,'draft'=>$drafts>0||!$course->visible,'earned'=>$earned,'maximum'=>$maximum,'done'=>$done,'total'=>$total,'percent'=>$percent,'level'=>$names[$level],'levelnumber'=>$level+1,'nextlevel'=>$names[$level+1]??null,'remaining'=>$level<4&&$maximum?max(0,(int)ceil($maximum*$thresholds[$level+1]/100)-$earned):0,'next'=>$next,'items'=>$items,'sections'=>$sections,'supports'=>$supports,'rank'=>game_rewards::tier($course,$percent)['name'],'badges'=>game_rewards::awarded($course,$done,$passed,$percent,$participant),'completionenabled'=>(bool)$course->enablecompletion];
 }
 public static function medal():string{return '<svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m8 3 4 6 4-6M5 3h4m6 0h4"/><circle cx="12" cy="15" r="7"/><path d="m12 11 1.2 2.5 2.8.4-2 2 .5 2.8-2.5-1.3-2.5 1.3.5-2.8-2-2 2.8-.4z"/></svg>';}
 public static function render(\stdClass $course,?array $data=null):string{
  $g=$data??self::snapshot($course);if(empty($g['enabled']))return '';
  $p=game_identity::profile($course->id);$out='<section class="ld-game-card" data-game-summary data-game-earned="'.$g['earned'].'"><div class="ld-game-heading">'.($p?game_identity::avatar($p):game_rewards::icon('shield')).'<div><small>'.($g['participant']?($p?s($p->nickname):'Seu nível'):'Prévia da trilha').'</small><strong>'.s($g['level']).'</strong><span class="ld-tier">'.s($g['rank']).' · Nível '.$g['levelnumber'].'</span></div></div><div class="ld-game-score"><strong>'.$g['earned'].' <small>XP</small></strong><span>de '.$g['maximum'].' XP · '.$g['percent'].'%</span></div><progress value="'.$g['earned'].'" max="'.max(1,$g['maximum']).'" aria-label="Pontos conquistados"></progress><p>'.($g['nextlevel']?$g['remaining'].' XP para alcançar '.s($g['nextlevel']):'Nível máximo da trilha alcançado').'</p>';
  if(!$g['participant'])$out.='<p class="ld-game-preview">Prévia de professor</p>';
  if($g['participant']&&$g['next'])$out.=\html_writer::link($g['next']['url'],'Continuar missão',['class'=>'ld-button ld-primary ld-game-continue']);
  $out.='<details class="ld-awards"><summary>Conquistas <span>'.count(array_filter($g['badges'],static fn($b)=>$b['earned'])).'/'.count($g['badges']).'</span></summary>'.game_rewards::render_badges($g['badges']).'</details>';
  if($g['participant'])$out.=\html_writer::link(new \moodle_url('/local/portal/game-profile.php',['id'=>$course->id]),'Personalizar avatar e apelido',['class'=>'ld-game-profile-link']);
  return $out.'</section>';
 }

 public static function render_missions(\stdClass $course,?array $data=null):string{
  $g=$data??self::snapshot($course);$out='<div class="ld-missions" data-game-missions>';$labels=['draft'=>'Em revisão','complete'=>'Concluído','locked'=>'Bloqueado','retry'=>'Tentar novamente','ready'=>'Começar'];$i=0;
  foreach($g['sections'] as $section){$i++;$secTotal=count($section['items']);$secDone=count(array_filter($section['items'],static fn($it)=>$it['status']==='complete'));$secAllDone=$secTotal>0&&$secDone===$secTotal;$statuses=array_column($section['items'],'status');$secLocked=!array_intersect($statuses,['ready','retry','complete'])&&in_array('locked',$statuses,true);$sectionstatus=$secAllDone?'Missão concluída':($secLocked?'Bloqueada':(in_array('draft',$statuses,true)?'Em revisão':($secDone?'Em andamento':'Disponível')));$out.='<section class="ld-mission '.($secAllDone?'is-mission-complete':'').'"><header><span class="ld-mission-number">'.str_pad((string)$i,2,'0',STR_PAD_LEFT).'</span><div class="ld-mission-header-copy"><h2>'.format_string($section['name']).'</h2><small>'.$secDone.' de '.$secTotal.' concluídas</small></div><span class="ld-mission-pill '.($secAllDone?'is-done':'').'">'.$sectionstatus.'</span></header><ul>';
   foreach($section['items'] as $item){$status=$item['status'];$content='<span class="ld-mission-icon">'.$item['icon'].'</span><span class="ld-mission-copy"><strong>'.format_string($item['name']).'</strong><small>'.s($labels[$status]).($item['type']==='quiz'?' · Aprovação necessária':'').'</small></span><span class="ld-mission-xp">'.($status==='complete'?'✓ ':'+').$item['xp'].' XP</span>';$out.='<li class="is-'.$status.'">'.($item['url']?\html_writer::link($item['url'],$content):'<div aria-disabled="true">'.$content.'</div>').'</li>';}$out.='</ul></section>';
  }
  if(!$i)$out.='<div class="ld-panel"><p>Nenhuma missão configurada. Ative a conclusão nas atividades para incluí-las na trilha.</p></div>';
  return $out.'</div>';
 }
 public static function payload(\stdClass $course):array{$s=self::snapshot($course);if(empty($s['enabled']))return $s;return ['enabled'=>true,'earned'=>$s['earned'],'maximum'=>$s['maximum'],'done'=>$s['done'],'summaryhtml'=>self::render($course,$s),'missionshtml'=>self::render_missions($course,$s)];}
}
