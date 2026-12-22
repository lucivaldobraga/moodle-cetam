<?php
/** Disposable, hidden course fixture; never grants a system-level management role. */
define('CLI_SCRIPT', true);
require '/var/www/html/config.php';
require_once $CFG->dirroot . '/user/lib.php';
require_once $CFG->dirroot . '/course/lib.php';
require_once $CFG->dirroot . '/course/modlib.php';
require_once $CFG->dirroot . '/local/cetambi/turma-atividades.php';
require_once $CFG->dirroot . '/local/cetambi/certificado-auto.php';
require_once $CFG->dirroot . '/mod/simplecertificate/locallib.php';

$mode = $argv[1] ?? 'test';
$statepath = '/tmp/portal-course-qa.json';
function room_assert(bool $ok, string $label): void {
    if (!$ok) { throw new RuntimeException($label); }
    echo 'OK: ' . $label . PHP_EOL;
}
function room_request(string $path, string $jar, ?array $post = null): string {
    global $CFG;
    $ch = curl_init($CFG->wwwroot . $path);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_TIMEOUT => 25]);
    if ($post !== null) { curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post)); }
    $body = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    if ($body === false || $status !== 200) {
        $dom = new DOMDocument(); @$dom->loadHTML($body ?: '<p></p>'); $xp = new DOMXPath($dom);
        $detail = $xp->evaluate('string(//*[contains(@class,"errorbox") or contains(@class,"alert-danger")])');
        throw new RuntimeException('HTTP test failed: ' . $status . ' ' . $path . ' ' . trim(substr($detail, 0, 400)));
    }
    return $body;
}
if ($mode === 'cleanup') {
    $state = json_decode(file_get_contents($statepath), true, 512, JSON_THROW_ON_ERROR);
    \core\session\manager::set_user(get_admin());
    $course = $DB->get_record('course', ['id' => $state['course']]);
    if ($course && str_starts_with($course->shortname, 'QA-SALA-')) { delete_course($course, false); }
    foreach (['teacher', 'student'] as $key) {
        if (empty($state[$key])) { continue; }
        $u = $DB->get_record('user', ['id' => $state[$key]]);
        if ($u && str_starts_with($u->username, 'qa.sala.')) { delete_user($u); }
    }
    @unlink($statepath);
    echo "Temporary hidden course and accounts removed.\n";
    exit;
}
if ($mode === 'create' || $mode === 'test') {
    if (is_file($statepath)) { throw new RuntimeException('Clean up the previous fixture first.'); }
    \core\session\manager::set_user(get_admin());
    $tag = bin2hex(random_bytes(5));
    $category = $DB->get_field('course_categories', 'id', [], IGNORE_MULTIPLE);
    $course = create_course((object)['fullname' => 'Validação privada da sala', 'shortname' => 'QA-SALA-' . $tag,
        'category' => $category, 'visible' => 0, 'format' => 'topics', 'numsections' => 2, 'enablecompletion' => 1]);
    $state = ['course' => (int)$course->id];
    file_put_contents($statepath, json_encode($state)); chmod($statepath, 0600);
    foreach (['teacher' => 'editingteacher', 'student' => 'student'] as $key => $role) {
        $password = bin2hex(random_bytes(20)) . 'Aa9!';
        $username = 'qa.sala.' . $tag . '.' . $key;
        $id = user_create_user((object)['username' => $username, 'auth' => 'manual', 'confirmed' => 1,
            'password' => $password, 'firstname' => 'Validação', 'lastname' => ucfirst($key),
            'email' => $username . '@example.invalid', 'emailstop' => 1, 'lang' => 'pt_br',
            'mnethostid' => $CFG->mnet_localhost_id]);
        $manual = enrol_get_plugin('manual');
        $instance = $DB->get_record('enrol', ['enrol' => 'manual', 'courseid' => $course->id]);
        if (!$instance) { $instanceid = $manual->add_instance($course); $instance = $DB->get_record('enrol', ['id' => $instanceid]); }
        $manual->enrol_user($instance, $id, $DB->get_field('role', 'id', ['shortname' => $role], MUST_EXIST));
        $state[$key] = $id;
        if ($key === 'teacher') { $state['username'] = $username; $state['password'] = $password; }
        file_put_contents($statepath, json_encode($state));
    }
    foreach (['Primeiro material', 'Material oculto', 'Próximo material'] as $i => $name) {
        $activity = local_cetambi_add_activity($course, 'page', 1, ['name' => $name,
            'content' => '<p>Material fictício para teste de navegação.</p>', 'contentformat' => FORMAT_HTML,
            'visible' => $i === 1 ? 0 : 1, 'printintro' => 0, 'printlastmodified' => 0]);
        $state['activities'][] = (int)$activity->coursemodule;
    }
    $certid = local_cetambi_ensure_course_certificate($course);
    $cm = get_coursemodule_from_instance('simplecertificate', $certid, $course->id);
    $cert = new simplecertificate(context_module::instance($cm->id), $cm, $course);
    $issue = $cert->get_issue($state['student']);
    $state['nativecode'] = $issue->code;
    $completed = time() - 60;
    $DB->insert_record('course_completions', (object)['userid' => $state['student'], 'course' => $course->id,
        'timeenrolled' => $completed - 60, 'timestarted' => $completed - 60, 'timecompleted' => $completed]);
    get_file_storage()->create_file_from_string(['contextid' => context_user::instance($state['student'])->id,
        'component' => 'local_cetam', 'filearea' => 'certificados', 'itemid' => $course->id, 'filepath' => '/',
        'filename' => 'certificado-v2-' . $course->id . '.pdf', 'userid' => $state['student']], '%PDF-1.4 disposable fixture');
    $state['legacycode'] = \local_cetambi\certificate_verification::legacy_code($state['student'], $course->id, $completed);
    file_put_contents($statepath, json_encode($state));
    echo "Hidden course fixture ready; credentials kept in private file.\n";
}
$state = json_decode(file_get_contents($statepath), true, 512, JSON_THROW_ON_ERROR);
room_assert(\local_cetambi\certificate_verification::find($state['nativecode']) !== null, 'Native issued code is valid');
room_assert(\local_cetambi\certificate_verification::find(implode('-', str_split(strtolower($state['legacycode']), 4))) !== null,
    'Previously downloaded PDF code accepts case and separators');
