<?php
define('CLI_SCRIPT', true);
require '/var/www/html/config.php';
require_once $CFG->dirroot . '/user/lib.php';

function cetam_qa_request(string $path, string $cookies, ?array $post = null, array $statuses = [200]): string {
    global $CFG;
    $ch = curl_init($CFG->wwwroot . $path);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_COOKIEJAR => $cookies, CURLOPT_COOKIEFILE => $cookies,
        CURLOPT_CONNECT_TO => ['localhost:8080:127.0.0.1:80'], CURLOPT_TIMEOUT => 90,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 Mobile Safari/537.36']);
    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $html = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    if ($html === false || !in_array($code, $statuses, true)) {
        throw new RuntimeException('Falha HTTP ' . $code . ': ' . curl_error($ch));
    }
    curl_close($ch);
    return $html;
}
function cetam_qa_assert(bool $condition, string $label): void {
    if (!$condition) {
        throw new RuntimeException($label);
    }
    echo "OK: $label\n";
}

$created = [];
$cookies = [];
try {
    foreach (['estudante', 'gestao'] as $profile) {
        $cookie = tempnam(sys_get_temp_dir(), 'cetam-qa-');
        $cookies[] = $cookie;
        $password = bin2hex(random_bytes(16)) . 'Aa9!';
        $name = 'qa-painel-' . bin2hex(random_bytes(6));
        $id = user_create_user((object) ['username' => $name, 'password' => $password,
            'auth' => 'manual', 'confirmed' => 1, 'firstname' => 'Validação', 'lastname' => 'Painel',
            'email' => $name . '@example.invalid', 'lang' => 'pt_br', 'mnethostid' => $CFG->mnet_localhost_id]);
        $created[] = $id;
        if ($profile === 'gestao') {
            $roleid = $DB->get_field('role', 'id', ['shortname' => 'manager'], MUST_EXIST);
            role_assign($roleid, $id, context_system::instance()->id);
        }
        $login = cetam_qa_request('/login/index.php', $cookie);
        preg_match('/name="logintoken"[^>]*value="([^"]+)"/', $login, $match);
        if (empty($match[1])) {
            throw new RuntimeException('Token de login ausente');
        }
        cetam_qa_request('/login/index.php', $cookie,
            ['username' => $name, 'password' => $password, 'logintoken' => $match[1]]);
        foreach ([1, 2] as $visit) {
            $page = cetam_qa_request('/my/index.php', $cookie);
            cetam_qa_assert(substr_count($page, 'data-block="cetamquicklinks"') === 1,
                "$profile, visita $visit: um acesso rápido visível");
            cetam_qa_assert(substr_count($page, 'data-block="cetambanners"') === 1
                && str_contains($page, 'data-cetam-banners="1"'),
                "$profile, visita $visit: informativos visíveis");
            cetam_qa_assert(str_contains($page, '/local/cetambi/dashboard.php') === ($profile === 'gestao'),
                "$profile, visita $visit: BI respeita permissões");
        }
        if ($profile === 'gestao') {
            cetam_qa_assert(substr_count($page, '/local/cetambi/dashboard.php') >= 2,
                'Gestão: BI no menu superior e no card');
            $bi = cetam_qa_request('/local/cetambi/dashboard.php', $cookie);
            cetam_qa_assert((bool) preg_match('/<details[^>]*class="cetam-bi-filter-panel"[^>]*>/', $bi),
                'BI: filtros recolhíveis fechados inicialmente');
            cetam_qa_assert(str_contains($bi, 'styles.css?v=2026110604'), 'BI: estilos carregados');
            foreach (\local_cetambi\tabs::LABELS as $tab => $label) {
                $html = cetam_qa_request('/local/cetambi/dashboard.php?tab=' . $tab, $cookie);
                cetam_qa_assert(str_contains($html, 'aria-current="page"') && str_contains($html, 'cetam-bi-kpis') === !in_array($tab, ['accesses', 'devices'], true)
                    && !str_contains($html, 'errorcode='), 'Aba ' . $label . ': resposta completa');
            }
            preg_match('/href="([^"]+export=courses[^"]+)"/', $bi, $exportlink);
            $exportpath = str_replace($CFG->wwwroot, '', html_entity_decode($exportlink[1], ENT_QUOTES));
            $csv = cetam_qa_request($exportpath, $cookie);
            cetam_qa_assert(str_starts_with($csv, "\xEF\xBB\xBFCurso;") && str_contains($csv, ';Status;')
                && !str_contains($csv, '<html'), 'Exportação CSV: resumo com status e datas dos cursos');
            $course = cetam_qa_request('/course/view.php?id=4', $cookie);
            cetam_qa_assert(str_contains($course, 'cetam-bi-course-panel')
                && str_contains($course, 'styles.css?v=2026110604'), 'Curso: indicadores e estilos carregados');
            cetam_qa_assert(str_contains($course, 'theme_boost-drawers-courseindex'), 'Curso: índice nativo preservado');
        } else {
            $denied = cetam_qa_request('/local/cetambi/dashboard.php', $cookie, null, [200, 403, 404]);
            cetam_qa_assert(!str_contains($denied, 'class="cetam-bi-table"')
                && !str_contains($denied, 'class="cetam-bi-filters"'), 'Estudante: acesso direto ao BI bloqueado');
        }
    }
} finally {
    foreach ($created as $id) {
        $DB->delete_records('local_cetambi_devices', ['userid' => $id]);
        $DB->delete_records('local_cetambi_resets', ['userid' => $id]);
        delete_user($DB->get_record('user', ['id' => $id], '*', MUST_EXIST));
    }
    foreach ($cookies as $cookie) {
        if (is_file($cookie)) {
            unlink($cookie);
        }
    }
}
