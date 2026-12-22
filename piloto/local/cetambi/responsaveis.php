<?php
require_once dirname(__DIR__, 3) . '/config.php';
require_login();
if (isguestuser()) {
    throw new require_login_exception();
}

$manage = has_capability('moodle/role:assign', context_system::instance()) && has_capability('moodle/user:update', context_system::instance());
$children = \local_cetambi\guardians::children();
$child = optional_param('child', 0, PARAM_INT);
if (!$child && $children) {
    $child = (int)array_key_first($children);
}
if ($child && !isset($children[$child])) {
    throw new required_capability_exception(context_user::instance($child), 'local/cetambi:viewchild', 'nopermissions', '');
}

$url = new moodle_url('/local/portal/responsaveis.php');
$PAGE->set_url($url);
$PAGE->set_context(context_user::instance($USER->id));
$PAGE->set_title('Área do responsável');
$PAGE->set_heading('Área do responsável');
$PAGE->requires->css(\local_cetambi\assets::url('school-workflow.css'));

if ($child && optional_param('download', 0, PARAM_INT)) {
    require_sesskey();
    $file = get_file_storage()->get_file_by_id(required_param('download', PARAM_INT));
    if (!$file || $file->get_contextid() !== context_user::instance($child)->id || $file->get_component() !== 'local_cetambi' || $file->get_filearea() !== 'issued_documents' || $file->is_directory()) {
        throw new moodle_exception('filenotfound', 'error');
    }
    send_stored_file($file, 0, 0, true);
}

$error = '';
if ($manage && data_submitted()) {
    require_sesskey();
    try {
        \local_cetambi\guardians::setup();
        $guardian = core_user::get_user_by_email(required_param('guardianemail', PARAM_EMAIL));
        $student = core_user::get_user_by_email(required_param('studentemail', PARAM_EMAIL));
        if (!$guardian || !$student || $guardian->id === $student->id || $guardian->deleted || $student->deleted || is_siteadmin($guardian)) {
            throw new invalid_parameter_exception('Confira os e-mails de duas contas existentes.');
        }
        $context = context_user::instance($student->id);
        if (optional_param('remove', 0, PARAM_BOOL)) {
            role_unassign(\local_cetambi\guardians::role(), $guardian->id, $context->id);
        } else {
            role_assign(\local_cetambi\guardians::role(), $guardian->id, $context->id);
        }
        redirect($url, 'Vínculo atualizado.');
    } catch (invalid_parameter_exception $e) {
        $error = $e->debuginfo ?: 'Confira os dados.';
    }
}

echo $OUTPUT->header();
echo '<div class="portal-workspace">';
echo '<header class="school-page-hero">'
    . '<div class="school-page-hero-copy">'
    . '<span class="school-kicker">ACOMPANHAMENTO FAMILIAR · SOMENTE CONSULTA</span>'
    . '<h2>Área do responsável</h2>'
    . '<p>Consulte os acessos, o andamento acadêmico, o histórico financeiro e os requerimentos da Secretaria dos estudantes vinculados à sua conta. Anotações privadas de aula e observações internas não são exibidas.</p>'
    . '</div></header>';

if ($error) {
    echo $OUTPUT->notification(s($error), \core\output\notification::NOTIFY_ERROR);
}

if ($children) {
    echo '<nav class="school-guardian-tabs" aria-label="Estudantes vinculados">';
    foreach ($children as $u) {
        $initials = core_text::strtoupper(core_text::substr($u->firstname, 0, 1) . core_text::substr($u->lastname, 0, 1));
        $active = (int)$u->id === (int)$child ? ' is-active' : '';
        echo html_writer::link(
            new moodle_url($url, ['child' => $u->id]),
            '<span class="school-guardian-initials" aria-hidden="true">' . s($initials) . '</span><span>' . s(fullname($u)) . '</span>',
            ['class' => 'school-guardian-tab' . $active]
        );
    }
    echo '</nav>';
}

