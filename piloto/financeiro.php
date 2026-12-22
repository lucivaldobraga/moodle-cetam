<?php
require_once '/var/www/html/config.php';
require_once $CFG->libdir . '/filelib.php';

require_login(null, false);
if (isguestuser()) {
    redirect(get_login_url());
}

$context = context_user::instance($USER->id);
$url = new moodle_url('/local/financeiro.php');
$PAGE->set_context($context);
$PAGE->set_url($url);
$PAGE->set_pagelayout('standard');
$PAGE->set_title('Financeiro');
$PAGE->set_heading('Portal Financeiro');
$PAGE->add_body_class('cetam-service-page portal-financeiro-page');
$PAGE->requires->css(new moodle_url('/portal-assets/servicos.css?v=14'));
$PAGE->requires->css(new moodle_url('/portal-assets/academic-services.css?v=3'));

$courses = enrol_get_users_courses($USER->id, true, 'id,fullname,shortname', 'fullname ASC');
$primarycourse = $courses ? format_string(reset($courses)->fullname) : 'Formação Continuada — Portal EaD';
$studentid = sprintf('MAT-%06d', (int) $USER->id);

// Construir quadro de parcelas/boletos demonstrativos vinculados ao estudante.
$year = (int) date('Y');
$month = (int) date('n');
$monthnames = [
    1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
    5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
    9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro',
];

$installments = [];
for ($offset = -2; $offset <= 1; $offset++) {
    $ts = mktime(12, 0, 0, $month + $offset, 10, $year);
    $m = (int) date('n', $ts);
    $y = (int) date('Y', $ts);
    $code = sprintf('%04d%02d-%04d', $y, $m, (int) $USER->id);
    $simulatedat = (int) ($SESSION->portal_pix_demo[$code] ?? 0);
    $paid = $offset < 0 || $simulatedat > 0;
    $linhadigitavel = sprintf(
        '00190.00009 %05d.%06d %05d.%06d 8 %014d',
        ((int) $USER->id * 17 + $m) % 99999,
        ($y * 100 + $m) % 999999,
        ($m * 131) % 99999,
        ((int) $USER->id * 31) % 999999,
        14990
    );
    $pixpayload = 'DEMONSTRACAO-PIX-SEM-VALOR-' . $code;

    $installments[$code] = (object) [
        'code' => $code,
        'competencia' => $monthnames[$m] . '/' . $y,
        'description' => 'Mensalidade Acadêmica · ' . $primarycourse,
        'duedate' => date('d/m/Y', $ts),
        'amount' => 'R$ 149,90',
        'paid' => $paid,
        'paiddate' => $paid ? date('d/m/Y', $simulatedat ?: mktime(12, 0, 0, $m, 8, $y)) : '',
        'status' => $paid ? 'Quitado' : ($offset === 0 ? 'A vencer (mês atual)' : 'A vencer'),
        'linha' => $linhadigitavel,
        'pix' => $pixpayload,
    ];
}

$doc = optional_param('doc', '', PARAM_ALPHA);
$parcelacode = optional_param('parcela', '', PARAM_ALPHANUMEXT);
$inline = optional_param('inline', false, PARAM_BOOL);

if (data_submitted() && optional_param('simularpix', false, PARAM_BOOL)) {
    require_sesskey();
    if (!isset($installments[$parcelacode])) {
        throw new moodle_exception('invalidparameter');
    }
    if (!$installments[$parcelacode]->paid) {
        $SESSION->portal_pix_demo[$parcelacode] = time();
    }
    redirect($url);
}

