<?php
defined('MOODLE_INTERNAL') || die();
$ADMIN->add('reports', new admin_externalpage('local_cetambi_tickets', 'Chamados de suporte',
    new moodle_url('/local/portal/chamados.php'), 'local/cetambi:managetickets'));
if ($hassiteconfig) {
    $ADMIN->add('users', new admin_externalpage('local_cetambi_google', 'Cadastro com Google',
        new moodle_url('/local/portal/google.php'), 'moodle/site:config'));

    $ADMIN->add('reports', new admin_externalpage('local_cetambi_dashboard', 'BI Acadêmico',
        new moodle_url('/local/portal/dashboard.php'), 'local/cetambi:view'));
    $emailsettings = new admin_settingpage('local_cetambi_emailtemplates', 'Modelos de e-mail do BI');
    $emailsettings->add(new admin_setting_heading('local_cetambi_emailhelp', 'Personalização dos modelos',
        'Use {{nome}}, {{curso}}, {{link_curso}}, {{link_certificados}}, {{link_recuperacao}}, {{link_suporte}}, {{inicio_curso}} e {{fim_curso}}. O texto é formatado automaticamente no padrão visual do Portal EaD.'));
    foreach (\local_cetambi\email_templates::DEFAULTS as $key => $template) {
        $emailsettings->add(new admin_setting_heading('local_cetambi_email_' . $key, $template['label'], ''));
        $emailsettings->add(new admin_setting_configtext('local_cetambi/email_' . $key . '_subject',
            'Assunto', '', $template['subject'], PARAM_TEXT));
        $emailsettings->add(new admin_setting_configtext('local_cetambi/email_' . $key . '_title',
            'Título do cabeçalho', '', $template['title'], PARAM_TEXT));
        $emailsettings->add(new admin_setting_configtext('local_cetambi/email_' . $key . '_subtitle',
            'Subtítulo do cabeçalho', '', $template['subtitle'], PARAM_TEXT));
        $emailsettings->add(new admin_setting_configtextarea('local_cetambi/email_' . $key . '_body',
            'Mensagem', 'Separe os parágrafos com uma linha em branco. Use ## Título para criar um cartão e **texto** para destacar palavras.', $template['body'], PARAM_TEXT));
        $emailsettings->add(new admin_setting_configtext('local_cetambi/email_' . $key . '_button',
            'Texto do botão', 'O botão abre a sala do curso.', $template['button'], PARAM_TEXT));
    }
    $ADMIN->add('reports', $emailsettings);
    $ebook = new admin_settingpage('local_cetambi_ebook', 'Identidade visual do e-book');
    $ebook->add(new admin_setting_configstoredfile('local_cetambi/ebooklogo', 'Logo para a capa',
        'Use PNG ou JPG.', 'ebooklogo', 0, ['accepted_types' => ['.png', '.jpg', '.jpeg'], 'maxbytes' => 1024 * 1024]));
    $ebook->add(new admin_setting_configcolourpicker('local_cetambi/ebookcolor', 'Cor da capa', '', '#193f75'));
    $ebook->add(new admin_setting_configtext('local_cetambi/ebookheader', 'Cabeçalho da capa', '', 'Material de estudo', PARAM_TEXT));
    $ebook->add(new admin_setting_configtext('local_cetambi/ebookfooter', 'Rodapé da capa', '', '', PARAM_TEXT));
    $ADMIN->add('reports', $ebook);
}
