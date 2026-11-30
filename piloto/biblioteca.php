<?php
require '/var/www/html/config.php';
require_login();
$search = core_text::substr(trim(optional_param('q', '', PARAM_TEXT)), 0, 150);
$courseid = optional_param('course', 0, PARAM_INT);
$scope = optional_param('scope', 'materials', PARAM_ALPHA);
$page = max(0, optional_param('page', 0, PARAM_INT));
if (!in_array($scope, ['all', 'public', 'materials'], true)) {
    throw new invalid_parameter_exception('Filtro inválido');
}
if ($scope === 'public') {
    $courseid = 0;
}
$courses = enrol_get_users_courses($USER->id, true, 'id,fullname,shortname,visible', 'fullname ASC');
$managed = get_user_capability_course('moodle/course:update', $USER->id, true, 'fullname,shortname,visible', 'fullname ASC');
foreach ($managed ?: [] as $course) {
    $courses[$course->id] = $course;
}
unset($courses[SITEID]);
$courses = array_filter($courses, static fn($c) => $c->visible
    || has_capability('moodle/course:viewhiddencourses', context_course::instance($c->id)));
if ($courseid && !isset($courses[$courseid])) {
    throw new invalid_parameter_exception('Curso indisponível');
}
$matches = static fn(string $text) => $search === '' || str_contains(core_text::strtolower($text), core_text::strtolower($search));
$catalogue = require '/opt/cetam-piloto/biblioteca-acervos.php';
$catalogue = array_filter($catalogue, static fn($entry) => $matches($entry[0] . ' ' . $entry[1]));
$materials = [];
if ($scope !== 'public') {
    $capabilities = ['resource' => 'mod/resource:view', 'folder' => 'mod/folder:view', 'book' => 'mod/book:read'];
    foreach ($courses as $course) {
        if ($courseid && $course->id != $courseid) {
            continue;
        }
        foreach (get_fast_modinfo($course->id)->get_cms() as $cm) {
            if (!$cm->uservisible || !$cm->url || !isset($capabilities[$cm->modname])
                    || !has_capability($capabilities[$cm->modname], context_module::instance($cm->id))) {
                continue;
            }
            if (!$matches($cm->name . ' ' . $course->fullname . ' ' . $course->shortname)) {
                continue;
            }
            $type = ['resource' => 'Arquivo', 'folder' => 'Pasta de materiais', 'book' => 'Livro digital'][$cm->modname];
            if ($cm->modname === 'resource') {
                $files = get_file_storage()->get_area_files(context_module::instance($cm->id)->id, 'mod_resource', 'content', 0,
                    'sortorder DESC, id ASC', false);
                $file = reset($files);
                if ($file && strtolower(pathinfo($file->get_filename(), PATHINFO_EXTENSION)) === 'pdf') {
                    $type = 'PDF';
                }
            }
            $materials[] = ['name' => $cm->name, 'url' => $cm->url, 'course' => $course, 'type' => $type];
        }
    }
}
$PAGE->set_context(context_system::instance());
$PAGE->set_url('/local/cetam-biblioteca.php', ['q' => $search, 'course' => $courseid, 'scope' => $scope]);
$PAGE->set_pagelayout('standard');
$PAGE->set_title('Biblioteca');
$PAGE->set_heading('Biblioteca');
$PAGE->add_body_class('cetam-service-page');
$PAGE->requires->css(new moodle_url('/cetam-assets/servicos.css?v=2'));
echo $OUTPUT->header();
echo html_writer::start_div('cetam-service');
echo html_writer::div(html_writer::span(html_writer::span('', 'fa fa-book', ['aria-hidden' => 'true']), 'cetam-service-hero-icon')
    . html_writer::div(html_writer::span('ACERVOS E MATERIAIS DE ESTUDO', 'cetam-service-eyebrow')
    . $OUTPUT->heading('Leitura e pesquisa em um só lugar', 2)
    . html_writer::tag('p', 'Encontre os materiais das suas salas ou explore acervos de instituições públicas.')
    . html_writer::tag('small', $scope === 'public' ? count($catalogue) . ' acervos neste recorte'
        : count($materials) . ' materiais disponíveis neste recorte')),
    'cetam-service-hero cetam-service-hero-with-icon');