if (in_array($doc, ['boleto', 'recibo', 'quitacao'], true)) {
    require_sesskey();
    require_once $CFG->libdir . '/pdflib.php';

    $studentname = fullname($USER);
    $item = $doc === 'quitacao' ? reset($installments) : ($installments[$parcelacode] ?? null);
    if (!$item || ($doc === 'recibo' && !$item->paid)) {
        throw new moodle_exception('invalidparameter');
    }
    $verifycode = strtoupper(substr(hash('sha256', $USER->id . '|fin|' . $doc . '|' . $item->code), 0, 12));
    $formattedcode = substr($verifycode, 0, 4) . '-' . substr($verifycode, 4, 4) . '-' . substr($verifycode, 8, 4);

    require_once $CFG->dirroot . '/local/cetambi/service-document.php';
    $titles = ['boleto'=>'Boleto demonstrativo','recibo'=>'Recibo demonstrativo','quitacao'=>'Regularidade financeira demonstrativa'];
    $pdf = new portal_service_document('P','mm','A4',true,'UTF-8');
    $pdf->documenttitle = $titles[$doc];
    $pdf->department = 'SERVIÇOS FINANCEIROS';
    $pdf->demonstration = true;
    $pdf->setPrintHeader(true);$pdf->setPrintFooter(true);
    $pdf->SetMargins(18,80,18);$pdf->SetAutoPageBreak(true,25);$pdf->AddPage();
    $pdf->SetTextColor(35,53,73);$pdf->SetFont('freesans','',10.5);

    if ($doc === 'boleto') {
        $html = '<table cellpadding="6" cellspacing="0" border="1" bordercolor="#c8d8ec" style="font-size:9.5pt;">'
            . '<tr style="background-color:#eef4fc;"><td colspan="2"><strong>Beneficiário / Cedente:</strong> Portal EaD — Educação a Distância</td>'
            . '<td><strong>Nosso Número:</strong> ' . s($item->code) . '</td></tr>'
            . '<tr><td colspan="2"><strong>Pagador / Estudante:</strong> ' . s($studentname) . ' (' . s($studentid) . ')</td>'
            . '<td><strong>Vencimento:</strong> ' . s($item->duedate) . '</td></tr>'
            . '<tr><td><strong>Competência:</strong> ' . s($item->competencia) . '</td>'
            . '<td><strong>Referência:</strong> ' . s($item->description) . '</td>'
            . '<td style="background-color:#edf8f3;"><strong>Valor do Documento:</strong> <span style="font-size:11pt;color:#126e5b;font-weight:bold;">' . s($item->amount) . '</span></td></tr>'
            . '<tr><td colspan="3"><strong>Linha Digitável:</strong><br><span style="font-family:monospace;font-size:11pt;font-weight:bold;color:#102d57;">' . s($item->linha) . '</span></td></tr>'
            . '<tr><td colspan="3"><strong>Instruções:</strong> Boleto de exemplo. Os códigos ilustram a operação e não processam pagamentos.</td></tr>'
            . '</table>';
        $pdf->writeHTML($html, true, false, false, false, '');

        $y = $pdf->GetY() + 5;
        $pdf->write1DBarcode(preg_replace('/\D+/', '', $item->linha), 'I25', 16, $y, 178, 16, 0.4, [
            'position' => '', 'align' => 'C', 'stretch' => true, 'fitwidth' => true,
            'cellfitalign' => '', 'border' => false, 'hpadding' => 'auto', 'vpadding' => 'auto',
            'fgcolor' => [0, 0, 0], 'bgcolor' => false, 'text' => false,
        ], 'N');

        $y += 24;
        $pdf->SetFillColor(244, 248, 253);
        $pdf->SetDrawColor(200, 216, 236);
        $pdf->Rect(16, $y, 178, 46, 'DF');
        $style = ['border' => 1, 'vpadding' => 2, 'hpadding' => 2, 'fgcolor' => [16, 45, 87], 'bgcolor' => [255, 255, 255]];
        $pdf->write2DBarcode($item->pix, 'QRCODE,M', 22, $y + 5, 36, 36, $style, 'N');

        $pdf->SetXY(64, $y + 7);
        $pdf->SetFont('freesans', 'B', 11);
        $pdf->SetTextColor(16, 45, 87);
        $pdf->Cell(124, 6, 'Pagamento Instantâneo via PIX', 0, 1, 'L');
        $pdf->SetX(64);
        $pdf->SetFont('freesans', '', 9);
        $pdf->SetTextColor(64, 87, 117);
        $pdf->MultiCell(124, 5, "QR Code de demonstração. Use Testar baixa (demo) no portal para testar a baixa.\nDocumento: " . $item->code . " · Valor: " . $item->amount, 0, 'L');
    } elseif ($doc === 'recibo') {
        $html = '<p style="line-height:1.65;text-align:justify;">Recebemos de <strong>' . s($studentname)
            . '</strong> (matrícula <strong>' . s($studentid) . '</strong>) a importância de <strong>' . s($item->amount)
            . '</strong>, referente à parcela <strong>' . s($item->competencia) . '</strong> (' . s($item->description)
            . '), quitada em <strong>' . s($item->paiddate ?: date('d/m/Y')) . '</strong>, pelo que firmamos o presente recibo digital de quitação.</p>';
        $pdf->writeHTML($html, true, false, false, false, '');
    } else {
        $html = '<p style="line-height:1.65;text-align:justify;">Declaramos, para os devidos fins, que o(a) estudante <strong>'
            . s($studentname) . '</strong>, matrícula <strong>' . s($studentid)
            . '</strong>, encontra-se em situação financeira <strong>REGULAR E ADIMPLENTE</strong> junto ao Portal EaD até a presente data, não constando débitos vencidos em seu registro financeiro.</p>';
        $pdf->writeHTML($html, true, false, false, false, '');
    }

    $y = max($pdf->GetY() + 14, 220);
    $pdf->SetXY(16, $y);
    $pdf->SetFont('freesans', '', 9);
    $pdf->SetTextColor(70, 93, 120);
    $pdf->Cell(178, 5, 'Portal EaD · Autenticação Financeira Digital: ' . $formattedcode . ' · Emitido em ' . userdate(time(), '%d/%m/%Y às %H:%M', 'America/Manaus'), 0, 1, 'L');

    $filename = $doc . '-' . strtolower($item->code) . '.pdf';
    \core\session\manager::write_close();
    header('Content-Type: application/pdf');
    header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $filename . '"');
    header('Cache-Control: private, max-age=0, must-revalidate');
    echo $pdf->Output($filename, 'S');
    exit;
}

