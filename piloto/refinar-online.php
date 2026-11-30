<?php
define('CLI_SCRIPT', true);
require '/var/www/html/config.php';
require_once $CFG->libdir . '/gradelib.php';
require_once $CFG->dirroot . '/my/lib.php';
\core\session\manager::set_user(get_admin());

foreach (['auth_instructions', 'additionalhtmlhead', 'additionalhtmltopofbody', 'additionalhtmlfooter', 'custommenuitems'] as $name) {
    $value = (string) get_config('core', $name);
    if (str_contains($value, 'http://localhost:8080')) {
        set_config($name, str_replace('http://localhost:8080', '', $value));
    }
}
foreach (['supportpage', 'forgottenpasswordurl'] as $name) {
    $value = (string) get_config('core', $name);
    if (str_contains($value, 'http://localhost:8080')) {
        set_config($name, str_replace('http://localhost:8080', $CFG->wwwroot, $value));
    }
}

// Align the gradebook with the already-defined grade completion criterion.
$transaction = $DB->start_delegated_transaction();
foreach ($DB->get_records_select('course_completion_criteria', 'criteriatype = 6 AND gradepass > 0') as $criterion) {
    $item = grade_item::fetch(['courseid' => $criterion->course, 'itemtype' => 'course']);
    if ($item && (float) $item->gradepass === 0.0 && $criterion->gradepass <= $item->grademax) {
        $item->gradepass = (float) $criterion->gradepass;
        $item->update('cetam-refino');
        grade_regrade_final_grades($criterion->course);
        echo 'Nota mínima alinhada ao critério existente: curso ' . $criterion->course . ".\n";
    }
}

// The owner confirmed that only the four unit assessments count in Basic Computing.
$basic = $DB->get_record('course', ['shortname' => 'INFO-BASICA']);
if ($basic) {
    $category = grade_category::fetch_course_category($basic->id);
    if ((int) $category->aggregation !== GRADE_AGGREGATE_SUM) {
        throw new RuntimeException('A agregação de Informática Básica precisa ser revisada antes de mudar os pesos.');
    }
    $practice = grade_item::fetch(['courseid' => $basic->id, 'itemtype' => 'mod', 'itemmodule' => 'quiz',
        'itemname' => 'Questionário — Arquivos e pastas']);
    if ($practice && (!(int) $practice->weightoverride || (float) $practice->aggregationcoef2 !== 0.0)) {
        $practice->weightoverride = 1;
        $practice->aggregationcoef2 = 0;
        $practice->iteminfo = 'Exercício de prática: não compõe a nota final do curso.';
        $practice->update('cetam-refino');
    }
    grade_item::fetch_course_item($basic->id)->force_regrading();
    grade_regrade_final_grades($basic->id);
    $item = grade_item::fetch(['courseid' => $basic->id, 'itemtype' => 'course']);
    if (abs($item->grademax - 40) > 0.001) {
        throw new RuntimeException('O total de Informática Básica não corresponde às quatro avaliações de 10 pontos.');
    }
    $item->gradepass = 24;
    $item->update('cetam-refino');
    grade_regrade_final_grades($basic->id);
    echo "Informática Básica: quatro avaliações, total 40, mínimo 24 (60%).\n";
}
$transaction->allow_commit();

// Moodle uses my-index internally for both dashboard and My courses.
$page = my_get_page(null, MY_PAGE_PUBLIC, MY_PAGE_COURSES);
$system = context_system::instance();
if ($page && !$DB->record_exists('block_instances', ['blockname' => 'calendar_month',
        'parentcontextid' => $system->id, 'pagetypepattern' => 'my-index', 'subpagepattern' => $page->id,
        'defaultregion' => 'content'])) {
    $blockpage = new moodle_page();
    $blockpage->set_context($system);
    $blockpage->set_url('/my/courses.php');
    $blockpage->set_pagelayout('mycourses');
    $blockpage->set_pagetype('my-index');
    $blockpage->set_subpage($page->id);
    $blockpage->blocks->add_region('content');
    $blockpage->blocks->add_block('calendar_month', 'content', 2, false, 'my-index', $page->id);
}
set_config('scss', file_get_contents(__DIR__ . '/visual.scss') . "\n" . file_get_contents(__DIR__ . '/login.scss')
    . "\n" . file_get_contents(__DIR__ . '/refino.scss'), 'theme_boost');
purge_all_caches();
echo "Logo, notas, Meus cursos e tema atualizados.\n";
