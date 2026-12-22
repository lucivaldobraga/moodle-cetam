<?php
/** Verify document authenticity with one disposable student and no outgoing messages. */
define('CLI_SCRIPT', true);
require '/var/www/html/config.php';
require_once $CFG->dirroot . '/user/lib.php';
function document_qa_assert(bool $ok, string $label): void {
    if (!$ok) { throw new RuntimeException($label); }
    echo 'OK: ' . $label . PHP_EOL;
}
function document_qa_request(string $path, string $jar, ?array $post = null, array $statuses = [200]): string {
    global $CFG;
    $ch = curl_init($CFG->wwwroot . $path);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_TIMEOUT => 30]);
    if ($post !== null) { curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post)); }
    $body = curl_exec($ch); $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE); curl_close($ch);
    if ($body === false || !in_array($status, $statuses, true)) { throw new RuntimeException('Document HTTP test failed: ' . $status); }
    return $body;
}
$id = 0; $jars = [];
try {
    $name = 'qa.documents.' . bin2hex(random_bytes(5)); $password = bin2hex(random_bytes(20)) . 'Aa9!';
    $id = user_create_user((object)['username' => $name, 'auth' => 'manual', 'confirmed' => 1, 'emailstop' => 1,
        'password' => $password, 'firstname' => 'Pessoa fictícia', 'lastname' => 'Validação de documentos',
        'email' => $name . '@example.invalid', 'mnethostid' => $CFG->mnet_localhost_id]);
    $jar = tempnam(sys_get_temp_dir(), 'qa-document-'); $jars[] = $jar;
    $public = tempnam(sys_get_temp_dir(), 'qa-public-'); $jars[] = $public;
    $login = document_qa_request('/login/index.php', $jar);
    preg_match('/name="logintoken"[^>]*value="([^"]+)"/', $login, $match);
    document_qa_request('/login/index.php', $jar, ['username' => $name, 'password' => $password, 'logintoken' => $match[1]]);
    $page = document_qa_request('/local/secretaria.php', $jar);
    preg_match('/"sesskey"\s*:\s*"([^"]+)"/', $page, $match);
    $context = context_user::instance($id);
    foreach (['historico', 'matricula'] as $type) {
        $pdf = document_qa_request('/local/secretaria.php?doc=' . $type . '&sesskey=' . urlencode($match[1]), $jar);
        document_qa_assert(str_starts_with($pdf, '%PDF-'), $type . ': PDF generated');
        $files = get_file_storage()->get_area_files($context->id, 'local_cetambi', 'issued_documents', 0, 'id DESC', false);
        $file = reset($files); $data = json_decode($file->get_content(), true);
        document_qa_assert($data['sha256'] === hash('sha256', $pdf) && $data['userid'] === $id, $type . ': issue registry matches the exact PDF and student');
        document_qa_assert(\local_cetambi\document_registry::find(strtolower(implode('-', str_split($data['code'], 4)))) !== null,
            $type . ': valid code accepts separators and lowercase');
        $valid = document_qa_request('/local/portal/validar-documento.php?code=' . $data['code'], $public);
        document_qa_assert(str_contains($valid, 'Emissão confirmada') && !str_contains($valid, '@example.invalid'),
            $type . ': public validation confirms issuance without e-mail');
        $privateurl = '/pluginfile.php/' . $context->id . '/local_cetambi/issued_documents/0/' . $data['code'] . '.json';
        $denied = document_qa_request($privateurl, $public, null, [200, 403, 404]);
        document_qa_assert(!str_contains($denied, $data['sha256']), 'Private issue metadata is not served by pluginfile');
        if ($type === 'historico') {
            $path = '/tmp/portal-document-test.pdf'; file_put_contents($path, $pdf); chmod($path, 0600);
        }
    }
    $bad = document_qa_request('/local/secretaria.php?validar=XXXX-XXXX-XXXX', $public);
    document_qa_assert(!str_contains($bad, 'Documento autêntico') && !str_contains($bad, 'Emissão confirmada')
        && str_contains($bad, 'Documento não encontrado'), 'Old URL never authenticates an arbitrary code');
    $contexts = \local_cetambi\privacy\provider::get_contexts_for_userid($id)->get_contextids();
    document_qa_assert(in_array($context->id, $contexts), 'Document registry is covered by the privacy provider');
    \local_cetambi\privacy\provider::delete_data_for_all_users_in_context($context);
    document_qa_assert(\local_cetambi\document_registry::find($data['code']) === null, 'Deleting private issue records also revokes public verification');
} finally {
    if ($id && ($user = $DB->get_record('user', ['id' => $id]))) { delete_user($user); }
    foreach ($jars as $jar) { @unlink($jar); }
    echo "Temporary document account and cookies removed.\n";
}
