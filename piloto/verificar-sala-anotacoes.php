<?php
// Explicit demo-only verification with fictional users; no real student notes are read.
define('CLI_SCRIPT',true);require '/var/www/html/config.php';require_once $CFG->libdir.'/filelib.php';
$q=json_decode(file_get_contents('/tmp/portal-sala-demo-qa.json'));if(!$q||!$DB->record_exists('course',['id'=>$q->courseid,'idnumber'=>'PORTAL-DEMO-VIDEO'])){throw new RuntimeException('Use somente as contas da demo.');}
$manifest=json_decode(get_config('local_cetambi','sala_demo_'.$q->courseid));$cmid=$manifest->lessons[0]->cmid;
$h=curl_init();curl_setopt_array($h,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_COOKIEFILE=>'',CURLOPT_COOKIEJAR=>'',CURLOPT_TIMEOUT=>60]);
function request_demo(string $path,?array $data=null):string{global $h,$CFG;curl_setopt($h,CURLOPT_URL,$CFG->wwwroot.$path);curl_setopt($h,CURLOPT_POST,$data!==null);if($data!==null)curl_setopt($h,CURLOPT_POSTFIELDS,http_build_query($data));$body=curl_exec($h);if($body===false){throw new RuntimeException(curl_error($h));}return $body;}
function require_demo(bool $condition,string $label):void{if(!$condition){throw new RuntimeException($label);}echo 'OK: '.$label.PHP_EOL;}
function demo_login($account):void{$html=request_demo('/login/index.php');preg_match('/name="logintoken"[^>]*value="([^"]+)/',$html,$m);request_demo('/login/index.php',['username'=>$account->username,'password'=>$account->password,'logintoken'=>$m[1]??'']);}
demo_login($q->student);$path='/local/portal/sala-demo.php?id='.$q->courseid.'&lesson='.$cmid;$html=request_demo($path);
if(!str_contains($html,'ld-notes-panel')){echo substr(strip_tags(preg_replace('/<script\b[^>]*>.*?<\/script>/s','',$html)),-4500);exit(1);}
require_demo(str_contains($html,'Material da Aula')&&str_contains($html,'notes_editor'),'Materiais expansíveis e editor nativo');
require_demo(!str_contains($html,'>Editar sala</a>'),'Edição reservada ao professor');
preg_match('/name="sesskey"[^>]*value="([^"]+)/',$html,$m);$sesskey=$m[1]??'';
$user=$DB->get_record('user',['id'=>$q->student->id], '*', MUST_EXIST);\core\session\manager::set_user($user);
$ctx=context_user::instance($user->id);$draft=file_get_unused_draft_itemid();$image=imagecreatetruecolor(180,90);$bg=imagecolorallocate($image,25,35,75);imagefill($image,0,0,$bg);$fg=imagecolorallocate($image,255,255,255);imagestring($image,5,28,34,'x + 4 = 10',$fg);ob_start();imagepng($image);$png=ob_get_clean();imagedestroy($image);
get_file_storage()->create_file_from_string(['contextid'=>$ctx->id,'component'=>'user','filearea'=>'draft','itemid'=>$draft,'filepath'=>'/','filename'=>'exemplo.png','userid'=>$user->id],$png);
$drafturl=moodle_url::make_draftfile_url($draft,'/','exemplo.png');
$data=['id'=>$q->courseid,'lesson'=>$cmid,'action'=>'notes','ajax'=>1,'sesskey'=>$sesskey,'_qf__local_cetambi_lesson_notes_form'=>1,
 'notes_editor'=>['text'=>'<h2>Equações - minhas anotações</h2><p><strong>Isolar a incógnita</strong> mantém a igualdade.</p><ol><li>Subtrair nos dois lados.</li><li>Conferir o resultado.</li></ol><p><img src="'.$drafturl.'" alt="Exemplo de equação"></p>','format'=>FORMAT_HTML,'itemid'=>$draft]];
$before=\local_cetambi\lesson_notes::read($cmid);$invalid=$data;$invalid['sesskey']='invalid';request_demo($path,$invalid);require_demo(\local_cetambi\lesson_notes::read($cmid)===$before,'Anotações bloqueiam CSRF inválido');
$response=request_demo($path,$data);$result=json_decode($response,true);if(empty($result['success'])){echo substr(strip_tags($response),-4000);throw new RuntimeException('Salvar anotação falhou');}
require_demo(str_contains(\local_cetambi\lesson_notes::read($cmid),'<strong>Isolar'),'Formatação e imagem salvas na conta');
require_demo(\local_cetambi\lesson_notes::read($manifest->lessons[1]->cmid)==='','Anotações separadas por aula');
$other=$DB->get_record('user',['id'=>$q->teacher->id], '*', MUST_EXIST);\core\session\manager::set_user($other);require_demo(\local_cetambi\lesson_notes::read($cmid)==='','Professor não lê a anotação privada do aluno');\core\session\manager::set_user($user);
$dir='/tmp/portal-note-export-check';if(!is_dir($dir)){mkdir($dir,0700,true);}
foreach(['docx','pdf'] as $type){$body=request_demo($path.'&export='.$type.'&sesskey='.urlencode($sesskey));file_put_contents($dir.'/anotacoes.'.$type,$body);require_demo($type==='pdf'?str_starts_with($body,'%PDF'):str_starts_with($body,'PK'),'Exportação '.$type.' gera arquivo válido');}
$zip=new ZipArchive();$zip->open($dir.'/anotacoes.docx');$xml=$zip->getFromName('word/document.xml');$pictures=0;for($i=0;$i<$zip->numFiles;$i++){if(str_starts_with($zip->getNameIndex($i),'word/media/')){$pictures++;}}$zip->close();require_demo(str_contains($xml,'Isolar')&&str_contains($xml,'<w:b')&&$pictures>0,'Word contém texto formatado e imagem incorporada');
$privateurl=moodle_url::make_pluginfile_url($ctx->id,'local_cetambi',\local_cetambi\lesson_notes::IMAGES,$cmid,'/','exemplo.png');request_demo($privateurl->out_as_local_url(false));require_demo(curl_getinfo($h,CURLINFO_HTTP_CODE)===200,'Imagem acessível somente ao próprio aluno');
curl_close($h);$h=curl_init();curl_setopt_array($h,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_COOKIEFILE=>'',CURLOPT_COOKIEJAR=>'',CURLOPT_TIMEOUT=>60]);demo_login($q->teacher);request_demo($privateurl->out_as_local_url(false));require_demo(curl_getinfo($h,CURLINFO_HTTP_CODE)!==200,'Imagem privada bloqueada para outra conta');
$html=request_demo($path);require_demo(str_contains($html,'>Editar sala</a>')&&str_contains($html,'>Editar aula</a>'),'Professor dispõe da edição nativa');
\core\session\manager::set_user($user);$contexts=\local_cetambi\privacy\provider::get_contexts_for_userid($user->id)->get_contextids();require_demo(in_array($ctx->id,$contexts),'Anotações incluídas na exportação e remoção de dados pessoais');
echo "Verificação concluída. Contas ficam disponíveis apenas até a revisão visual.\n";
