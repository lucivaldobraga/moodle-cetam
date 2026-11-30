<?php
define('CLI_SCRIPT', true);
require '/var/www/html/config.php';
require_once $CFG->dirroot . '/user/lib.php';

function cetam_operational_http(string $path, string $cookie, ?array $post = null, array $codes = [200]): string {
    global $CFG;
    $curl = curl_init($CFG->wwwroot . $path);
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_COOKIEFILE => $cookie, CURLOPT_COOKIEJAR => $cookie, CURLOPT_TIMEOUT => 90,
        CURLOPT_CONNECT_TO => ['localhost:8080:127.0.0.1:80'],
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 Mobile Safari/537.36']);
    if ($post !== null) {
        curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $body = curl_exec($curl);
    $code = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    if ($body === false || !in_array($code, $codes, true)) {
        if (is_string($body)) {
            file_put_contents('/tmp/cetam-bi-test-error.html', $body);
        }
        throw new RuntimeException('Falha HTTP no teste: ' . $code . ' em ' . strtok($path, '?'));
    }
    curl_close($curl);
    return $body;
}
function cetam_operational_form(string $html, string $field): array {
    $dom = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    $dom->loadHTML($html);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    $xpath = new DOMXPath($dom);
    $form = $xpath->query('//form[.//input[@name="' . $field . '"]]')->item(0);
    if (!$form) {
        throw new RuntimeException('Formulário esperado não foi encontrado: ' . $field);
    }
    $post = [];
    foreach ($xpath->query('.//input[@type="hidden"]', $form) as $input) {
        $post[$input->getAttribute('name')] = $input->getAttribute('value');
    }
    return $post;
}
function cetam_operational_assert(bool $value, string $label): void {
    if (!$value) {
        throw new RuntimeException($label);
    }
    echo "OK: $label\n";
}

$cookie = tempnam(sys_get_temp_dir(), 'cetam-op-');
$anonymous = tempnam(sys_get_temp_dir(), 'cetam-op-');
$id = null;
try {
    $username = 'qa-operacional-' . bin2hex(random_bytes(6));
    $password = bin2hex(random_bytes(16)) . 'Aa9!';
    $id = user_create_user((object) ['username' => $username, 'password' => $password,
        'auth' => 'manual', 'confirmed' => 1, 'firstname' => 'Validação', 'lastname' => 'Operacional',
        'email' => $username . '@example.invalid', 'lang' => 'pt_br', 'mnethostid' => $CFG->mnet_localhost_id]);
    $login = cetam_operational_http('/login/index.php', $cookie);
    preg_match('/name="logintoken"[^>]*value="([^"]+)"/', $login, $match);
    cetam_operational_http('/login/index.php', $cookie, ['username' => $username, 'password' => $password, 'logintoken' => $match[1]]);
    cetam_operational_http('/my/index.php', $cookie);
    cetam_operational_http('/my/index.php', $cookie);
    $observations = $DB->get_records('local_cetambi_devices', ['userid' => $id]);
    cetam_operational_assert(count($observations) === 1, 'Navegação real: deduplicação por usuário/dispositivo/hora');
    $sample = reset($observations);
    cetam_operational_assert($sample->device === 'mobile' && $sample->os === 'Android', 'Navegação real: celular Android identificado');

    // Validate course-only permissions with a temporary teacher, not a global manager.
    $manual = enrol_get_plugin('manual');
    $instances = $DB->get_records('enrol', ['enrol' => 'manual', 'courseid' => 4, 'status' => 0]);
    $instance = reset($instances);
    $manual->enrol_user($instance, $id, $DB->get_field('role', 'id', ['shortname' => 'editingteacher'], MUST_EXIST));
    // Reload the newly assigned course role in a fresh browser session.
    unlink($cookie);
    $cookie = tempnam(sys_get_temp_dir(), 'cetam-op-');
    $login = cetam_operational_http('/login/index.php', $cookie);
    preg_match('/name="logintoken"[^>]*value="([^"]+)"/', $login, $match);
    cetam_operational_http('/login/index.php', $cookie, ['username' => $username, 'password' => $password, 'logintoken' => $match[1]]);
    $academic = cetam_operational_http('/local/cetambi/dashboard.php?tab=courses', $cookie);
    cetam_operational_assert(str_contains($academic, 'Catálogo de cursos') && !str_contains($academic, 'tab=security'),
        'Docente: abas acadêmicas disponíveis, abas globais ocultas');
    foreach (['security', 'passwords', 'devices'] as $tab) {
        $denied = cetam_operational_http('/local/cetambi/dashboard.php?tab=' . $tab, $cookie, null, [200, 403, 404]);
        cetam_operational_assert(!str_contains($denied, 'cetam-bi-kpis') && !str_contains($denied, 'cetam-bi-chart-grid'),
            'Docente: acesso direto bloqueado à aba ' . $tab);
    }

    if ($CFG->smtphosts !== 'correio:1025') {
        echo "Teste de recuperação por e-mail não executado: requer Mailpit local.\n";
    } else {
        $form = cetam_operational_http('/login/forgot_password.php', $anonymous);
        $post = cetam_operational_form($form, 'identificador');
        $post['identificador'] = $username . '@example.invalid';
        $post['submitbutton'] = 'Enviar solicitação';
        $result = cetam_operational_http('/login/forgot_password.php', $anonymous, $post);
        $checkdom = new DOMDocument();
        @$checkdom->loadHTML($result);
        foreach ((new DOMXPath($checkdom))->query('//*[contains(@class,"invalid-feedback")]') as $error) {
            if (trim($error->textContent) !== '') {
                echo 'Validação do formulário: ' . trim($error->textContent) . "\n";
            }
        }
        $audit = $DB->get_record('local_cetambi_resets', ['userid' => $id], '*', MUST_EXIST);
        cetam_operational_assert($audit->status === 'sent' && $audit->timesent > 0 && $audit->resetref > 0,
            'Recuperação real: solicitação e aceitação pelo Mailpit registradas');
        $reset = $DB->get_record('user_password_resets', ['userid' => $id], '*', MUST_EXIST);
        $setform = cetam_operational_http('/login/forgot_password.php?token=' . rawurlencode($reset->token), $anonymous);
        $post = cetam_operational_form($setform, 'password');
        $newpassword = bin2hex(random_bytes(16)) . 'Aa9!';
        $post += ['password' => $newpassword, 'password2' => $newpassword, 'submitbutton' => 'Salvar mudanças', 'logoutothersessions' => 1];
        cetam_operational_http('/login/forgot_password.php', $anonymous, $post);
        $audit = $DB->get_record('local_cetambi_resets', ['id' => $audit->id]);
        cetam_operational_assert($audit->timeused > 0 && !$DB->record_exists('user_password_resets', ['userid' => $id]),
            'Recuperação real: uso do token confirmado pelo fluxo nativo');
        $updated = $DB->get_record('user', ['id' => $id]);
        cetam_operational_assert(validate_internal_user_password($updated, $newpassword), 'Recuperação real: senha da conta temporária redefinida');
        $reused = cetam_operational_http('/login/forgot_password.php?token=' . rawurlencode($reset->token), $cookie, null, [200, 403, 404]);
        cetam_operational_assert(!str_contains($reused, '_qf__login_set_password_form'), 'Recuperação real: token consumido não abre nova redefinição');
    }

    $metadata = \local_cetambi\privacy\provider::get_metadata(new \core_privacy\local\metadata\collection('local_cetambi'));
    $contexts = \local_cetambi\privacy\provider::get_contexts_for_userid($id);
    cetam_operational_assert(in_array(context_user::instance($id)->id, $contexts->get_contextids()), 'Privacidade: histórico associado ao contexto do usuário');
    \local_cetambi\privacy\provider::delete_data_for_all_users_in_context(context_user::instance($id));
    cetam_operational_assert(!$DB->record_exists('local_cetambi_devices', ['userid' => $id])
        && !$DB->record_exists('local_cetambi_resets', ['userid' => $id]), 'Privacidade: exclusão do histórico pelas APIs nativas');
} finally {
    if ($id) {
        foreach (['local_cetambi_devices', 'local_cetambi_resets', 'user_password_resets'] as $table) {
            $DB->delete_records($table, ['userid' => $id]);
        }
        delete_user($DB->get_record('user', ['id' => $id], '*', MUST_EXIST));
    }
    foreach ([$cookie, $anonymous] as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }
}
