<?php
define('CLI_SCRIPT',true);require '/var/www/html/config.php';require_once $CFG->dirroot.'/course/lib.php';
function icon_check($ok,$name){if(!$ok){throw new Exception('FAILED: '.$name);}echo 'OK: '.$name.PHP_EOL;}
$category=null;$run=bin2hex(random_bytes(5));
try{
 $category=core_course_category::create(['name'=>'QA Tecnologia '.$run,'idnumber'=>'qa-icons-'.$run,'parent'=>0,'visible'=>0]);
 icon_check(\local_cetambi\category_icons::selected($category->id)==='auto','new categories start in automatic mode');
 icon_check(\local_cetambi\category_icons::automatic('Tecnologia')==='computer','technology gets computer automatically');
 icon_check(\local_cetambi\category_icons::automatic('Saúde')==='health','health gets its own automatic icon');
 icon_check(\local_cetambi\category_icons::automatic('Gestão e finanças')==='business','management gets its own automatic icon');
 \local_cetambi\category_icons::save($category->id,'health');
 icon_check(\local_cetambi\category_icons::selected($category->id)==='health','explicit icon persists for the category');
 icon_check(\local_cetambi\category_icons::for_category($category->id,'Tecnologia')===\local_cetambi\category_icons::svg('health'),'explicit choice overrides automatic suggestion');
 try{\local_cetambi\category_icons::save($category->id,'<svg onload=alert(1)>');throw new Exception('Unsafe value accepted');}catch(invalid_parameter_exception $expected){}
 icon_check(\local_cetambi\category_icons::selected($category->id)==='health','invalid icon cannot overwrite the saved choice');
 \local_cetambi\category_icons::save($category->id,'auto');
 icon_check(\local_cetambi\category_icons::for_category($category->id,'Tecnologia')===\local_cetambi\category_icons::svg('computer'),'automatic mode can be restored');
 \local_cetambi\category_icons::save($category->id,'art');$category->delete_full(false);
 icon_check(get_config('local_cetambi','category_icon_'.$category->id)===false,'deleting a category cleans its icon through the native event');
 $options=[];foreach(\local_cetambi\category_icons::LABELS as $key=>$label){$options[]=['value'=>$key,'label'=>$label,'svg'=>\local_cetambi\category_icons::svg($key==='auto'?'book':$key)];}
 $data=json_encode(['selected'=>'auto','options'=>$options,'rules'=>\local_cetambi\category_icons::rules()],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR);
 $preview='<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Prévia de ícones</title><link rel="stylesheet" href="/portal-assets/design-system.css?v=20261201r8"><link rel="stylesheet" href="/portal-assets/components.css?v=20261201r8"><link rel="stylesheet" href="/portal-assets/category-icons.css?v=2026120101"></head><body><main id="page-wrapper" style="max-width:840px;margin:32px auto;padding:24px;background:white"><h1>Ícones das categorias</h1><form onsubmit="return false"><div class="fitem" id="fitem_id_name"><label for="id_name">Nome da categoria</label><input class="form-control" id="id_name" value="Tecnologia"></div></form></main><script type="application/json" id="portal-category-icons-data">'.$data.'</script><script src="/portal-assets/category-icons.js?v=2026120101" defer></script></body></html>';
 file_put_contents('/tmp/portal-category-icons-preview.html',$preview);
}finally{
 if($category && $DB->record_exists('course_categories',['id'=>$category->id,'idnumber'=>'qa-icons-'.$run])){$category->delete_full(false);}
 echo 'Temporary category and icon configuration removed'.PHP_EOL;
}
