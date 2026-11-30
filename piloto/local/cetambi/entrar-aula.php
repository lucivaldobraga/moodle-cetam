<?php
require_once dirname(__DIR__, 3) . '/config.php';
require_once __DIR__ . '/aula-video.php';

$id = required_param('id', PARAM_INT);
[$course, $cm] = get_course_and_cm_from_cmid($id, 'url');
require_login($course, false, $cm);
require_capability('mod/url:view', $cm->context);

$room = local_cetambi_video_room($cm);
$settings = local_cetambi_video_settings();
if (!$room || !$cm->uservisible || !$settings || !local_cetambi_can_join_video($course)) {
    http_response_code(403);
    exit('A videoconferência não está disponível.');
}

$moderator = has_capability('moodle/course:manageactivities', context_course::instance($course->id));
$token = local_cetambi_video_token($settings, $room, $USER, $moderator);
$section = get_fast_modinfo($course)->get_section_info_by_id($cm->section, MUST_EXIST);
$subject = rawurlencode(json_encode($section->name ?: 'Aula ao vivo', JSON_THROW_ON_ERROR));
header('Cache-Control: private, no-store');
header('Referrer-Policy: no-referrer');
header('Location: https://' . $settings['host'] . '/' . $room . '?jwt=' . $token
    . '#config.disableDeepLinking=true&config.prejoinConfig.enabled=false'
    . '&config.startWithAudioMuted=true&config.startWithVideoMuted=true&config.localSubject=' . $subject, true, 302);
