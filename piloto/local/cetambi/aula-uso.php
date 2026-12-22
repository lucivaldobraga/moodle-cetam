<?php
require_once dirname(__DIR__,3).'/config.php';
$id=required_param('id',PARAM_INT);$cmid=required_param('cmid',PARAM_INT);$course=get_course($id);$cm=get_coursemodule_from_id(null,$cmid,$id,false,MUST_EXIST);require_login($course,false,$cm);require_sesskey();
if(($_SERVER['REQUEST_METHOD']??'')!=='POST'||isguestuser())throw new invalid_parameter_exception('Requisição inválida.');
$info=get_fast_modinfo($course)->get_cm($cmid);if(!$info->uservisible)throw new required_capability_exception(context_module::instance($cmid),'moodle/course:view','nopermissions','');
$session=required_param('session',PARAM_ALPHANUM);if(strlen($session)!==32)throw new invalid_parameter_exception('Sessão inválida.');
$state=required_param('state',PARAM_ALPHA);if(!in_array($state,['active','hidden','idle','leave'],true))throw new invalid_parameter_exception('Estado inválido.');
$hash=hash('sha256',$USER->id.':'.$cmid.':'.$session);$now=time();$lock=\core\lock\lock_config::get_lock_factory('local_cetambi')->get_lock('use-'.$USER->id,2);if(!$lock){http_response_code(409);exit;}
try{$record=$DB->get_record('local_cetambi_lesson_use',['userid'=>$USER->id,'cmid'=>$cmid,'sessionhash'=>$hash]);
if(!$record){$record=(object)['courseid'=>$id,'cmid'=>$cmid,'userid'=>$USER->id,'sessionhash'=>$hash,'state'=>$state,'activeseconds'=>0,'timecreated'=>$now,'timemodified'=>$now];$record->id=$DB->insert_record('local_cetambi_lesson_use',$record);}
else{$other=(int)$DB->get_field_sql('SELECT COALESCE(MAX(timemodified),0) FROM {local_cetambi_lesson_use} WHERE userid=? AND state=? AND sessionhash<>?',[$USER->id,'active',$hash]);$delta=$now-max($record->timemodified,$other);if($record->state==='active'&&$delta>0&&$delta<=75){$record->activeseconds+=$delta;}$record->state=$state;$record->timemodified=$now;$DB->update_record('local_cetambi_lesson_use',$record);}
}finally{$lock->release();}
header('Content-Type: application/json');header('Cache-Control: no-store');echo json_encode(['success'=>true]);
