<?php
namespace local_cetambi;
defined('MOODLE_INTERNAL') || die();
final class signup_mail {
    public static function confirmation(\core\hook\email\before_email_to_user $hook): void {
        global $CFG;
        $email = $hook->email;
        $user = $email->user;
        // Only the native account-confirmation message, never password resets or tickets.
        if (!empty($user->confirmed) || empty($user->secret) || empty($user->username)
                || !str_contains($email->messagetext . $email->messagehtml, $CFG->wwwroot . '/login/confirm.php?data=')) { return; }
        $username = str_replace('.', '%2E', urlencode($user->username));
        $url = $CFG->wwwroot . '/login/confirm.php?data=' . $user->secret . '/' . $username;
        $content = self::content((string)$user->firstname, $url);
        $email->subject = $content['subject'];
        $email->messagetext = $content['text'];
        $email->messagehtml = $content['html'];
        $email->from = clone $email->from;
        $email->from->firstname = 'Portal';
        $email->from->lastname = 'EaD';
        $email->from->alternatename = '';
    }
    public static function content(string $firstname, string $url): array {
        global $CFG;
        $support = $CFG->wwwroot . '/local/suporte.php';
        $text = "Olá, $firstname!\n\nFalta apenas confirmar seu e-mail para ativar sua conta no Portal EaD.\n\nConfirme seu e-mail neste link:\n$url\n\nDepois da confirmação, você poderá entrar no portal com os dados que cadastrou.\n\nSe você não solicitou esta conta, ignore esta mensagem.\nPrecisa de ajuda? $support\n\nEquipe Portal EaD";
        $name = s($firstname); $link = s($url); $help = s($support); $logo = s($CFG->wwwroot . '/portal-assets/portal-ead-logo.png');
        $html = '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head><body style="margin:0;background:#f3f6f5;font-family:Arial,sans-serif;color:#273247"><div style="display:none;max-height:0;overflow:hidden">Confirme seu e-mail para ativar sua conta no Portal EaD.</div><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:32px 16px"><table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:white;border:1px solid #e1e7e4;border-radius:12px"><tr><td style="padding:30px 32px;border-bottom:1px solid #edf0ee"><img src="'.$logo.'" alt="Portal EaD" width="150" style="display:block;max-width:150px;height:auto"></td></tr><tr><td style="padding:32px"><h1 style="font-size:25px;line-height:1.3;margin:0 0 24px;color:#19234b">Confirme seu e-mail</h1><p style="font-size:16px;line-height:1.7">Olá, '.$name.'!</p><p style="font-size:15px;line-height:1.7">Sua conta está quase pronta. Confirme este endereço de e-mail para ativar seu acesso ao Portal EaD.</p><p style="margin:28px 0"><a href="'.$link.'" style="display:inline-block;background:#007f6c;color:white;padding:15px 25px;border-radius:7px;text-decoration:none;font-size:15px;font-weight:bold">Confirmar meu e-mail</a></p><p style="font-size:14px;line-height:1.7;color:#526073">Depois da confirmação, entre no portal com os dados que cadastrou.</p><p style="font-size:12px;line-height:1.7;color:#667085;margin-top:26px">Se o botão não abrir, copie este endereço e cole no navegador:<br><a href="'.$link.'" style="color:#007f6c;word-break:break-all">'.$link.'</a></p></td></tr><tr><td style="padding:24px 32px;background:#f8faf9;border-top:1px solid #edf0ee;font-size:12px;line-height:1.8;color:#667085">Não solicitou esta conta? Ignore esta mensagem.<br>Precisa de ajuda? <a href="'.$help.'" style="color:#007f6c">Fale com o suporte</a>.<br><strong style="color:#19234b">Equipe Portal EaD</strong></td></tr></table></td></tr></table></body></html>';
        return ['subject' => 'Confirme seu e-mail | Portal EaD', 'text' => $text, 'html' => $html];
    }
}
