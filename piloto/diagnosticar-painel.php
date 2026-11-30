<?php
define('CLI_SCRIPT', true);
require '/var/www/html/config.php';
foreach ($DB->get_records_select('block_instances', 'pagetypepattern LIKE ?', ['my%'], 'id') as $b) {
    $c = $b->configdata ? unserialize(base64_decode($b->configdata), ['allowed_classes' => [stdClass::class]]) : null;
    echo json_encode(['id'=>$b->id,'block'=>$b->blockname,'context'=>$b->parentcontextid,'subpage'=>$b->subpagepattern,'inherit'=>$b->showinsubcontexts,'region'=>$b->defaultregion,'weight'=>$b->defaultweight,'title'=>$c->title ?? '', 'quick'=>is_string($c->text ?? null) && str_contains($c->text, 'cetam-dashboard-links')], JSON_UNESCAPED_UNICODE) . "\n";
    foreach ($DB->get_records('block_positions', ['blockinstanceid'=>$b->id]) as $p) {
        echo '  position ' . json_encode($p) . "\n";
    }
}
