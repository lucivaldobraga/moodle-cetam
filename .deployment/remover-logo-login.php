<?php
define('CLI_SCRIPT', true);
require '/var/www/html/config.php';
$current = (string) get_config('core', 'auth_instructions');
$updated = preg_replace_callback('~<img\b[^>]*>~i', static fn($match) =>
    str_contains($match[0], '/cetam-assets/cetam-ead.png') ? '' : $match[0], $current);
if ($updated !== $current) { set_config('auth_instructions', $updated); }
purge_all_caches();
echo "Imagem antiga removida das instruções de login. As marcas das outras telas foram preservadas.\n";
