<?php
define('CLI_SCRIPT', true);
require '/var/www/html/config.php';
require_once $CFG->libdir . '/gradelib.php';
function assert_refino(bool $condition, string $message): void {
    if (!$condition) { throw new RuntimeException($message); }
    echo 'OK: ' . $message . "\n";
}
$basic = $DB->get_record('course', ['shortname' => 'INFO-BASICA'], '*', MUST_EXIST);
$item = grade_item::fetch_course_item($basic->id);
assert_refino(abs($item->grademax - 40) < .001 && abs($item->gradepass - 24) < .001,
    'Informática Básica: total 40, mínimo 24');
$practice = grade_item::fetch(['courseid' => $basic->id, 'itemtype' => 'mod', 'itemmodule' => 'quiz',
    'itemname' => 'Questionário — Arquivos e pastas']);
assert_refino($practice && $practice->weightoverride && (float) $practice->aggregationcoef2 === 0.0,
    'Questionário de prática fora do total');
$assessments = $DB->get_records_select('grade_items', 'courseid = ? AND itemmodule = ? AND id <> ?',
    [$basic->id, 'quiz', $practice->id]);
assert_refino(count($assessments) === 4, 'Quatro avaliações no curso básico');
foreach ($assessments as $assessment) {
    assert_refino(abs($assessment->grademax - 10) < .001 && abs($assessment->gradepass - 6) < .001
        && $assessment->aggregationcoef2 > 0, 'Avaliação ' . $assessment->id . ': máximo 10, mínimo 6, peso positivo');
}
foreach ([4, 19] as $courseid) {
    $item = grade_item::fetch_course_item($courseid);
    assert_refino(abs($item->gradepass - 60) < .001 && abs($item->grademax - 100) < .001,
        'Curso ' . $courseid . ': mínimo 60/100');
}
assert_refino(!$DB->record_exists_select('grade_items', 'courseid IN (2,4,19) AND needsupdate <> 0'),
    'Totais de notas recalculados');
assert_refino(!str_contains((string) get_config('core', 'auth_instructions'), 'localhost'),
    'Logo do login sem endereço local');
