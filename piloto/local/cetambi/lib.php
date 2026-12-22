<?php
defined('MOODLE_INTERNAL') || die();
function local_cetambi_extend_navigation_course($navigation, $course, $context): void {
    if (has_capability('local/cetambi:view', $context)) {
        $navigation->add('BI Acadêmico', new moodle_url('/local/portal/dashboard.php', ['course' => $course->id]),
            navigation_node::TYPE_SETTING, null, 'cetambi');
    }
    $tools = local_cetambi_course_tools($course, $context);
    foreach ($tools as $label => $url) {
        $navigation->add($label, $url, navigation_node::TYPE_SETTING, null, $url->get_path());
    }
}

function local_cetambi_course_tools(stdClass $course, context_course $context): array {
    if ($course->id === SITEID) {
        return [];
    }
    $tools = ['Cronograma e diário'=>new moodle_url('/local/portal/diario.php',['id'=>$course->id])];
    if (has_capability('moodle/course:manageactivities', $context)) {
        if (has_all_capabilities(['mod/url:addinstance', 'moodle/calendar:manageentries', 'moodle/course:update'], $context)) {
            $tools['Agendar aula ao vivo'] = new moodle_url('/local/portal/agendar-aula.php', ['id' => $course->id]);
        }
        $tools['Curadoria de IA']=new moodle_url('/local/portal/curadoria.php',['id'=>$course->id]);
        $tools['Lista de presença'] = new moodle_url('/local/portal/presenca-aula.php', ['id' => $course->id]);
        if (has_capability('mod/resource:addinstance', $context)) {
            $tools['Word para e-book'] = new moodle_url('/local/portal/ebook.php', ['id' => $course->id]);
        }
    }
    if (has_capability('moodle/badges:viewbadges', $context)
            && has_capability('moodle/competency:coursecompetencymanage', $context)
            && !empty(get_config('core', 'enablebadges'))
            && !empty(get_config('core', 'badges_allowcoursebadges'))
            && \core_competency\api::is_enabled()) {
        $tools['Microcertificações'] = new moodle_url('/local/portal/microcertificacoes.php', ['id' => $course->id]);
    }
    return $tools;
}

/** Called by Moodle only after a token-based password change succeeds. */
function local_cetambi_post_set_password_requests($data, $user): void {
    \local_cetambi\tracking::recovery_used((int) $user->id);
}

function local_cetambi_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []): bool {
    global $DB, $USER;
    if ($filearea==='school_requests')return \local_cetambi\school_requests::pluginfile($context,$args,$forcedownload,$options);
    if (in_array($filearea, [\local_cetambi\lesson_notes::CONTENT, \local_cetambi\lesson_notes::IMAGES], true)) {
        return \local_cetambi\lesson_notes::pluginfile($context, $filearea, $args, $forcedownload, $options);
    }
    if (!$context instanceof context_system || !in_array($filearea, ['ticketupload', 'ticketreply'], true)
            || count($args) !== 2 || !ctype_digit($args[0])) {
        return false;
    }
    require_login(null, false);
    if (isguestuser()) {
        return false;
    }
    $itemid = (int) $args[0];
    $ticketid = $filearea === 'ticketreply'
        ? $DB->get_field('local_cetambi_ticket_events', 'ticketid', ['id' => $itemid, 'kind' => 'reply'])
        : $itemid;
    $ticket = $ticketid ? $DB->get_record('local_cetambi_tickets', ['id' => $ticketid], 'id,userid,timedeleted,topic') : null;
    if (!$ticket || (!\local_cetambi\sector_access::can_ticket($ticket)
            && ($ticket->timedeleted || (int) $ticket->userid !== (int) $USER->id))) {
        return false;
    }
    $file = get_file_storage()->get_file($context->id, 'local_cetambi', $filearea, $itemid, '/', $args[1]);
    if (!$file || $file->is_directory()) {
        return false;
    }
    send_stored_file($file, 0, 0, true, $options);
    return true;
}

