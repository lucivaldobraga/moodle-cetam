<?php
define('CLI_SCRIPT', true);
require '/var/www/html/config.php';
get_mailer();
$mail = new \PHPMailer\PHPMailer\PHPMailer(true);
$servererrors = [];
$mail->SMTPDebug = 2;
$mail->Debugoutput = static function($message, $level) use (&$servererrors) {
    if (preg_match('/SERVER -> CLIENT:\s*([45]\d{2})[ -]([^\r\n]*)/', $message, $match)) {
        $servererrors[] = ['code' => $match[1], 'message' => $match[2]];
    }
};
$mail->isSMTP();
$mail->Host = 'smtp-relay.brevo.com';
$mail->Port = 587;
$mail->SMTPSecure = 'tls';
$mail->SMTPAuth = true;
$mail->AuthType = 'LOGIN';
$mail->Username = $CFG->smtpuser ?? '';
$mail->Password = $CFG->smtppass ?? '';
$mail->Timeout = 15;
$mail->SMTPDebug = 2;
$result = false;
$exceptionmessage = '';
try { $result = $mail->smtpConnect(); } catch (Throwable $error) { $exceptionmessage = $error->getMessage(); }
$error = $mail->getSMTPInstance()->getError();
$detail = strtolower($exceptionmessage . ' ' . ($mail->ErrorInfo ?? '') . ' ' . ($error['error'] ?? '') . ' ' . ($error['detail'] ?? ''));
$reason = match (true) {
    $result => 'Autenticação SMTP aceita.',
    str_contains($detail, 'certificate'), str_contains($detail, 'crypto'), str_contains($detail, 'ssl') => 'Falha na negociação TLS ou no certificado.',
    str_contains($detail, 'auth'), ($error['smtp_code'] ?? '') === '535' => 'Autenticação recusada pelo provedor.',
    str_contains($detail, 'timed out') => 'Tempo de conexão esgotado.',
    str_contains($detail, 'refused') => 'Conexão recusada.',
    default => 'Conexão SMTP não concluída.',
};
echo json_encode(['connected' => $result, 'diagnosis' => $reason,
    'smtp_code' => preg_replace('/[^0-9]/', '', (string) ($error['smtp_code'] ?? '')),
    'smtp_status' => preg_replace('/[^0-9.]/', '', (string) ($error['smtp_code_ex'] ?? '')),
    'password_length' => strlen($CFG->smtppass ?? ''),
    'password_has_outer_whitespace' => ($CFG->smtppass ?? '') !== trim($CFG->smtppass ?? '')], JSON_UNESCAPED_UNICODE) . "\n";
$safe = json_encode($servererrors) . ' ' . $exceptionmessage . ' ' . ($mail->ErrorInfo ?? '') . ' ' . ($error['error'] ?? '') . ' ' . ($error['detail'] ?? '');
foreach ([$CFG->smtppass ?? '', $CFG->smtpuser ?? ''] as $secret) {
    if ($secret !== '') { $safe = str_replace([$secret, base64_encode($secret)], '[oculto]', $safe); }
}
echo 'Diagnóstico sanitizado: ' . $safe . "\n";
$mail->smtpClose();