if ($child) {
    $u = $children[$child];
    $enrolled = array_filter(enrol_get_users_courses($child, true, 'id,fullname,enablecompletion,startdate,enddate,visible'), static fn($c) => (bool)$c->visible);
    $courseCards = '';
    $totalPercent = 0;
    $totalSeconds = 0;
    foreach ($enrolled as $course) {
        $study = \local_cetamprogress\studies::for_course($course, $child);
        $visits = $DB->count_records('local_cetambi_lesson_use', ['userid' => $child, 'courseid' => $course->id]);
        $time = (int)$DB->get_field_sql('SELECT COALESCE(SUM(activeseconds),0) FROM {local_cetambi_lesson_use} WHERE userid=? AND courseid=?', [$child, $course->id]);
        $totalPercent += (int)$study['percent'];
        $totalSeconds += $time;
        $courseCards .= '<article class="school-job school-course-card">'
            . '<div class="school-course-top"><span class="school-badge ' . ($study['percent'] >= 100 && $study['total'] > 0 ? 'school-badge--done' : 'school-badge--pending') . '">'
            . ($study['percent'] >= 100 && $study['total'] > 0 ? 'Concluído' : 'Em andamento') . '</span></div>'
            . '<h3>' . format_string($course->fullname) . '</h3>'
            . '<div class="school-course-progress">'
            . '<div class="school-course-progress-meta"><span>' . $study['done'] . ' / ' . $study['total'] . ' atividades</span><strong>' . $study['percent'] . '%</strong></div>'
            . '<progress class="school-progress-bar" max="100" value="' . (int)$study['percent'] . '"></progress>'
            . '</div>'
            . '<div class="school-course-diary-meta">'
            . '<span><strong>Acessos às aulas:</strong> ' . $visits . '</span>'
            . '<span><strong>Tempo ativo:</strong> ' . \local_cetamprogress\engagement::duration($time) . '</span>'
            . '<span><strong>Último acesso à turma:</strong> ' . ($study['lastaccess'] ? userdate($study['lastaccess'], '%d/%m/%Y %H:%M') : 'Sem registro') . '</span>'
            . '</div></article>';
    }
    $avgPercent = $enrolled ? (int)round($totalPercent / count($enrolled)) : 0;
    $requests = $DB->get_records('local_cetambi_requests', ['userid' => $child], 'timecreated DESC', '*', 0, 50);
    $tickets = $DB->get_records_select('local_cetambi_tickets', 'userid=? AND timedeleted=0 AND topic LIKE ?', [$child, 'sec_%'], 'timecreated DESC', 'id,protocol,status', 0, 50);
    $payments = $DB->get_records('payments', ['userid' => $child], 'timecreated DESC', 'id,amount,currency,timecreated', 0, 100);
    $files = get_file_storage()->get_area_files(context_user::instance($child)->id, 'local_cetambi', 'issued_documents', false, 'id DESC', false);

    echo '<section class="school-kpis">'
        . '<div class="school-kpi school-kpi--blue"><span>Estudante</span><strong>' . s(fullname($u)) . '</strong><small>Último acesso: ' . ($u->lastaccess ? userdate($u->lastaccess, '%d/%m/%Y %H:%M') : 'Sem registro') . '</small></div>'
        . '<div class="school-kpi school-kpi--green"><span>Progresso médio</span><strong>' . $avgPercent . '%</strong><small>' . count($enrolled) . ' disciplina(s) ativa(s)</small></div>'
        . '<div class="school-kpi school-kpi--blue"><span>Tempo ativo nas aulas</span><strong>' . \local_cetamprogress\engagement::duration($totalSeconds) . '</strong><small>Consolidado nas disciplinas</small></div>'
        . '<div class="school-kpi school-kpi--amber"><span>Secretaria</span><strong>' . (count($requests) + count($tickets)) . '</strong><small>' . count($files) . ' documento(s) emitido(s)</small></div>'
        . '</section>';

    echo '<section class="school-job"><h2>Acompanhamento acadêmico</h2>'
        . ($courseCards ? '<div class="school-course-grid">' . $courseCards . '</div>' : '<p class="mb-0 text-body-secondary">Nenhuma disciplina ativa encontrada para este estudante.</p>')
        . '</section>';

    echo '<section class="school-job"><h2>Financeiro</h2>';
    if (!$payments) {
        echo '<p class="mb-0 text-body-secondary">Nenhum pagamento registrado no sistema. Cobranças de demonstração não são exibidas.</p>';
    } else {
        $pt = new html_table();
        $pt->attributes['class'] = 'generaltable table';
        $pt->head = ['Data', 'Moeda', 'Valor registrado'];
        foreach ($payments as $p) {
            $pt->data[] = [userdate($p->timecreated, '%d/%m/%Y'), s($p->currency), number_format((float)$p->amount, 2, ',', '.')];
        }
        echo html_writer::div(html_writer::table($pt), 'table-responsive');
    }
    echo '</section>';

    echo '<section class="school-job"><h2>Secretaria e documentos</h2>';
    if ($requests) {
        foreach ($requests as $r) {
            $stlabel = ['pending' => 'Em análise', 'approved' => 'Deferido', 'rejected' => 'Indeferido'][$r->status] ?? $r->status;
            echo '<div class="school-item"><div class="school-item-body">'
                . '<div class="school-item-head"><strong>' . s(\local_cetambi\school_requests::KINDS[$r->kind] ?? $r->kind) . '</strong>'
                . '<span class="school-badge school-badge--' . s($r->status) . '">' . s($stlabel) . '</span></div>'
                . ($r->decision ? '<p class="mb-0"><strong>Parecer:</strong> ' . nl2br(s($r->decision)) . '</p>' : '')
                . '</div></div>';
        }
    }
    foreach ($tickets as $t) {
        echo '<p><strong>Atendimento ' . s($t->protocol) . '</strong> · ' . s(\local_cetambi\ticket_service::STATUSES[$t->status] ?? $t->status) . '</p>';
    }
    if (!$requests && !$tickets) {
        echo '<p class="text-body-secondary">Nenhuma solicitação registrada na Secretaria.</p>';
    }
    echo '<h3 class="mt-4">Documentos emitidos</h3>';
    if ($files) {
        echo '<div class="school-request-files">';
        foreach ($files as $file) {
            echo html_writer::link(
                new moodle_url($url, ['child' => $child, 'download' => $file->get_id(), 'sesskey' => sesskey()]),
                html_writer::span('', 'fa fa-download', ['aria-hidden' => 'true']) . ' ' . s($file->get_filename()),
                ['class' => 'btn btn-outline-primary']
            );
        }
        echo '</div>';
    } else {
        echo '<p class="mb-0 text-body-secondary">Nenhum documento armazenado.</p>';
    }
    echo '</section>';
} else if (!$manage) {
    echo '<div class="school-job"><p class="mb-0">Nenhum estudante vinculado. Solicite o vínculo à administração.</p></div>';
}

if ($manage) {
    ?>
    <details class="school-job">
      <summary>Administrar vínculos</summary>
      <p class="mt-3 text-body-secondary">Use contas já cadastradas. O vínculo permite consulta acadêmica, financeira e de documentos. Confirme a identidade e a autorização do responsável antes de cadastrar.</p>
      <form method="post" action="<?=$url?>">
        <input type="hidden" name="sesskey" value="<?=sesskey()?>">
        <div class="school-form-grid">
          <label>E-mail do responsável<input type="email" class="form-control" name="guardianemail" required></label>
          <label>E-mail do estudante<input type="email" class="form-control" name="studentemail" required></label>
        </div>
        <label class="mt-3"><input type="checkbox" name="remove" value="1"> Remover vínculo existente</label>
        <button class="btn btn-primary mt-3">Salvar vínculo</button>
      </form>
    </details>
    <?php
}
echo '</div>' . $OUTPUT->footer();
