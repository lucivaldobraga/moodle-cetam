<?php
require_once '/var/www/html/config.php';
$verificationcode = optional_param('validar', '', PARAM_ALPHANUMEXT);
if ($verificationcode !== '') {
    redirect(new moodle_url('/local/portal/validar-documento.php', ['code' => $verificationcode]));
}
require_once $CFG->libdir . '/filelib.php';
require_once $CFG->libdir . '/completionlib.php';
require_once $CFG->libdir . '/gradelib.php';
require_once $CFG->dirroot . '/grade/querylib.php';

require_login(null, false);
if (isguestuser()) {
    redirect(get_login_url());
}

$context = context_user::instance($USER->id);
$url = new moodle_url('/local/secretaria.php');
$PAGE->set_context($context);
$PAGE->set_url($url);
$PAGE->set_pagelayout('standard');
$PAGE->set_title('Secretaria Digital');
$PAGE->set_heading('Secretaria Digital');
$PAGE->add_body_class('cetam-service-page portal-secretaria-page');
$PAGE->requires->css(new moodle_url('/portal-assets/servicos.css?v=14'));
$PAGE->requires->css(new moodle_url('/portal-assets/academic-services.css?v=3'));

$courses = enrol_get_users_courses($USER->id, true, 'id,fullname,shortname,startdate,enddate,enablecompletion,visible', 'fullname ASC');
$completions = $DB->get_records_menu('course_completions', ['userid' => $USER->id], '', 'course,timecompleted');

// Montar resumo acadêmico por turma para tela e documentos em PDF.
$academicrows = [];
$completedcount = 0;
foreach ($courses as $course) {
    if (!$course->visible && !has_capability('moodle/course:viewhiddencourses', context_course::instance($course->id))) {
        continue;
    }
    $study = class_exists(\local_cetamprogress\studies::class)
        ? \local_cetamprogress\studies::for_course($course, $USER->id)
        : ['tracked' => false, 'percent' => 0, 'done' => 0, 'total' => 0];
    $timecompleted = (int) ($completions[$course->id] ?? 0);
    $iscompleted = $timecompleted > 0;
    if ($iscompleted) {
        $completedcount++;
    }

    // Buscar nota final do curso no livro de notas.
    $gradestr = '—';
    $courseitem = $DB->get_record('grade_items', ['courseid' => $course->id, 'itemtype' => 'course']);
    if ($courseitem) {
        $grade = $DB->get_record('grade_grades', ['itemid' => $courseitem->id, 'userid' => $USER->id]);
        if ($grade && $grade->finalgrade !== null) {
            $gradestr = number_format((float) $grade->finalgrade, 1, ',', '.') . ' / ' . number_format((float) $courseitem->grademax, 0, ',', '.');
        }
    }

    $academicrows[$course->id] = (object) [
        'id' => (int) $course->id,
        'fullname' => format_string($course->fullname),
        'shortname' => format_string($course->shortname),
        'startdate' => (int) $course->startdate,
        'enddate' => (int) $course->enddate,
        'percent' => (int) ($study['percent'] ?? 0),
        'done' => (int) ($study['done'] ?? 0),
        'total' => (int) ($study['total'] ?? 0),
        'grade' => $gradestr,
        'completed' => $iscompleted,
        'timecompleted' => $timecompleted,
        'workload' => 'Não informada',
        'status' => $iscompleted ? 'Concluído' : ($course->startdate > time() ? 'Matriculado (início futuro)' : 'Cursando'),
    ];
}

$doc = optional_param('doc', '', PARAM_ALPHA);
$selectedcourseid = optional_param('course', 0, PARAM_INT);
$inline = optional_param('inline', false, PARAM_BOOL);

