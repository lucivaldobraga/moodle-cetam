<?php
require_once __DIR__ . '/../../config.php';

use local_cetambi\email_templates;
use local_cetambi\report;

require_login();
$allowed = report::allowed_courses();
if (!$allowed && !has_capability('local/cetambi:site', context_system::instance())) {
    throw new moodle_exception('nopermissions', 'error', '', 'Visualizar modelos do BI');
}
$key = optional_param('group', 'never', PARAM_ALPHANUMEXT);
$courseid = optional_param('course', 0, PARAM_INT);
$download = optional_param('download', '', PARAM_ALPHA);
$preview = optional_param('preview', false, PARAM_BOOL);
if (!isset(email_templates::DEFAULTS[$key]) || !in_array($download, ['', 'html', 'txt'], true)) {
    throw new invalid_parameter_exception('Modelo indisponível');
}
if ($courseid && !isset($allowed[$courseid])) {
    throw new moodle_exception('nopermissions', 'error', '', 'Visualizar modelos deste curso');
}
$course = $courseid ? $allowed[$courseid] : null;
if ($courseid) { require_login(get_course($courseid)); }
$message = email_templates::render($key, email_templates::variables($course));
if ($preview) {
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    echo $message['html'];
    exit;
}
if ($download) {
    require_sesskey();
    require_once $CFG->libdir . '/filelib.php';
    send_file($message[$download === 'html' ? 'html' : 'text'], 'cetam-' . $key . '.' . $download, 0, 0, true, true,
        $download === 'html' ? 'text/html; charset=utf-8' : 'text/plain; charset=utf-8');
}
$params = ['group' => $key, 'course' => $courseid];
$PAGE->set_context($courseid ? context_course::instance($courseid) : context_system::instance());
$PAGE->set_url('/local/cetambi/modelos.php', $params);
$PAGE->set_pagelayout('standard');
$PAGE->set_title('Modelos de e-mail');
$PAGE->set_heading('Modelos de e-mail');
$PAGE->add_body_class('cetam-bi-page');
$PAGE->requires->css(new moodle_url('/local/cetambi/styles.css', ['v' => 2026110604]));
echo $OUTPUT->header();
echo html_writer::start_div('cetam-email-models');
echo html_writer::link(new moodle_url('/local/cetambi/dashboard.php', ['tab' => 'accesses', 'course' => $courseid]),
    'Voltar ao BI Acadêmico', ['class' => 'btn btn-outline-primary mb-3']);
echo html_writer::start_tag('form', ['method' => 'get', 'class' => 'cetam-email-selectors']);
$options = array_map(static fn($template) => $template['label'], email_templates::DEFAULTS);
echo html_writer::div(html_writer::tag('label', 'Situação do estudante', ['for' => 'email-model'])
    . html_writer::select($options, 'group', $key, false, ['id' => 'email-model', 'class' => 'form-select']));
$courses = [0 => 'Curso de exemplo'];
foreach ($allowed as $item) { $courses[$item->id] = $item->fullname . ' · ' . $item->shortname; }
echo html_writer::div(html_writer::tag('label', 'Curso para pré-visualização', ['for' => 'email-course'])
    . html_writer::select($courses, 'course', $courseid, false, ['id' => 'email-course', 'class' => 'form-select']));
echo html_writer::tag('button', 'Visualizar', ['class' => 'btn btn-primary', 'type' => 'submit']);
echo html_writer::end_tag('form');
echo html_writer::start_div('cetam-email-workspace');
echo html_writer::start_tag('section', ['class' => 'cetam-email-copy']);
echo $OUTPUT->heading('Conteúdo do modelo', 2);
echo html_writer::tag('p', 'Assunto', ['class' => 'cetam-email-field-label']);
echo html_writer::tag('p', s($message['subject']), ['class' => 'cetam-email-subject']);
echo html_writer::tag('pre', s($message['text']), ['class' => 'cetam-email-text']);
echo html_writer::start_div('cetam-bi-exports');
foreach (['html' => 'Baixar HTML', 'txt' => 'Baixar texto'] as $format => $label) {
    echo html_writer::link(new moodle_url($PAGE->url, ['download' => $format, 'sesskey' => sesskey()]),
        $label, ['class' => 'btn btn-outline-primary']);
}
echo html_writer::end_div();
if (has_capability('moodle/site:config', context_system::instance())) {
    echo html_writer::link(new moodle_url('/admin/settings.php', ['section' => 'local_cetambi_emailtemplates']),
        'Editar modelos', ['class' => 'btn btn-primary']);
}
echo html_writer::tag('p', 'Os modelos podem ser personalizados pela administração do site. Esta tela não envia mensagens.',
    ['class' => 'small text-secondary mt-3']);
echo html_writer::end_tag('section');
echo html_writer::start_tag('section', ['class' => 'cetam-email-preview']);
echo $OUTPUT->heading('Pré-visualização', 2);
echo html_writer::link(new moodle_url($PAGE->url, ['preview' => 1]), 'Ampliar pré-visualização',
    ['class' => 'btn btn-outline-primary mb-3', 'target' => '_blank', 'rel' => 'noopener noreferrer']);
echo html_writer::tag('iframe', '', ['srcdoc' => $message['html'], 'sandbox' => '',
    'title' => 'Pré-visualização do e-mail de acompanhamento', 'class' => 'cetam-email-frame']);
echo html_writer::end_tag('section');
echo html_writer::end_div();
echo html_writer::end_div();
echo $OUTPUT->footer();
