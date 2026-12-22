<?php
define('CLI_SCRIPT', true);require '/var/www/html/config.php';
$category = $DB->get_record('user_info_category', ['name' => 'Dados cadastrais']);
if (!$category) { $category = (object)['name' => 'Dados cadastrais', 'sortorder' => 1 + (int)$DB->get_field_sql('SELECT MAX(sortorder) FROM {user_info_category}')];$category->id = $DB->insert_record('user_info_category', $category); }
foreach ([['portal_sexo','Sexo','menu',"Feminino\nMasculino\nOutro\nPrefiro não informar",''],['portal_nascimento','Data de nascimento','datetime','1900',date('Y')]] as [$shortname,$name,$datatype,$param1,$param2]) {
 if (!$DB->record_exists('user_info_field',['shortname'=>$shortname])) {
  $DB->insert_record('user_info_field',(object)['shortname'=>$shortname,'name'=>$name,'datatype'=>$datatype,'description'=>'','descriptionformat'=>FORMAT_HTML,'categoryid'=>$category->id,'sortorder'=>1+(int)$DB->get_field_sql('SELECT MAX(sortorder) FROM {user_info_field}'),'required'=>0,'locked'=>0,'visible'=>0,'forceunique'=>0,'signup'=>0,'defaultdata'=>'','defaultdataformat'=>FORMAT_HTML,'param1'=>$param1,'param2'=>$param2,'param3'=>'0','param4'=>'','param5'=>'']);
 }
}
purge_all_caches();echo "Private signup profile fields configured\n";
