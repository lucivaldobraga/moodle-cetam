<?php
define('CLI_SCRIPT', true);
require '/var/www/html/config.php';
require_once $CFG->dirroot . '/user/lib.php';
$cookies = tempnam(sys_get_temp_dir(), 'moodleead-ai-');
$userid = null;
$fetch = static function(string $path, ?array $post = null) use ($cookies, $CFG): string {
    $curl = curl_init($CFG->wwwroot . $path);
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_COOKIEJAR => $cookies, CURLOPT_COOKIEFILE => $cookies, CURLOPT_TIMEOUT => 120]);
    if ($post !== null) {
        curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $html = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    if ($html === false || $status !== 200) {
        throw new RuntimeException('Falha HTTP no teste do tutor: ' . $status);
    }
    curl_close($curl);
    return $html;
};
try {
    $username = 'qa-migracao-ai-' . bin2hex(random_bytes(6));
    $password = bin2hex(random_bytes(16)) . 'Aa9!';
    $userid = user_create_user((object) ['username' => $username, 'password' => $password,
        'auth' => 'manual', 'confirmed' => 1, 'firstname' => 'Validação', 'lastname' => 'Migração',
        'email' => $username . '@example.invalid', 'mnethostid' => $CFG->mnet_localhost_id]);
    $instances = $DB->get_records('enrol', ['courseid' => 4, 'enrol' => 'manual', 'status' => 0]);
    $instance = reset($instances);
    enrol_get_plugin('manual')->enrol_user($instance, $userid, $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST));
    $login = $fetch('/login/index.php');
    preg_match('/name="logintoken"[^>]*value="([^"]+)"/', $login, $token);
    $fetch('/login/index.php', ['username' => $username, 'password' => $password, 'logintoken' => $token[1]]);
    foreach (['/local/cetam-biblioteca.php', '/local/cetam-certificados.php', '/local/cetam-estudos.php'] as $path) {
        $fetch($path);
        echo "OK: página local acessível por HTTPS: $path\n";
    }
    $tutor = $fetch('/local/cetam-tutor.php?id=4');
    preg_match('/name="sesskey"[^>]*value="([^"]+)"/', $tutor, $token);
    if (empty($token[1])) {
        throw new RuntimeException('Formulário do tutor não disponível.');
    }
    // This is the same course and question whose test was explicitly authorised by the owner.
    $result = $fetch('/local/cetam-tutor.php?id=4', ['sesskey' => $token[1], 'duvida' => 'Como posso colocar gráficos?', 'aceite' => 1, 'fragmento' => 1]);
    if (!str_contains($result, 'cetam-tutor-answer-text')) {
        throw new RuntimeException('O tutor não retornou uma resposta de IA na VPS.');
    }
    echo "OK: tutor respondeu pela VPS com as fontes do curso e o provedor configurado.\n";
} finally {
    if ($userid) {
        foreach (['local_cetambi_devices', 'local_cetambi_resets'] as $table) {
            $DB->delete_records($table, ['userid' => $userid]);
        }
        delete_user($DB->get_record('user', ['id' => $userid], '*', MUST_EXIST));
    }
    if (is_file($cookies)) {
        unlink($cookies);
    }
}
