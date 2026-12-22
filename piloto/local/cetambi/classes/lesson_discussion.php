<?php
namespace local_cetambi;
defined('MOODLE_INTERNAL') || die();

/** Lesson discussion with threaded replies, likes, and sanitized rich text. */
final class lesson_discussion {
    /** Provision a private-to-material native forum when a teacher opens a new material. */
    public static function ensure_material(\stdClass $course, \cm_info $cm): bool {
        global $CFG,$DB;
        if($cm->modname==='forum' || !has_capability('moodle/course:manageactivities',\context_course::instance($course->id))
            || !has_capability('mod/forum:addinstance',\context_course::instance($course->id))) {return false;}
        $lock=\core\lock\lock_config::get_lock_factory('local_cetambi')->get_lock('discussion-course-'.$course->id,5);
        if(!$lock){return false;}
        try {
            $manifest=lesson_classroom::manifest($course->id);$counts=[];
            foreach($manifest['lessons'] as $row){if(!empty($row['discussionid']))$counts[$row['discussionid']]=($counts[$row['discussionid']]??0)+1;}
            // Legacy shared threads have no reliable material attribution: retain them intact for staff.
            foreach($manifest['lessons'] as &$row){
                if(!empty($row['discussionid'])&&($counts[$row['discussionid']]??0)>1){
                    $manifest['legacydiscussions'][(string)$row['discussionid']]=(int)$row['forumcmid'];
                    unset($row['forumcmid'],$row['discussionid']);
                }
            }unset($row);
            foreach($manifest['lessons'] as $row){if((int)$row['cmid']===(int)$cm->id&&!empty($row['discussionid'])
                && $DB->record_exists('forum_discussions',['id'=>$row['discussionid'],'course'=>$course->id]))return false;}
            require_once $CFG->dirroot.'/course/modlib.php';require_once $CFG->dirroot.'/mod/forum/lib.php';
            $tx=$DB->start_delegated_transaction();
            [,,,,$data]=prepare_new_moduleinfo_data($course,'forum',$cm->sectionnum);
            foreach(['name'=>'Discussão · '.$cm->name,'type'=>'general','intro'=>'','introformat'=>FORMAT_HTML,
                'forcesubscribe'=>FORUM_DISALLOWSUBSCRIBE,'trackingtype'=>FORUM_TRACKING_OPTIONAL,'assessed'=>0,
                'scale'=>0,'maxattachments'=>0,'maxbytes'=>0,'completion'=>COMPLETION_TRACKING_NONE] as $key=>$value){$data->$key=$value;}
            $forum=add_moduleinfo($data,$course);
            $discussionid=forum_add_discussion((object)['course'=>$course->id,'forum'=>$forum->instance,'name'=>'Discussão · '.$cm->name,
                'message'=>'<!-- portal-lesson-discussion --><p>Dúvidas deste material.</p>','messageformat'=>FORMAT_HTML,
                'messagetrust'=>0,'mailnow'=>0,'groupid'=>-1,'timestart'=>0,'timeend'=>0]);
            $DB->set_field('forum_posts','mailed',FORUM_MAILED_SUCCESS,['discussion'=>$discussionid]);
            $found=false;foreach($manifest['lessons'] as &$row){if((int)$row['cmid']===(int)$cm->id){$row['forumcmid']=$forum->coursemodule;$row['discussionid']=$discussionid;$found=true;break;}}unset($row);
            if(!$found)$manifest['lessons'][]=['cmid'=>$cm->id,'forumcmid'=>$forum->coursemodule,'discussionid'=>$discussionid];
            set_config('sala_demo_'.$course->id,json_encode($manifest,JSON_UNESCAPED_UNICODE),'local_cetambi');
            $tx->allow_commit();rebuild_course_cache($course->id,true);return true;
        }finally{$lock->release();}
    }

