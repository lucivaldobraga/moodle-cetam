<?php
defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $settings->add(new admin_setting_configcheckbox('block_cetambanners/showcustom', 'Exibir banners personalizados',
        'Inclui as imagens cadastradas abaixo na rotação dos informativos.', 0));
    for ($slot = 1; $slot <= 5; $slot++) {
        $settings->add(new admin_setting_heading('block_cetambanners/heading' . $slot, 'Banner ' . $slot, ''));
        $settings->add(new admin_setting_configtext('block_cetambanners/title' . $slot, 'Título ou descrição da imagem',
            'Descreva o aviso também em texto para que leitores de tela possam anunciá-lo.', '', PARAM_TEXT));
        $settings->add(new admin_setting_configstoredfile('block_cetambanners/image' . $slot, 'Imagem',
            'Use JPG, PNG ou WebP, preferencialmente 1600 × 700 px. A imagem inteira é preservada no mesmo espaço dos banners padrão. No celular, o banner é horizontal e proporcional à largura; imagens com outra proporção podem apresentar faixas de fundo.',
            'image' . $slot, 0, ['accepted_types' => ['.jpg', '.jpeg', '.png', '.webp'], 'maxbytes' => 5 * 1024 * 1024]));
        $settings->add(new admin_setting_configtext('block_cetambanners/link' . $slot, 'Link opcional',
            'Use um endereço completo começando com https:// ou http://.', '', PARAM_URL));
    }
}
