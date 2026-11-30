<?php
namespace local_cetambi;
defined('MOODLE_INTERNAL') || die();

/** Reusable pedagogical messages. This catalogue never dispatches email. */
final class email_templates {
    public const DEFAULTS = [
        'never' => [
            'label' => 'Nunca acessaram',
            'subject' => 'Seu curso de {{curso}} espera por você',
            'title' => 'Seu curso espera por você!',
            'subtitle' => 'Realize seu primeiro acesso à sala virtual',
            'icon' => 'book',
            'body' => 'Olá, {{nome}}!

Sua matrícula no curso de **{{curso}}** está registrada. Acesse a sala para conhecer os materiais e iniciar seus estudos.

## O primeiro passo
Comece pela apresentação e pelo roteiro do curso. Organize seus horários de estudo e confira os prazos das atividades.

## Acesso à plataforma
Utilize sua identificação ou o e-mail cadastrado e sua senha de acesso. Se precisar definir ou recuperar sua senha, use {{link_recuperacao}}.

## Conte com nossa equipe
Em caso de dúvidas ou dificuldades para entrar na sala, acesse {{link_suporte}}.',
            'button' => 'Acessar meu curso',
        ],
        'access_no_activity' => [
            'label' => 'Acessaram e não fizeram atividades',
            'subject' => 'Vamos iniciar as atividades do seu curso de {{curso}}?',
            'title' => 'Seu próximo passo está na sala',
            'subtitle' => 'Comece as atividades do seu curso',
            'icon' => 'checklist',
            'body' => 'Olá, {{nome}}!

Você já acessou o seu curso de **{{curso}}**. Agora, continue seus estudos e coloque seus conhecimentos em prática.

## Atividades e conclusão
Confira as atividades disponíveis, leia as instruções e consulte os critérios de avaliação. As condições de aprovação e de emissão do certificado estão descritas na sala.

## Organize seus estudos
Reserve um horário para estudar, acompanhe os materiais e respeite os prazos de cada atividade.

## Precisa de ajuda?
Procure os canais de atendimento do curso ou acesse {{link_suporte}}.',
            'button' => 'Iniciar minhas atividades',
        ],
        'participated_incomplete' => [
            'label' => 'Fizeram atividades e não concluíram',
            'subject' => 'Retome o seu curso de {{curso}}',
            'title' => 'Vamos continuar seus estudos?',
            'subtitle' => 'Confira o que falta para concluir o curso',
            'icon' => 'resume',
            'body' => 'Olá, {{nome}}!

Você já iniciou as atividades do seu curso de **{{curso}}**. Continue de onde parou e acompanhe seu progresso na sala.

## Confira as pendências
Verifique as atividades ainda não concluídas, os envios pendentes e os critérios de avaliação. Consulte as orientações de cada unidade antes de prosseguir.

## Planeje os próximos passos
Organize um horário para retomar os estudos e confira os prazos disponíveis. Se precisar de orientação, procure os canais de atendimento do curso.

## Estamos com você
Para dificuldades com a plataforma, acesse {{link_suporte}}.',
            'button' => 'Retomar meus estudos',
        ],
        'completed_no_certificate' => [
            'label' => 'Concluíram sem emitir o certificado',
            'subject' => 'Confira o certificado do seu curso de {{curso}}',
            'title' => 'Parabéns pela conquista!',
            'subtitle' => 'Confira a emissão do seu certificado',
            'icon' => 'medal',
            'body' => 'Olá, {{nome}}!

A conclusão do seu curso de **{{curso}}** está registrada na plataforma. Parabéns por essa conquista!

## Emissão do certificado
Acesse a sala e procure a atividade de certificado. Confira as condições de liberação e siga as instruções para emitir o documento.

## Seus certificados em um só lugar
Após a emissão, o documento ficará disponível para consulta e download em {{link_certificados}}.

## Conte com nossa equipe
Se encontrar dificuldades para emitir ou localizar o documento, acesse {{link_suporte}}.',
            'button' => 'Acessar o curso para emitir',
        ],
        'deadline' => [
            'label' => 'Prazo final do curso',
            'subject' => 'Confira o prazo de conclusão do seu curso de {{curso}}',
            'title' => 'Atenção ao prazo!',
            'subtitle' => 'Confira a data de encerramento do seu curso',
            'icon' => 'clock',
            'body' => 'Olá, {{nome}}!

Consulte o prazo de conclusão do seu curso de **{{curso}}** e organize os próximos passos dos seus estudos.

## Prazo de encerramento
**{{fim_curso}}**

## Confira suas atividades
Na sala, verifique as atividades pendentes, os envios e os critérios de avaliação. Consulte as instruções e as condições de acesso da sua oferta.

## Precisa de orientação?
Se o prazo já terminou ou você encontrou alguma dificuldade, procure os canais de atendimento do curso ou acesse {{link_suporte}}.',
            'button' => 'Consultar minha sala',
        ],
        'welcome' => [
            'label' => 'Boas-vindas e acesso',
            'subject' => 'Boas-vindas ao seu curso de {{curso}}',
            'title' => 'Seja bem-vindo(a)!',
            'subtitle' => 'Sua jornada de aprendizagem começa aqui',
            'icon' => 'cap',
            'body' => 'Olá, {{nome}}!

Boas-vindas ao seu curso de **{{curso}}**! Na sala virtual, você encontrará os materiais, o roteiro de estudos e as orientações para realizar as atividades.

## Acesso à plataforma
Utilize sua identificação ou o e-mail cadastrado e a senha da sua conta. Para definir ou recuperar sua senha, acesse {{link_recuperacao}}.

## Sobre sua oferta
**Início:** {{inicio_curso}}
**Encerramento:** {{fim_curso}}

Consulte também as condições de acesso e os prazos de cada atividade na sala.

## Comunicação e suporte
Acompanhe os avisos da sala e as mensagens enviadas ao seu e-mail. Se precisar de ajuda, acesse {{link_suporte}}.',
            'button' => 'Acessar minha sala',
        ],
    ];

