<?php
require_once dirname(__DIR__, 3) . '/config.php';
$code = trim(optional_param('code', '', PARAM_RAW_TRIMMED));
$PAGE->set_context(context_system::instance());
$PAGE->set_url('/local/portal/validar-documento.php');
$PAGE->set_pagelayout('base');
$PAGE->set_title('Validar documento acadêmico');
$PAGE->set_heading('Validar documento acadêmico');
header('Cache-Control: private, no-store');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');
$result = null; $limited = false;
if ($code !== '') {
    $key = hash('sha256', 'document:' . getremoteaddr());
    $lock = \core\lock\lock_config::get_lock_factory('local_cetambi')->get_lock($key, 3);
    if (!$lock) { $limited = true; }
    else {
        try {
            $path = make_temp_directory('document-verification') . '/' . $key;
            $state = is_file($path) ? json_decode(file_get_contents($path), true) : null;
            if (!$state || time() - $state['start'] >= 60) { $state = ['start' => time(), 'count' => 0]; }
            $limited = ++$state['count'] > 30;
            file_put_contents($path, json_encode($state), LOCK_EX);
        } finally { $lock->release(); }
    }
    if (!$limited) { $result = \local_cetambi\document_registry::find($code); }
}
if ($limited) { http_response_code(429); }
echo $OUTPUT->header();
echo html_writer::start_div('portal-verification card p-4 mx-auto', ['style' => 'max-width:720px']);
echo html_writer::tag('p', 'Confira o registro de emissão pelo código impresso no documento.');
echo html_writer::start_tag('form', ['method' => 'get', 'action' => (new moodle_url('/local/portal/validar-documento.php'))->out(false)]);
echo html_writer::tag('label', 'Código de validação', ['for' => 'document-code', 'class' => 'form-label']);
echo html_writer::empty_tag('input', ['id' => 'document-code', 'name' => 'code', 'value' => $code,
    'maxlength' => 80, 'required' => 'required', 'class' => 'form-control mb-3', 'autocomplete' => 'off']);
echo html_writer::tag('button', 'Validar documento', ['type' => 'submit', 'class' => 'btn btn-primary']);
echo html_writer::end_tag('form');
if ($limited) { echo $OUTPUT->notification('Aguarde um minuto para realizar outra consulta.', 'warning'); }
elseif ($result) {
    $titles = ['historico' => 'Histórico escolar', 'matricula' => 'Declaração de matrícula', 'conclusao' => 'Declaração de conclusão'];
    echo html_writer::div('Emissão confirmada', 'alert alert-success mt-4', ['role' => 'status']);
    echo html_writer::start_tag('dl');
    foreach (['Documento' => $titles[$result['type']], 'Estudante' => $result['name'],
            'Curso(s)' => implode(', ', $result['courses']) ?: 'Cadastro acadêmico',
            'Emissão' => userdate($result['issued'], get_string('strftimedate', 'langconfig')),
            'Código' => implode('-', str_split($result['code'], 4))] as $label => $value) {
        echo html_writer::tag('dt', s($label)) . html_writer::tag('dd', s($value));
    }
    echo html_writer::end_tag('dl');
} elseif ($code !== '') {
    echo $OUTPUT->notification('Documento não encontrado no registro de emissão. Confira o código. Para documentos antigos, solicite uma nova emissão na Secretaria Digital.', 'warning');
}
echo html_writer::end_div();
echo $OUTPUT->footer();