if (in_array($doc, ['historico', 'matricula', 'conclusao'], true)) {
    require_sesskey();
    require_once $CFG->libdir . '/pdflib.php';

    $studentname = fullname($USER);
    $studentid = sprintf('MAT-%06d', (int) $USER->id);
    $verifycode = \local_cetambi\document_registry::new_code();
    $formattedcode = implode('-', str_split($verifycode, 4));
    $issuedate = userdate(time(), '%d de %B de %Y, às %H:%M', 'America/Manaus');

    require_once $CFG->dirroot . '/local/cetambi/service-document.php';
    $titles = ['historico'=>'Histórico escolar','matricula'=>'Declaração de matrícula','conclusao'=>'Declaração de conclusão'];
    $pdf = new portal_service_document('P','mm','A4',true,'UTF-8');
    $pdf->documenttitle = $titles[$doc];
    $pdf->department = 'SECRETARIA ACADÊMICA';
    $pdf->demonstration = false;
    $pdf->setPrintHeader(true);$pdf->setPrintFooter(true);
    $pdf->SetMargins(18,73,18);$pdf->SetAutoPageBreak(true,25);$pdf->AddPage();
    $pdf->SetTextColor(35,53,73);$pdf->SetFont('freesans','',10.5);

    $targetrows = $academicrows;
    if ($selectedcourseid && !isset($academicrows[$selectedcourseid])) {
        throw new moodle_exception('invalidparameter');
    }
    if ($selectedcourseid) {
        $targetrows = [$selectedcourseid => $academicrows[$selectedcourseid]];
    }

    $identbox = '<table cellpadding="6" cellspacing="0" border="0" style="background-color:#f4f8fd;border:1px solid #d5e2f2;">'
        . '<tr>'
        . '<td width="55%"><strong>Estudante:</strong> ' . s($studentname) . '<br><strong>E-mail:</strong> ' . s($USER->email) . '</td>'
        . '<td width="45%"><strong>Matrícula:</strong> ' . s($studentid) . '<br><strong>Código de validação:</strong> ' . s($formattedcode) . '</td>'
        . '</tr>'
        . '</table>';
    $pdf->writeHTML($identbox, true, false, false, false, '');

    $pdf->Ln(3);
    if ($doc === 'matricula') {
        $courselistText = $targetrows
            ? 'encontra-se regularmente matriculado(a) e com vínculo acadêmico ativo no(s) curso(s) discriminado(s) abaixo:'
            : 'possui cadastro acadêmico ativo nesta plataforma de Educação a Distância.';
        $body = '<p style="line-height:1.65;text-align:justify;">Declaramos, para os devidos fins de comprovação junto a instituições de ensino, órgãos públicos ou empresas, que <strong>'
            . s($studentname) . '</strong>, portador(a) do registro acadêmico <strong>' . s($studentid) . '</strong>, '
            . $courselistText . '</p>';
        $pdf->writeHTML($body, true, false, false, false, '');
    } elseif ($doc === 'conclusao') {
        $completedrows = array_filter($targetrows, static fn($r) => $r->completed);
        if (!$completedrows) {
            redirect($url, 'Não há conclusão registrada para emitir esta declaração.');
        }
        $targetrows = $completedrows;
        $body = '<p style="line-height:1.65;text-align:justify;">Declaramos, para os devidos fins, que <strong>'
            . s($studentname) . '</strong>, matrícula <strong>' . s($studentid) . '</strong>, participou e integralizou as atividades acadêmicas na modalidade de Educação a Distância conforme detalhamento a seguir:</p>';
        $pdf->writeHTML($body, true, false, false, false, '');
    } else {
        $body = '<p style="line-height:1.65;text-align:justify;">O presente <strong>Histórico Escolar Digital</strong> registra o percurso acadêmico, a frequência nas atividades avaliativas, o aproveitamento e a situação das disciplinas cursadas por <strong>'
            . s($studentname) . '</strong> no Portal EaD:</p>';
        $pdf->writeHTML($body, true, false, false, false, '');
    }

    $pdf->Ln(2);
    $tablehtml = '<table cellpadding="6" cellspacing="0" border="1" bordercolor="#cfdceb" style="font-size:9.5pt;">'
        . '<tr style="background-color:#eaf2fc;color:#102d57;font-weight:bold;">'
        . '<th width="16%">Código</th>'
        . '<th width="36%">Curso / Turma</th>'
        . '<th width="12%" align="center">C.H.</th>'
        . '<th width="16%" align="center">Nota / Progresso</th>'
        . '<th width="20%" align="center">Situação</th>'
        . '</tr>';
    if ($targetrows) {
        foreach ($targetrows as $r) {
            $gradeOrProg = $r->grade !== '—' ? $r->grade : ($r->percent . '% concluído');
            $tablehtml .= '<tr>'
                . '<td>' . s($r->shortname) . '</td>'
                . '<td><strong>' . s($r->fullname) . '</strong></td>'
                . '<td align="center">' . s($r->workload) . '</td>'
                . '<td align="center">' . s($gradeOrProg) . '</td>'
                . '<td align="center">' . s($r->status) . '</td>'
                . '</tr>';
        }
    } else {
        $tablehtml .= '<tr><td colspan="5" align="center">Nenhuma turma vinculada até o momento da emissão.</td></tr>';
    }
    $tablehtml .= '</table>';
    $pdf->writeHTML($tablehtml, true, false, false, false, '');

    $pdf->Ln(8);
    $footertext = '<p style="font-size:9.5pt;color:#405775;line-height:1.55;">Documento emitido eletronicamente em <strong>'
        . s($issuedate) . '</strong> (horário de Manaus/AM). '
        . 'A autenticidade pode ser conferida pelo código <strong>' . s($formattedcode) . '</strong> ou pelo QR Code abaixo.</p>';
    $pdf->writeHTML($footertext, true, false, false, false, '');

    $y = max($pdf->GetY() + 6, 218);
    if ($y > 240) {
        $pdf->AddPage();
        $y = 40;
    }
    $verifyurl = (new moodle_url('/local/portal/validar-documento.php', ['code' => $formattedcode]))->out(false);
    $style = ['border' => 1, 'vpadding' => 2, 'hpadding' => 2, 'fgcolor' => [16, 45, 87], 'bgcolor' => [255, 255, 255]];
    $pdf->write2DBarcode($verifyurl, 'QRCODE,M', 18, $y, 28, 28, $style, 'N');

    $pdf->SetXY(52, $y + 3);
    $pdf->SetFont('freesans', 'B', 10);
    $pdf->SetTextColor(16, 45, 87);
    $pdf->Cell(135, 6, 'Secretaria Acadêmica Digital — Portal EaD', 0, 1, 'L');
    $pdf->SetX(52);
    $pdf->SetFont('freesans', '', 9);
    $pdf->SetTextColor(70, 93, 120);
    $pdf->Cell(135, 5, 'Registro de emissão · Código: ' . $formattedcode, 0, 1, 'L');
    $pdf->SetX(52);
    $pdf->Cell(135, 5, 'Verificação online pelo QR Code ou código de registro.', 0, 1, 'L');

    $filename = $doc . '-' . strtolower($studentid) . '.pdf';
    $pdfbytes = $pdf->Output($filename, 'S');
    \local_cetambi\document_registry::record($verifycode, $doc, $targetrows, $pdfbytes);
    \core\session\manager::write_close();
    header('Content-Type: application/pdf');
    header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $filename . '"');
    header('Cache-Control: private, max-age=0, must-revalidate');
    echo $pdfbytes;
    exit;
}

