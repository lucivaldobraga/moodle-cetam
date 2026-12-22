<?php
namespace local_cetambi;
defined('MOODLE_INTERNAL') || die();

/** Private per-user, per-activity notes using Moodle's file and editor APIs. */
final class lesson_notes {
    public const CONTENT = 'lesson_notes';
    public const IMAGES = 'lesson_note_images';
    public static function options(): array {
        global $USER;
        return ['context'=>\context_user::instance($USER->id),'maxfiles'=>10,'maxbytes'=>5*1024*1024,
            'areamaxbytes'=>20*1024*1024,'subdirs'=>false,'trusttext'=>false,'noclean'=>false,
            'accepted_types'=>['.png','.jpg','.jpeg','.gif','.webp'],'enable_filemanagement'=>true];
    }
    public static function read(int $cmid): string {
        global $USER;
        $file=get_file_storage()->get_file(\context_user::instance($USER->id)->id,'local_cetambi',self::CONTENT,$cmid,'/','notes.html');
        return $file ? $file->get_content() : '';
    }
    public static function prepare(int $cmid): \stdClass {
        global $USER;
        return file_prepare_standard_editor((object)['notes'=>self::read($cmid),'notesformat'=>FORMAT_HTML],
            'notes',self::options(),\context_user::instance($USER->id),'local_cetambi',self::IMAGES,$cmid);
    }
    public static function save(int $cmid, \stdClass $data): void {
        global $USER;
        $html=(string)($data->notes_editor['text']??'');
        if (strlen($html)>200000) { throw new \invalid_parameter_exception('Use até 200 mil caracteres por aula.'); }
        $context=\context_user::instance($USER->id);
        $draftid=(int)($data->notes_editor['itemid']??0);
        $total=0;$count=0;
        foreach(get_file_storage()->get_area_files($context->id,'user','draft',$draftid,'id',false) as $file){
            $total+=$file->get_filesize();$count++;
            if($file->get_filesize()>5*1024*1024||$total>20*1024*1024||$count>10){throw new \invalid_parameter_exception('Use até 10 imagens, 5 MB por imagem e 20 MB por aula.');}
            $info=@getimagesizefromstring($file->get_content());
            if(!$info||!in_array($info[2],[IMAGETYPE_PNG,IMAGETYPE_JPEG,IMAGETYPE_GIF,IMAGETYPE_WEBP],true)||$info[0]*$info[1]>25000000){throw new \invalid_parameter_exception('Envie imagens PNG, JPG, GIF ou WebP de até 25 megapixels.');}
        }
        $data->notes_editor['text']=clean_text($html,FORMAT_HTML);
        $data->notes_editor['format']=FORMAT_HTML;
        $data=file_postupdate_standard_editor($data,'notes',self::options(),$context,'local_cetambi',self::IMAGES,$cmid);
        $storage=get_file_storage();
        // Create the new version first, so failure never deletes the student's saved notes.
        $tempname='notes-'.bin2hex(random_bytes(8)).'.html';
        $new=$storage->create_file_from_string(['contextid'=>$context->id,'component'=>'local_cetambi','filearea'=>self::CONTENT,
            'itemid'=>$cmid,'filepath'=>'/','filename'=>$tempname,'userid'=>$USER->id,'mimetype'=>'text/html'],(string)$data->notes);
        $old=$storage->get_file($context->id,'local_cetambi',self::CONTENT,$cmid,'/','notes.html');
        if($old){$old->delete();}$new->rename('/','notes.html');
    }
    public static function pluginfile($context,string $area,array $args,bool $forcedownload,array $options): bool {
        global $USER;
        if(!$context instanceof \context_user||!in_array($area,[self::CONTENT,self::IMAGES],true)||count($args)!==2||!ctype_digit((string)$args[0])){return false;}
        require_login(null,false);
        if(isguestuser()||(int)$context->instanceid!==(int)$USER->id){return false;}
        $file=get_file_storage()->get_file($context->id,'local_cetambi',$area,(int)$args[0],'/',(string)$args[1]);
        if(!$file||$file->is_directory()){return false;}
        send_stored_file($file,0,0,$area===self::CONTENT||$forcedownload,$options);return true;
    }
    /** Build a self-contained HTML document; only this user's stored images may be read. */
    public static function export_html(int $cmid,string $title,string $course,string $directory): string {
        global $USER;
        $input=self::read($cmid);
        $dom=new \DOMDocument('1.0','UTF-8');$previous=libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8"?><div>'.$input.'</div>',LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);libxml_clear_errors();libxml_use_internal_errors($previous);
        $allowed=['p','div','br','strong','b','em','i','u','s','ul','ol','li','h1','h2','h3','h4','blockquote','table','thead','tbody','tr','td','th','span','sub','sup','hr'];
        $images=0;
        $walk=function($node)use(&$walk,$allowed,$cmid,$directory,&$images,$USER):string{
            if($node instanceof \DOMText){return htmlspecialchars($node->nodeValue,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
            if(!$node instanceof \DOMElement){return '';}
            $tag=strtolower($node->tagName);
            if($tag==='img'){
                $src=rawurldecode($node->getAttribute('src'));$prefix='@@PLUGINFILE@@/';$name='';
                if(str_starts_with($src,$prefix)){$name=substr($src,strlen($prefix));}
                else {
                    $path=parse_url($src,PHP_URL_PATH)?:'';
                    $marker='/'.\context_user::instance($USER->id)->id.'/local_cetambi/'.self::IMAGES.'/'.$cmid.'/';
                    $at=strpos($path,$marker);if($at!==false){$name=substr($path,$at+strlen($marker));}
                }
                if($name===''||str_contains($name,'/')||str_contains($name,'\\')||$images>=10){return '';}
                $file=get_file_storage()->get_file(\context_user::instance($USER->id)->id,'local_cetambi',self::IMAGES,$cmid,'/',$name);
                if(!$file){return '';}$data=$file->get_content();$info=@getimagesizefromstring($data);
                if(!$info||!in_array($info[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_GIF,IMAGETYPE_WEBP],true)){return '';}
                $extension=[IMAGETYPE_JPEG=>'jpg',IMAGETYPE_PNG=>'png',IMAGETYPE_GIF=>'gif',IMAGETYPE_WEBP=>'webp'][$info[2]];
                $path=$directory.'/image-'.(++$images).'.'.$extension;file_put_contents($path,$data);
                $w=min(600,$info[0]);$h=(int)round($info[1]*$w/$info[0]);
                return '<img src="'.s('file://'.$path).'" width="'.$w.'" height="'.$h.'" alt="'.s($node->getAttribute('alt')).'">';
            }
            if(in_array($tag,['script','style','iframe','object','embed','link','meta','video','audio','svg'],true)){return '';}
            $children='';foreach($node->childNodes as $child){$children.=$walk($child);}
            if(!in_array($tag,$allowed,true)){return $children;}
            $style='';$source=$node->getAttribute('style');
            if(preg_match('/text-align\s*:\s*(left|center|right|justify)\b/i',$source,$m)){$style.='text-align:'.strtolower($m[1]).';';}
            if(preg_match('/color\s*:\s*(#[a-f0-9]{3}(?:[a-f0-9]{3})?)\b/i',$source,$m)){$style.='color:'.$m[1].';';}
            $attrs=$style?' style="'.$style.'"':'';
            if(in_array($tag,['td','th'],true)){foreach(['colspan','rowspan'] as $attr){$v=(int)$node->getAttribute($attr);if($v>1&&$v<=20){$attrs.=' '.$attr.'="'.$v.'"';}}}
            return '<'.$tag.$attrs.'>'.$children.(in_array($tag,['br','hr'],true)?'':'</'.$tag.'>');
        };
        $body='';foreach($dom->getElementsByTagName('body')->item(0)->childNodes as $child){$body.=$walk($child);}
        return '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>'.s($title).'</title><style>@page{size:A4;margin:22mm}body,p,div,span,li,td,th,h1,h2,h3,h4{font-family:Liberation Sans,Arial,sans-serif}body{font-size:11pt;line-height:1.5;color:#273247}h1{font-size:20pt;color:#19234b}h2{font-size:15pt}p{margin:0 0 8pt}table{border-collapse:collapse;width:100%}td,th{border:1px solid #ccd3db;padding:6pt}img{max-width:100%}.meta{color:#596579;font-size:10pt;margin-bottom:20pt}</style></head><body><h1>'.s($title).'</h1><p class="meta">'.s($course).' · Minhas anotações</p>'.$body.'</body></html>';
    }
    /** LibreOffice may retain local HTML images as links: embed them before sending Word. */
    private static function embed_docx_images(string $filename,string $directory): void {
        $zip=new \ZipArchive();if($zip->open($filename)!==true){throw new \RuntimeException('Documento inválido.');}
        try {
            $rels=new \DOMDocument();$rels->loadXML($zip->getFromName('word/_rels/document.xml.rels'),LIBXML_NONET);
            $types=new \DOMDocument();$types->loadXML($zip->getFromName('[Content_Types].xml'),LIBXML_NONET);
            $ids=[];
            foreach($rels->getElementsByTagName('Relationship') as $rel){
                if(!str_ends_with($rel->getAttribute('Type'),'/image')||$rel->getAttribute('TargetMode')!=='External'){continue;}
                $path=rawurldecode(parse_url($rel->getAttribute('Target'),PHP_URL_PATH)?:'');$real=realpath($path);
                if(!$real||dirname($real)!==realpath($directory)||!preg_match('/^image-[0-9]+\.(png|jpg|gif|webp)$/D',basename($real))){throw new \RuntimeException('Imagem de exportação inválida.');}
                $name=basename($real);$extension=pathinfo($name,PATHINFO_EXTENSION);$mime=['png'=>'image/png','jpg'=>'image/jpeg','gif'=>'image/gif','webp'=>'image/webp'][$extension];
                $zip->addFile($real,'word/media/'.$name);$rel->setAttribute('Target','media/'.$name);$rel->removeAttribute('TargetMode');$ids[]=$rel->getAttribute('Id');
                $exists=false;foreach($types->getElementsByTagName('Default') as $entry){if($entry->getAttribute('Extension')===$extension){$exists=true;break;}}
                if(!$exists){$entry=$types->createElementNS('http://schemas.openxmlformats.org/package/2006/content-types','Default');$entry->setAttribute('Extension',$extension);$entry->setAttribute('ContentType',$mime);$types->documentElement->appendChild($entry);}
            }
            if($ids){
                $document=new \DOMDocument();$document->loadXML($zip->getFromName('word/document.xml'),LIBXML_NONET);
                $ns='http://schemas.openxmlformats.org/officeDocument/2006/relationships';
                foreach($document->getElementsByTagNameNS('http://schemas.openxmlformats.org/drawingml/2006/main','blip') as $blip){
                    $id=$blip->getAttributeNS($ns,'link');if(in_array($id,$ids,true)){$blip->removeAttributeNS($ns,'link');$blip->setAttributeNS($ns,'r:embed',$id);}
                }
                $zip->addFromString('word/document.xml',$document->saveXML());
                $zip->addFromString('word/_rels/document.xml.rels',$rels->saveXML());
                $zip->addFromString('[Content_Types].xml',$types->saveXML());
            }
        }finally{$zip->close();}
    }
    public static function download(int $cmid,string $type,string $title,string $course): void {
        if(!in_array($type,['pdf','docx'],true)){throw new \invalid_parameter_exception('Formato inválido.');}
        $lock=\core\lock\lock_config::get_lock_factory('local_cetambi')->get_lock('lesson-notes-export',5);
        if(!$lock){throw new \moodle_exception('generalexceptionmessage','error','','Conversor ocupado. Tente novamente em alguns segundos.');}
        try{
            $dir=make_request_directory();$input=$dir.'/anotacoes.html';file_put_contents($input,self::export_html($cmid,$title,$course,$dir));
            $prefix='/usr/bin/timeout 40 /usr/bin/libreoffice '.escapeshellarg('-env:UserInstallation=file://'.$dir.'/profile').' --headless --convert-to ';
            $cmd=$prefix.escapeshellarg('docx:Office Open XML Text').' --outdir '.escapeshellarg($dir).' '.escapeshellarg($input).' 2>&1';
            exec($cmd,$output,$status);$docx=$dir.'/anotacoes.docx';
            if($status!==0||!is_file($docx)||filesize($docx)<100){throw new \moodle_exception('generalexceptionmessage','error','','Não foi possível exportar. Suas anotações continuam salvas.');}
            self::embed_docx_images($docx,$dir);$result=$docx;
            if($type==='pdf'){
                $pdfdir=$dir.'/pdf';mkdir($pdfdir,0700);$output=[];
                exec($prefix.escapeshellarg('pdf:writer_pdf_Export').' --outdir '.escapeshellarg($pdfdir).' '.escapeshellarg($docx).' 2>&1',$output,$status);
                $result=$pdfdir.'/anotacoes.pdf';
                if($status!==0||!is_file($result)||filesize($result)<100){throw new \moodle_exception('generalexceptionmessage','error','','Não foi possível exportar o PDF. Suas anotações continuam salvas.');}
            }
            $content=file_get_contents($result);
        }finally{$lock->release();}
        send_file($content,clean_filename($title.' - Anotacoes.'.$type),0,0,true,true,$type==='pdf'?'application/pdf':'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    }
}
