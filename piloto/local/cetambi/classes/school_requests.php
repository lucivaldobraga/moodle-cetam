<?php
namespace local_cetambi;
defined('MOODLE_INTERNAL')||die();
final class school_requests {
 public const KINDS=['secondcall'=>'Segunda chamada','absence'=>'Abono de faltas'];
 public static function review(\stdClass $request,string $decision,string $reason,int $days):void {
  global $DB,$USER,$CFG;if(!sector_access::allowed('secretaria'))throw new \required_capability_exception(\context_system::instance(),'local/cetambi:secretaria','nopermissions','');
  if(!in_array($decision,['approved','rejected'],true)||trim($reason)==='')throw new \invalid_parameter_exception('Informe a decisão e o parecer.');
  $lock=\core\lock\lock_config::get_lock_factory('local_cetambi')->get_lock('request-'.$request->id,3);if(!$lock)throw new \moodle_exception('locktimeout');
  try{$request=$DB->get_record('local_cetambi_requests',['id'=>$request->id],'*',MUST_EXIST);if($request->status!=='pending')throw new \invalid_parameter_exception('Este pedido já foi analisado.');$course=get_course($request->courseid);$cm=get_coursemodule_from_id(null,$request->cmid,$course->id,false,MUST_EXIST);
  if(!is_enrolled(\context_course::instance($course->id),$request->userid,'',true))throw new \invalid_parameter_exception('O estudante não está com matrícula ativa.');$tx=$DB->start_delegated_transaction();
  if($decision==='approved'&&$request->kind==='secondcall'){
   if($cm->modname!=='quiz')throw new \invalid_parameter_exception('A atividade não é uma avaliação.');require_once $CFG->dirroot.'/mod/quiz/locallib.php';$quiz=\mod_quiz\quiz_settings::create($cm->instance);$existing=$DB->get_record('quiz_overrides',['quiz'=>$cm->instance,'userid'=>$request->userid]);$attempts=$DB->count_records('quiz_attempts',['quiz'=>$cm->instance,'userid'=>$request->userid,'preview'=>0]);$base=(int)($existing->attempts??$quiz->get_quiz()->attempts);$data=$existing?(array)$existing:[];$data+=['userid'=>$request->userid];$data['attempts']=$base===0?0:max($base,$attempts)+1;$data['timeopen']=time();$data['timeclose']=time()+max(1,min(30,$days))*DAYSECS;$data['duedate']=$data['timeclose'];$data['reason']='Segunda chamada deferida pela Secretaria. Pedido #'.$request->id;$data['reasonformat']=FORMAT_PLAIN;$quiz->get_override_manager()->save_override($data);
  }
  if($decision==='approved'&&$request->kind==='absence'){
   require_once dirname(__DIR__).'/aula-video.php';\local_cetambi_ensure_attendance_table();$attendance=$DB->get_record('local_cetambi_attendance',['courseid'=>$course->id,'cmid'=>$cm->id,'userid'=>$request->userid]);if(!$attendance)$attendance=(object)['courseid'=>$course->id,'cmid'=>$cm->id,'userid'=>$request->userid,'firstjoined'=>0,'lastjoined'=>0,'joincount'=>0];$attendance->status='excused';$attendance->teacherid=$USER->id;$attendance->notes='Abono deferido pela Secretaria. Pedido #'.$request->id;$attendance->timemodified=time();if(empty($attendance->id))$DB->insert_record('local_cetambi_attendance',$attendance);else $DB->update_record('local_cetambi_attendance',$attendance);
  }
  $request->status=$decision;$request->decision=$reason;$request->reviewerid=$USER->id;$request->reviewedat=time();$request->timemodified=time();$DB->update_record('local_cetambi_requests',$request);$tx->allow_commit();
  }finally{$lock->release();}
 }
 public static function pluginfile($context,$args,$forcedownload,$options):bool {
  global $USER,$DB;require_login();if(!$context instanceof \context_user)return false;$item=(int)array_shift($args);$request=$DB->get_record('local_cetambi_requests',['id'=>$item,'userid'=>$context->instanceid]);if(!$request||($USER->id!=$request->userid&&!sector_access::allowed('secretaria')))return false;
  $name=array_pop($args);$path='/'.($args?implode('/',$args).'/':'');$file=get_file_storage()->get_file($context->id,'local_cetambi','school_requests',$item,$path,$name);if(!$file||$file->is_directory())return false;send_stored_file($file,0,0,true,$options);return true;
 }
}
