<?php
define('CLI_SCRIPT', true);
require '/var/www/html/config.php';

$html = (string) get_config('core', 'additionalhtmltopofbody');
$html = preg_replace('/<img\b[^>]*bandeira-amazonas[^>]*>/i', '', $html);
set_config('additionalhtmltopofbody', $html);
set_config('scss', file_get_contents(__DIR__ . '/visual.scss') . "\n" . file_get_contents(__DIR__ . '/login.scss') . "\n" . file_get_contents(__DIR__ . '/refino.scss'), 'theme_boost');
theme_reset_all_caches();
echo str_contains($html, 'bandeira-amazonas') ? "Verificar bandeira.\n" : "Barra azul configurada, sem bandeira.\n";
