<?php
// Read-only deployment inventory. Visual checks use disposable students and courses separately.
define('CLI_SCRIPT',true);require '/var/www/html/config.php';
\core\session\manager::set_user(get_admin());
$result=['salas'=>0,'normais'=>0,'gamificadas'=>0,'formatos'=>[],'materiais'=>[],'erros'=>[]];
foreach($DB->get_records_select('course','id<>?',[SITEID]) as $c){if(!\local_cetambi\lesson_classroom::enabled($c))continue;
 $result['salas']++;$result[\local_cetambi\gamification::enabled($c->id)?'gamificadas':'normais']++;$result['formatos'][$c->format]=($result['formatos'][$c->format]??0)+1;
 try{$info=get_fast_modinfo($c);$manifest=\local_cetambi\lesson_classroom::manifest($c->id);$lessons=\local_cetambi\lesson_classroom::lessons($c,$manifest);
  foreach($lessons as $lesson){$cm=$info->get_cm($lesson['cmid']);$result['materiais'][$cm->modname]=($result['materiais'][$cm->modname]??0)+1;
   if(\local_cetambi\lesson_classroom::is_discussion($cm,$manifest))$result['erros'][]='Discussão no índice: '.$c->id;
   if(!array_key_exists('duration',$lesson))$result['erros'][]='Metadados ausentes: '.$c->id;
  }
 }catch(Throwable $e){$result['erros'][]='Sala '.$c->id.': '.get_class($e);}
}
echo json_encode($result,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT).PHP_EOL;exit($result['erros']?1:0);