// Buscar chamados recentes do aluno na categoria Secretaria.
$secretariatickets = [];
if ($DB->get_manager()->table_exists('local_cetambi_tickets')) {
    $secretariatickets = \local_cetambi\ticket_service::recent_for_category($USER->id, 'secretaria');
}

echo $OUTPUT->header();
echo html_writer::start_div('cetam-service');

// Hero da Secretaria Digital
echo html_writer::div(
    html_writer::span('', 'fa fa-university cetam-service-hero-icon', ['aria-hidden' => 'true'])
    . html_writer::div(
        html_writer::span('SECRETARIA ACADÊMICA DIGITAL · PORTAL EAD', 'cetam-service-eyebrow')
        . $OUTPUT->heading('Seus documentos e requerimentos acadêmicos', 2)
        . html_writer::tag('p', 'Baixe declarações com QR Code, solicite segunda chamada ou abono de faltas e acompanhe suas solicitações na Secretaria.', ['class' => 'mb-0']),
        'portal-support-hero-body'
    )
    . html_writer::div(
        html_writer::link(new moodle_url('/local/portal/requerimentos.php'),
            html_writer::span('', 'fa fa-file-text-o', ['aria-hidden' => 'true']) . ' Segunda chamada e abono de faltas',
            ['class' => 'btn btn-primary'])
        . html_writer::link(new moodle_url('/local/suporte.php', ['categoria' => 'secretaria']),
            html_writer::span('', 'fa fa-comments-o', ['aria-hidden' => 'true']) . ' Falar com a Secretaria',
            ['class' => 'btn btn-outline-primary'])
        . html_writer::link(new moodle_url('/local/certificados.php'),
            html_writer::span('', 'fa fa-certificate', ['aria-hidden' => 'true']) . ' Meus Certificados',
            ['class' => 'btn btn-outline-primary']),
        'cetam-support-actions'
    ),
    'cetam-service-hero cetam-service-hero-with-icon portal-support-hero'
);

