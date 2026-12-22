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
if (data_submitted() && (optional_param('event', '', PARAM_ALPHA) !== '' || optional_param('joined', false, PARAM_BOOL))) {
    require_sesskey();
    $event = optional_param('event', 'join', PARAM_ALPHA);
    $sessionkey = required_param('session', PARAM_ALPHANUM);
    local_cetambi_record_video_event((int) $course->id, (int) $cm->id, (int) $USER->id, $sessionkey, $event);
    header('Content-Type: application/json');
    header('Cache-Control: private, no-store');
    echo json_encode(['saved' => true]);
    exit;
}

$token = local_cetambi_video_token($settings, $room, $USER, $moderator);

header('Cache-Control: private, no-store');
header('Referrer-Policy: no-referrer');
$PAGE->set_url('/local/portal/entrar-aula.php', ['id' => $cm->id]);
$PAGE->set_context($cm->context);
$PAGE->set_pagelayout('embedded');
if (optional_param('classroom',0,PARAM_BOOL)) {
    $PAGE->add_body_class('portal-live-embedded');
    $PAGE->requires->css(new moodle_url('/portal-assets/live-classroom.css',['v'=>1]));
}
$PAGE->set_title('Aula ao vivo');
$PAGE->set_heading(format_string($course->fullname));

echo $OUTPUT->header();
echo html_writer::div('', '', ['id' => 'portal-live-room', 'style' => 'height:80vh;min-height:360px']);
echo html_writer::div('Conectando à aula…', 'alert alert-info', ['id' => 'portal-live-status', 'role' => 'status']);
$options = [
    'roomName' => $room, 'jwt' => $token, 'width' => '100%', 'height' => '100%',
    'userInfo' => ['displayName' => fullname($USER)],
    'configOverwrite' => [
        'disableDeepLinking' => true, 'disableInviteFunctions'=>true, 'prejoinConfig' => ['enabled' => true],
        'startWithAudioMuted' => true, 'startWithVideoMuted' => true,
        'remoteVideoMenu' => ['disableKick' => !$moderator, 'disableGrantModerator' => true],
        'disableRemoteMute' => !$moderator,
    ],
];
$jsonflags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR;
$configjson = json_encode([
    'host' => $settings['host'], 'options' => $options,
    'endpoint' => (new moodle_url('/local/portal/entrar-aula.php', ['id' => $cm->id]))->out(false),
    'sesskey' => sesskey(),
], $jsonflags);
echo html_writer::tag('script', $configjson, ['type' => 'application/json', 'id' => 'portal-live-config']);
$dependencies = json_encode(['https://' . $settings['host'] . '/external_api.js', (new moodle_url('/portal-assets/live-room.js', ['v' => 4]))->out(false)], $jsonflags);
$PAGE->requires->js_init_code('require(' . $dependencies . ', function(JitsiAPI, room) { room.init(JitsiAPI); }, function() { document.getElementById("portal-live-status").textContent = "Não foi possível carregar a videoconferência. Atualize a página para tentar novamente."; });');
echo $OUTPUT->footer();
