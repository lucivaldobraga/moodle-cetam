<?php
require_once __DIR__ . '/ferramentas-turma.php';
require_once $CFG->libdir . '/badgeslib.php';

$course = get_course(required_param('id', PARAM_INT));
require_login($course);
$context = context_course::instance($course->id);
require_capability('moodle/competency:coursecompetencymanage', $context);
require_capability('moodle/badges:viewbadges', $context);

$PAGE->set_url(new moodle_url('/local/cetambi/microcertificacoes.php', ['id' => $course->id]));
$PAGE->set_pagelayout('incourse');
$PAGE->set_title('Microcertificações');
$PAGE->set_heading('Microcertificações');
echo $OUTPUT->header();
if (empty($CFG->enablebadges) || empty($CFG->badges_allowcoursebadges) || !\core_competency\api::is_enabled()) {
    echo $OUTPUT->notification('Habilite competências e badges de curso na administração da plataforma.',
        \core\output\notification::NOTIFY_WARNING);
} else {
    $actions = [
        ['1. Definir a competência', 'Inclua no curso uma competência do referencial da escola.',
            new moodle_url('/admin/tool/lp/coursecompetencies.php', ['courseid' => $course->id]), 'Abrir competências'],
        ['2. Configurar a avaliação', 'Nas configurações da atividade, selecione a competência e use a regra de conclusão baseada em nota de aprovação. Configure a competência para ser concluída ao aprovar na atividade.',
            new moodle_url('/course/view.php', ['id' => $course->id]), 'Abrir atividades do curso'],
        ['3. Configurar a credencial', 'Crie um badge de curso com o critério de competência atingida e habilite o acesso após revisar o critério.',
            new moodle_url('/badges/index.php', ['id' => $course->id, 'type' => BADGE_TYPE_COURSE]), 'Gerenciar badges'],
    ];
    foreach ($actions as [$title, $description, $url, $label]) {
        echo html_writer::div($OUTPUT->heading($title, 2) . html_writer::tag('p', s($description))
            . html_writer::link($url, $label, ['class' => 'btn btn-outline-primary']), 'border rounded p-3 mb-3');
    }
}
echo $OUTPUT->footer();
