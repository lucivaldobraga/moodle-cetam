<?php
/** CLI-only baseline. Run after plugin installation; never print credentials. */
define('CLI_SCRIPT',true);require '/var/www/html/config.php';
$apply=in_array('--apply',$argv,true);$proxy=in_array('--trusted-proxy',$argv,true);
$settings=['lockoutthreshold'=>10,'lockoutwindow'=>900,'lockoutduration'=>900,'protectusernames'=>1,'passwordchangelogout'=>1,'cookiehttponly'=>1];
if(str_starts_with($CFG->wwwroot,'https://'))$settings['cookiesecure']=1;
if($proxy){
 if(empty($CFG->sslproxy)||!str_starts_with($CFG->wwwroot,'https://'))throw new RuntimeException('Trusted-proxy mode requires HTTPS and sslproxy; validate proxy header replacement first.');
 $settings['getremoteaddrconf']=GETREMOTEADDR_SKIP_HTTP_CLIENT_IP;
}
$out=['mode'=>$apply?'apply':'check','settings'=>[]];
foreach($settings as $key=>$desired){$before=get_config('core',$key);if($apply)set_config($key,$desired);$out['settings'][$key]=['before'=>$before,'desired'=>$desired,'current'=>get_config('core',$key)];}
if($apply)purge_all_caches();
echo json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE).PHP_EOL;
