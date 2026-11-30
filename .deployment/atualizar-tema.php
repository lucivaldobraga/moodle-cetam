<?php
define('CLI_SCRIPT', true);
require '/var/www/html/config.php';
$topofbody = (string) get_config('core', 'additionalhtmltopofbody');
$updated = preg_replace('~<nav\b[^>]*\bid=["\']cetam-government["\'][^>]*>.*?</nav>~is', '', $topofbody);
if ($updated !== null && $updated !== $topofbody) {
    set_config('additionalhtmltopofbody', $updated);
}
set_config('scss', file_get_contents('/opt/cetam-piloto/visual.scss') . "\n"
    . file_get_contents('/opt/cetam-piloto/login.scss') . "\n"
    . file_get_contents('/opt/cetam-piloto/refino.scss'), 'theme_boost');
purge_all_caches();
echo "Tema atualizado.\n";
