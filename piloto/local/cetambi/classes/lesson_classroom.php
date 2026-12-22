<?php
namespace local_cetambi;
defined('MOODLE_INTERNAL') || die();

/** Read the demo from native Moodle activities rather than a fixed presentation. */
final class lesson_classroom {
    public static function enabled(\stdClass $course): bool {
        return (int)$course->id!==SITEID && ($course->format==='portal' || $course->idnumber==='PORTAL-DEMO-VIDEO'
            || get_config('local_cetambi','classroom_rollout') || get_config('local_cetambi','classroom_course_'.$course->id));
    }
    public static function url(int $id,array $params=[]): \moodle_url {
        $course=get_course($id);
        return new \moodle_url($course->format==='portal'?'/course/view.php':'/local/portal/sala-demo.php',['id'=>$id]+$params);
    }
    public static function manifest(int $id): array {
        return json_decode(get_config('local_cetambi','sala_demo_'.$id)?:'',true)?:['lessons'=>[]];
    }
    public static function completion(\stdClass $course): array {
        if(gamification::enabled($course->id)){$g=gamification::snapshot($course);$states=[];foreach($g['items'] as $id=>$item)$states[$id]=$item['status']==='complete';return ['states'=>$states,'done'=>$g['done'],'tracked'=>$g['total'],'percent'=>$g['total']?(int)round(100*$g['done']/$g['total']):0];}
        $completion=new \completion_info($course);$states=[];$done=0;$tracked=0;
        foreach(get_fast_modinfo($course)->get_cms() as $cm){
            if(!$cm->uservisible&&!$cm->is_visible_on_course_page()){continue;}$states[$cm->id]=false;
            if($cm->completion==COMPLETION_TRACKING_NONE){continue;}
            $tracked++;$record=$completion->get_data($cm,false);$states[$cm->id]=in_array((int)$record->completionstate,[COMPLETION_COMPLETE,COMPLETION_COMPLETE_PASS],true);$done+=(int)$states[$cm->id];
        }
        return ['states'=>$states,'done'=>$done,'tracked'=>$tracked,'percent'=>$tracked?(int)round(100*$done/$tracked):0];
    }
    public static function is_discussion(\cm_info $cm,array $manifest): bool {
        if ($cm->modname!=='forum') {return false;}
        foreach($manifest['lessons']??[] as $row) {if ((int)($row['forumcmid']??0)===(int)$cm->id) {return true;}}
        return (bool)preg_match('/^Discuss(?:ão|ao)\s*[·:–—-]/iu',$cm->name);
    }
    /** Monochrome icons follow the portal palette rather than plugin-specific colours. */
    public static function icon(\cm_info $cm): string {
        global $DB;static $pages=[];
        $type=$cm->modname;
        if ($type==='url' && str_starts_with((string)$cm->idnumber,'cetambi-video-')) {$type='live';}
        if ($type==='page') {
            if (!isset($pages[$cm->course])) {$pages[$cm->course]=$DB->get_records('page',['course'=>$cm->course],'','id,content');}
            if (preg_match('/<(?:video|iframe)\b/i',$pages[$cm->course][$cm->instance]->content??'')) {$type='video';}
        }
        $paths=[
            'video'=>'<path d="m9 6 10 6-10 6z"/>','youtubewpt'=>'<path d="m9 6 10 6-10 6z"/>',
            'live'=>'<rect x="3" y="6" width="12" height="12" rx="2"/><path d="m15 10 6-3v10l-6-3"/>',
            'folder'=>'<path d="M3 7V5h7l2 3h9v12H3z"/>',
            'quiz'=>'<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V2h6v2M8 11l2 2 4-4M9 17h6"/>',
            'assign'=>'<path d="m4 16 11-11 4 4L8 20H4zM14 6l4 4M4 22h16"/>',
            'forum'=>'<path d="M4 4h16v12H9l-5 4zM8 8h8M8 12h5"/>',
            'url'=>'<path d="m10 14 4-4M8 15l-2 2a4 4 0 0 1-5-5l5-5a4 4 0 0 1 6 0M16 9l2-2a4 4 0 0 0-5-5l-2 2" transform="translate(3 1) scale(.85)"/>',
            'book'=>'<path d="M12 5C8 2 4 3 2 4v16c4-2 7-1 10 1 3-2 6-3 10-1V4c-4-2-7-1-10 1zM12 5v16"/>',
            'customcert'=>'<circle cx="12" cy="9" r="6"/><path d="m8 14-2 8 6-3 6 3-2-8"/>',
        ];
        $path=$paths[$type]??'<path d="M6 3h8l4 4v14H6zM14 3v5h4M9 12h6M9 16h6"/>';
        return '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">'.$path.'</svg>';
    }
    public static function lessons(\stdClass $course,array $manifest): array {
        $info=get_fast_modinfo($course);$mapped=[];
        foreach($manifest['lessons'] as $row){$mapped[(int)$row['cmid']]=$row;}
        $result=[];
        $ordered=[];foreach($info->get_sections() as $ids){foreach($ids as $cmid){$ordered[]=$info->get_cm($cmid);}}
        foreach($ordered as $cm){
            $live=$cm->modname==='url'&&preg_match('/^cetambi-video-[a-f0-9]{32}$/D',(string)$cm->idnumber);
            if(!$cm->uservisible || self::is_discussion($cm,$manifest)){continue;}
            $row=$mapped[$cm->id]??['cmid'=>$cm->id,'duration'=>'','description'=>''];
            $row+=['duration'=>'','description'=>''];
            $row['title']=$cm->name;$row['section']=$cm->sectionnum;$row['live']=(bool)$live;if($live){$row['duration']='Ao vivo';}
            // Discussions belong to one material, never to its entire section.
            if (!empty($row['discussionid'])) {
                $owners=array_filter($mapped,fn($candidate)=>(int)($candidate['discussionid']??0)===(int)$row['discussionid']);
                if(count($owners)>1){unset($row['forumcmid'],$row['discussionid']);}
            }
            $result[]=$row;
        }
        return $result;
    }
    public static function content(\stdClass $page,\context_module $context): array {
        $html=file_rewrite_pluginfile_urls($page->content,'pluginfile.php',$context->id,'mod_page','content',$page->revision);
        $dom=new \DOMDocument('1.0','UTF-8');$previous=libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8"?><div>'.$html.'</div>',LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);libxml_clear_errors();libxml_use_internal_errors($previous);
        $video=$dom->getElementsByTagName('video')->item(0);
        if(!$video){
            $frame=$dom->getElementsByTagName('iframe')->item(0);
            if ($frame) {
                try {
                    $source=lesson_video::source($frame->getAttribute('src'));
                    $media=lesson_video::media($source);$frame->parentNode->removeChild($frame);
                    $rest='';$body=$dom->getElementsByTagName('body')->item(0);foreach($body->childNodes as $child){$rest.=$dom->saveHTML($child);}
                    return ['media'=>$media,'description'=>format_text($rest,FORMAT_HTML,['context'=>$context]),'isvideo'=>true];
                } catch (\invalid_parameter_exception $e) { /* Other pages retain native Moodle filtering. */ }
            }
            return ['media'=>format_text($html,$page->contentformat,['context'=>$context,'overflowdiv'=>true]),'description'=>'','isvideo'=>false];
        }
        $media=$dom->saveHTML($video);$video->parentNode->removeChild($video);
        // Material download links are listed separately, without repeating them in the description.
        foreach(iterator_to_array($dom->getElementsByTagName('a')) as $a){
            if(str_contains($a->getAttribute('href'),'/mod_page/content/')){$a->parentNode->removeChild($a);}
        }
        $body=$dom->getElementsByTagName('body')->item(0);$rest='';foreach($body->childNodes as $child){$rest.=$dom->saveHTML($child);}
        return ['media'=>format_text($media,FORMAT_HTML,['context'=>$context]),'description'=>format_text($rest,FORMAT_HTML,['context'=>$context]),'isvideo'=>true];
    }
    public static function first(\stdClass $course,array $lessons): int {
        if(!$lessons)return 0;$info=get_fast_modinfo($course);
        foreach($lessons as $row){$cm=$info->get_cm($row['cmid']);if($cm->modname==='page'||!empty($row['live']))return (int)$cm->id;}
        foreach($lessons as $row)if($info->get_cm($row['cmid'])->modname!=='forum')return (int)$row['cmid'];
        return (int)$lessons[0]['cmid'];
    }
    public static function materials(\stdClass $course,\cm_info $cm,?\stdClass $page): array {
        $items=[];
        if($page) foreach(get_file_storage()->get_area_files($cm->context->id,'mod_page','content',0,'filename',false) as $file){
            if(preg_match('~^(image|video|audio)/~',$file->get_mimetype())||str_ends_with(strtolower($file->get_filename()),'.vtt')){continue;}
            $items[]=['name'=>$file->get_filename(),'url'=>\moodle_url::make_pluginfile_url($cm->context->id,'mod_page','content',$page->revision,$file->get_filepath(),$file->get_filename(),true),
                'type'=>strtoupper(pathinfo($file->get_filename(),PATHINFO_EXTENSION))];
        }
        foreach(get_fast_modinfo($course)->get_cms() as $resource){
            if($resource->id!==$cm->id&&$resource->uservisible&&!preg_match('/^cetambi-video-/',(string)$resource->idnumber)&&($resource->sectionnum===$cm->sectionnum||(int)$resource->sectionnum===0)&&in_array($resource->modname,['resource','folder','url'],true)){
                $items[]=['name'=>$resource->name,'url'=>self::url($course->id,['lesson'=>$resource->id]),'type'=>$resource->modname==='url'?'LINK':'ARQUIVO'];
            }
        }
        return $items;
    }
}
