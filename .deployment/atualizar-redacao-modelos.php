<?php
define('CLI_SCRIPT', true);
require '/var/www/html/config.php';
$replacements = [
    "Seu curso espera por você — {{curso}}" => "Seu curso de {{curso}} espera por você",
    "Vamos iniciar as atividades de {{curso}}?" => "Vamos iniciar as atividades do seu curso de {{curso}}?",
    "Continue seus estudos em {{curso}}" => "Retome o seu curso de {{curso}}",
    "Confira seu certificado de {{curso}}" => "Confira o certificado do seu curso de {{curso}}",
    "Confira o prazo de conclusão de {{curso}}" => "Confira o prazo de conclusão do seu curso de {{curso}}",
    "Boas-vindas ao curso {{curso}}" => "Boas-vindas ao seu curso de {{curso}}",
    "Sua matrícula em **{{curso}}** está registrada." => "Sua matrícula no curso de **{{curso}}** está registrada.",
    "Você já acessou **{{curso}}**." => "Você já acessou o seu curso de **{{curso}}**.",
    "Você já iniciou as atividades de **{{curso}}**." => "Você já iniciou as atividades do seu curso de **{{curso}}**.",
    "A conclusão de **{{curso}}** está registrada na plataforma." => "A conclusão do seu curso de **{{curso}}** está registrada na plataforma.",
    "Consulte o prazo de conclusão de **{{curso}}**" => "Consulte o prazo de conclusão do seu curso de **{{curso}}**",
    "Boas-vindas a **{{curso}}**!" => "Boas-vindas ao seu curso de **{{curso}}**!",
];
$before = [];
$changes = [];
foreach (array_keys(\local_cetambi\email_templates::DEFAULTS) as $key) {
    foreach (['subject', 'body'] as $field) {
        $name = 'email_' . $key . '_' . $field;
        $current = get_config('local_cetambi', $name);
        $before[$name] = $current;
        if ($current !== false && ($updated = strtr($current, $replacements)) !== $current) {
            $changes[$name] = $updated;
        }
    }
}
file_put_contents('/tmp/cetam-modelos-textos-before.json', json_encode($before, JSON_UNESCAPED_UNICODE));
chmod('/tmp/cetam-modelos-textos-before.json', 0600);
foreach ($changes as $name => $value) { set_config($name, $value, 'local_cetambi'); }
echo 'Redação revisada nos seis modelos. Campos personalizados ajustados: ' . count($changes) . ".\n";
