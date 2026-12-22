<?php
require_once dirname(__DIR__, 3) . '/config.php';
require_once $CFG->libdir . '/formslib.php';
require_login();
if (isguestuser()) {
    throw new require_login_exception();
}

$staff = \local_cetambi\sector_access::allowed('secretaria');
$courseid = optional_param('id', 0, PARAM_INT);
$url = new moodle_url('/local/portal/requerimentos.php', $courseid ? ['id' => $courseid] : []);
$PAGE->set_url($url);
$PAGE->set_context(context_user::instance($USER->id));
$PAGE->set_title('Requerimentos acadêmicos');
$PAGE->set_heading('Secretaria · Requerimentos');
$PAGE->requires->css(\local_cetambi\assets::url('school-workflow.css'));

$courses = enrol_get_users_courses($USER->id, true);
$course = $courseid ? get_course($courseid) : null;
if ($course && !isset($courses[$courseid]) && !$staff) {
    throw new require_login_exception();
}

class portal_request_form extends moodleform {
    public function definition() {
        $m = $this->_form;
        $m->addElement('select', 'kind', 'Solicitação', \local_cetambi\school_requests::KINDS);
        $m->addElement('select', 'cmid', 'Aula ou avaliação', $this->_customdata['activities']);
        $m->addRule('cmid', 'Escolha uma atividade.', 'required');
        $m->addElement('static', 'kindhint', '', '<small class="text-body-secondary">Para <strong>Segunda chamada</strong>, selecione um item marcado como <strong>[Avaliação]</strong>. Para <strong>Abono de faltas</strong>, selecione a aula correspondente e anexe o comprovante.</small>');
        $m->addElement('textarea', 'reason', 'Justificativa', ['rows' => 5, 'placeholder' => 'Explique o motivo da solicitação e informe datas ou detalhes relevantes.']);
        $m->setType('reason', PARAM_TEXT);
        $m->addRule('reason', 'Informe a justificativa.', 'required');
        $m->addElement('filemanager', 'documents', 'Documentos comprobatórios', null, [
            'subdirs' => 0, 'maxfiles' => 3, 'maxbytes' => 5 * 1024 * 1024, 'accepted_types' => ['.pdf', '.png', '.jpg', '.jpeg'],
        ]);
        $m->addElement('hidden', 'requestnew', 1);
        $m->setType('requestnew', PARAM_BOOL);
        $this->add_action_buttons(false, 'Enviar à Secretaria');
    }
}

$form = null;
if ($course && isset($courses[$courseid])) {
    $activities = [];
    foreach (get_fast_modinfo($course)->get_cms() as $cm) {
        if ($cm->uservisible && $cm->url) {
            $prefix = $cm->modname === 'quiz' ? '[Avaliação] ' : '[Aula] ';
            $activities[$cm->id] = $prefix . format_string($cm->name);
        }
    }
    $form = new portal_request_form($url, ['activities' => $activities]);
}

$error = '';
try {
    if ($staff && data_submitted() && optional_param('review', 0, PARAM_INT)) {
        require_sesskey();
        $request = $DB->get_record('local_cetambi_requests', ['id' => required_param('review', PARAM_INT)], '*', MUST_EXIST);
        \local_cetambi\school_requests::review($request, required_param('decision', PARAM_ALPHA), required_param('reason', PARAM_TEXT), optional_param('days', 7, PARAM_INT));
        redirect($url, 'Pedido analisado.');
    }
    if ($form && ($data = $form->get_data())) {
        require_sesskey();
        $cm = get_fast_modinfo($course)->get_cm($data->cmid);
        if (!$cm->uservisible || !isset(\local_cetambi\school_requests::KINDS[$data->kind]) || ($data->kind === 'secondcall' && $cm->modname !== 'quiz')) {
            throw new invalid_parameter_exception('Para segunda chamada, selecione um questionário.');
        }
        if (core_text::strlen($data->reason) > 10000) {
            throw new invalid_parameter_exception('Reduza a justificativa.');
        }
        $new = (object)[
            'courseid' => $courseid,
            'cmid' => $cm->id,
            'userid' => $USER->id,
            'kind' => $data->kind,
            'status' => 'pending',
            'reason' => $data->reason,
            'timecreated' => time(),
            'timemodified' => time(),
        ];
        $new->id = $DB->insert_record('local_cetambi_requests', $new);
        file_save_draft_area_files($data->documents, context_user::instance($USER->id)->id, 'local_cetambi', 'school_requests', $new->id, [
            'subdirs' => 0, 'maxfiles' => 3, 'maxbytes' => 5 * 1024 * 1024,
        ]);
        redirect($url, 'Pedido enviado. Acompanhe a análise nesta página.');
    }
} catch (invalid_parameter_exception $e) {
    $error = $e->debuginfo ?: 'Confira o formulário.';
}

$where = $staff ? [] : ['userid' => $USER->id];
if ($courseid) {
    $where['courseid'] = $courseid;
}
$rows = $DB->get_records('local_cetambi_requests', $where, 'timecreated DESC', '*', 0, 100);
$statuses = ['pending' => 'Em análise', 'approved' => 'Deferido', 'rejected' => 'Indeferido'];
$counts = ['pending' => 0, 'approved' => 0, 'rejected' => 0];
foreach ($rows as $r) {
    if (isset($counts[$r->status])) {
        $counts[$r->status]++;
    }
}

