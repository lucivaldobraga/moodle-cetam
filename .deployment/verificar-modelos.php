<?php
define('CLI_SCRIPT', true);
require '/var/www/html/config.php';
use local_cetambi\email_templates;
if (count(email_templates::DEFAULTS) !== 6) { throw new RuntimeException('São necessários seis modelos.'); }
foreach (array_keys(email_templates::DEFAULTS) as $key) {
    $message = email_templates::render($key, email_templates::variables(get_course(4), 'Aluno <script>teste</script>'));
    if (str_contains($message['html'], '<script>') || !str_contains($message['html'], '&lt;script&gt;')
            || preg_match('/\{\{[^}]+\}\}/', implode('', $message))) {
        throw new RuntimeException('Escape ou substituição inválida no modelo ' . $key);
    }
    if (!str_contains($message['html'], '/course/view.php?id=4')) {
        throw new RuntimeException('Botão não aponta para o curso.');
    }
    if (str_contains($message['html'], 'plataformaead.cetam.am.gov.br') || str_contains($message['html'], 'img.icons8.com')) {
        throw new RuntimeException('Referência externa antiga permaneceu no modelo.');
    }
    echo "OK: modelo $key: assunto, mensagem, links e escape de conteúdo.\n";
}
$sample = (object) ['id' => 4, 'fullname' => 'Curso de teste',
    'startdate' => (new DateTimeImmutable('2027-02-01 08:00', new DateTimeZone('America/Manaus')))->getTimestamp(),
    'enddate' => (new DateTimeImmutable('2027-03-02 23:59', new DateTimeZone('America/Manaus')))->getTimestamp()];
$dates = email_templates::variables($sample);
if (!str_contains($dates['{{inicio_curso}}'], '01/02/2027') || !str_contains($dates['{{fim_curso}}'], '02/03/2027')) {
    throw new RuntimeException('Datas do curso não foram personalizadas.');
}
echo "OK: início e encerramento vêm do curso, no horário de Manaus.\n";
$current = get_config('core', 'auth_instructions');
if (str_contains($current, '/cetam-assets/cetam-ead.png')) { throw new RuntimeException('Logo antiga permanece no login.'); }
echo "OK: logo antiga removida das instruções do login.\n";
require_once $CFG->libdir . '/adminlib.php';
\core\session\manager::set_user(get_admin());
$tree = admin_get_root(true, true);
$settings = $tree->locate('local_cetambi_emailtemplates');
if (!$settings instanceof admin_settingpage || count((array) $settings->settings) < 13) {
    throw new RuntimeException('Editor administrativo de modelos indisponível.');
}
echo "OK: personalização dos seis modelos registrada na administração do site.\n";
echo "Validação concluída sem envio de mensagens.\n";
