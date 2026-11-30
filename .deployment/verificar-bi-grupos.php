<?php
define('CLI_SCRIPT', true);
require '/var/www/html/config.php';
require_once $CFG->dirroot . '/course/lib.php';
require_once $CFG->dirroot . '/group/lib.php';
require_once $CFG->dirroot . '/user/lib.php';
\core\session\manager::set_user(get_admin());
function qa_group_assert(bool $condition, string $label): void {
    if (!$condition) { throw new RuntimeException($label); }
    echo "OK: $label\n";
}
function qa_group_request(string $path, string $cookie, ?array $post = null): string {
    global $CFG;
    $ch = curl_init($CFG->wwwroot . $path);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_COOKIEJAR => $cookie, CURLOPT_COOKIEFILE => $cookie, CURLOPT_TIMEOUT => 60]);
    if ($post !== null) { curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post)); }
    $response = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    if ($response === false || $code !== 200) { throw new RuntimeException('HTTP ' . $code); }
    curl_close($ch);
    return $response;
}
$users = [];
$courses = [];
$cookie = tempnam(sys_get_temp_dir(), 'qa-bi-grupos-');
try {
    $category = $DB->get_field_sql('SELECT MIN(id) FROM {course_categories}');
    foreach ([1, 2] as $n) {
        $courses[] = create_course((object) ['fullname' => 'Validação temporária de grupos ' . $n,
            'shortname' => 'QA-GRUPOS-' . bin2hex(random_bytes(5)), 'category' => $category, 'visible' => 0]);
    }
    foreach (['manager', 'single', 'multiple', 'none'] as $kind) {
        $username = 'qa-grupos-' . bin2hex(random_bytes(6));
        $password = bin2hex(random_bytes(16)) . 'Aa9!';
        $id = user_create_user((object) ['username' => $username, 'password' => $password, 'auth' => 'manual',
            'confirmed' => 1, 'firstname' => 'Validação', 'lastname' => $kind,
            'email' => $username . '@example.invalid', 'mnethostid' => $CFG->mnet_localhost_id]);
        $users[$kind] = $id;
        if ($kind === 'manager') {
            role_assign($DB->get_field('role', 'id', ['shortname' => 'manager'], MUST_EXIST), $id, context_system::instance()->id);
            $managerlogin = compact('username', 'password');
        } else {
            foreach ($courses as $course) {
                $manual = enrol_get_plugin('manual');
                $instance = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'manual']);
                if (!$instance) {
                    $instanceid = $manual->add_instance($course);
                    $instance = $DB->get_record('enrol', ['id' => $instanceid], '*', MUST_EXIST);
                }
                $manual->enrol_user($instance, $id, $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST));
            }
        }
    }
    $a = groups_create_group((object) ['courseid' => $courses[0]->id, 'name' => 'Turma A; Manhã']);
    $b = groups_create_group((object) ['courseid' => $courses[0]->id, 'name' => 'Turma B']);
    $other = groups_create_group((object) ['courseid' => $courses[1]->id, 'name' => 'Grupo de outro curso']);
    groups_add_member($a, $users['single']);
    groups_add_member($a, $users['multiple']);
    groups_add_member($b, $users['multiple']);
    groups_add_member($other, $users['multiple']);
    $login = qa_group_request('/login/index.php', $cookie);
    preg_match('/name="logintoken"[^>]*value="([^"]+)"/', $login, $token);
    qa_group_request('/login/index.php', $cookie, $managerlogin + ['logintoken' => $token[1]]);
    $path = '/local/cetambi/dashboard.php?tab=accesses&course=' . $courses[0]->id;
    $html = qa_group_request($path, $cookie);
    qa_group_assert(!str_contains($html, 'Indicadores dos cursos permitidos, com filtros')
        && !str_contains($html, 'cetam-bi-context'), 'Textos repetidos removidos');
    preg_match('/href="([^"]+export=students[^"]+)"/', $html, $link);
    qa_group_assert(!empty($link[1]), 'Exportação de estudantes disponível para a gestão');
    $csv = qa_group_request(str_replace($CFG->wwwroot, '', html_entity_decode($link[1], ENT_QUOTES)), $cookie);
    $stream = fopen('php://temp', 'w+');
    fwrite($stream, preg_replace('/^\xEF\xBB\xBF/', '', $csv));
    rewind($stream);
    $headers = fgetcsv($stream, 0, ';', '"', '');
    qa_group_assert(in_array('Grupos', $headers, true), 'CSV possui a coluna Grupos');
    $rows = [];
    while (($cells = fgetcsv($stream, 0, ';', '"', '')) !== false) {
        qa_group_assert(count($cells) === count($headers), 'Colunas do CSV alinhadas');
        $row = array_combine($headers, $cells);
        $rows[$row['ID do estudante']] = $row;
    }
    fclose($stream);
    qa_group_assert(count($rows) === 3, 'Exportação mantém uma linha por estudante no curso');
    qa_group_assert($rows[$users['single']]['Grupos'] === 'Turma A; Manhã', 'Grupo único e nome com separador preservados');
    qa_group_assert($rows[$users['multiple']]['Grupos'] === 'Turma A; Manhã | Turma B', 'Todos os grupos do estudante incluídos');
    qa_group_assert(!str_contains($rows[$users['multiple']]['Grupos'], 'outro curso'), 'Grupos de outro curso não vazam para a linha');
    qa_group_assert($rows[$users['none']]['Grupos'] === 'Sem grupo', 'Estudante sem grupo identificado');
} finally {
    foreach ($courses as $course) { delete_course($course, false); }
    foreach ($users as $id) {
        $DB->delete_records('local_cetambi_devices', ['userid' => $id]);
        $DB->delete_records('local_cetambi_resets', ['userid' => $id]);
        delete_user($DB->get_record('user', ['id' => $id], '*', MUST_EXIST));
    }
    if (is_file($cookie)) { unlink($cookie); }
    echo "Dados temporários de teste removidos.\n";
}
