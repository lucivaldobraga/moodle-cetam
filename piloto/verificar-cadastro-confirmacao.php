<?php
define('CLI_SCRIPT',true);require '/var/www/html/config.php';require_once $CFG->dirroot.'/user/lib.php';require_once $CFG->dirroot.'/user/profile/lib.php';
function check_signup($ok,$name){if(!$ok){throw new Exception('FAILED: '.$name);}echo 'OK: '.$name.PHP_EOL;}
check_signup(\local_cetambi\signup_profile::validate(['sexo'=>'0','birthdate'=>'2000-02-29'])===[],'valid leap date accepted');
foreach(['2001-02-29','2030-01-01','2000-13-01'] as $date){check_signup(isset(\local_cetambi\signup_profile::validate(['birthdate'=>$date])['birthdate']),'invalid or future birthday rejected: '.$date);}
check_signup(isset(\local_cetambi\signup_profile::validate(['sexo'=>'unexpected'])['sexo']),'invalid sex option rejected');
check_signup(\local_cetambi\signup_profile::validate([])===[],'optional fields can be omitted');
$tx=$DB->start_delegated_transaction();try{
 $user=(object)['username'=>'qa.signup.'.bin2hex(random_bytes(6)),'auth'=>'manual','password'=>bin2hex(random_bytes(24)).'Aa9!','confirmed'=>1,'mnethostid'=>$CFG->mnet_localhost_id,'firstname'=>'Teste','lastname'=>'Cadastro','email'=>'test@example.invalid'];$user->id=user_create_user($user,true,false);
 \local_cetambi\signup_profile::apply($user,['sexo'=>'0','birthdate'=>'2000-02-29']);profile_save_data($user);
 $sex=$DB->get_record('user_info_field',['shortname'=>'portal_sexo']);$birth=$DB->get_record('user_info_field',['shortname'=>'portal_nascimento']);
 check_signup((int)$sex->visible===0 && (int)$birth->visible===0,'personal fields are private');
 check_signup($DB->get_field('user_info_data','data',['userid'=>$user->id,'fieldid'=>$sex->id])==='Feminino','sex persists as native profile value');
 check_signup(userdate((int)$DB->get_field('user_info_data','data',['userid'=>$user->id,'fieldid'=>$birth->id]), '%Y-%m-%d', 'America/Manaus')==='2000-02-29','birthday persists without day shift');
 $user->confirmed=0;$user->secret='FICTIONAL_TOKEN';$user->firstname='Teste <seguro>';
 $url=$CFG->wwwroot.'/login/confirm.php?data='.$user->secret.'/'.str_replace('.', '%2E', urlencode($user->username));
 $email=new \core\email($user,\core_user::get_support_user(),'Old confirmation',$url,'','','',true,'','',79);
 $hook=new \core\hook\email\before_email_to_user($email);\core\di::get(\core\hook\manager::class)->dispatch($hook);
 check_signup($email->subject==='Confirme seu e-mail | Portal EaD','native confirmation hook is registered');
 check_signup(str_contains($email->messagehtml,'Confirmar meu e-mail') && str_contains($email->messagehtml,s($url)),'confirmation button preserves native token');
 check_signup(str_contains($email->messagehtml,'Teste &lt;seguro&gt;') && !str_contains($email->messagehtml,'Teste <seguro>'),'email escapes the recipient name');
 check_signup($email->from->firstname==='Portal' && $email->from->lastname==='EaD','clear sender name');
 $reset=new \core\email($user,\core_user::get_support_user(),'Reset password','Password reset message','','','',true,'','',79);\core\di::get(\core\hook\manager::class)->dispatch(new \core\hook\email\before_email_to_user($reset));check_signup($reset->subject==='Reset password','other authentication emails are preserved');
 $preview=\local_cetambi\signup_mail::content('Estudante',$CFG->wwwroot.'/login/index.php');file_put_contents('/tmp/portal-mail-preview.html',$preview['html']);
}finally{try{$tx->rollback(new Exception('QA rollback'));}catch(Exception $e){if($e->getMessage()!=='QA rollback'){throw $e;}}echo 'Temporary user and profile data rolled back; no email sent'.PHP_EOL;}
