<?php
define('CLI_SCRIPT',true);require '/var/www/html/config.php';
$q=json_decode(file_get_contents('/tmp/portal-sala-demo-qa.json'));if(!$q||!$DB->record_exists('course',['id'=>$q->courseid,'idnumber'=>'PORTAL-DEMO-VIDEO','format'=>'portal']))throw new RuntimeException('Somente demo no formato portal');
function nativecheck($ok,$name){if(!$ok)throw new RuntimeException($name);echo 'OK: '.$name.PHP_EOL;}
function nativeget($h,$path,$post=null){global $CFG;curl_setopt($h,CURLOPT_URL,$CFG->wwwroot.$path);curl_setopt($h,CURLOPT_POST,$post!==null);if($post!==null)curl_setopt($h,CURLOPT_POSTFIELDS,http_build_query($post));return curl_exec($h);}
function nativelogin($u){$h=curl_init();curl_setopt_array($h,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_COOKIEFILE=>'',CURLOPT_COOKIEJAR=>'',CURLOPT_TIMEOUT=>35]);$html=nativeget($h,'/login/index.php');preg_match('/name="logintoken"[^>]*value="([^"]+)/',$html,$m);nativeget($h,'/login/index.php',['username'=>$u->username,'password'=>$u->password,'logintoken'=>$m[1]??'']);return $h;}
function nativedom($html){$d=new DOMDocument();@$d->loadHTML($html);return new DOMXPath($d);}
\core\session\manager::set_user($DB->get_record('user',['id'=>$q->teacher->id],'*',MUST_EXIST));
$nativecm=null;$info=get_fast_modinfo($q->courseid);$mapping=\local_cetambi\lesson_classroom::manifest($q->courseid);
foreach($info->get_cms() as $candidate){if($candidate->uservisible && $candidate->url && !in_array($candidate->modname,['page','label','url'],true) && !\local_cetambi\lesson_classroom::is_discussion($candidate,$mapping)){$nativecm=$candidate;break;}}
if(!$nativecm)throw new RuntimeException('Uma atividade nativa é necessária para o teste.');
$path='/course/view.php?id='.$q->courseid;
$h=nativelogin($q->teacher);$html=nativeget($h,$path.'&lesson=370');
if(!str_contains($html,'ld-shell')){foreach(nativedom($html)->query('//*[contains(@class,"alert-danger")]') as $node)echo trim($node->textContent).PHP_EOL;}
nativecheck(str_contains(curl_getinfo($h,CURLINFO_EFFECTIVE_URL),'/course/view.php')&&str_contains($html,'ld-shell'),'Sala renderizada no endereço nativo do Moodle');
nativecheck(substr_count($html,'<html')===1&&substr_count($html,'class="ld-shell"')===1,'Um único cabeçalho e conteúdo de sala');
$x=nativedom($html);nativecheck($x->query('//aside[contains(@class,"ld-sidebar")]//a[contains(@href,"forum/view.php?id=371")]')->length===0,'Discussão fora do menu lateral');
nativecheck($x->query('//span[contains(@class,"ld-type-icon")]/svg')->length>0,'Ícones de materiais no menu');
nativecheck(str_contains($html,'id="discussion"'),'Discussão mantida abaixo da aula');
$detail=nativeget($h,$path.'&progressuser='.$q->student->id);
nativecheck(str_contains($detail,'Olá, Estudante!')&&substr_count($detail,'class="cetam-progress-stat"')>=9,'Professor consulta painel completo do aluno autorizado');
$manage='';foreach($x->query('//a') as $a){if(trim($a->textContent)==='Editar sala'){$manage=html_entity_decode($a->getAttribute('href'));break;}}
$body=nativeget($h,str_replace($CFG->wwwroot,'',$manage));nativecheck(str_contains(curl_getinfo($h,CURLINFO_EFFECTIVE_URL),'manage=1')&&(str_contains($body,'Adicionar conteúdo')||str_contains($body,'open-chooser')),'Edição nativa permanece disponível');
$body=nativeget($h,$path.'&lesson='.$nativecm->id);if(!str_contains($body,'ld-native-iframe')){foreach(nativedom($body)->query('//*[contains(@class,"alert-danger")]') as $node)echo trim($node->textContent).PHP_EOL;}
nativecheck(str_contains($body,'ld-native-iframe')&&str_contains($body,'portalframe'),'Atividade nativa integrada ao layout');
$body=nativeget($h,str_replace($CFG->wwwroot,'',(new moodle_url($nativecm->url,['portalframe'=>1]))->out(false)));nativecheck(!str_contains(curl_getinfo($h,CURLINFO_EFFECTIVE_URL),'/course/view.php')&&str_contains($body,'portal-classroom-frame'),'Atividade nativa não entra em redirecionamento circular');
$body=nativeget($h,$path.'&lesson=376');nativecheck(str_contains($body,'data-share-lesson=')&&str_contains($body,'id="discussion"'),'Aula ao vivo com link compartilhável do Moodle e discussão');curl_close($h);
$h=nativelogin($q->student);$html=nativeget($h,$path.'&lesson=372');$x=nativedom($html);
nativecheck(substr_count($html,'class="cetam-progress-stat"')>=9,'Aluno recebe atividades com/sem nota e sete métricas reais');
$private=nativeget($h,$path.'&lesson=372&progressuser='.$q->teacher->id);
nativecheck(str_contains($private,'Olá, Estudante!')&&!str_contains($private,'Olá, Professor!'),'Aluno não consulta progresso de outra pessoa');
nativecheck($x->query('//nav[contains(@class,"ld-pagination")]//form[contains(@class,"ld-completion-form")]')->length===1,'Conclusão manual ao lado de Anterior e Próxima');
preg_match('/name="sesskey"[^>]*value="([^"]+)/',$html,$m);$endpoint='/local/portal/sala-demo.php?id='.$q->courseid.'&lesson=372';
try{$body=nativeget($h,$endpoint,['sesskey'=>$m[1]??'','action'=>'complete','undo'=>0]);$x=nativedom($body);
nativecheck($x->query('//a[@data-activity-id="372" and contains(@class,"is-complete")]')->length===1,'Conclusão manual atualiza o menu nativo');
}finally{nativeget($h,$endpoint,['sesskey'=>$m[1]??'','action'=>'complete','undo'=>1]);curl_close($h);}