// Buscar chamados recentes do aluno na categoria Financeiro.
$financetickets = [];
if ($DB->get_manager()->table_exists('local_cetambi_tickets')) {
    $financetickets = \local_cetambi\ticket_service::recent_for_category($USER->id, 'financeiro');
}

echo $OUTPUT->header();
echo $OUTPUT->notification('Demonstração financeira. Os valores, boletos, recibos e códigos PIX são exemplos sem valor para pagamento.', 'info');
echo html_writer::start_div('cetam-service');

// Hero do Portal Financeiro
echo html_writer::div(
    html_writer::span('', 'fa fa-credit-card cetam-service-hero-icon', ['aria-hidden' => 'true'])
    . html_writer::div(
        html_writer::span('AUTOATENDIMENTO FINANCEIRO · PORTAL EAD', 'cetam-service-eyebrow')
        . $OUTPUT->heading('Parcelas e documentos', 2)
        . html_writer::tag('p', 'Consulte parcelas, baixe documentos e entre em contato com o atendimento financeiro.', ['class' => 'mb-0']),
        'portal-support-hero-body'
    )
    . html_writer::div(
        html_writer::link(new moodle_url($url, ['doc' => 'quitacao', 'sesskey' => sesskey()]),
            html_writer::span('', 'fa fa-file-pdf-o', ['aria-hidden' => 'true']) . ' Declaração de Regularidade (PDF)',
            ['class' => 'btn btn-outline-primary'])
        . html_writer::link(new moodle_url('/local/suporte.php', ['categoria' => 'financeiro', 'subtopico' => 'comprovantes']),
            html_writer::span('', 'fa fa-upload', ['aria-hidden' => 'true']) . ' Enviar Comprovante',
            ['class' => 'btn btn-primary']),
        'cetam-support-actions'
    ),
    'cetam-service-hero cetam-service-hero-with-icon portal-support-hero'
);

