<?php
define('CLI_SCRIPT', true);
require '/var/www/html/config.php';
$old = 'http://localhost:8080';
$new = $CFG->wwwroot;
$rewrite = function($value) use (&$rewrite, $old, $new) {
    if (is_string($value)) {
        return str_replace($old, $new, $value);
    }
    if (is_array($value)) {
        return array_map($rewrite, $value);
    }
    if ($value instanceof stdClass) {
        foreach ($value as $key => $part) {
            $value->$key = $rewrite($part);
        }
    }
    return $value;
};
foreach ($DB->get_records_select('block_instances', 'configdata <> ?', ['']) as $instance) {
    $decoded = base64_decode($instance->configdata, true);
    if ($decoded === false || !str_contains($decoded, $old)) {
        continue;
    }
    $config = unserialize($decoded, ['allowed_classes' => [stdClass::class]]);
    if ($config instanceof stdClass || is_array($config)) {
        $instance->configdata = base64_encode(serialize($rewrite($config)));
        $DB->update_record('block_instances', $instance);
    }
}
foreach (['auth_instructions', 'additionalhtmlhead', 'additionalhtmltopofbody', 'additionalhtmlfooter', 'custommenuitems', 'supportpage', 'forgottenpasswordurl'] as $name) {
    $value = (string) get_config('core', $name);
    if (str_contains($value, $old)) {
        set_config($name, str_replace($old, $new, $value));
    }
}
set_config('smtphosts', 'correio:1025');
set_config('debug', 0);
set_config('debugdisplay', 0);
set_config('cookiesecure', 1);
set_config('cookiehttponly', 1);
set_config('maintenance_enabled', 0);
purge_all_caches();
echo "Endereços do piloto migrados. Envio de e-mail permanece na caixa interna de testes.\n";
