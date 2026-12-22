<?php
define('CLI_SCRIPT', true);
require '/var/www/html/config.php';

$template = $CFG->dirroot . '/theme/boost/templates/login.mustache';
$footer = '    {{> theme_boost/footer }}';
$replacement = '    {{{ output.standard_end_of_body_html }}}';
$html = file_get_contents($template);
if (!str_contains($html, $footer) && !str_contains($html, $replacement)) {
    throw new RuntimeException('O modelo de login não contém o rodapé esperado.');
}
$updated = str_replace($footer, $replacement, $html);
$css = "{{#config}}{{wwwroot}}{{/config}}/portal-assets/login-atalhos.css?v=2";
$updated = preg_replace('~<link rel="stylesheet" href="\{\{#config\}\}\{\{wwwroot\}\}\{\{/config\}\}/(?:cetam|portal)-assets/login-atalhos\.css\?v=\d+">~', '', $updated);
if (!str_contains($updated, $css)) {
    $updated = str_replace('{{> theme_boost/head }}', '{{> theme_boost/head }}' . "\n"
        . '<link rel="stylesheet" href="' . $css . '">', $updated);
}
if ($updated !== $html && file_put_contents($template, $updated, LOCK_EX) === false) {
    throw new RuntimeException('Não foi possível salvar o modelo de login.');
}
purge_all_caches();
