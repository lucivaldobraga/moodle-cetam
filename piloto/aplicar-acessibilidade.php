<?php
if (!defined('MOODLE_INTERNAL')) {
    define('CLI_SCRIPT', true);
    require '/var/www/html/config.php';
}

$accessibilityparts = [
    'additionalhtmlhead' => '<link rel="stylesheet" href="' . (new moodle_url('/portal-assets/portal-design.css', ['v' => 5]))->out() . '">'
        . '<link rel="stylesheet" href="' . (new moodle_url('/portal-assets/acessibilidade.css', ['v' => 6]))->out() . '">'
        . '<script defer src="' . (new moodle_url('/portal-assets/acessibilidade.js', ['v' => 4]))->out() . '"></script>',
    'additionalhtmltopofbody' => file_get_contents(__DIR__ . '/acessibilidade.html'),
];
$accessibilitymarker = '~\n?<!-- cetam-a11y:start -->.*?<!-- cetam-a11y:end -->~s';
$previousfooter = (string) get_config('core', 'additionalhtmlfooter');
if (str_contains($previousfooter, '<!-- cetam-a11y:start -->')) {
    set_config('additionalhtmlfooter', preg_replace($accessibilitymarker, '', $previousfooter));
}
foreach ($accessibilityparts as $setting => $content) {
    if ($content === false) {
        throw new RuntimeException('O painel de acessibilidade não foi encontrado.');
    }
    $previous = (string) get_config('core', $setting);
    $previous = preg_replace($accessibilitymarker, '', $previous);
    set_config($setting, rtrim($previous) . "\n<!-- cetam-a11y:start -->\n" . $content . "\n<!-- cetam-a11y:end -->");
}
