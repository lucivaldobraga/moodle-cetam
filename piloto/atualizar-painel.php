<?php
define('CLI_SCRIPT', true);
require '/var/www/html/config.php';
require_once $CFG->dirroot . '/course/modlib.php';

\core\session\manager::set_user(get_admin());
set_config('custommenuitems', '');
set_config('enablemycourses', 1);
set_config('enabledashboard', 1);

require_once __DIR__ . '/painel-blocos.php';
cetam_repair_dashboard_blocks();
$cards = require __DIR__ . '/painel-links.php';
$html = html_writer::start_div('cetam-dashboard-links');
foreach ($cards as [$title, $description, $href, $icon]) {
    $html .= html_writer::link($href,
        html_writer::span('', 'fa ' . $icon, ['aria-hidden' => 'true'])
            . html_writer::tag('strong', s($title)),
        ['class' => 'cetam-dashboard-card', 'title' => $description]);
}
$html .= html_writer::end_div();
foreach ($DB->get_records('block_instances', ['blockname' => 'html']) as $instance) {
    $config = $instance->configdata ? unserialize(base64_decode($instance->configdata), ['allowed_classes' => [stdClass::class]]) : null;
    if ($config && str_contains($config->text ?? '', 'cetam-dashboard-links')) {
        $config->text = $html;
        $instance->configdata = base64_encode(serialize($config));
        $DB->update_record('block_instances', $instance);
    }
}
$moduleid = $DB->get_field('modules', 'id', ['name' => 'cetamstudies'], MUST_EXIST);
foreach ($DB->get_records_select('course', 'id > 1', [], 'id') as $course) {
    if ((int) $course->id === (int) get_config('local_cetamservices', 'tutorcourse')) {
        continue;
    }
    if ($DB->record_exists('cetamstudies', ['course' => $course->id])) {
        continue;
    }
    add_moduleinfo((object) [
        'modulename' => 'cetamstudies', 'module' => $moduleid, 'course' => $course->id,
        'section' => 0, 'name' => 'Retornar aos estudos', 'visible' => 1,
        'completion' => 0, 'cmidnumber' => '', 'groupmode' => 0, 'groupingid' => 0, 'showdescription' => 0,
    ], $course);
}
set_config('scss', file_get_contents(__DIR__ . '/visual.scss') . "\n" . file_get_contents(__DIR__ . '/login.scss') . "\n" . file_get_contents(__DIR__ . '/refino.scss'), 'theme_boost');
purge_all_caches();
echo "Menu, acesso rápido e recursos de acompanhamento atualizados.\n";
