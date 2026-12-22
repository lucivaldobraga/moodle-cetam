<?php
define('CLI_SCRIPT',true);require '/var/www/html/config.php';
$q=json_decode(file_get_contents('/tmp/portal-sala-demo-qa.json'));
if (!$q || !$DB->record_exists('course',['id'=>$q->courseid,'idnumber'=>'PORTAL-DEMO-VIDEO'])) {throw new RuntimeException('Somente demo.');}
function webcheck($ok,$label){if(!$ok)throw new RuntimeException($label);echo 'OK: '.$label.PHP_EOL;}
function webget($h,$path){global $CFG;curl_setopt($h,CURLOPT_URL,$CFG->wwwroot.$path);curl_setopt($h,CURLOPT_POST,false);return curl_exec($h);}
function weblogin($user){global $CFG;$h=curl_init();curl_setopt_array($h,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_COOKIEFILE=>'',CURLOPT_COOKIEJAR=>'',CURLOPT_TIMEOUT=>30]);$html=webget($h,'/login/index.php');preg_match('/name="logintoken"[^>]*value="([^"]+)/',$html,$m);curl_setopt_array($h,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query(['username'=>$user->username,'password'=>$user->password,'logintoken'=>$m[1]??''])]);curl_exec($h);return $h;}
$h=weblogin($q->teacher);
$html=webget($h,'/local/portal/sala-video.php?id='.$q->courseid.'&lesson=370');
webcheck(str_contains($html,'id_videosource')&&str_contains($html,'id_videofile')&&str_contains($html,'id_videolink'),'Professor recebe formulário de vídeo sem editor HTML');
$html=webget($h,'/course/modedit.php?update=370&return=1');
webcheck(str_contains(curl_getinfo($h,CURLINFO_EFFECTIVE_URL),'/local/portal/sala-video.php'),'Edição nativa da videoaula abre formulário simplificado');
$html=webget($h,'/local/portal/sala-demo.php?id='.$q->courseid);
$dom=new DOMDocument();@$dom->loadHTML($html);$xpath=new DOMXPath($dom);$links=$xpath->query('//aside[contains(@class,"ld-sidebar")]//a');$urls=[];foreach($links as $a){$urls[]=html_entity_decode($a->getAttribute('href'));}
webcheck((bool)array_filter($urls,fn($u)=>str_contains($u,'/mod/youtubewpt/view.php?id=378')),'Vídeo cadastrado pelo usuário aparece no menu');
webcheck((bool)array_filter($urls,fn($u)=>str_contains($u,'lesson=379')),'Texto e mídia cadastrado pelo usuário aparece no menu');
$html=webget($h,'/local/portal/sala-demo.php?id='.$q->courseid.'&lesson=379');
if (!str_contains($html,'ld-player')) {$d=new DOMDocument();@$d->loadHTML($html);$x=new DOMXPath($d);foreach($x->query('//*[contains(@class,"alert-danger")]') as $node){echo trim($node->textContent).PHP_EOL;}}
webcheck(str_contains($html,'ld-player')&&!str_contains($html,'Argument #'),'Texto e mídia abre dentro da sala');
curl_close($h);$h=weblogin($q->student);
$html=webget($h,'/local/portal/sala-video.php?id='.$q->courseid);
webcheck(!str_contains($html,'id_videosource')&&!str_contains($html,'id_submitbutton'),'Aluno não recebe formulário de edição');
$html=webget($h,'/local/portal/sala-demo.php?id='.$q->courseid);
webcheck(str_contains($html,'/mod/youtubewpt/view.php?id=378')&&!str_contains($html,'>Adicionar videoaula</a>'),'Aluno vê conteúdo real sem ações de professor');
curl_close($h);