/** Renders the video controls for the current course section or main course view. */
function local_cetambi_before_footer(): string {
    global $PAGE;
    $areas = [];foreach (\local_cetambi\sector_access::available() as $key=>$meta) {$areas[$key]=$meta[0];}
    $shell = html_writer::tag('script',json_encode(['areas'=>$areas,'active'=>\local_cetambi\sector_access::active(),'site'=>has_capability('local/cetambi:site',context_system::instance())],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT),['type'=>'application/json','id'=>'portal-shell-context']);

    if ($PAGE->course->format==='portal' && !optional_param('manage',0,PARAM_BOOL)) {return $shell;}
    $path = $PAGE->url->get_path();
    if (!in_array($path, ['/course/section.php', '/course/view.php'], true)
            || !isloggedin() || isguestuser() || (int) $PAGE->course->id === SITEID) {
        return $shell;
    }

    require_once __DIR__ . '/aula-video.php';
    $settings = local_cetambi_video_settings();
    if (!$settings || !local_cetambi_can_join_video($PAGE->course)) {
        return $shell;
    }

    $modinfo = get_fast_modinfo($PAGE->course);
    $sectionnums = [];
    if ($path === '/course/section.php') {
        $section = $modinfo->get_section_info_by_id((int) $PAGE->url->get_param('id'));
        if (!$section || !$section->uservisible) {
            return $shell;
        }
        $sectionnums[] = $section->section;
    } else {
        foreach ($modinfo->get_section_info_all() as $sec) {
            if ($sec->uservisible) {
                $sectionnums[] = $sec->section;
            }
        }
    }

    $coursecontext = context_course::instance($PAGE->course->id);
    $isteacher = has_capability('moodle/course:manageactivities', $coursecontext);
    $origin = 'https://' . $settings['host'];
    $allow = implode('; ', array_map(static fn(string $feature): string => $feature . ' ' . $origin,
        ['camera', 'microphone', 'fullscreen', 'display-capture', 'autoplay']));
    $panels = '';
    $allsections = $modinfo->get_sections();
    foreach ($sectionnums as $secnum) {
        foreach ($allsections[$secnum] ?? [] as $cmid) {
            $cm = $modinfo->get_cm($cmid);
            if (!$cm->uservisible || !local_cetambi_video_room($cm) || !has_capability('mod/url:view', $cm->context)) {
                continue;
            }

            $url = new moodle_url('/local/portal/entrar-aula.php', ['id' => $cmid]);
            $toolbar = html_writer::tag('button',
                html_writer::span('', 'fa fa-video-camera me-1', ['aria-hidden' => 'true']) . 'Entrar na videoconferência',
                [
                    'type' => 'button',
                    'class' => 'btn btn-primary',
                    'data-video-join' => '1',
                    'aria-controls' => 'cetambi-frame-' . $cmid,
                ]
            );
            $toolbar .= html_writer::tag('button',
                html_writer::span('', 'fa fa-phone me-1', ['aria-hidden' => 'true']) . 'Sair da videoconferência',
                [
                    'type' => 'button',
                    'class' => 'btn btn-secondary',
                    'data-video-leave' => '1',
                    'hidden' => 'hidden',
                ]
            );
            $toolbar .= html_writer::link($url,
                html_writer::span('', 'fa fa-external-link me-1', ['aria-hidden' => 'true']) . 'Abrir em nova guia',
                ['class' => 'btn btn-outline-primary', 'target' => '_blank', 'rel' => 'noopener']);
            if ($isteacher) {
                $attendanceurl = new moodle_url('/local/portal/presenca-aula.php', ['id' => $PAGE->course->id, 'cmid' => $cmid]);
                $toolbar .= html_writer::link($attendanceurl,
                    html_writer::span('', 'fa fa-check-square-o me-1', ['aria-hidden' => 'true']) . 'Lista de presença',
                    ['class' => 'btn btn-outline-primary']);
            }

            $panel = html_writer::div($toolbar, 'd-flex flex-wrap align-items-center gap-2');
            $panel .= html_writer::tag('iframe', '', [
                'id' => 'cetambi-frame-' . $cmid,
                'data-src' => $url->out(false),
                'title' => 'Videoconferência da aula',
                'allow' => $allow,
                'referrerpolicy' => 'no-referrer',
                'hidden' => 'hidden',
                'style' => 'width:100%;height:clamp(420px,68vh,760px);border:0;border-radius:.75rem;margin-top:1rem',
            ]);
            $panels .= html_writer::div($panel, 'card card-body mb-3 mt-2', [
                'data-cetambi-video' => $cmid,
                'hidden' => 'hidden',
                'id' => 'video-aula-' . $cmid,
            ]);
        }
    }
    if ($panels !== '') {
        $PAGE->requires->js(new moodle_url('/local/portal/aula-video.js', ['v' => 4]));
    }
    return $shell . $panels;
}

/** Staff landing pages do not inherit the learner course navigation. */
function local_cetambi_after_require_login($courseorid,$autologinguest,$cm,$setwantsurltome,$preventredirect): void {
 global $USER,$SESSION;
 if(CLI_SCRIPT || AJAX_SCRIPT || WS_SERVER || $preventredirect || isguestuser() || is_siteadmin() || \local_cetambi\sector_access::all_tickets()){return;}
 $areas=\local_cetambi\sector_access::available();if(!$areas){return;}
 $active=\local_cetambi\sector_access::active() ?: array_key_first($areas);
 $path=parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH);
 if(in_array($path,['/my/','/my/index.php','/my/courses.php'],true)) {redirect(new moodle_url('/acesso/'.$active));}
 if(in_array($active,['suporte','financeiro','secretaria'],true) && str_starts_with($path,'/course/')){
  $courseid=is_object($courseorid)?$courseorid->id:(int)$courseorid;
  if($courseid && $courseid!==SITEID && !has_capability('moodle/course:manageactivities',context_course::instance($courseid))){redirect(new moodle_url('/acesso/'.$active));}
 }
}
