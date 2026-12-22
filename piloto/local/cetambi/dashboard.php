<?php
require_once(__DIR__ . '/../../config.php');

use local_cetambi\report;
use local_cetambi\view;
use local_cetambi\tabs;
use local_cetambi\analytics;

require_login();
$allowed = report::allowed_courses();
$siteaccess = has_capability('local/cetambi:site', context_system::instance());
if (!$allowed && !$siteaccess) {
    throw new \moodle_exception('nopermissions', 'error', '', 'Visualizar BI Acadêmico');
}
$courseid = optional_param('course', 0, PARAM_INT);
$categoryid = optional_param('category', 0, PARAM_INT);
$period = optional_param('period', 30, PARAM_INT);
$inactive = optional_param('inactive', 14, PARAM_INT);
$enrolment = optional_param('enrolment', 'all', PARAM_ALPHA);
$cohortid = optional_param('cohort', 0, PARAM_INT);
$group = optional_param('group', 'all', PARAM_ALPHANUMEXT);
$search = core_text::substr(trim(optional_param('search', '', PARAM_TEXT)), 0, 150);
$page = max(0, optional_param('page', 0, PARAM_INT));
$export = optional_param('export', '', PARAM_ALPHA);
$tab = optional_param('tab', 'general', PARAM_ALPHA);
$coursestatus = optional_param('coursestatus', 'all', PARAM_ALPHA);
if (!isset(tabs::LABELS[$tab]) || !isset(tabs::STATUS[$coursestatus])) {
    throw new invalid_parameter_exception('Aba ou status indisponível');
}
if (in_array($tab, tabs::PRIVATE, true)) {
    require_capability('local/cetambi:site', context_system::instance());
    if ($export !== '') {
        throw new invalid_parameter_exception('A exportação acadêmica está disponível nas abas acadêmicas.');
    }
}
if (!in_array($period, [0, 7, 30, 90], true) || !in_array($inactive, [7, 14, 30], true)
        || !in_array($enrolment, ['all', 'active'], true) || !isset(report::GROUPS[$group])
        || !in_array($export, ['', 'students', 'courses'], true)) {
    throw new invalid_parameter_exception('Filtro inválido');
}
if ($courseid && !isset($allowed[$courseid])) {
    throw new \moodle_exception('nopermissions', 'error', '', 'Visualizar BI deste curso');
}
if ($courseid) {
    require_login(get_course($courseid));
}
$categories = $DB->get_records('course_categories', [], 'name', 'id,name,path');
$categoryoptions = [];
foreach ($allowed as $course) {
    $category = $categories[$course->category] ?? null;
    if ($category) {
        foreach (array_filter(explode('/', $category->path)) as $id) {
            if (isset($categories[$id])) {
                $categoryoptions[$id] = $categories[$id]->name;
            }
        }
    }
}
asort($categoryoptions);
if ($categoryid && !isset($categoryoptions[$categoryid])) {
    throw new invalid_parameter_exception('Categoria indisponível');
}
$selected = array_filter($allowed, static function($course) use ($courseid, $categoryid, $categories, $tab, $coursestatus) {
    return (!$courseid || $course->id == $courseid) && (!$categoryid
        || str_contains(($categories[$course->category]->path ?? '') . '/', '/' . $categoryid . '/'))
        && ($tab !== 'courses' || $coursestatus === 'all' || analytics::status($course) === $coursestatus);
});
$cohortoptions = [0 => 'Todos os grupos'];
$cohortcourse = [];
foreach ($tab === 'accesses' ? $selected : [] as $course) {
    foreach (groups_get_all_groups($course->id, 0, 0, 'g.id,g.name') as $cohort) {
        $cohortoptions[$cohort->id] = $cohort->name . ' · ' . $course->shortname;
        $cohortcourse[$cohort->id] = $course->id;
    }
}
$cohortmembers = [];
if (isset($cohortcourse[$cohortid])) {
    $selected = array_intersect_key($selected, [$cohortcourse[$cohortid] => true]);
    $cohortmembers = groups_get_members($cohortid, 'u.id');
} else {
    $cohortid = 0;
}
$params = ['cohort' => $cohortid, 'course' => $courseid, 'category' => $categoryid, 'period' => $period,
    'inactive' => $inactive, 'enrolment' => $enrolment, 'group' => $group, 'search' => $search,
    'tab' => $tab, 'coursestatus' => $coursestatus];