// KPIs rápidos do aluno na Secretaria
echo html_writer::start_div('cetam-ticket-kpis mb-4');
foreach ([
    ['Matrícula institucional', sprintf('MAT-%06d', (int) $USER->id), 'cetam-ticket-kpi--open'],
    ['Turmas vinculadas', count($academicrows), 'cetam-ticket-kpi--newtickets'],
    ['Cursos concluídos', $completedcount, 'cetam-ticket-kpi--resolved'],
    ['Requerimentos na secretaria', count($secretariatickets), 'cetam-ticket-kpi--inprogress'],
] as [$label, $val, $cls]) {
    echo html_writer::div(
        html_writer::tag('dt', s($label)) . html_writer::tag('dd', s((string) $val)),
        'cetam-ticket-kpi ' . $cls
    );
}
echo html_writer::end_div();

// Seção 1: Emissão imediata de documentos em PDF
echo html_writer::start_tag('section', ['class' => 'cetam-service-section mt-0']);
echo html_writer::div(
    html_writer::div(
        $OUTPUT->heading('Documentos para download', 2)
        . html_writer::tag('p', 'Escolha o documento e confira os dados antes de baixar.', ['class' => 'text-body-secondary mb-0'])
    ),
    'mb-3'
);

$docs = [
    [
        'Histórico Escolar Digital',
        'Relatório oficial completo contendo todas as disciplinas cursadas, carga horária, notas obtidas e situação acadêmica.',
        'fa-file-text-o',
        new moodle_url($url, ['doc' => 'historico', 'sesskey' => sesskey()]),
        new moodle_url($url, ['doc' => 'historico', 'inline' => 1, 'sesskey' => sesskey()]),
        'Baixar PDF',
    ],
    [
        'Declaração de Matrícula',
        'Comprova seu vínculo acadêmico ativo nas turmas em que você está inscrito para apresentação em empresas, estágios ou órgãos públicos.',
        'fa-id-card-o',
        new moodle_url($url, ['doc' => 'matricula', 'sesskey' => sesskey()]),
        new moodle_url($url, ['doc' => 'matricula', 'inline' => 1, 'sesskey' => sesskey()]),
        'Baixar PDF',
    ],
    [
        'Declaração de Conclusão',
        'Atestado digital imediato de integralização e conclusão de curso com código de verificação.',
        'fa-check-square-o',
        new moodle_url($url, ['doc' => 'conclusao', 'sesskey' => sesskey()]),
        new moodle_url($url, ['doc' => 'conclusao', 'inline' => 1, 'sesskey' => sesskey()]),
        'Baixar PDF',
    ],
    [
        'Certificados de Conclusão',
        'Acesse e baixe os certificados finais (frente e verso com QR Code) de todos os cursos que você já concluiu.',
        'fa-certificate',
        new moodle_url('/local/certificados.php'),
        null,
        'Acessar Certificados',
    ],
];

echo html_writer::start_div('cetam-service-grid cetam-support-grid');
foreach ($docs as [$title, $desc, $icon, $downloadurl, $previewurl, $btnlabel]) {
    $actions = html_writer::link($downloadurl,
        html_writer::span('', 'fa fa-download', ['aria-hidden' => 'true']) . ' ' . s($btnlabel),
        ['class' => 'btn btn-primary btn-sm']);
    if ($previewurl) {
        $actions .= html_writer::link($previewurl,
            html_writer::span('', 'fa fa-eye', ['aria-hidden' => 'true']) . ' Visualizar',
            ['class' => 'btn btn-outline-primary btn-sm', 'target' => '_blank', 'rel' => 'noopener']);
    }
    echo html_writer::tag('article',
        html_writer::span('', 'fa ' . $icon . ' cetam-service-icon', ['aria-hidden' => 'true'])
        . html_writer::tag('h3', s($title))
        . html_writer::tag('p', s($desc))
        . html_writer::div($actions, 'd-flex flex-wrap gap-2 w-100 mt-auto'),
        ['class' => 'cetam-service-card']
    );
}
echo html_writer::end_div();
echo html_writer::end_tag('section');