    public static function get(string $key): array {
        if (!isset(self::DEFAULTS[$key])) { throw new \invalid_parameter_exception('Modelo indisponível'); }
        $template = self::DEFAULTS[$key];
        foreach (['subject', 'title', 'subtitle', 'body', 'button'] as $field) {
            $saved = get_config('local_cetambi', 'email_' . $key . '_' . $field);
            if ($saved !== false && trim($saved) !== '') { $template[$field] = $saved; }
        }
        return $template;
    }

    public static function variables(?\stdClass $course = null, string $name = 'Estudante'): array {
        return [
            '{{nome}}' => $name,
            '{{curso}}' => $course ? $course->fullname : 'Nome do curso',
            '{{link_curso}}' => (new \moodle_url($course ? '/course/view.php' : '/my/courses.php',
                $course ? ['id' => $course->id] : []))->out(false),
            '{{link_certificados}}' => (new \moodle_url('/local/cetam-certificados.php'))->out(false),
            '{{link_recuperacao}}' => (new \moodle_url('/login/forgot_password.php'))->out(false),
            '{{inicio_curso}}' => !empty($course->startdate) ? userdate($course->startdate, '%d/%m/%Y às %H:%M', 'America/Manaus', false, false) . ' (Manaus)' : 'Consulte a disponibilidade na sala',
            '{{fim_curso}}' => !empty($course->enddate) ? userdate($course->enddate, '%d/%m/%Y às %H:%M', 'America/Manaus', false, false) . ' (Manaus)' : 'Consulte os prazos na sala',
            '{{link_suporte}}' => (new \moodle_url('/local/cetam-suporte.php'))->out(false),
        ];
    }

