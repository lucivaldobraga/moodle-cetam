<?php
define('CLI_SCRIPT', true);
require '/var/www/html/config.php';
$status = [
    'host' => $CFG->smtphosts ?? '',
    'security' => $CFG->smtpsecure ?? '',
    'auth' => $CFG->smtpauthtype ?? 'LOGIN',
    'username_configured' => !empty($CFG->smtpuser),
    'password_configured' => !empty($CFG->smtppass),
    'sender' => $CFG->noreplyaddress ?? '',
    'sending_disabled' => !empty($CFG->noemailever),
    'diversion_configured' => !empty($CFG->divertallemailsto),
];
echo json_encode($status, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
if (($argv[1] ?? '') !== 'send') { exit; }
if ($status['host'] !== 'smtp-relay.brevo.com:587' || $status['security'] !== 'tls'
        || !$status['username_configured'] || !$status['password_configured']
        || $status['sender'] !== 'naoresponda@moodleead.com.br'
        || $status['sending_disabled'] || $status['diversion_configured']) {
    echo "NÃO ENVIADO: a configuração do Brevo ainda precisa ser concluída.\n";
    exit(2);
}
\core\session\manager::set_user(get_admin());
$CFG->debug = 0;
$CFG->debugdisplay = false;
$CFG->debugsmtp = false;
$recipient = (object) ['id' => -99, 'email' => 'lucivaldo586@gmail.com', 'firstname' => 'Lucivaldo',
    'lastname' => '', 'lang' => 'pt_br', 'mailformat' => 1, 'emailstop' => 0, 'deleted' => 0, 'suspended' => 0];
$sender = \core_user::get_noreply_user();
$sender->firstname = 'CETAM EaD';
$sender->lastname = '';
$subject = 'Teste de envio — Moodle EaD';
$body = "Esta é uma mensagem de teste autorizada para validar o envio de e-mails da plataforma https://moodleead.com.br.\n\nNão é necessário responder a esta mensagem.";
ob_start();
try {
    $success = email_to_user($recipient, $sender, $subject, $body);
} finally {
    ob_end_clean();
}
echo $success ? "ACEITO PELO SMTP: teste enviado ao destinatário autorizado. A entrega na caixa de entrada precisa ser confirmada.\n"
    : "FALHA: o Moodle não conseguiu enviar o teste ao SMTP.\n";
exit($success ? 0 : 1);
