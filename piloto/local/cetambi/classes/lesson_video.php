<?php
namespace local_cetambi;
defined('MOODLE_INTERNAL') || die();

/** Simple video authoring over native Moodle pages. */
final class lesson_video {
    public static function source(string $input): array {
        $input=trim($input);
        if (str_starts_with($input,'<')) {
            $dom=new \DOMDocument();$old=libxml_use_internal_errors(true);
            $dom->loadHTML($input,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);
            libxml_clear_errors();libxml_use_internal_errors($old);
            $frames=$dom->getElementsByTagName('iframe');
            if ($frames->length!==1) {throw new \invalid_parameter_exception('Cole um link ou a incorporação do YouTube ou Vimeo.');}
            $input=$frames->item(0)->getAttribute('src');
        }
        $p=parse_url($input);
        if (!$p || ($p['scheme']??'')!=='https' || !empty($p['user']) || !empty($p['pass']) || (isset($p['port']) && $p['port']!==443)) {
            throw new \invalid_parameter_exception('Use um endereço HTTPS do YouTube, Vimeo ou de um arquivo MP4.');
        }
        $host=strtolower($p['host']??'');$path=$p['path']??'';parse_str($p['query']??'',$query);
        if (in_array($host,['youtube.com','www.youtube.com','m.youtube.com','youtu.be','youtube-nocookie.com','www.youtube-nocookie.com'],true)) {
            $code='';
            if ($host==='youtu.be') {$code=trim($path,'/');}
            else if (preg_match('~^/(?:embed|shorts|live)/([A-Za-z0-9_-]{11})/?$~D',$path,$m)) {$code=$m[1];}
            else if ($path==='/watch') {$code=$query['v']??'';}
            if (!is_string($code) || !preg_match('/^[A-Za-z0-9_-]{11}$/D',$code)) {throw new \invalid_parameter_exception('Revise o link do YouTube.');}
            return ['kind'=>'iframe','url'=>'https://www.youtube-nocookie.com/embed/'.$code];
        }
        if (in_array($host,['vimeo.com','www.vimeo.com','player.vimeo.com'],true)) {
            if (!preg_match('~^/(?:video/)?([0-9]+)(?:/([A-Za-z0-9]+))?/?$~D',$path,$m)) {throw new \invalid_parameter_exception('Revise o link do Vimeo.');}
            $hash=$m[2]??($query['h']??'');
            if (!is_string($hash) || ($hash!=='' && !preg_match('/^[A-Za-z0-9]+$/D',$hash))) {throw new \invalid_parameter_exception('Revise o link privado do Vimeo.');}
            return ['kind'=>'iframe','url'=>'https://player.vimeo.com/video/'.$m[1].($hash!==''?'?h='.$hash:'')];
        }
        if (filter_var($host,FILTER_VALIDATE_IP) || !str_contains($host,'.') || preg_match('/\.(?:local|internal|localhost)$/D',$host) || !preg_match('~\.mp4$~i',$path)) {
            throw new \invalid_parameter_exception('Use YouTube, Vimeo ou um link HTTPS de arquivo .mp4. Para outros serviços, envie o MP4.');
        }
        return ['kind'=>'video','url'=>$input]; // Browser playback only; no server-side fetch.
    }
    public static function inspect(string $html): array {
        $dom=new \DOMDocument();$old=libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8"?>'.$html,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);
        libxml_clear_errors();libxml_use_internal_errors($old);
        $media=$dom->getElementsByTagName('video')->item(0)??$dom->getElementsByTagName('iframe')->item(0);
        $video=$media?$dom->saveHTML($media):'';
        $src=$media?($media->getAttribute('src')?:($media->getElementsByTagName('source')->item(0)?->getAttribute('src')??'')):'';
        if ($media) {$media->parentNode->removeChild($media);}
        foreach(iterator_to_array($dom->getElementsByTagName('a')) as $a) {$a->parentNode->removeChild($a);}
        $body=$dom->getElementsByTagName('body')->item(0);
        return ['media'=>$video,'url'=>str_starts_with($src,'https://')?$src:'','description'=>$body?trim($body->textContent):'','hasmedia'=>$video!==''];
    }
    public static function media(array $source): string {
        if ($source['kind']==='iframe') {
            return '<iframe class="ld-embed-video" title="Vídeo da aula" src="'.s($source['url']).'" allow="autoplay; encrypted-media; fullscreen; picture-in-picture" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>';
        }
        return '<video controls playsinline preload="metadata"><source src="'.s($source['url']).'" type="video/mp4"></video>';
    }
    public static function save(\stdClass $course,?\cm_info $cm,\stdClass $input,?\stored_file $upload): int {
        global $CFG,$DB,$USER;
        require_once $CFG->dirroot.'/course/modlib.php';require_once $CFG->dirroot.'/mod/page/lib.php';require_once $CFG->libdir.'/resourcelib.php';
        require_capability('moodle/course:manageactivities',\context_course::instance($course->id));
        if ($cm && ($cm->course!=$course->id || $cm->modname!=='page')) {throw new \invalid_parameter_exception('Aula inválida.');}
        if ($cm) {require_capability('moodle/course:manageactivities',$cm->context);}
        $name=trim($input->name);
        if ($name==='' || \core_text::strlen($name)>255) {throw new \invalid_parameter_exception('Informe o título da aula.');}
        $old=$cm?$DB->get_record('page',['id'=>$cm->instance,'course'=>$course->id],'*',MUST_EXIST):null;
        $current=self::inspect($old->content??'');$mode=$input->videosource;
        if ($mode==='keep') {
            if (!$current['hasmedia']) {throw new \invalid_parameter_exception('Adicione um vídeo.');}
            $media=$current['media'];
        } else if ($mode==='link') {$media=self::media(self::source($input->videolink));}
        else if ($mode==='file') {
            if (!$upload || strtolower(pathinfo($upload->get_filename(),PATHINFO_EXTENSION))!=='mp4' || !in_array($upload->get_mimetype(),['video/mp4','application/mp4','application/octet-stream'],true)) {
                throw new \invalid_parameter_exception('Envie um arquivo MP4 válido.');
            }
            // Check the ISO media container, not just a user-controlled extension/MIME label.
            $stream=$upload->get_content_file_handle();
            try {$signature=fread($stream,16);} finally {fclose($stream);}
            if (strlen($signature)<12 || substr($signature,4,4)!=='ftyp') {
                throw new \invalid_parameter_exception('O arquivo não contém um vídeo MP4 válido.');
            }
            if ($upload->get_filesize()>get_max_upload_file_size($CFG->maxbytes,$course->maxbytes)) {throw new \invalid_parameter_exception('O vídeo excede o limite de envio do curso.');}
            $filename='video-'.bin2hex(random_bytes(8)).'.mp4';$media=self::media(['kind'=>'video','url'=>'@@PLUGINFILE@@/'.$filename]);
        } else {throw new \invalid_parameter_exception('Escolha como adicionar o vídeo.');}
        $section=(int)$input->sectionnum;
        if (!$DB->record_exists('course_sections',['course'=>$course->id,'section'=>$section])) {throw new \invalid_parameter_exception('Seção inválida.');}
        $content=$media.'<p>'.nl2br(s(trim($input->description))).'</p>';
        $tx=$DB->start_delegated_transaction();
        if ($cm) {
            $nativecm=get_coursemodule_from_id('page',$cm->id,$course->id,false,MUST_EXIST);
            [,,,$data]=get_moduleinfo_data($nativecm,$course);$data->name=$name;$data->page=['text'=>$content,'format'=>FORMAT_HTML,'itemid'=>0];
            update_moduleinfo($nativecm,$data,$course);$cmid=$cm->id;
        } else {
            require_capability('mod/page:addinstance',\context_course::instance($course->id));
            require_capability('mod/forum:addinstance',\context_course::instance($course->id));
            [,,,,$data]=prepare_new_moduleinfo_data($course,'page',$section);
            foreach(['name'=>$name,'content'=>$content,'contentformat'=>FORMAT_HTML,'display'=>RESOURCELIB_DISPLAY_AUTO,'printintro'=>0,'printlastmodified'=>0,'completion'=>COMPLETION_TRACKING_MANUAL,'completionview'=>0] as $key=>$value) {$data->$key=$value;}
            $created=add_moduleinfo($data,$course);$cmid=$created->coursemodule;
            require_once $CFG->dirroot.'/mod/forum/lib.php';
            [,,,,$forumdata]=prepare_new_moduleinfo_data($course,'forum',$section);
            foreach(['name'=>'Discussão · '.$name,'type'=>'general','intro'=>'','introformat'=>FORMAT_HTML,
                    'forcesubscribe'=>FORUM_DISALLOWSUBSCRIBE,'trackingtype'=>FORUM_TRACKING_OPTIONAL,'assessed'=>0,
                    'scale'=>0,'maxattachments'=>0,'maxbytes'=>0,'completion'=>COMPLETION_TRACKING_NONE] as $key=>$value) {$forumdata->$key=$value;}
            $forum=add_moduleinfo($forumdata,$course);
            $discussion=(object)['course'=>$course->id,'forum'=>$forum->instance,'name'=>'Discussão da aula',
                'message'=>'<!-- portal-lesson-discussion --><p>Dúvidas e comentários desta aula.</p>','messageformat'=>FORMAT_HTML,'messagetrust'=>0,
                'mailnow'=>0,'groupid'=>-1,'timestart'=>0,'timeend'=>0];
            $discussionid=forum_add_discussion($discussion);
            $DB->set_field('forum_posts','mailed',FORUM_MAILED_SUCCESS,['discussion'=>$discussionid]);
            $manifest=lesson_classroom::manifest($course->id);
            $manifest['lessons'][]=['cmid'=>$cmid,'forumcmid'=>$forum->coursemodule,'discussionid'=>$discussionid,'duration'=>''];
            set_config('sala_demo_'.$course->id,json_encode($manifest,JSON_UNESCAPED_UNICODE),'local_cetambi');
        }
        if ($mode==='file') {
            get_file_storage()->create_file_from_storedfile(['contextid'=>\context_module::instance($cmid)->id,'component'=>'mod_page','filearea'=>'content','itemid'=>0,'filepath'=>'/','filename'=>$filename,'userid'=>$USER->id],$upload);
        }
        $tx->allow_commit();rebuild_course_cache($course->id,true);return (int)$cmid;
    }
}
