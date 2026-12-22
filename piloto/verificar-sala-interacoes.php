<?php
define('CLI_SCRIPT',true);require '/var/www/html/config.php';require_once $CFG->dirroot.'/mod/forum/lib.php';
$q=json_decode(file_get_contents('/tmp/portal-sala-demo-qa.json'));if(!$q||!$DB->record_exists('course',['id'=>$q->courseid,'idnumber'=>'PORTAL-DEMO-VIDEO']))throw new RuntimeException('Use apenas a demo.');
$h=curl_init();curl_setopt_array($h,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_COOKIEFILE=>'',CURLOPT_COOKIEJAR=>'',CURLOPT_TIMEOUT=>30]);
function request_classroom($path){global $h,$CFG;curl_setopt($h,CURLOPT_URL,$CFG->wwwroot.$path);curl_setopt($h,CURLOPT_POST,false);return curl_exec($h);}
function check_classroom($ok,$label){if(!$ok)throw new RuntimeException($label);echo 'OK: '.$label.PHP_EOL;}
$html=request_classroom('/login/index.php');preg_match('/name="logintoken"[^>]*value="([^"]+)/',$html,$m);
curl_setopt($h,CURLOPT_POST,true);curl_setopt($h,CURLOPT_POSTFIELDS,http_build_query(['username'=>$q->teacher->username,'password'=>$q->teacher->password,'logintoken'=>$m[1]??'']));curl_exec($h);
$html=request_classroom('/course/view.php?id='.$q->courseid);check_classroom(str_contains(curl_getinfo($h,CURLINFO_EFFECTIVE_URL),'/local/portal/sala-demo.php'),'Curso abre diretamente na sala');
$dom=new DOMDocument();@$dom->loadHTML($html);$edit='';foreach($dom->getElementsByTagName('a') as $a){if(trim($a->textContent)==='Editar sala'){$edit=html_entity_decode($a->getAttribute('href'));break;}}
check_classroom(str_contains($edit,'/editmode.php'),'Editar sala usa o controle nativo de edição');
$native=request_classroom(str_replace($CFG->wwwroot,'',$edit));$nativeurl=curl_getinfo($h,CURLINFO_EFFECTIVE_URL);
check_classroom(str_contains($nativeurl,'manage=1')&&str_contains($native,'page-course-view'),'Edição permanece na página nativa com atividades');
check_classroom(str_contains($native,'Adicionar conteúdo')||str_contains($native,'data-action="open-chooser"'),'Adição de conteúdo disponível ao professor');
$course=get_course($q->courseid);\core\session\manager::set_user($DB->get_record('user',['id'=>$q->teacher->id]));$manifest=json_decode(get_config('local_cetambi','sala_demo_'.$course->id),true);
$lessons=\local_cetambi\lesson_classroom::lessons($course,$manifest);$livecount=0;
foreach($lessons as $lesson){if(empty($lesson['live']))continue;$livecount++;
 $body=request_classroom('/local/portal/sala-demo.php?id='.$course->id.'&lesson='.$lesson['cmid']);
 check_classroom(str_contains($body,'ld-live-iframe')&&!str_contains($body,'must be of type'),'Aula ao vivo abre no formato da demo');
 check_classroom(str_contains($body,'id="ld-comments"'),'Aula ao vivo tem comentários integrados');
 $entry=request_classroom('/local/portal/entrar-aula.php?id='.$lesson['cmid']);
 check_classroom(str_contains($entry,'portal-live-config'),'Videoconferência recebe configuração autenticada');
}
check_classroom($livecount>0,'Aula ao vivo cadastrada foi reconhecida');
$summary=$DB->get_record('course_sections',['course'=>$course->id,'section'=>0]);
if(str_contains($summary->summary,'Entrar na sala de demonstração')){
 file_put_contents('/tmp/portal-demo-summary-before.json',json_encode(['id'=>$summary->id,'summary'=>$summary->summary]));chmod('/tmp/portal-demo-summary-before.json',0600);
 $text=preg_replace('~<p><a[^>]*>Entrar na sala de demonstração[^<]*</a></p>~u','',$summary->summary);
 $text=str_replace('<p>Três videoaulas curtas, caderno de exercícios e discussão por aula.</p>','',$text);
 require_once $CFG->dirroot.'/course/lib.php';course_update_section($course,$summary,['summary'=>$text]);
}
echo "Edição e videoconferência conferidas sem alterar aulas cadastradas.\n";