echo html_writer::start_tag('nav', ['class' => 'cetam-library-tabs', 'aria-label' => 'Coleções da biblioteca']);
foreach (['materials' => 'Materiais dos meus cursos', 'public' => 'Acervos públicos', 'all' => 'Todos os materiais'] as $key => $label) {
    echo html_writer::link(new moodle_url('/local/cetam-biblioteca.php', ['scope' => $key, 'q' => $search,
        'course' => $key === 'public' ? 0 : $courseid]), $label, ['aria-current' => $scope === $key ? 'page' : null]);
}
echo html_writer::end_tag('nav');
echo html_writer::start_tag('form', ['method' => 'get', 'class' => 'cetam-library-filter']);
echo html_writer::div(html_writer::tag('label', 'Buscar na biblioteca', ['for' => 'library-search'])
    . html_writer::empty_tag('input', ['type' => 'search', 'name' => 'q', 'id' => 'library-search', 'value' => $search,
        'class' => 'form-control', 'placeholder' => 'Título, acervo ou curso']));
$options = [0 => 'Todos os cursos disponíveis'];
foreach ($courses as $course) {
    $options[$course->id] = $course->fullname . ' · ' . $course->shortname;
}
echo html_writer::div(html_writer::tag('label', 'Curso', ['for' => 'library-course'])
    . html_writer::select($options, 'course', $courseid, false, ['id' => 'library-course', 'class' => 'form-select',
        'disabled' => $scope === 'public' ? true : null]));
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'scope', 'value' => $scope]);
echo html_writer::tag('button', 'Buscar', ['type' => 'submit', 'class' => 'btn btn-primary']);
echo html_writer::link(new moodle_url('/local/cetam-biblioteca.php'), 'Limpar filtros', ['class' => 'btn btn-link']);
echo html_writer::end_tag('form');
if ($scope !== 'public') {
    echo html_writer::start_tag('section', ['class' => 'cetam-service-section']);
    echo $OUTPUT->heading('Materiais dos seus cursos (' . count($materials) . ')', 2);
    echo html_writer::start_div('cetam-service-grid');
    $page = min($page, max(0, (int) ceil(count($materials) / 24) - 1));
    foreach (array_slice($materials, $page * 24, 24) as $item) {
        echo html_writer::start_tag('article', ['class' => 'cetam-service-card']);
        echo html_writer::span(s($item['type']), 'cetam-library-badge');
        echo $OUTPUT->heading(format_string($item['name']), 3);
        echo html_writer::tag('p', format_string($item['course']->fullname) . ' · ' . s($item['course']->shortname));
        echo html_writer::link($item['url'], 'Abrir material', ['class' => 'btn btn-primary']);
        echo html_writer::end_tag('article');
    }
    if (!$materials) {
        echo html_writer::tag('p', 'Nenhum material disponível corresponde aos filtros. Os materiais aparecem conforme sua matrícula e as condições de acesso da sala.');
    }
    echo html_writer::end_div();
    echo $OUTPUT->paging_bar(count($materials), $page, 24, $PAGE->url);
    echo html_writer::end_tag('section');
}
if ($scope !== 'materials' && !$courseid) {
    echo html_writer::start_tag('section', ['class' => 'cetam-service-section']);
    echo $OUTPUT->heading('Acervos públicos (' . count($catalogue) . ')', 2);
    echo html_writer::tag('p', 'Os acervos abrem em uma nova aba no site da instituição responsável.');
    echo html_writer::start_div('cetam-service-grid');
    foreach ($catalogue as [$name, $category, $url]) {
        echo html_writer::start_tag('article', ['class' => 'cetam-service-card']);
        echo html_writer::span(s($category), 'cetam-library-badge');
        echo $OUTPUT->heading(s($name), 3);
        echo html_writer::link($url, 'Abrir acervo', ['class' => 'btn btn-outline-primary', 'target' => '_blank',
            'rel' => 'noopener noreferrer', 'aria-label' => 'Abrir ' . $name . ' em nova aba']);
        echo html_writer::end_tag('article');
    }
    if (!$catalogue) {
        echo html_writer::tag('p', 'Nenhum acervo corresponde à busca.');
    }
    echo html_writer::end_div();
    echo html_writer::end_tag('section');
}
echo html_writer::end_div();
echo $OUTPUT->footer();