room_assert(\local_cetambi\certificate_verification::find('XXXX-XXXX-XXXX') === null, 'Invalid certificate code is rejected');
$jar = tempnam(sys_get_temp_dir(), 'qa-room-');
try {
    foreach ([$state['nativecode'], $state['legacycode']] as $code) {
        $html = room_request('/local/portal/validar-certificado.php?code=' . urlencode($code), $jar);
        room_assert(str_contains($html, 'Certificado válido') && !str_contains($html, '@example.invalid'),
            'Anonymous verification works without exposing e-mail');
        $old = room_request('/mod/simplecertificate/verify.php?code=' . urlencode($code), $jar);
        room_assert(str_contains($old, 'Certificado válido'), 'Old QR address remains valid');
    }
    $html = room_request('/login/index.php', $jar);
    preg_match('/name="logintoken"[^>]*value="([^"]+)"/', $html, $match);
    room_request('/login/index.php', $jar, ['username' => $state['username'], 'password' => $state['password'], 'logintoken' => $match[1]]);
    $html = room_request('/course/view.php?id=' . $state['course'], $jar);
    room_assert(str_contains($html, 'portal-course-layout') && str_contains($html, 'course-layout.css'), 'Course layout styles applied');
    room_assert(str_contains($html, 'portal-course-pagination'), 'Course footer navigation rendered');
    $html = room_request('/mod/page/view.php?id=' . $state['activities'][0], $jar);
    room_assert(str_contains($html, 'portal-course-next'), 'Activity has a next action');
    \core\session\manager::set_user($DB->get_record('user', ['id' => $state['student']]));
    $items = \local_cetambi\course_navigation::activities(get_course($state['course']));
    room_assert(!in_array($state['activities'][1], array_column($items, 'id')), 'Hidden activity is not offered to the student');
    \core\session\manager::set_user($DB->get_record('user', ['id' => $state['teacher']]));
    $sectionid = $DB->get_field('course_sections', 'id', ['course' => $state['course'], 'section' => 1]);
    $data = \core_courseformat\external\get_section_content_items::execute($state['course'], $sectionid);
    room_assert(count($data['content_items']) > 0, 'Native activity chooser returns available content types');
    preg_match('/"sesskey"\s*:\s*"([^"]+)"/', $html, $sessionmatch);
    if (empty($sessionmatch[1])) { preg_match('/sesskey=([A-Za-z0-9]+)/', $html, $sessionmatch); }
    room_assert(!empty($sessionmatch[1]), 'Teacher session key available');
    $ch = curl_init($CFG->wwwroot . '/lib/ajax/service.php?sesskey=' . urlencode($sessionmatch[1]));
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => $jar,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_POSTFIELDS => json_encode([
            ['index' => 0, 'methodname' => 'core_courseformat_get_section_content_items',
                'args' => ['courseid' => $state['course'], 'sectionid' => (int)$sectionid]],
            ['index' => 1, 'methodname' => 'core_course_get_activity_chooser_footer',
                'args' => ['courseid' => $state['course'], 'sectionid' => 1]],
        ]), CURLOPT_TIMEOUT => 25]);
    $ajax = json_decode(curl_exec($ch), true); curl_close($ch);
    room_assert(isset($ajax[0]['data']['content_items']) && empty($ajax[0]['error']), 'Browser activity chooser AJAX returns content types');
    room_assert(isset($ajax[1]) && empty($ajax[1]['error']), 'Browser activity chooser footer AJAX succeeds');
    $html = room_request('/course/modedit.php?add=page&course=' . $state['course'] . '&section=1&return=0', $jar);
    $doc = new DOMDocument(); @$doc->loadHTML($html); $xp = new DOMXPath($doc);
    $post = [];
    foreach ($xp->query('//form[contains(@class,"mform")]//input[@type="hidden"]') as $input) { $post[$input->getAttribute('name')] = $input->getAttribute('value'); }
    $post += ['name' => 'Conteúdo criado pelo formulário de teste', 'introeditor' => ['text' => '', 'format' => FORMAT_HTML, 'itemid' => 0],
        'contenteditor' => ['text' => '<p>Conteúdo fictício publicado no teste.</p>', 'format' => FORMAT_HTML, 'itemid' => 0],
        'visible' => 1, 'display' => 0, 'printintro' => 0, 'printlastmodified' => 0, 'completion' => 0,
        'submitbutton2' => 'Salvar e voltar ao curso'];
    $post['availabilityconditionsjson'] = '{"op":"&","c":[],"showc":[]}';
    room_request('/course/modedit.php', $jar, $post);
    room_assert($DB->record_exists('page', ['course' => $state['course'], 'name' => $post['name']]), 'Teacher can publish page content through native form');
} finally { @unlink($jar); }
echo "Course and certificate checks passed.\n";
