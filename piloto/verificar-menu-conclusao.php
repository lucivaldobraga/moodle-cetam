<?php
define('CLI_SCRIPT',true);require '/var/www/html/config.php';require_once $CFG->libdir.'/completionlib.php';
$q=json_decode(file_get_contents('/tmp/portal-sala-demo-qa.json'));
if (!$q || !$DB->record_exists('course',['id'=>$q->courseid,'idnumber'=>'PORTAL-DEMO-VIDEO']))throw new RuntimeException('Somente demo');
$student=$DB->get_record('user',['id'=>$q->student->id],'*',MUST_EXIST);if(!str_starts_with($student->username,'demoqa_'))throw new RuntimeException('Somente conta fictícia');
$h=curl_init();curl_setopt_array($h,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_COOKIEFILE=>'',CURLOPT_COOKIEJAR=>'',CURLOPT_TIMEOUT=>30]);
function request_completion($path,$data=null){global $h,$CFG;curl_setopt($h,CURLOPT_URL,$CFG->wwwroot.$path);curl_setopt($h,CURLOPT_POST,$data!==null);if($data!==null)curl_setopt($h,CURLOPT_POSTFIELDS,http_build_query($data));return curl_exec($h);}
function completion_check($ok,$label){if(!$ok)throw new RuntimeException($label);echo 'OK: '.$label.PHP_EOL;}
function completed_item($html,$id){$dom=new DOMDocument();@$dom->loadHTML($html);$x=new DOMXPath($dom);return $x->query('//aside[contains(@class,"ld-sidebar")]//a[contains(@class,"is-complete") and contains(@href,"lesson='.$id.'")]//svg')->length===1;}
$html=request_completion('/login/index.php');preg_match('/name="logintoken"[^>]*value="([^"]+)/',$html,$m);
request_completion('/login/index.php',['username'=>$q->student->username,'password'=>$q->student->password,'logintoken'=>$m[1]??'']);
$path='/local/portal/sala-demo.php?id='.$q->courseid.'&lesson=370';$html=request_completion($path);
preg_match('/name="sesskey"[^>]*value="([^"]+)/',$html,$key);if(empty($key[1]))throw new RuntimeException('Sessão do aluno');
try {
    $html=request_completion($path,['sesskey'=>$key[1],'action'=>'complete','undo'=>0]);
    completion_check(completed_item($html,370),'Marcar como concluído mostra check verde no menu');
    $html=request_completion('/local/portal/sala-demo.php?id='.$q->courseid.'&lesson=372');
    completion_check(completed_item($html,370),'Check permanece ao navegar para outra aula');
    $html=request_completion($path,['sesskey'=>$key[1],'action'=>'complete','undo'=>1]);
    completion_check(!completed_item($html,370),'Desfazer conclusão remove o check');
} finally {request_completion($path,['sesskey'=>$key[1],'action'=>'complete','undo'=>1]);curl_close($h);}
