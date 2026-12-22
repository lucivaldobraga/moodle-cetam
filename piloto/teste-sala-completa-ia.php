<?php
// Explicit demonstration requested by the portal owner. No real student data is sent.
define('CLI_SCRIPT',true);require '/var/www/html/config.php';require_once $CFG->dirroot.'/course/lib.php';
\core\session\manager::set_user(get_admin());
$course=$DB->get_record('course',['idnumber'=>'PORTAL-AI-40P-20261209']);
if(!$course){$category=core_course_category::get_default();$course=create_course((object)['category'=>$category->id,'fullname'=>'Demonstração gamificada · Matemática na prática (IA)','shortname'=>'DEMO-IA-40P-20261209','idnumber'=>'PORTAL-AI-40P-20261209','format'=>'portal','visible'=>0,'enablecompletion'=>1,'startdate'=>time(),'enddate'=>0,'numsections'=>8,'summary'=>'Demonstração de geração integral por IA. Material em rascunho, sujeito à revisão pedagógica docente.','summaryformat'=>FORMAT_HTML]);}
$job=$DB->get_record('local_cetambi_ai_jobs',['courseid'=>$course->id],'*',IGNORE_MULTIPLE);
if(!$job){$id=\local_cetambi\classroom_ai::queue($course,(object)['topic'=>'Matemática na prática: números, proporcionalidade, porcentagens, equações e interpretação de dados','objectives'=>'Interpretar situações do cotidiano; realizar cálculos com números racionais; resolver problemas de proporcionalidade e porcentagem; resolver equações do primeiro grau; interpretar dados e argumentar sobre os resultados.','methodology'=>'Aprendizagem baseada em problemas do cotidiano, explicação progressiva, exemplos resolvidos com verificação de resultados, prática individual e reflexão orientada com o docente.','socialskills'=>'Persistência, comunicação de raciocínio, cooperação e autoconfiança.','materiallevel'=>'advanced','materialtype'=>'both','lessoncount'=>8,'model'=>'gamified','booktheme'=>'editorial_blue']);$job=$DB->get_record('local_cetambi_ai_jobs',['id'=>$id],'*',MUST_EXIST);}
file_put_contents('/tmp/portal-ai-40p-demo.json',json_encode(['courseid'=>$course->id,'jobid'=>$job->id]));chmod('/tmp/portal-ai-40p-demo.json',0600);
echo 'Curso demonstrativo '.$course->id.'; geração '.$job->id.'; estado '.$job->status.PHP_EOL;
if(in_array('--run',$argv,true)){
    $lock=\core\lock\lock_config::get_lock_factory('local_cetambi')->get_lock('ai-classroom-'.$job->id,0);
    if(!$lock){echo 'O cron já está processando esta geração.'.PHP_EOL;exit;}
    try{do{$done=\local_cetambi\classroom_ai::step($job->id);$job=$DB->get_record('local_cetambi_ai_jobs',['id'=>$job->id],'*',MUST_EXIST);echo $job->message.' | tokens: '.$job->inputtokens.' entrada / '.$job->outputtokens.' saída'.PHP_EOL;}while(!$done);}
    catch(Throwable $e){$DB->set_field('local_cetambi_ai_jobs','status','failed',['id'=>$job->id]);echo 'Geração pausada: '.($e instanceof RuntimeException?$e->getMessage():get_class($e)).PHP_EOL;exit(1);}
    finally{$lock->release();}
}
