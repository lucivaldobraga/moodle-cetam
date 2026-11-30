<?php
require '/var/www/html/config.php';
require_login();
$courseid = (int) get_config('local_cetamservices', 'tutorcourse');
$course = $courseid ? get_course($courseid) : null;
if ($course && can_access_course($course)) {
    redirect(new moodle_url('/course/view.php', ['id' => $courseid]));
}
$PAGE->set_context(context_system::instance());
$PAGE->set_url('/local/cetam-espaco-tutor.php');
$PAGE->set_pagelayout('standard');
$PAGE->set_title('Espaço Tutor');
$PAGE->set_heading('Espaço Tutor');
$PAGE->add_body_class('cetam-service-page');
$PAGE->requires->css(new moodle_url('/cetam-assets/servicos.css?v=1'));
echo $OUTPUT->header();
echo html_writer::start_div('cetam-service');
echo html_writer::div(
    html_writer::span('APOIO À EQUIPE DE TUTORIA', 'cetam-service-eyebrow')
    . $OUTPUT->heading('Um espaço para orientar, acompanhar e compartilhar', 2)
    . html_writer::tag('p', 'Esta área reúne orientações e fóruns de trabalho para a equipe de tutoria. O acesso é disponibilizado pela administração da plataforma.'),
    'cetam-service-hero');
echo html_writer::div(
    $OUTPUT->heading('Você faz parte da equipe?', 2)
    . html_writer::tag('p', 'Se o acesso ainda não foi liberado para sua conta, entre em contato com a secretaria e informe os cursos em que atua.')
    . html_writer::link(new moodle_url('/local/cetam-suporte.php'), 'Falar com a secretaria', ['class' => 'btn btn-primary']),
    'cetam-service-note');
echo html_writer::end_div();
echo $OUTPUT->footer();