    public static function install(): void {
        global $DB;
        $m = $DB->get_manager();
        $t = new \xmldb_table('local_cetambi_comment_likes');
        if ($m->table_exists($t)) {
            return;
        }
        $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        foreach (['postid', 'courseid', 'userid', 'timecreated'] as $f) {
            $t->add_field($f, XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        }
        $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $t->add_index('post_user', XMLDB_INDEX_UNIQUE, ['postid', 'userid']);
        $t->add_index('course', XMLDB_INDEX_NOTUNIQUE, ['courseid']);
        $m->create_table($t);
    }

    public static function user_deleted(\core\event\user_deleted $e): void {
        global $DB;
        if ($DB->get_manager()->table_exists('local_cetambi_comment_likes')) {
            $DB->delete_records('local_cetambi_comment_likes', ['userid' => $e->objectid]);
        }
    }

    public static function course_deleted(\core\event\course_deleted $e): void {
        global $DB;
        if ($DB->get_manager()->table_exists('local_cetambi_comment_likes')) {
            $DB->delete_records('local_cetambi_comment_likes', ['courseid' => $e->objectid]);
        }
    }

    public static function toggle_like(int $courseid, int $postid, int $userid): array {
        global $DB;
        self::install();
        $existing = $DB->get_record('local_cetambi_comment_likes', ['postid' => $postid, 'userid' => $userid]);
        if ($existing) {
            $DB->delete_records('local_cetambi_comment_likes', ['id' => $existing->id]);
            $liked = false;
        } else {
            $DB->insert_record('local_cetambi_comment_likes', (object)[
                'postid' => $postid,
                'courseid' => $courseid,
                'userid' => $userid,
                'timecreated' => time(),
            ]);
            $liked = true;
        }
        $count = $DB->count_records('local_cetambi_comment_likes', ['postid' => $postid]);
        return ['liked' => $liked, 'count' => $count];
    }

    public static function sanitize_html(string $raw): string {
        $html = trim($raw);
        if ($html === '') {
            return '';
        }
        // If plain text was submitted without block/inline HTML tags, wrap line breaks neatly.
        if (!preg_match('/<(?:p|br|strong|b|em|i|u|ul|ol|li|blockquote|code|pre|a|div|span)\b/i', $html)) {
            $html = '<p>' . nl2br(s($html)) . '</p>';
        }
        $clean = clean_text($html, FORMAT_HTML);
        // Keep semantic formatting while dropping pasted layout/style attributes.
        $doc=new \DOMDocument('1.0','UTF-8');$old=libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?><div>'.$clean.'</div>',LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);
        libxml_clear_errors();libxml_use_internal_errors($old);$out=new \DOMDocument('1.0','UTF-8');$root=$out->createElement('div');$out->appendChild($root);
        $allowed=['p','div','br','strong','b','em','i','u','ul','ol','li','blockquote','code','pre','a'];
        $copy=function($node,$parent)use(&$copy,$out,$allowed){
            if($node instanceof \DOMText){$parent->appendChild($out->createTextNode($node->textContent));return;}
            if(!($node instanceof \DOMElement)||in_array(strtolower($node->tagName),['script','style','iframe','object','svg','img'],true))return;
            $tag=strtolower($node->tagName);$target=in_array($tag,$allowed,true)?$out->createElement($tag):$parent;
            if($tag==='a'){$href=$node->getAttribute('href');if(preg_match('~^(https?://|mailto:)~i',$href))$target->setAttribute('href',$href);}
            foreach($node->childNodes as $child)$copy($child,$target);if($target!==$parent)$parent->appendChild($target);
        };
        foreach($doc->getElementsByTagName('body')->item(0)->childNodes as $child)$copy($child,$root);
        $clean='';foreach($root->childNodes as $child)$clean.=$out->saveHTML($child);
        $plain = trim(html_to_text($clean, 0, false));
        if ($plain === '') {
            return '';
        }
        if (\core_text::strlen($plain) > 4000 || \core_text::strlen($clean) > 16000) {
            throw new \invalid_parameter_exception('Escreva uma mensagem de até 4.000 caracteres.');
        }
        return $clean;
    }

    public static function render(\stdClass $forum, \stdClass $discussion, \cm_info $cm, bool $canpost = false): string {
        global $DB, $USER;
        $posts = $DB->get_records('forum_posts', ['discussion' => $discussion->id, 'deleted' => 0], 'created ASC, id ASC', '*', 0, 120);
        $visible = [];
        $authors = [];
        foreach ($posts as $post) {
            if ((int)$post->id === (int)$discussion->firstpost
                && (str_contains($post->message, 'Discussão de demonstração.') || str_contains($post->message, '<!-- portal-lesson-discussion -->'))) {
                continue;
            }
            if (!forum_user_can_see_post($forum, $discussion, $post, $USER, $cm)) {
                continue;
            }
            $author = $authors[$post->userid] ?? ($authors[$post->userid] = \core_user::get_user($post->userid));
            if (!$author) {
                continue;
            }
            $visible[(int)$post->id] = $post;
        }
        if (!$visible) {
            return '<p class="ld-comment-empty">Nenhum comentário ainda. Seja o primeiro a iniciar a conversa desta aula!</p>';
        }

        // Load like counts and current user's likes in one query.
        $likecounts = [];
        $userlikes = [];
        if ($DB->get_manager()->table_exists('local_cetambi_comment_likes')) {
            [$insql, $params] = $DB->get_in_or_equal(array_keys($visible), SQL_PARAMS_NAMED, 'pid');
            foreach ($DB->get_records_sql("SELECT postid, COUNT(*) AS qty FROM {local_cetambi_comment_likes} WHERE postid $insql GROUP BY postid", $params) as $r) {
                $likecounts[(int)$r->postid] = (int)$r->qty;
            }
            $params['uid'] = $USER->id;
            foreach ($DB->get_records_sql("SELECT postid FROM {local_cetambi_comment_likes} WHERE userid = :uid AND postid $insql", $params) as $r) {
                $userlikes[(int)$r->postid] = true;
            }
        }

        // Build recursive parent -> direct children tree (Reddit / Instagram nested style).
        $roots = [];
        $children = [];
        foreach ($visible as $pid => $post) {
            $parent = (int)$post->parent;
            if ($parent === 0 || $parent === (int)$discussion->firstpost || !isset($visible[$parent])) {
                $roots[] = $post;
            } else {
                $children[$parent][] = $post;
            }
        }

        $countdescendants = null;
        $countdescendants = static function (int $pid) use (&$countdescendants, $children): int {
            if (empty($children[$pid])) {
                return 0;
            }
            $total = count($children[$pid]);
            foreach ($children[$pid] as $child) {
                $total += $countdescendants((int)$child->id);
            }
            return $total;
        };

        $heartsvg = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>';
        $replysvg = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 17 4 12 9 7"/><path d="M20 18v-2a4 4 0 0 0-4-4H4"/></svg>';
        $chevronsvg = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>';

        $rendernode = null;
        $rendernode = static function (\stdClass $post, int $depth = 0) use (&$rendernode, $authors, $visible, $children, $countdescendants, $cm, $likecounts, $userlikes, $canpost, $heartsvg, $replysvg, $chevronsvg): string {
            $author = $authors[$post->userid];
            $authorname = fullname($author);
            $pid = (int)$post->id;
            $isreply = $depth > 0;
            $message = file_rewrite_pluginfile_urls($post->message, 'pluginfile.php', $cm->context->id, 'mod_forum', 'post', $pid);
            $liked = !empty($userlikes[$pid]);
            $likes = $likecounts[$pid] ?? 0;
            $directkids = $children[$pid] ?? [];
            $desccount = $countdescendants($pid);

            $replyingto = '';
            if ($isreply && isset($visible[(int)$post->parent])) {
                $parentauthor = $authors[$visible[(int)$post->parent]->userid] ?? null;
                if ($parentauthor) {
                    $replyingto = '<span class="ld-comment-reply-tag">em resposta a ' . s(fullname($parentauthor)) . '</span>';
                }
            }

            $actions = '<div class="ld-comment-actions">'
                . '<button type="button" class="ld-comment-action ld-like-btn' . ($liked ? ' is-liked' : '') . '" data-comment-like="' . $pid . '" aria-pressed="' . ($liked ? 'true' : 'false') . '">'
                . $heartsvg . '<span>' . ($liked ? 'Curtido' : 'Curtir') . '</span>'
                . ($likes > 0 ? '<strong class="ld-like-count">' . $likes . '</strong>' : '<strong class="ld-like-count" hidden>0</strong>')
                . '</button>';
            if ($canpost) {
                $actions .= '<button type="button" class="ld-comment-action ld-reply-btn" data-comment-reply="' . $pid . '" data-reply-author="' . s($authorname) . '">'
                    . $replysvg . '<span>Responder</span></button>';
            }
            if ($desccount > 0) {
                $label = $desccount === 1 ? '1 resposta' : $desccount . ' respostas';
                $actions .= '<button type="button" class="ld-comment-action ld-toggle-replies-btn" data-toggle-replies="' . $pid . '" data-replies-count="' . $desccount . '" aria-expanded="true">'
                    . $chevronsvg . '<span>Ocultar ' . $label . '</span></button>';
            }
            $actions .= '</div>';

            $kidshtml = '';
            if ($directkids) {
                $visualdepth = min($depth + 1, 4);
                $kidshtml .= '<div class="ld-comment-replies" data-depth="' . $visualdepth . '" data-replies-for="' . $pid . '">';
                foreach ($directkids as $child) {
                    $kidshtml .= $rendernode($child, $depth + 1);
                }
                $kidshtml .= '</div>';
            }

            return '<div class="ld-comment-node' . ($isreply ? ' is-reply-node' : ' is-root-node') . '" data-depth="' . min($depth, 4) . '">'
                . '<article class="ld-comment' . ($isreply ? ' is-reply' : '') . '" data-post-id="' . $pid . '">'
                . '<div class="ld-avatar" aria-hidden="true">' . s(\core_text::substr($authorname, 0, 1)) . '</div>'
                . '<div class="ld-comment-body">'
                . '<div class="ld-comment-meta"><strong>' . s($authorname) . '</strong>' . $replyingto . '<time>' . s(userdate($post->created, '%d/%m/%Y · %H:%M')) . '</time></div>'
                . '<div class="ld-comment-text">' . format_text($message, $post->messageformat, ['context' => $cm->context, 'overflowdiv' => true]) . '</div>'
                . $actions
                . '<div class="ld-inline-reply-slot" data-reply-slot="' . $pid . '"></div>'
                . '</div></article>'
                . $kidshtml
                . '</div>';
        };

        $html = '';
        foreach ($roots as $root) {
            $html .= '<div class="ld-comment-thread">' . $rendernode($root, 0) . '</div>';
        }
        return $html;
    }
}
