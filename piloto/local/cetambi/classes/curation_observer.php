<?php
namespace local_cetambi;
defined('MOODLE_INTERNAL')||die();
final class curation_observer {
 private static bool $busy=false;
 public static function question(\core\event\base $event):void {
  global $DB;if(self::$busy||classroom_materials::$editing_question)return;$version=$DB->get_record('question_versions',['questionid'=>$event->objectid]);if(!$version)return;
  $items=$DB->get_records_sql("SELECT DISTINCT i.* FROM {local_cetambi_ai_items} i JOIN {course_modules} cm ON cm.id=i.cmid JOIN {modules} m ON m.id=cm.module AND m.name='quiz' JOIN {quiz_slots} s ON s.quizid=cm.instance JOIN {question_references} qr ON qr.itemid=s.id AND qr.component='mod_quiz' AND qr.questionarea='slot' WHERE i.kind='quiz' AND qr.questionbankentryid=?",[$version->questionbankentryid]);
  if(!$items)return;self::$busy=true;try{foreach($items as $item){$payload=json_decode($item->payload,true);$index=null;foreach($payload['questionids']??[] as $i=>$qid)if($DB->get_field('question_versions','questionbankentryid',['questionid'=>$qid])==$version->questionbankentryid){$index=$i;break;}if($index===null)continue;
   $job=$DB->get_record('local_cetambi_ai_jobs',['id'=>$item->jobid],'*',MUST_EXIST);$output=json_decode($job->outputdata,true);$input=json_decode($job->inputdata,true);$raw=$DB->get_record('question',['id'=>$event->objectid],'*',MUST_EXIST);$answers=array_values($DB->get_records('question_answers',['question'=>$raw->id],'id'));$valid=$raw->qtype==='multichoice'&&count($answers)===4&&(bool)$DB->get_field('qtype_multichoice_options','single',['questionid'=>$raw->id]);$correct=[];foreach($answers as $i=>$a)if((float)$a->fraction>=.999)$correct[]=$i;$valid=$valid&&count($correct)===1;
   $payload['questionids'][$index]=$raw->id;$payload['native_stale']=true;$workbook=$DB->get_record('local_cetambi_ai_items',['jobid'=>$job->id,'kind'=>'questions']);
   if($valid){$q=['question'=>html_to_text($raw->questiontext,0,false),'answers'=>array_map(static fn($a)=>html_to_text($a->answer,0,false),$answers),'correct'=>$correct[0],'explanation'=>html_to_text($raw->generalfeedback,0,false)?:'Gabarito revisado pelo docente.'];$output['plan']['questions'][$index]=$q;try{classroom_ai::validate_plan($output['plan'],$input['lessons']);$path=$workbook?classroom_materials::pdf($job,$input,$output,'questions'):null;$job->outputdata=json_encode($output,JSON_UNESCAPED_UNICODE);$DB->update_record('local_cetambi_ai_jobs',$job);if($workbook)classroom_materials::replace_pdf($workbook,$path);$payload['native_stale']=false;}catch(\Throwable $e){$payload['native_stale']=true;}}
   $item->payload=json_encode($payload);$DB->update_record('local_cetambi_ai_items',$item);classroom_materials::invalidate($item);
   if($workbook&&$payload['native_stale']){$wp=json_decode($workbook->payload,true);$wp['native_stale']=true;$workbook->payload=json_encode($wp);$DB->update_record('local_cetambi_ai_items',$workbook);classroom_materials::invalidate($workbook);}
   classroom_ai::audit($job->id,'native_question_requires_review',$item->id,['question'=>$index+1,'pdf_synchronized'=>!$payload['native_stale']]);
  }}finally{self::$busy=false;}
 }

 public static function changed(\core\event\course_module_updated $event):void {
  global $DB;if(self::$busy)return;$items=$DB->get_records('local_cetambi_ai_items',['cmid'=>$event->objectid,'status'=>'approved']);if(!$items)return;self::$busy=true;try{foreach($items as $item){classroom_materials::invalidate($item);classroom_ai::audit($item->jobid,'native_edit_requires_review',$item->id);}}finally{self::$busy=false;}
 }
}