echo $OUTPUT->header();
echo '<div class="portal-workspace">';
echo '<header class="school-page-hero">'
    . '<div class="school-page-hero-copy">'
    . '<span class="school-kicker">SECRETARIA DIGITAL · REQUERIMENTOS ACADÊMICOS</span>'
    . '<h2>Segunda chamada e abono de faltas</h2>'
    . '<p>' . ($staff
        ? 'Analise os pedidos de segunda chamada e abono de faltas enviados pelos estudantes. O deferimento aplica automaticamente a exceção na avaliação ou o abono na frequência.'
        : 'Solicite uma nova oportunidade de avaliação (segunda chamada) ou justifique ausências com documentos comprobatórios para análise da Secretaria.') . '</p>'
    . '</div>'
    . '<div class="school-hero-actions">'
    . html_writer::link(new moodle_url('/local/secretaria.php'), 'Voltar à Secretaria', ['class' => 'btn btn-outline-primary'])
    . '</div></header>';

if ($error) {
    echo $OUTPUT->notification(s($error), \core\output\notification::NOTIFY_ERROR);
}

echo '<section class="school-kpis">'
    . '<div class="school-kpi school-kpi--blue"><span>Total de pedidos</span><strong>' . count($rows) . '</strong><small>Histórico exibido</small></div>'
    . '<div class="school-kpi school-kpi--amber"><span>Em análise</span><strong>' . $counts['pending'] . '</strong><small>Aguardando parecer da Secretaria</small></div>'
    . '<div class="school-kpi school-kpi--green"><span>Deferidos</span><strong>' . $counts['approved'] . '</strong><small>Aplicados automaticamente</small></div>'
    . '<div class="school-kpi school-kpi--danger"><span>Indeferidos</span><strong>' . $counts['rejected'] . '</strong><small>Com parecer registrado</small></div>'
    . '</section>';

if ($courses) {
    echo '<section class="school-job"><h3>Nova solicitação</h3>'
        . '<form method="get" class="school-inline-picker"><label>Disciplina<select name="id" class="form-select"><option value="0">Selecione a disciplina</option>';
    foreach ($courses as $c) {
        echo '<option value="' . $c->id . '"' . ($courseid == $c->id ? ' selected' : '') . '>' . format_string($c->fullname) . '</option>';
    }
    echo '</select></label><button class="btn btn-outline-primary">Continuar</button></form>';
    if ($form) {
        echo '<div class="mt-3">';
        $form->display();
        echo '</div>';
    }
    echo '</section>';
}

echo '<section class="school-section-head"><h2>' . ($staff ? 'Fila de análise da Secretaria' : 'Minhas solicitações') . '</h2><span>' . count($rows) . ' registro(s)</span></section>';

foreach ($rows as $r) {
    $person = core_user::get_user($r->userid);
    $cm = get_coursemodule_from_id(null, $r->cmid, $r->courseid);
    $reqcourse = $DB->get_record('course', ['id' => $r->courseid], 'id,fullname');
    $badgecls = 'school-badge--' . $r->status;
    echo '<article class="school-job school-request-card school-request-card--' . s($r->status) . '">'
        . '<div class="school-request-meta">'
        . '<strong>#' . $r->id . ' · ' . s(\local_cetambi\school_requests::KINDS[$r->kind] ?? $r->kind) . '</strong>'
        . '<span class="school-badge ' . $badgecls . '">' . s($statuses[$r->status] ?? $r->status) . '</span>'
        . '<small>' . userdate($r->timecreated, '%d/%m/%Y às %H:%M') . '</small>'
        . '</div>'
        . '<p class="school-item-meta">' . ($staff ? '<strong>' . s(fullname($person)) . '</strong> · ' : '')
        . ($reqcourse ? format_string($reqcourse->fullname) . ' · ' : '')
        . s($cm->name ?? 'Atividade removida') . '</p>'
        . '<p class="school-item-content">' . nl2br(s($r->reason)) . '</p>';

    $files = get_file_storage()->get_area_files(context_user::instance($r->userid)->id, 'local_cetambi', 'school_requests', $r->id, 'id', false);
    if ($files) {
        echo '<div class="school-request-files">';
        foreach ($files as $f) {
            echo html_writer::link(
                moodle_url::make_pluginfile_url($f->get_contextid(), 'local_cetambi', 'school_requests', $r->id, $f->get_filepath(), $f->get_filename()),
                html_writer::span('', 'fa fa-paperclip', ['aria-hidden' => 'true']) . ' ' . s($f->get_filename()),
                ['class' => 'btn btn-sm btn-outline-primary']
            );
        }
        echo '</div>';
    }
    if ($r->decision) {
        echo '<div class="school-request-decision"><strong>Parecer da Secretaria:</strong> ' . nl2br(s($r->decision)) . '</div>';
    }
    if ($staff && $r->status === 'pending') {
        ?>
        <form method="post" action="<?=$url?>" class="school-review-box">
          <input type="hidden" name="sesskey" value="<?=sesskey()?>">
          <input type="hidden" name="review" value="<?=$r->id?>">
          <div class="school-form-grid">
            <label>Decisão<select class="form-select" name="decision"><option value="approved">Deferir</option><option value="rejected">Indeferir</option></select></label>
            <?php if ($r->kind === 'secondcall'): ?>
              <label>Prazo da segunda chamada (dias)<input class="form-control" name="days" type="number" min="1" max="30" value="7"></label>
            <?php endif; ?>
            <label class="school-form-full">Parecer<textarea class="form-control" name="reason" required rows="3" placeholder="Registre a fundamentação do deferimento ou indeferimento."></textarea></label>
          </div>
          <button class="btn btn-primary mt-3">Concluir análise</button>
        </form>
        <?php
    }
    echo '</article>';
}
if (!$rows) {
    echo '<div class="school-job"><p class="mb-0 text-body-secondary">Nenhum requerimento registrado.</p></div>';
}
echo '</div>' . $OUTPUT->footer();
