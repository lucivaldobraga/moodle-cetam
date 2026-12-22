<?php
define('CLI_SCRIPT',true);require '/var/www/html/config.php';require_once $CFG->dirroot.'/course/lib.php';require_once $CFG->dirroot.'/backup/util/helper/backup_helper.class.php';
function verify_portal($ok,$name){if(!$ok){throw new Exception('FAILED: '.$name);}echo 'OK: '.$name.PHP_EOL;}
$real=$DB->get_record('course',['shortname'=>'INFO-BASICA'],'id');verify_portal(!$real || !backup_helper::is_async_pending_for_course((int)$real->id),'INFO-BASICA no longer blocked by abandoned backup/restore');
if(!in_array('--form-only',$argv,true)){
$run=bin2hex(random_bytes(5));$category=null;$course=null;try{
 $category=core_course_category::create(['name'=>'QA categoria '.$run,'idnumber'=>'qa-delete-'.$run,'parent'=>0,'visible'=>0]);
 $course=create_course((object)['fullname'=>'QA exclusão '.$run,'shortname'=>'QA-DELETE-'.$run,'category'=>$category->id,'visible'=>0]);
 $category->delete_full(false);
 verify_portal(!$DB->record_exists('course_categories',['id'=>$category->id]) && !$DB->record_exists('course',['id'=>$course->id]),'native category deletion succeeds with a fictitious course');
}finally{
 if($course && $DB->record_exists('course',['id'=>$course->id,'shortname'=>'QA-DELETE-'.$run])){delete_course($course,false,false);}
 if($category && $DB->record_exists('course_categories',['id'=>$category->id,'idnumber'=>'qa-delete-'.$run])){$category->delete_full(false);}
 echo 'Temporary category and course removed; real courses preserved'.PHP_EOL;
}
}
$jar=tempnam(sys_get_temp_dir(),'qa-profile-form-');try{
 $curl=curl_init($CFG->wwwroot.'/login/signup.php');curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEJAR=>$jar,CURLOPT_COOKIEFILE=>$jar,CURLOPT_TIMEOUT=>20]);$html=curl_exec($curl);$dom=new DOMDocument();@$dom->loadHTML($html);$xp=new DOMXPath($dom);verify_portal($xp->query('//input[@name="birthdate"]')->length===1 && $xp->query('//select[@name="sexo"]')->length===1,'registration fields have correct submitted names');
 $data=[];foreach($xp->query('//form//input[@type="hidden"]') as $input){$data[$input->getAttribute('name')]=$input->getAttribute('value');}$data+=['firstname'=>'Teste','lastname'=>'Fictício','cpf'=>'00000000000','email'=>'invalid','sexo'=>'0','birthdate'=>'2030-01-01','password'=>'short','passwordconfirm'=>'short','city'=>'Manaus','submitbutton'=>'Criar minha conta'];curl_setopt_array($curl,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query($data)]);$result=curl_exec($curl);curl_close($curl);$result=html_entity_decode($result,ENT_QUOTES|ENT_HTML5,'UTF-8');verify_portal(str_contains($result,'Informe um CPF válido') && str_contains($result,'Informe uma data de nascimento válida'),'server rejects future birthday through real signup form');
}finally{unlink($jar);}echo 'No registration was created and no email was sent'.PHP_EOL;
