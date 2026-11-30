<?php
define('CLI_SCRIPT', true);
require '/var/www/html/config.php';
require_once $CFG->dirroot . '/course/lib.php';
require_once $CFG->dirroot . '/course/modlib.php';
require_once $CFG->dirroot . '/group/lib.php';

\core\session\manager::set_user(get_admin());
$category = $DB->get_record('course_categories', ['name' => 'Espaços de apoio'], '*', IGNORE_MULTIPLE);
if (!$category) {
    $category = \core_course_category::create(['name' => 'Espaços de apoio', 'parent' => 0]);
}
$courseid = (int) get_config('local_cetamservices', 'tutorcourse');
if ($courseid) {
    $hub = get_course($courseid);
} else {
    $hub = create_course((object) [
        'category' => $category->id, 'fullname' => 'Espaço Tutor', 'shortname' => 'CETAM-TUTORES',
        'format' => 'topics', 'numsections' => 2, 'coursedisplay' => 0,
        'visible' => 1, 'showgrades' => 1, 'showreports' => 0, 'enablecompletion' => 0,
        'groupmode' => SEPARATEGROUPS, 'groupmodeforce' => 1, 'newsitems' => 0,
        'summary' => 'Orientações e espaços de comunicação da equipe de tutoria do CETAM EaD.',
        'summaryformat' => FORMAT_HTML, 'startdate' => time(), 'enddate' => 0,
    ]);
    set_config('tutorcourse', $hub->id, 'local_cetamservices');
}
course_create_sections_if_missing($hub, [0, 1, 2]);
$intro = '<div class="cetam-tutor-hub-intro"><p class="cetam-eyebrow">EQUIPE DE TUTORIA · CETAM EAD</p>'
    . '<h2>Orientar, acompanhar e compartilhar</h2><p>Encontre os guias de trabalho, os comunicados e os fóruns das suas turmas.</p>'
    . '<p><a class="btn btn-primary me-2 mb-2" href="' . (new moodle_url('/local/cetambi/dashboard.php'))->out() . '">BI Acadêmico</a>'
    . '<a class="btn btn-outline-primary mb-2" href="' . (new moodle_url('/local/cetam-suporte.php'))->out() . '">Central de Atendimento</a></p></div>';
$section = $DB->get_record('course_sections', ['course' => $hub->id, 'section' => 0], '*', MUST_EXIST);
if (!$section->summary) {
    course_update_section($hub, $section, ['name' => 'Orientações e comunicados', 'summary' => $intro, 'summaryformat' => FORMAT_HTML]);
}
foreach ([1 => 'Tutoria por curso', 2 => 'Ferramentas da equipe'] as $index => $name) {
    $section = $DB->get_record('course_sections', ['course' => $hub->id, 'section' => $index], '*', MUST_EXIST);
    if (!$section->name) {
        course_update_section($hub, $section, ['name' => $name]);
    }
}
$role = $DB->get_record('role', ['shortname' => 'cetam-tutor-apoio']);
if (!$role) {
    $roleid = create_role('Tutor do espaço de apoio', 'cetam-tutor-apoio', 'Participação nos fóruns e acesso aos materiais da equipe.', 'student');
    reset_role_capabilities($roleid);
    set_role_contextlevels($roleid, [CONTEXT_COURSE]);
    assign_capability('moodle/course:isincompletionreports', CAP_PREVENT, $roleid, context_system::instance()->id, true);
    assign_capability('moodle/site:accessallgroups', CAP_PREVENT, $roleid, context_system::instance()->id, true);
    $role = $DB->get_record('role', ['id' => $roleid], '*', MUST_EXIST);
}
$manual = enrol_get_plugin('manual');
$enrolinstance = null;
foreach (enrol_get_instances($hub->id, true) as $instance) {
    if ($instance->enrol === 'manual') {
        $enrolinstance = $instance;
        break;
    }
}
if (!$enrolinstance) {
    $id = $manual->add_instance($hub);
    $enrolinstance = $DB->get_record('enrol', ['id' => $id], '*', MUST_EXIST);
}

function cetam_hub_add_module(stdClass $hub, string $module, string $marker, string $name, int $section, array $fields): stdClass {
    global $DB;
    if ($cm = $DB->get_record('course_modules', ['course' => $hub->id, 'idnumber' => $marker])) {
        return $cm;
    }
    $data = (object) ($fields + [
        'modulename' => $module, 'module' => $DB->get_field('modules', 'id', ['name' => $module], MUST_EXIST),
        'course' => $hub->id, 'section' => $section, 'name' => $name, 'visible' => 1,
        'completion' => 0, 'cmidnumber' => $marker, 'groupmode' => SEPARATEGROUPS, 'groupingid' => 0,
        'showdescription' => 0, 'intro' => '', 'introformat' => FORMAT_HTML,
    ]);
    $result = add_moduleinfo($data, $hub);
    return $DB->get_record('course_modules', ['id' => $result->coursemodule], '*', MUST_EXIST);
}
$forumfields = ['type' => 'general', 'forcesubscribe' => 0, 'trackingtype' => 1,
    'assessed' => 0, 'scale' => 0, 'maxbytes' => 0, 'maxattachments' => 3, 'grade_forum' => 0];
cetam_hub_add_module($hub, 'forum', 'cetam-hub-avisos', 'Comunicados da equipe', 0,
    ['type' => 'news', 'intro' => '<p>Comunicados da administração para a equipe de tutoria.</p>'] + $forumfields);
