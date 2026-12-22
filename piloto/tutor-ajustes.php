<?php
defined('MOODLE_INTERNAL') || die();
require_capability('moodle/course:manageactivities', $context);
$back = $PAGE->url;
$PAGE->set_url(new moodle_url($back, ['ajustes' => 1]));
$PAGE->set_title('Configurações do assistente');
$PAGE->requires->css(new moodle_url('/portal-assets/tutor.css?v=3'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_sesskey();
    $settings = [
        'enabled' => optional_param('ativo', 0, PARAM_BOOL),
        'instruction' => core_text::substr(trim(optional_param('orientacao', '', PARAM_TEXT)), 0, 2000),
        'fallback' => core_text::substr(trim(optional_param('mensagem', '', PARAM_TEXT)), 0, 500) ?: $settings['fallback'],
    ];
    set_config($settingskey, json_encode($settings, JSON_THROW_ON_ERROR), 'local_cetamtutor');
    redirect($PAGE->url, 'Configurações salvas.', null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo html_writer::start_div('cetam-tutor');
echo $OUTPUT->heading('Configurações do assistente', 2);
echo html_writer::tag('p', 'Estas opções se aplicam somente a este curso.');
echo html_writer::start_tag('form', ['method' => 'post', 'action' => $PAGE->url->out(false), 'class' => 'card cetam-tutor-card']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
$checkbox = ['type' => 'checkbox', 'name' => 'ativo', 'value' => '1', 'class' => 'form-check-input me-2'];
if ($settings['enabled']) {
    $checkbox['checked'] = 'checked';
}
echo html_writer::tag('label', html_writer::empty_tag('input', $checkbox) . 'Ativar o assistente neste curso',
    ['class' => 'mb-3 fw-semibold']);
foreach ([
    'orientacao' => ['Orientação pedagógica complementar', $settings['instruction'], 2000, 5],
    'mensagem' => ['Mensagem quando faltar conteúdo', $settings['fallback'], 500, 3],
] as $name => [$label, $value, $limit, $rows]) {
    echo html_writer::tag('label', $label, ['for' => $name, 'class' => 'fw-semibold mb-2']);
    echo html_writer::tag('textarea', s($value), [
        'name' => $name, 'id' => $name, 'maxlength' => $limit, 'rows' => $rows, 'class' => 'form-control mb-3',
    ]);
}
echo html_writer::div(html_writer::tag('button', 'Salvar mudanças', ['class' => 'btn btn-primary', 'type' => 'submit'])
    . html_writer::link($back, 'Voltar ao assistente', ['class' => 'btn btn-link']), 'd-flex flex-wrap gap-2');
echo html_writer::end_tag('form');
echo html_writer::end_div();
echo $OUTPUT->footer();