$filters = compact('period', 'inactive', 'enrolment');
$PAGE->set_url('/local/portal/dashboard.php', $params);
$PAGE->set_context($courseid ? context_course::instance($courseid) : context_system::instance());
$PAGE->set_pagelayout('standard');
$PAGE->set_title('BI Acadêmico');
$PAGE->set_heading('BI Acadêmico');
$PAGE->add_body_class('cetam-bi-page');
$PAGE->requires->css(new moodle_url('/local/portal/styles.css', ['v' => 2026113001]));

$csv = null;
if ($export) {
    require_sesskey();
    foreach ($selected as $course) {
        require_capability('local/cetambi:export', context_course::instance($course->id));
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="bi-academico-' . $export . '-' . date('Ymd') . '.csv"');
    header('Cache-Control: no-store');
    $csv = fopen('php://output', 'w');
    fwrite($csv, "\xEF\xBB\xBF");
}
$writecsv = static function(array $cells) use ($csv): void {
    $cells = array_map(static function($cell) {
        $value = str_replace("\0", '', (string) $cell);
        return preg_match('/^\s*[=+@-]/u', $value) ? "'" . $value : $value;
    }, $cells);
    fputcsv($csv, $cells, ';', '"', '');
};
if ($export === 'students') {
    $writecsv(['Curso', 'Código do curso', 'Categoria', 'ID do estudante', 'Estudante', 'E-mail', 'Grupos', 'Situação acadêmica',
        'Último acesso', 'Participações', 'Curso concluído', 'Certificado emitido', 'Nota', 'Nota mínima',
        'Nunca acessou', 'Fez atividades sem concluir', 'Concluiu sem certificado', 'Acessou sem atividades', 'Sem acesso recente']);
}
$summaries = [];
$students = [];
$matches = 0;
$total = report::empty_summary((object) ['id' => 0]);
foreach (in_array($tab, tabs::PRIVATE, true) ? [] : $selected as $course) {
    $summary = report::empty_summary($course);
    $coursegroups = $export === 'students' ? report::group_names_by_student((int) $course->id) : [];
    foreach (report::rows($course, $filters) as $row) {
        if (($cohortid && !isset($cohortmembers[$row->id]))
                || ($tab === 'accesses' && !report::matches($row, 'all', $search))) {
            continue;
        }
        report::accumulate($summary, $row);
        report::accumulate($total, $row);
        if (!report::matches($row, $group, $search)) {
            continue;
        }
        if ($export === 'students') {
            $writecsv([$course->fullname, $course->shortname, $categories[$course->category]->name ?? '', $row->id,
                fullname($row), $row->email, implode(' | ', $coursegroups[$row->id] ?? ['Sem grupo']), $row->status, $row->lastaccess ? userdate($row->lastaccess, '%Y-%m-%d %H:%M') : '',
                (int) $row->participations, $row->completed ? 'Sim' : 'Não', $row->certificate ? 'Sim' : 'Não',
                $row->gradevalid ? $row->finalgrade : '', $row->gradepass ?? '',
                $row->groups['never'] ? 'Sim' : 'Não', $row->groups['participated_incomplete'] ? 'Sim' : 'Não',
                $row->groups['completed_no_certificate'] ? 'Sim' : 'Não', $row->groups['access_no_activity'] ? 'Sim' : 'Não',
                $row->groups['inactive'] ? 'Sim' : 'Não']);
        } elseif ($matches >= $page * 50 && count($students) < 50) {
            $students[] = $row;
        }
        $matches++;
    }
    $summaries[] = $summary;
}
if ($export === 'courses') {
    $writecsv(['Curso', 'Código', 'Categoria', 'Status', 'Início', 'Término', 'Matrículas', 'Já acessaram', 'Acessaram no período', 'Nunca acessaram',
        'Reprovados', 'Fizeram atividades sem concluir', 'Concluíram sem certificado', 'Acessaram sem atividades',
        'Aprovados', 'Concluíram', 'Sem acesso recente']);
    foreach ($summaries as $s) {
        $c = $s['course'];
        $writecsv([$c->fullname, $c->shortname, $categories[$c->category]->name ?? '', tabs::STATUS[analytics::status($c)],
            $c->startdate ? userdate($c->startdate, '%Y-%m-%d') : '', $c->enddate ? userdate($c->enddate, '%Y-%m-%d') : '', $s['total'], $s['accessed'],
            $s['currentperiod'], $s['never'], $s['failed'], $s['participated_incomplete'], $s['completed_no_certificate'],
            $s['access_no_activity'], $s['approved'], $s['completed'], $s['inactive']]);
    }
}
if ($csv) {
    fclose($csv);
    exit;
}

echo $OUTPUT->header();
echo html_writer::start_div('cetam-bi');

echo html_writer::tag('p','Acompanhe os indicadores acadêmicos e os serviços da plataforma.',['class'=>'portal-page-description']);
echo tabs::navigation($tab, $params, $siteaccess);
if (!in_array($tab, ['security', 'passwords','operations'], true)) {
echo html_writer::start_tag('details', ['class' => 'cetam-bi-filter-panel']);
$filterlabel = ($courseid ? 'Curso selecionado' : 'Todos os cursos')
    . ($categoryid ? ' · Categoria selecionada' : '')
     . ($cohortid ? ' · ' . $cohortoptions[$cohortid] : '')
    . ($group !== 'all' ? ' · ' . report::GROUPS[$group] : '')
    . ($search !== '' ? ' · Busca aplicada' : '');
if ($tab === 'devices') {
    $filterlabel = $period ? 'Últimos ' . $period . ' dias · toda a plataforma' : 'Todo o histórico disponível · toda a plataforma';
}
echo html_writer::tag('summary', html_writer::tag('strong', 'Filtros')
    . html_writer::tag('span', s($filterlabel)));
echo html_writer::start_tag('form', ['method' => 'get', 'action' => $PAGE->url->out_omit_querystring(), 'class' => 'cetam-bi-filters']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'tab', 'value' => $tab]);
$courseoptions = [0 => 'Todos os cursos'];
foreach ($allowed as $course) {
    $courseoptions[$course->id] = $course->fullname . ' · ' . $course->shortname;
}
foreach ([
    'category' => ['Categoria', [0 => 'Todas as categorias'] + $categoryoptions, $categoryid],
    'course' => ['Curso', $courseoptions, $courseid],
    'period' => ['Acessos registrados', [7 => 'Últimos 7 dias', 30 => 'Últimos 30 dias', 90 => 'Últimos 90 dias', 0 => 'Todo o histórico disponível'], $period],
    'inactive' => ['Sem acesso há', [7 => '7 dias', 14 => '14 dias', 30 => '30 dias'], $inactive],
    'enrolment' => ['Matrículas', ['all' => 'Todas, inclusive encerradas', 'active' => 'Somente ativas'], $enrolment],
    'cohort' => ['Grupo do curso', $cohortoptions, $cohortid],
    'group' => ['Situação do estudante', report::GROUPS, $group],
] as $name => [$label, $options, $value]) {
    if (($tab === 'devices' && $name !== 'period') || (in_array($name, ['group', 'cohort'], true) && $tab !== 'accesses')
            || ($name === 'inactive' && !in_array($tab, ['accesses', 'engagement'], true))) {
        continue;
    }
    if ($tab === 'devices' && $name === 'period') {
        $label = 'Período de navegação';
    }
    echo html_writer::start_div('cetam-bi-filter');
    echo html_writer::tag('label', $label, ['for' => 'bi-' . $name]);
    echo html_writer::select($options, $name, $value, false, ['id' => 'bi-' . $name, 'class' => 'form-select']);
    echo html_writer::end_div();
}
if ($tab === 'accesses') {
echo html_writer::div(html_writer::tag('label', 'Buscar estudante', ['for' => 'bi-search'])
    . html_writer::empty_tag('input', ['type' => 'search', 'name' => 'search', 'id' => 'bi-search', 'value' => $search,
        'class' => 'form-control', 'placeholder' => 'Nome ou e-mail']), 'cetam-bi-filter');
}
if ($tab === 'courses') {
    echo html_writer::div(html_writer::tag('label', 'Status do curso', ['for' => 'bi-coursestatus'])
        . html_writer::select(tabs::STATUS, 'coursestatus', $coursestatus, false,
            ['id' => 'bi-coursestatus', 'class' => 'form-select']), 'cetam-bi-filter');
}
echo html_writer::tag('button', 'Aplicar filtros', ['type' => 'submit', 'class' => 'btn btn-primary']);
echo html_writer::link(new moodle_url('/local/portal/dashboard.php', ['tab' => $tab]), 'Limpar filtros', ['class' => 'btn btn-link']);
echo html_writer::end_tag('form');
echo html_writer::end_tag('details');
}
$modelslink = '';
if ($tab === 'accesses') {
    $modelkey = isset(\local_cetambi\email_templates::DEFAULTS[$group]) ? $group : 'never';
    $modelslink = html_writer::link(new moodle_url('/local/portal/modelos.php',
        ['course' => $courseid, 'group' => $modelkey]),
        html_writer::span('', 'fa fa-envelope-o', ['aria-hidden' => 'true']) . ' Modelos de e-mail',
        ['class' => 'btn btn-outline-primary']);
}
$exportallowed = !array_filter($selected, static fn($c) => !has_capability('local/cetambi:export', context_course::instance($c->id)));
if ($selected && $exportallowed && !in_array($tab, tabs::PRIVATE, true)) {
    echo html_writer::div(
        html_writer::link(new moodle_url($PAGE->url, ['export' => 'students', 'sesskey' => sesskey()]),
            'Exportar estudantes · CSV', ['class' => 'btn btn-outline-primary'])
        . html_writer::link(new moodle_url($PAGE->url, ['export' => 'courses', 'sesskey' => sesskey()]),
            'Exportar resumo por curso · CSV', ['class' => 'btn btn-outline-primary']) . $modelslink, 'cetam-bi-exports');
}
if ($modelslink && (!$selected || !$exportallowed)) {
    echo html_writer::div($modelslink, 'cetam-bi-exports');
}
if ($tab === 'accesses') {
echo view::metrics($total, $params);
echo html_writer::tag('p', 'Os indicadores podem se sobrepor. Cada matrícula em um curso é contada separadamente. '
    . 'Os indicadores mostram a situação atual dos cursos selecionados; o período filtra os acessos.', ['class' => 'small text-body-secondary']);

echo html_writer::start_tag('section', ['class' => 'cetam-bi-section']);
echo $OUTPUT->heading('Onde a equipe pode agir', 2);
$actions = [
    'never' => ['Acolhimento inicial', 'Confirme as orientações de acesso e priorize contato com quem ainda não entrou.'],
    'access_no_activity' => ['Orientar a primeira participação', 'Verifique dificuldades para iniciar e indique uma primeira atividade.'],
    'participated_incomplete' => ['Retomar o percurso', 'Confira atividades pendentes e os critérios de conclusão do curso.'],
    'completed_no_certificate' => ['Conferir emissão de certificados', 'Revise a atividade de certificado e suas condições de liberação.'],
    'failed' => ['Planejar recuperação', 'Revise as notas e as possibilidades de recuperação com a equipe do curso.'],
    'inactive' => ['Reengajar estudantes', 'Consulte o último acesso antes de planejar o acompanhamento. A ausência de acesso é um sinal, sem confirmar evasão.'],
    'belowpass' => ['Intervir antes do encerramento', 'Estes estudantes têm nota abaixo da mínima e o curso ainda está em andamento.'],
];
echo html_writer::start_div('cetam-bi-actions');
foreach ($actions as $key => [$label, $text]) {
    if (!$total[$key]) {
        continue;
    }
    echo html_writer::div($OUTPUT->heading($label . ' · ' . $total[$key], 3)
        . html_writer::tag('p', $text)
        . html_writer::link(new moodle_url($PAGE->url, ['group' => $key, 'page' => 0], 'bi-estudantes'), 'Ver estudantes'),
        'cetam-bi-action');
}
if (!$total['total']) {
    echo html_writer::tag('p', 'Nenhuma matrícula de estudante encontrada nos cursos e categorias selecionados.');
} elseif (!array_sum(array_intersect_key($total, $actions))) {
    echo html_writer::tag('p', 'Nenhum dos sinais de acompanhamento definidos foi encontrado para este recorte.');
}
echo html_writer::end_div();
if ($period) {
    echo html_writer::tag('p', 'Acessaram nos últimos ' . $period . ' dias: ' . $total['currentperiod']
        . ' matrículas. Nos ' . $period . ' dias anteriores: ' . $total['previousperiod']
        . '. Comparação baseada nos registros de acesso disponíveis.', ['class' => 'cetam-bi-trend']);
}
if ($total['unclassified'] || $total['needsupdate']) {
    echo $OUTPUT->notification($total['unclassified'] . ' matrículas estão em cursos sem nota mínima de aprovação configurada. '
        . $total['needsupdate'] . ' aguardam recálculo do total de notas. Confira o livro de notas para classificar os resultados.', 'warning', false);
}
echo html_writer::end_tag('section');

echo html_writer::start_tag('section', ['class' => 'cetam-bi-section']);
echo $OUTPUT->heading('Comparar cursos', 2);
$table = new html_table();
$table->attributes['class'] = 'generaltable cetam-bi-table';
$table->head = ['Curso', 'Matrículas', 'Já acessaram', 'Nunca acessaram', 'Acessaram sem atividades', 'Fizeram atividades sem concluir',
    'Concluíram sem certificado', 'Aprovados', 'Reprovados', 'Concluíram'];
foreach ($summaries as $s) {
    $table->data[] = [html_writer::link(new moodle_url($PAGE->url, ['course' => $s['course']->id, 'page' => 0]),
        format_string($s['course']->fullname) . html_writer::tag('small', s($s['course']->shortname))),
        $s['total'], $s['accessed'], $s['never'], $s['access_no_activity'], $s['participated_incomplete'], $s['completed_no_certificate'],
        $s['approved'], $s['failed'], $s['completed']];
}
echo html_writer::div(html_writer::table($table), 'cetam-bi-table-scroll', ['tabindex' => 0, 'aria-label' => 'Comparação entre cursos']);
echo html_writer::end_tag('section');
echo html_writer::start_tag('details', ['id' => 'bi-estudantes', 'class' => 'cetam-bi-section cetam-bi-students',
    'open' => $cohortid || $group !== 'all' || $search !== '' || $page > 0 ? true : null]);
echo html_writer::tag('summary', html_writer::tag('span', $group === 'all' ? 'Estudantes' : 'Estudantes · ' . s(report::GROUPS[$group]))
    . html_writer::span((string) $matches, 'cetam-bi-result-count'));
echo html_writer::start_div('cetam-bi-students-body');
echo $students ? view::student_table($students) : html_writer::tag('p', 'Nenhum estudante corresponde aos filtros.');
echo $OUTPUT->paging_bar($matches, $page, 50, $PAGE->url);
echo html_writer::end_div();
echo html_writer::end_tag('details');
echo html_writer::start_tag('details', ['class' => 'cetam-bi-definitions']);
echo html_writer::tag('summary', 'Como os indicadores são calculados');
echo html_writer::tag('p', 'A população inclui matrículas com a permissão de participar dos relatórios de conclusão, padrão para estudantes. '
    . 'Contas excluídas, suspensas e administradores do site ficam fora do cálculo. O filtro de matrículas permite incluir encerradas.');
echo html_writer::tag('p', 'Acesso considera o último acesso do Moodle, os logs do curso e participações datadas. Nunca acessou significa ausência desses registros. '
    . 'Se os logs foram removidos, o histórico pode ficar incompleto.');
echo html_writer::tag('p', 'Participação considera questionários enviados sem pré-visualização, tarefas entregues, posts em fórum, '
    . 'respostas identificadas em Feedback, tentativas de Lição, H5P concluído, respostas a Escolha, registros em Base de dados e SCORM com estado concluído, aprovado ou reprovado. '
    . 'Abertura de páginas, vídeos e início de tentativa sem envio não contam como participação neste indicador.');
echo html_writer::tag('p', 'Conclusão usa o registro oficial de conclusão do curso. Aprovação e reprovação exigem nota válida no Total do curso, '
    . 'nota mínima maior que zero e curso encerrado pela data final ou com conclusão registrada. Durante o curso, nota baixa é sinal de acompanhamento. '
    . 'A média e o progresso parcial não determinam reprovação.');
echo html_writer::tag('p', 'Certificado emitido exige registro ativo e PDF disponível no Simple Certificate. Esse indicador não comprova download pelo aluno. '
    . 'Um curso concluído sem atividade de certificado também aparece como pendência de emissão.');
echo html_writer::end_tag('details');
} else {
    echo tabs::render($tab, $selected, $summaries, $total, $params);
}
echo html_writer::end_div();
echo $OUTPUT->footer();