$folder = cetam_hub_add_module($hub, 'folder', 'cetam-hub-guias', 'Guias de apoio à tutoria', 0, [
    'display' => 0, 'showexpanded' => 1, 'showdownloadfolder' => 1, 'files' => 0,
    'intro' => '<p>Guias de uso do piloto. A equipe pode adicionar outros materiais em Configurações.</p>',
]);
$guides = [
    '01-Guia-de-tutoria.html' => '<h1>Guia de tutoria no piloto</h1><p>Leia a apresentação e o cronograma de cada turma. Confira se os materiais e atividades estão disponíveis para os estudantes.</p>'
        . '<h2>Rotina de acompanhamento</h2><ol><li>Consulte os avisos e os fóruns da equipe.</li><li>Acompanhe as entregas e as dúvidas nas salas em que atua.</li>'
        . '<li>Use o BI para identificar quem ainda não iniciou ou precisa de orientação.</li><li>Confira notas e devolutivas antes do fechamento do curso.</li></ol>',
    '02-Conclusao-certificados-e-IA.html' => '<h1>Conclusão, certificados e assistente de estudos</h1>'
        . '<h2>Conclusão e notas</h2><p>Verifique os critérios configurados em cada atividade e no curso. Testes em pré-visualização não geram notas de estudante.</p>'
        . '<h2>Certificados</h2><p>Confira as condições de emissão do Simple Certificate. Os PDFs emitidos ficam disponíveis no painel do estudante.</p>'
        . '<h2>Assistente de estudos</h2><p>Cadastre os materiais em Fontes do assistente, confira a extração e use a prévia de busca. As orientações pedagógicas podem ser ajustadas por curso.</p>'
        . '<p>Ao copiar o curso, inclua o recurso Tutor de estudos (IA) no backup para levar as fontes e as configurações.</p>',
];
$storage = get_file_storage();
$contextid = context_module::instance($folder->id)->id;
foreach ($guides as $filename => $content) {
    if (!$storage->file_exists($contextid, 'mod_folder', 'content', 0, '/', $filename)) {
        $storage->create_file_from_string(['contextid' => $contextid, 'component' => 'mod_folder', 'filearea' => 'content',
            'itemid' => 0, 'filepath' => '/', 'filename' => $filename, 'mimetype' => 'text/html'],
            '<!doctype html><html lang="pt-BR"><meta charset="utf-8"><title>Guia de apoio à tutoria</title><body>' . $content . '</body></html>');
    }
}
foreach ([
    ['BI Acadêmico', '/local/cetambi/dashboard.php', 'bi'],
    ['Biblioteca', '/local/cetam-biblioteca.php', 'biblioteca'],
    ['Orientações Gerais da EaD', '/local/cetam-orientacoes.php', 'orientacoes'],
    ['Agenda da equipe', '/calendar/view.php?view=month&course=' . $hub->id, 'agenda'],
] as [$name, $path, $key]) {
    cetam_hub_add_module($hub, 'url', 'cetam-hub-' . $key, $name, 2,
        ['externalurl' => (new moodle_url($path))->out(false), 'display' => 0, 'displayoptions' => serialize([]), 'parameters' => serialize([])]);
}
$courses = $DB->get_records_select('course', 'id <> :site AND id <> :hub', ['site' => SITEID, 'hub' => $hub->id], 'id');
foreach ($courses as $course) {
    $groupid = $DB->get_field('groups', 'id', ['courseid' => $hub->id, 'idnumber' => 'cetam-tutoria-' . $course->id]);
    if (!$groupid) {
        $groupid = groups_create_group((object) ['courseid' => $hub->id, 'name' => $course->shortname,
            'idnumber' => 'cetam-tutoria-' . $course->id, 'description' => 'Tutoria de ' . $course->fullname]);
    }
    $groupingid = $DB->get_field('groupings', 'id', ['courseid' => $hub->id, 'idnumber' => 'cetam-tutoria-' . $course->id]);
    if (!$groupingid) {
        $groupingid = groups_create_grouping((object) ['courseid' => $hub->id, 'name' => $course->shortname,
            'idnumber' => 'cetam-tutoria-' . $course->id]);
    }
    groups_assign_grouping($groupingid, $groupid);
    $availability = json_encode(['op' => '&', 'c' => [['type' => 'group', 'id' => (int) $groupid]], 'showc' => [true]]);
    cetam_hub_add_module($hub, 'forum', 'cetam-hub-turma-' . $course->id,
        $course->fullname . ' · ' . $course->shortname, 1,
        ['availability' => $availability, 'groupingid' => $groupingid,
            'intro' => '<p>Discussões e orientações da equipe que acompanha este curso.</p>'] + $forumfields);
    foreach (get_enrolled_users(context_course::instance($course->id), 'moodle/grade:viewall', 0, 'u.id', null, 0, 0, true) as $tutor) {
        if (!has_capability('moodle/course:update', context_system::instance(), $tutor->id)) {
            if (!$DB->record_exists('user_enrolments', ['enrolid' => $enrolinstance->id, 'userid' => $tutor->id])) {
                $manual->enrol_user($enrolinstance, $tutor->id, $role->id);
            }
            groups_add_member($groupid, $tutor->id);
        }
    }
}
rebuild_course_cache($hub->id, true);
echo 'Espaço Tutor configurado no curso ' . $hub->id . ".\n";