    private static function paragraphs(string $text, array $safe, bool $greeting = false): string {
        $html = '';
        foreach (preg_split('/\R\s*\R/u', trim($text)) as $index => $paragraph) {
            if ($paragraph === '') { continue; }
            $content = strtr(s($paragraph), $safe);
            $content = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $content);
            $style = $greeting && $index === 0 ? 'font-size:20px;font-weight:bold;color:#20315c;' : '';
            $html .= '<p style="margin:0 0 18px;line-height:1.75;overflow-wrap:anywhere;' . $style . '">'
                . nl2br($content) . '</p>';
        }
        return $html;
    }

    public static function render(string $key, array $variables): array {
        global $CFG;
        $template = self::get($key);
        $subject = preg_replace('/[\r\n]+/', ' ', strtr($template['subject'], $variables));
        $text = str_replace('**', '', preg_replace('/^##[ \t]+/m', '', strtr($template['body'], $variables)));
        $safe = [];
        $labels = ['{{link_curso}}' => 'acesso ao curso', '{{link_certificados}}' => 'Meus certificados',
            '{{link_recuperacao}}' => 'recuperação de senha', '{{link_suporte}}' => 'Suporte'];
        foreach ($variables as $variable => $value) {
            $safe[$variable] = isset($labels[$variable])
                ? '<a href="' . s($value) . '" style="color:#20315c;text-decoration:underline">' . s($labels[$variable]) . '</a>'
                : s($value);
        }
        $parts = preg_split('/^##[ \t]+(.+)$/m', $template['body'], -1, PREG_SPLIT_DELIM_CAPTURE);
        $body = self::paragraphs($parts[0], $safe, true);
        for ($i = 1; $i + 1 < count($parts); $i += 2) {
            $first = $i === 1;
            $border = $first ? ($key === 'deadline' ? '#b54455' : '#20315c') : '#dce5ef';
            $background = $first ? '#f2f6fc' : '#ffffff';
            $body .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="' . $background
                . '" style="margin:24px 0;border:1px solid #dce5ef;border-top:' . ($first ? '4' : '1') . 'px solid ' . $border . ';border-radius:8px">'
                . '<tr><td class="email-section" align="center" style="padding:26px 22px">'
                . ($first ? '<img src="' . s($CFG->wwwroot . '/cetam-assets/email-icons/' . $template['icon'] . '-blue.png')
                    . '" alt="" width="30" height="30" style="display:block;margin:0 auto 14px;border:0">' : '')
                . '<h2 style="margin:0 0 16px;font-size:17px;line-height:1.4;color:#20315c;font-weight:bold">'
                . strtr(s($parts[$i]), $safe) . '</h2>'
                . self::paragraphs($parts[$i + 1], $safe) . '</td></tr></table>';
        }
        $title = s(strtr($template['title'], $variables));
        $subtitle = s(strtr($template['subtitle'], $variables));
        $button = strtr($template['button'], $variables);
        $icon = s($CFG->wwwroot . '/cetam-assets/email-icons/' . $template['icon'] . '-white.png');
        $html = '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width,initial-scale=1"><title>' . s($subject) . '</title>'
            . '<style>@media only screen and (max-width:520px){.email-outer{padding:16px 8px!important}.email-hero{padding:30px 18px!important}.email-body{padding:26px 18px!important}.email-section{padding:22px 16px!important}.email-title{font-size:22px!important}}</style></head>'
            . '<body style="margin:0;padding:0;background:#f4f6f9;font-family:Arial,Helvetica,sans-serif;color:#425770">'
            . '<table role="presentation" width="100%" bgcolor="#f4f6f9" cellpadding="0" cellspacing="0" border="0"><tr>'
            . '<td class="email-outer" align="center" style="padding:36px 12px">'
            . '<!--[if mso]><table role="presentation" width="620" cellpadding="0" cellspacing="0"><tr><td><![endif]-->'
            . '<table role="presentation" width="100%" bgcolor="#ffffff" cellpadding="0" cellspacing="0" border="0" style="max-width:620px;background:#fff;border:1px solid #dce5ef;border-radius:10px;overflow:hidden">'
            . '<tr><td class="email-hero" align="center" bgcolor="#20315c" style="padding:38px 28px;color:#fff;border-radius:10px 10px 0 0">'
            . '<img src="' . $icon . '" alt="" width="48" height="48" style="display:block;margin:0 auto 18px;border:0">'
            . '<h1 class="email-title" style="margin:0;font-size:25px;line-height:1.35;font-weight:bold;color:#fff">' . $title . '</h1>'
            . '<p style="margin:12px 0 0;font-size:16px;line-height:1.6;color:#d8e3f7">' . $subtitle . '</p></td></tr>'
            . '<tr><td class="email-body" align="center" style="padding:32px 30px;font-size:16px;line-height:1.75">' . $body
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:320px;margin:28px auto">'
            . '<tr><td bgcolor="#20315c" align="center" style="border-radius:7px"><a href="' . s($variables['{{link_curso}}'])
            . '" style="display:block;padding:16px 20px;color:#fff;text-decoration:none;border-radius:7px;font-weight:bold;line-height:1.5">'
            . s($button) . '</a></td></tr></table>'
            . '<p style="margin:26px 0 4px;font-size:14px;color:#6c7d92">Atenciosamente,</p>'
            . '<p style="margin:0;font-size:16px;font-weight:bold;color:#20315c">Equipe CETAM EaD</p></td></tr>'
            . '<tr><td align="center" style="padding:20px 24px;border-top:1px solid #e3eaf4;font-size:13px;line-height:1.65;color:#62758e">'
            . 'Acompanhamento dos seus estudos · CETAM EaD<br>'
            . '<a href="' . s($variables['{{link_suporte}}']) . '" style="color:#20315c;text-decoration:underline">Canais de suporte</a>'
            . '</td></tr></table><!--[if mso]></td></tr></table><![endif]--></td></tr></table></body></html>';
        return ['subject' => $subject, 'text' => $text . "\n\n" . $button . ': ' . $variables['{{link_curso}}'], 'html' => $html];
    }
}
