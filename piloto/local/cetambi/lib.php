<?php
defined('MOODLE_INTERNAL') || die();
function local_cetambi_extend_navigation_course($navigation, $course, $context): void {
    if (has_capability('local/cetambi:view', $context)) {
        $navigation->add('BI Acadêmico', new moodle_url('/local/cetambi/dashboard.php', ['course' => $course->id]),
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
    $tools = [];
    if (has_capability('moodle/course:manageactivities', $context)) {
        if (has_all_capabilities(['mod/url:addinstance', 'moodle/calendar:manageentries', 'moodle/course:update'], $context)) {
            $tools['Agendar aula ao vivo'] = new moodle_url('/local/cetambi/agendar-aula.php', ['id' => $course->id]);
        }
        if (has_capability('mod/resource:addinstance', $context)) {
            $tools['Word para e-book'] = new moodle_url('/local/cetambi/ebook.php', ['id' => $course->id]);
        }
    }
    if (has_capability('moodle/badges:viewbadges', $context)
            && has_capability('moodle/competency:coursecompetencymanage', $context)
            && !empty(get_config('core', 'enablebadges'))
            && !empty(get_config('core', 'badges_allowcoursebadges'))
            && \core_competency\api::is_enabled()) {
        $tools['Microcertificações'] = new moodle_url('/local/cetambi/microcertificacoes.php', ['id' => $course->id]);
    }
    return $tools;
}

/** Called by Moodle only after a token-based password change succeeds. */
function local_cetambi_post_set_password_requests($data, $user): void {
    \local_cetambi\tracking::recovery_used((int) $user->id);
}

function local_cetambi_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []): bool {
    global $DB, $USER;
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
    $ticket = $ticketid ? $DB->get_record('local_cetambi_tickets', ['id' => $ticketid], 'id,userid,timedeleted') : null;
    if (!$ticket || (!has_capability('local/cetambi:managetickets', $context)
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

/** Renders the video controls for the current course section. */
function local_cetambi_before_footer(): string {
    global $PAGE;

    if ($PAGE->url->get_path() !== '/course/section.php' || !isloggedin() || isguestuser()) {
        return '';
    }

    require_once __DIR__ . '/aula-video.php';
    $settings = local_cetambi_video_settings();
    if (!$settings || !local_cetambi_can_join_video($PAGE->course)) {
        return '';
    }

    $modinfo = get_fast_modinfo($PAGE->course);
    $section = $modinfo->get_section_info_by_id((int) $PAGE->url->get_param('id'));
    if (!$section || !$section->uservisible) {
        return '';
    }

    $origin = 'https://' . $settings['host'];
    $allow = implode('; ', array_map(static fn(string $feature): string => $feature . ' ' . $origin,
        ['camera', 'microphone', 'fullscreen', 'display-capture', 'autoplay']));
    $panels = '';
    foreach ($modinfo->get_sections()[$section->section] ?? [] as $cmid) {
        $cm = $modinfo->get_cm($cmid);
        if (!$cm->uservisible || !local_cetambi_video_room($cm) || !has_capability('mod/url:view', $cm->context)) {
            continue;
        }

        $url = new moodle_url('/local/cetambi/entrar-aula.php', ['id' => $cmid]);
        $panel = html_writer::tag('button', 'Entrar na videoconferência', [
            'type' => 'button', 'class' => 'btn btn-primary', 'aria-controls' => 'cetambi-frame-' . $cmid,
        ]);
        $panel .= html_writer::tag('button', 'Sair da videoconferência', [
            'type' => 'button', 'class' => 'btn btn-secondary', 'hidden' => 'hidden',
        ]);
        $panel .= html_writer::tag('iframe', '', [
            'id' => 'cetambi-frame-' . $cmid, 'data-src' => $url->out(false), 'title' => 'Videoconferência da aula',
            'allow' => $allow,
            'referrerpolicy' => 'no-referrer', 'hidden' => 'hidden',
            'style' => 'width:100%;height:clamp(400px,65vh,760px);border:0;border-radius:.75rem;margin-top:1rem',
        ]);
        $panels .= html_writer::div($panel, 'card card-body mb-3', [
            'data-cetambi-video' => $cmid, 'hidden' => 'hidden', 'id' => 'video-aula',
        ]);
    }
    if ($panels !== '') {
        $PAGE->requires->js(new moodle_url('/local/cetambi/aula-video.js'));
    }
    return $panels;
}
