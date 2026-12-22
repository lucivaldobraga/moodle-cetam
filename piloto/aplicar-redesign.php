<?php
/** Install shared presentation assets only; does not change roles, courses or user data. */
define('CLI_SCRIPT',true);
require (getenv('PORTAL_MOODLE_ROOT')?:'/var/www/html').'/config.php';
$marker='portal-platform-redesign';
$head='<link rel="stylesheet" href="'.(new moodle_url('/portal-assets/design-tokens.css',['v'=>'20261216-jade']))->out(false).'"><script src="'.(new moodle_url('/portal-assets/platform-theme.js',['v'=>'20261216-3']))->out(false).'"></script><link rel="stylesheet" href="'.(new moodle_url('/portal-assets/platform-redesign.css',['v'=>'20261216-workflow']))->out(false).'">';
$footer='<script src="'.(new moodle_url('/portal-assets/platform-ui.js',['v'=>'20261216-3']))->out(false).'" defer></script>';
foreach(['additionalhtmlhead'=>$head,'additionalhtmlfooter'=>$footer] as $key=>$html){
 $old=(string)get_config('core',$key);
 if($key==='additionalhtmlfooter')$old=preg_replace_callback('~(/portal-assets/portal-shell\.js)(?:\?v=[^"]+)?~',static fn($m)=>$m[1].'?v=20261216-3',$old);
 $old=preg_replace('~<!-- '.$marker.':start -->.*?<!-- '.$marker.':end -->~s','',$old);
 set_config($key,$old."\n<!-- ".$marker.':start -->'.$html.'<!-- '.$marker.':end -->');
}
purge_all_caches();
echo 'Shared design installed; native Moodle data and permissions preserved'.PHP_EOL;
