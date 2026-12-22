<?php
define('CLI_SCRIPT',true);
require '/var/www/html/config.php';require_once $CFG->dirroot.'/course/lib.php';require_once $CFG->dirroot.'/course/modlib.php';require_once $CFG->dirroot.'/user/lib.php';require_once $CFG->libdir.'/resourcelib.php';require_once $CFG->dirroot.'/local/cetambi/turma-atividades.php';require_once $CFG->dirroot.'/local/cetambi/aula-video.php';
\core\session\manager::set_user(get_admin());
$run=bin2hex(random_bytes(5));$prefix='qa.call.'.$run;$course=null;$category=null;$users=[];$jars=[];
function verify($ok,$name){if(!$ok){throw new Exception('FAILED: '.$name);}echo 'OK: '.$name.PHP_EOL;}
function request_qa($url,$jar,$data=null){$curl=curl_init($url);$options=[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_COOKIEJAR=>$jar,CURLOPT_COOKIEFILE=>$jar,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>20];if($data!==null){$options[CURLOPT_POST]=true;$options[CURLOPT_POSTFIELDS]=http_build_query($data);}curl_setopt_array($curl,$options);$body=curl_exec($curl);$code=curl_getinfo($curl,CURLINFO_RESPONSE_CODE);curl_close($curl);if($body===false){throw new Exception('HTTP transport failed');}return [$code,$body];}
function login_qa($user,$password,$jar){global $CFG;[, $html]=request_qa($CFG->wwwroot.'/login/index.php',$jar);$doc=new DOMDocument();@$doc->loadHTML($html);$xp=new DOMXPath($doc);$token=$xp->evaluate('string(//input[@name="logintoken"]/@value)');verify($token!=='','login token available');request_qa($CFG->wwwroot.'/login/index.php',$jar,['username'=>$user->username,'password'=>$password,'logintoken'=>$token]);}
function config_qa($cmid,$jar){global $CFG;[$code,$html]=request_qa($CFG->wwwroot.'/local/portal/entrar-aula.php?id='.$cmid,$jar);$doc=new DOMDocument();@$doc->loadHTML($html);$node=$doc->getElementById('portal-live-config');verify($code===200 && $node!==null,'enrolled user can open embedded classroom');return json_decode($node->textContent,true,512,JSON_THROW_ON_ERROR);}
try {
 $category=core_course_category::create(['name'=>'Verificação temporária '.$run,'idnumber'=>$prefix,'visible'=>0,'parent'=>0]);
 $course=create_course((object)['category'=>$category->id,'fullname'=>'Validação temporária da chamada','shortname'=>'QA-CALL-'.$run,'format'=>'topics','visible'=>1]);course_create_sections_if_missing($course,[1]);
 $activity=local_cetambi_add_activity($course,'url',1,['name'=>'Sala temporária','externalurl'=>$CFG->wwwroot.'/course/view.php?id='.$course->id,'cmidnumber'=>LOCAL_CETAMBI_VIDEO_PREFIX.bin2hex(random_bytes(16)),'display'=>RESOURCELIB_DISPLAY_OPEN]);
 $accounts=[];
 foreach(['teacher'=>'editingteacher','student'=>'student'] as $kind=>$role){
  $password=bin2hex(random_bytes(20)).'!aA9';$person=(object)['username'=>$prefix.'.'.$kind,'password'=>$password,'auth'=>'manual','confirmed'=>1,'emailstop'=>1,'mnethostid'=>$CFG->mnet_localhost_id,'firstname'=>$kind==='teacher'?'Professor':'Aluno','lastname'=>'Verificação temporária','email'=>$prefix.'.'.$kind.'@example.invalid'];
  $uid=user_create_user($person,true,false);$users[]=$uid;$person=$DB->get_record('user',['id'=>$uid],'*',MUST_EXIST);$roleid=$DB->get_field('role','id',['shortname'=>$role],MUST_EXIST);enrol_try_internal_enrol($course->id,$uid,$roleid);
  $jar=tempnam(sys_get_temp_dir(),'qa-cookie-');$jars[]=$jar;login_qa($person,$password,$jar);$accounts[$kind]=[$person,$jar];
 }
 [$teacher,$teacherjar]=$accounts['teacher'];[$student,$studentjar]=$accounts['student'];
 $tc=config_qa($activity->coursemodule,$teacherjar);$sc=config_qa($activity->coursemodule,$studentjar);
 foreach([[$tc,true],[$sc,false]] as [$config,$expected]){$jwt=explode('.',$config['options']['jwt']);$claims=json_decode(base64_decode(strtr($jwt[1],'-_','+/')),true);verify($claims['context']['user']['moderator']===$expected,'embedded classroom signs correct moderator claim');}
 $session=bin2hex(random_bytes(16));
 foreach(['join','ping','leave'] as $event){if($event!=='join'){sleep(2);}[$code,$json]=request_qa($sc['endpoint'],$studentjar,['event'=>$event,'session'=>$session,'sesskey'=>$sc['sesskey'],'userid'=>$teacher->id]);verify($code===200 && !empty(json_decode($json,true)['saved']),'HTTP '.$event.' recorded for logged-in student');}
 $durations=local_cetambi_video_durations($course->id,$activity->coursemodule);verify(($durations[$student->id]??0)>=4,'elapsed time persisted for student');verify(!$DB->record_exists('local_cetambi_attendance',['courseid'=>$course->id,'userid'=>$teacher->id]),'posted user id cannot record another user');
 $attendance=$DB->get_record('local_cetambi_attendance',['courseid'=>$course->id,'cmid'=>$activity->coursemodule,'userid'=>$student->id], '*', MUST_EXIST);verify($attendance->status==='pending' && !(int)$attendance->teacherid,'browser event does not certify attendance');
 [$savecode,$saved]=request_qa($CFG->wwwroot.'/local/portal/presenca-aula.php?id='.$course->id.'&cmid='.$activity->coursemodule,$teacherjar,['saveattendance'=>1,'sesskey'=>$tc['sesskey'],'status'=>[$student->id=>'present'],'notes'=>[$student->id=>'Confirmação fictícia de teste']]);
 $attendance=$DB->get_record('local_cetambi_attendance',['id'=>$attendance->id]);verify($savecode===200 && $attendance->status==='present' && (int)$attendance->teacherid===(int)$teacher->id,'teacher confirms academic attendance');
 local_cetambi_record_video_join($course->id,$activity->coursemodule,$student->id);$attendance=$DB->get_record('local_cetambi_attendance',['id'=>$attendance->id]);verify($attendance->status==='present' && (int)$attendance->teacherid===(int)$teacher->id,'subsequent connection preserves teacher decision');
 [$code,$csv]=request_qa($CFG->wwwroot.'/local/portal/presenca-aula.php?id='.$course->id.'&cmid='.$activity->coursemodule.'&export=csv&sesskey='.urlencode($tc['sesskey']),$teacherjar);verify($code===200 && str_contains($csv,'Tempo estimado (HH:MM:SS)') && str_contains($csv,local_cetambi_video_duration_label($durations[$student->id])),'teacher CSV identifies duration as an estimate');
 [$code,$denied]=request_qa($CFG->wwwroot.'/local/portal/presenca-aula.php?id='.$course->id.'&cmid='.$activity->coursemodule,$studentjar);verify(!str_contains($denied,'portal-attendance-form') && !str_contains($denied,'<h2>Registro de Presença'),'student cannot access teacher attendance report');
 [$code,$denied]=request_qa($sc['endpoint'],$studentjar,['event'=>'join','session'=>bin2hex(random_bytes(16)),'sesskey'=>'invalid']);verify(empty(json_decode($denied,true)['saved']),'invalid CSRF token is rejected');
 verify(!str_contains(file_get_contents($CFG->dirroot.'/portal-assets/live-room.js'),'O professor acompanha'),'student interface has no teacher recording message');
} finally {
 foreach($jars as $jar){if(is_file($jar)){unlink($jar);}}
 if($course && $DB->record_exists('course',['id'=>$course->id,'shortname'=>'QA-CALL-'.$run])){$DB->delete_records('local_cetambi_video_session',['courseid'=>$course->id]);$DB->delete_records('local_cetambi_attendance',['courseid'=>$course->id]);delete_course($course,false);}
 foreach($users as $uid){$person=$DB->get_record('user',['id'=>$uid]);if($person && str_starts_with($person->username,$prefix.'.')){$DB->delete_records('local_cetambi_devices',['userid'=>$uid]);$DB->delete_records('local_cetambi_resets',['userid'=>$uid]);delete_user($person);}}
 if($category && $category->idnumber===$prefix){$category->delete_full(false);}
 echo 'Cleanup complete: temporary course, category, users, attendance, sessions and cookies removed'.PHP_EOL;
}