// Seção 2: Quadro de Turmas e Documentos por Curso
echo html_writer::start_tag('section', ['class' => 'cetam-service-section']);
echo $OUTPUT->heading('Suas turmas', 2);
if (!$academicrows) {
    echo html_writer::div('Você ainda não possui turmas vinculadas ao seu perfil.', 'ticket-empty');
} else {
    $table = new html_table();
    $table->attributes['class'] = 'generaltable table';
    $table->head = ['Código', 'Turma / Curso', 'Progresso', 'Nota atual', 'Situação', 'Documentos da turma'];
    foreach ($academicrows as $row) {
        $badgeclass = $row->completed ? 'ticket-status--resolved' : 'ticket-status--inprogress';
        $rowbtns = html_writer::link(
            new moodle_url($url, ['doc' => 'matricula', 'course' => $row->id, 'sesskey' => sesskey()]),
            html_writer::span('', 'fa fa-file-pdf-o', ['aria-hidden' => 'true']) . ' Declaração',
            ['class' => 'btn btn-sm btn-outline-primary me-1']
        );
        if ($row->completed) {
            $rowbtns .= html_writer::link(
                new moodle_url('/local/certificados.php'),
                html_writer::span('', 'fa fa-certificate', ['aria-hidden' => 'true']) . ' Certificado',
                ['class' => 'btn btn-sm btn-primary']
            );
        }
        $table->data[] = [
            html_writer::tag('code', s($row->shortname)),
            html_writer::link(new moodle_url('/course/view.php', ['id' => $row->id]), s($row->fullname), ['class' => 'fw-bold']),
            $row->percent . '%',
            s($row->grade),
            html_writer::span(s($row->status), 'ticket-status ' . $badgeclass),
            $rowbtns,
        ];
    }
    echo html_writer::div(html_writer::table($table), 'table-responsive');
}
echo html_writer::end_tag('section');

// Seção 3: Atendimento e Requerimentos para a Secretaria
echo html_writer::start_tag('section', ['class' => 'cetam-service-section']);
echo html_writer::div(
    html_writer::div(
        $OUTPUT->heading('Atendimento da secretaria', 2)
        . html_writer::tag('p', 'Precisa de atendimento personalizado da equipe da Secretaria? Escolha o assunto abaixo para abrir seu requerimento já classificado.', ['class' => 'text-body-secondary mb-3'])
    )
);

$reqcards = [
    ['Emissão de Certificados', 'Solicitar 2ª via, validação especial ou correção de nome no certificado.', 'certificados', 'fa-certificate'],
    ['Histórico Escolar Digital', 'Solicitar análise de aproveitamento, ementas ou revisão de notas no histórico.', 'historico', 'fa-list-alt'],
    ['Declarações Específicas', 'Solicitar declaração personalizada para estágio, empresa ou órgão público.', 'declaracoes', 'fa-file-text'],
    ['Outros Assuntos Acadêmicos', 'Atualização cadastral, trancamento, rematrícula ou dúvidas acadêmicas.', 'outros', 'fa-envelope-open-o'],
];
echo html_writer::start_div('cetam-service-grid mb-4');
foreach ($reqcards as [$rtitle, $rdesc, $subkey, $ricon]) {
    $requrl = new moodle_url('/local/suporte.php', ['categoria' => 'secretaria', 'subtopico' => $subkey]);
    echo html_writer::tag('article',
        html_writer::span('', 'fa ' . $ricon . ' cetam-service-icon', ['aria-hidden' => 'true'])
        . html_writer::tag('h3', s($rtitle))
        . html_writer::tag('p', s($rdesc))
        . html_writer::link($requrl, 'Solicitar à Secretaria', ['class' => 'btn btn-outline-primary btn-sm mt-auto']),
        ['class' => 'cetam-service-card']
    );
}
echo html_writer::end_div();

if ($secretariatickets) {
    echo html_writer::tag('h3', 'Seus requerimentos recentes na Secretaria', ['class' => 'h5 mb-3']);
    $t = new html_table();
    $t->attributes['class'] = 'generaltable table';
    $t->head = ['Protocolo', 'Subtópico', 'Status', 'Data', 'Ação'];
    $statuses = \local_cetambi\ticket_service::STATUSES;
    $topics = \local_cetambi\ticket_service::topic_labels();
    foreach ($secretariatickets as $tk) {
        $t->data[] = [
            html_writer::tag('strong', s($tk->protocol)),
            s($topics[$tk->topic] ?? 'Secretaria'),
            html_writer::span(s($statuses[$tk->status] ?? $tk->status), 'ticket-status'),
            userdate($tk->timecreated, '%d/%m/%Y %H:%M'),
            html_writer::link(new moodle_url('/local/portal/chamados.php', ['meus' => 1, 'id' => $tk->id]), 'Ver detalhes', ['class' => 'btn btn-sm btn-outline-primary']),
        ];
    }
    echo html_writer::div(html_writer::table($t), 'table-responsive');
}
echo html_writer::end_tag('section');

echo html_writer::end_div();
echo $OUTPUT->footer();