// KPIs Financeiros
echo html_writer::start_div('cetam-ticket-kpis mb-4');
foreach ([
    ['Situação financeira', 'Regular · Em dia', 'cetam-ticket-kpi--resolved'],
    ['Parcelas quitadas', count(array_filter($installments, static fn($i) => $i->paid)), 'cetam-ticket-kpi--open'],
    ['Parcelas a vencer', count(array_filter($installments, static fn($i) => !$i->paid)), 'cetam-ticket-kpi--inprogress'],
    ['Solicitações financeiras', count($financetickets), 'cetam-ticket-kpi--newtickets'],
] as [$label, $val, $cls]) {
    echo html_writer::div(
        html_writer::tag('dt', s($label)) . html_writer::tag('dd', s((string) $val)),
        'cetam-ticket-kpi ' . $cls
    );
}
echo html_writer::end_div();

// Seção 1: Tabela de Boletos e Mensalidades
echo html_writer::start_tag('section', ['class' => 'cetam-service-section mt-0']);
echo html_writer::div(
    $OUTPUT->heading('Suas parcelas', 2)
    . html_writer::tag('p', 'Gere a 2ª via atualizada do boleto bancário em PDF, simule o pagamento via PIX ou baixe seus recibos.', ['class' => 'text-body-secondary mb-3'])
);

$table = new html_table();
$table->attributes['class'] = 'generaltable table';
$table->head = ['Competência', 'Descrição', 'Vencimento', 'Valor', 'Situação', 'Ações / Documentos'];
foreach ($installments as $item) {
    $badge = $item->paid ? 'ticket-status--resolved' : 'ticket-status--inprogress';
    if ($item->paid) {
        $actions = html_writer::link(
            new moodle_url($url, ['doc' => 'recibo', 'parcela' => $item->code, 'sesskey' => sesskey()]),
            html_writer::span('', 'fa fa-download', ['aria-hidden' => 'true']) . ' Recibo (PDF)',
            ['class' => 'btn btn-sm btn-outline-primary']
        );
    } else {
        $boletourl = new moodle_url($url, ['doc' => 'boleto', 'parcela' => $item->code, 'sesskey' => sesskey()]);
        $actions = html_writer::div(
            html_writer::link($boletourl,
                html_writer::span('', 'fa fa-barcode', ['aria-hidden' => 'true']) . ' Boleto (PDF)',
                ['class' => 'btn btn-sm btn-primary'])
            . html_writer::tag('button',
                html_writer::span('', 'fa fa-qrcode', ['aria-hidden' => 'true']) . ' Copiar PIX',
                [
                    'type' => 'button',
                    'class' => 'btn btn-sm btn-outline-primary',
                    'data-copy-pix' => $item->pix,
                    'data-copy-linha' => $item->linha,
                ])
            . $OUTPUT->single_button(new moodle_url($url, ['simularpix' => 1, 'parcela' => $item->code]),
                'Testar baixa (demo)', 'post'),
            'd-flex flex-wrap gap-2'
        );
    }
    $table->data[] = [
        html_writer::tag('strong', s($item->competencia)),
        s($item->description),
        s($item->duedate),
        html_writer::tag('strong', s($item->amount)),
        html_writer::span(s($item->status), 'ticket-status ' . $badge),
        $actions,
    ];
}
echo html_writer::div(html_writer::table($table), 'table-responsive');
echo html_writer::div('', 'alert alert-success mt-3 d-none', ['id' => 'portal-pix-feedback', 'role' => 'status']);
echo html_writer::end_tag('section');

// Seção 2: Serviços e Atendimento Financeiro
echo html_writer::start_tag('section', ['class' => 'cetam-service-section']);
echo $OUTPUT->heading('Atendimento financeiro', 2);
echo html_writer::tag('p', 'Selecione uma opção abaixo para abrir uma solicitação direta com a equipe financeira.', ['class' => 'text-body-secondary mb-3']);

$fincards = [
    [
        '2ª Via de Boleto e Vencimento',
        'Solicite atualização de boleto vencido, revisão de valor ou alteração de data de vencimento.',
        'boleto',
        'fa-barcode',
        'Solicitar 2ª Via / Ajuste',
    ],
    [
        'Negociação e Parcelamento',
        'Proponha condições especiais de parcelamento ou regularização de mensalidades em aberto.',
        'negociacao',
        'fa-handshake-o',
        'Solicitar Negociação',
    ],
    [
        'Envio de Comprovantes',
        'Envie o comprovante de pagamento (PDF ou imagem) para baixa rápida no sistema.',
        'comprovantes',
        'fa-file-image-o',
        'Enviar Comprovante',
    ],
];
echo html_writer::start_div('cetam-service-grid mb-4');
foreach ($fincards as [$ftitle, $fdesc, $fsub, $ficon, $fbtn]) {
    $furl = new moodle_url('/local/suporte.php', ['categoria' => 'financeiro', 'subtopico' => $fsub]);
    echo html_writer::tag('article',
        html_writer::span('', 'fa ' . $ficon . ' cetam-service-icon', ['aria-hidden' => 'true'])
        . html_writer::tag('h3', s($ftitle))
        . html_writer::tag('p', s($fdesc))
        . html_writer::link($furl, s($fbtn), ['class' => 'btn btn-outline-primary btn-sm mt-auto']),
        ['class' => 'cetam-service-card']
    );
}
echo html_writer::end_div();

if ($financetickets) {
    echo html_writer::tag('h3', 'Suas solicitações financeiras recentes', ['class' => 'h5 mb-3']);
    $t = new html_table();
    $t->attributes['class'] = 'generaltable table';
    $t->head = ['Protocolo', 'Assunto', 'Status', 'Data', 'Ação'];
    $statuses = \local_cetambi\ticket_service::STATUSES;
    $topics = \local_cetambi\ticket_service::topic_labels();
    foreach ($financetickets as $tk) {
        $t->data[] = [
            html_writer::tag('strong', s($tk->protocol)),
            s($topics[$tk->topic] ?? 'Financeiro'),
            html_writer::span(s($statuses[$tk->status] ?? $tk->status), 'ticket-status'),
            userdate($tk->timecreated, '%d/%m/%Y %H:%M'),
            html_writer::link(new moodle_url('/local/portal/chamados.php', ['meus' => 1, 'id' => $tk->id]), 'Ver chamado', ['class' => 'btn btn-sm btn-outline-primary']),
        ];
    }
    echo html_writer::div(html_writer::table($t), 'table-responsive');
}
echo html_writer::end_tag('section');

// Script leve para copiar código PIX Copia e Cola
echo html_writer::tag('script', "
document.querySelectorAll('[data-copy-pix]').forEach(btn => {
    btn.addEventListener('click', async () => {
        const pix = btn.getAttribute('data-copy-pix') || '';
        const linha = btn.getAttribute('data-copy-linha') || '';
        const box = document.getElementById('portal-pix-feedback');
        try {
            await navigator.clipboard.writeText(pix);
        } catch (e) {}
        if (box) {
            box.classList.remove('d-none');
            box.innerHTML = '<strong>Código PIX Copia e Cola copiado!</strong><br><small class=\"text-break\">PIX: <code>' + pix + '</code><br>Linha digitável: <code>' + linha + '</code></small>';
        }
    });
});
");

echo html_writer::end_div();
echo $OUTPUT->footer();
