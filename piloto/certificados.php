<?php
require '/var/www/html/config.php';
require_once $CFG->libdir . '/filelib.php';
require_login(null, false);
if (isguestuser()) {
    throw new moodle_exception('noguest');
}

$context = context_user::instance($USER->id);
$url = new moodle_url('/local/certificados.php');
$PAGE->set_context($context);
$PAGE->set_url($url);
$PAGE->set_pagelayout('standard');
$PAGE->add_body_class('cetam-service-page cetam-certificates-page');
$PAGE->requires->css(new moodle_url('/portal-assets/servicos.css?v=14'));
$PAGE->set_title('Meus certificados');
$PAGE->set_heading('Meus certificados');
require_once $CFG->dirroot . '/local/cetambi/certificado-auto.php';
$storage = get_file_storage();
$issueid = optional_param('emissao', 0, PARAM_INT);
$hasissuedblock = class_exists(\block_cetamcerts\issued::class);
if ($issueid) {
    require_sesskey();
    $issueRow = $DB->get_record('simplecertificate_issues', ['id' => $issueid, 'userid' => $USER->id]);
    if ($issueRow && !empty($issueRow->haschange)) {
        // Regenerar automaticamente o PDF do Simple Certificate caso o modelo tenha sido atualizado.
        $certinstance = $DB->get_record('simplecertificate', ['id' => $issueRow->certificateid]);
        if ($certinstance && is_file($CFG->dirroot . '/mod/simplecertificate/locallib.php')) {
            require_once $CFG->dirroot . '/mod/simplecertificate/locallib.php';
            $cm = get_coursemodule_from_instance('simplecertificate', $certinstance->id, $certinstance->course, false, IGNORE_MISSING);
            if ($cm) {
                $courseobj = get_course($certinstance->course);
                $modcontext = context_module::instance($cm->id);
                $simplecert = new simplecertificate($modcontext, $cm, $courseobj);
                $regenfile = $simplecert->get_issue_file($issueRow);
                if ($regenfile) {
                    send_stored_file($regenfile, 0, 0, true);
                }
            }
        }
    }
    $issue = $hasissuedblock ? (\block_cetamcerts\issued::for_user($USER->id, 1, $issueid)[$issueid] ?? null) : null;
    $file = $issue ? $storage->get_file_by_id($issue->fileid) : false;
    if (!$file) {
        send_file_not_found();
    }
    send_stored_file($file, 0, 0, true);
}
$issued = $hasissuedblock ? \block_cetamcerts\issued::for_user($USER->id) : [];
$records = $DB->get_records_sql(
    'SELECT c.id, c.fullname, cc.timecompleted
       FROM {course_completions} cc
       JOIN {course} c ON c.id = cc.course
      WHERE cc.userid = :userid AND cc.timecompleted > 0
   ORDER BY cc.timecompleted DESC',
    ['userid' => $USER->id]
);
if ($hasissuedblock && $issued) {
    $issuedcourses = [];
    foreach ($issued as $iss) {
        $certrec = $DB->get_record_sql(
            'SELECT sc.course FROM {simplecertificate_issues} sci JOIN {simplecertificate} sc ON sc.id = sci.certificateid WHERE sci.id = :id',
            ['id' => $iss->id]
        );
        if ($certrec) {
            $issuedcourses[$certrec->course] = true;
        }
    }
    $records = array_diff_key($records, $issuedcourses);
}

$courseid = optional_param('curso', 0, PARAM_INT);
if ($courseid) {
    require_sesskey();
    if (!isset($records[$courseid])) {
        throw new moodle_exception('invalidcourseid');
    }
    $filename = "certificado-v2-{$courseid}.pdf";
    $record = [
        'contextid' => $context->id, 'component' => 'local_cetam', 'filearea' => 'certificados',
        'itemid' => $courseid, 'filepath' => '/', 'filename' => $filename, 'userid' => $USER->id,
    ];
    $lock = \core\lock\lock_config::get_lock_factory('local_cetam')
        ->get_lock("certificado-{$USER->id}-{$courseid}", 5);
    if (!$lock) {
        throw new moodle_exception('cannotacquirelock');
    }
    try {
        $file = $storage->get_file($context->id, 'local_cetam', 'certificados', $courseid, '/', $filename);
        if (!$file) {
            require_once $CFG->libdir . '/pdflib.php';
            $bgs = local_cetambi_certificate_backgrounds();
            $verifycode = strtoupper(substr(hash('sha256', $USER->id . '|cert|' . $courseid . '|' . $records[$courseid]->timecompleted), 0, 12));
            $formattedcode = substr($verifycode, 0, 4) . '-' . substr($verifycode, 4, 4) . '-' . substr($verifycode, 8, 4);
            $datestr = userdate($records[$courseid]->timecompleted, get_string('strftimedate', 'langconfig'));

            $pdf = new pdf('L', 'mm', 'A4', true, 'UTF-8');
            $pdf->setPrintHeader(false);
            $pdf->setPrintFooter(false);
            $pdf->SetAutoPageBreak(false, 0);
            $pdf->SetMargins(0, 0, 0, true);

            // Página 1: Frente
            $pdf->AddPage();
            $pdf->Image($bgs['front'], 0, 0, 297, 210);
            $pdf->SetXY(18, 38);
            $fronthtml = '<p align="center" style="font-size:10pt;color:#126e5b;letter-spacing:2px;"><b>PORTAL EAD · EDUCAÇÃO A DISTÂNCIA</b></p>'
                . '<p align="center" style="font-size:24pt;color:#102d57;"><b>CERTIFICADO DE CONCLUSÃO</b></p>'
                . '<p align="center" style="font-size:11.5pt;color:#405775;">Certificamos, para os devidos fins acadêmicos e profissionais, que</p>'
                . '<p align="center" style="font-size:21pt;color:#102d57;"><b>' . s(fullname($USER)) . '</b></p>'
                . '<p align="center" style="font-size:11.5pt;color:#405775;">concluiu com aproveitamento o curso de formação e qualificação em</p>'
                . '<p align="center" style="font-size:17pt;color:#1e4b8f;"><b>' . s($records[$courseid]->fullname) . '</b></p>'
                . '<p align="center" style="font-size:10.5pt;color:#354c68;">realizado na modalidade de Educação a Distância, cumprindo as atividades e avaliações previstas na matriz curricular.</p>'
                . '<p align="center" style="font-size:10.5pt;color:#102d57;">Emitido em <b>' . s($datestr) . '</b></p>'
                . '<p align="center" style="font-size:8.5pt;color:#506680;"><br><b>Coordenação Acadêmica · Portal EaD</b><br>Certificação Digital Registrada</p>';
            $pdf->writeHTMLCell(261, 0, 18, 38, $fronthtml, 0, 0, false, true, 'C');

            // Página 2: Verso com QR Code e Registro
            $pdf->AddPage();
            $pdf->Image($bgs['back'], 0, 0, 297, 210);
            $backhtml = '<p align="left" style="font-size:13pt;color:#102d57;"><b>REGISTRO E AUTENTICIDADE DO CERTIFICADO</b></p>'
                . '<p align="left" style="font-size:10.5pt;color:#172e4d;line-height:1.6;">'
                . '<b>Estudante:</b> ' . s(fullname($USER)) . '<br>'
                . '<b>Curso / Turma:</b> ' . s($records[$courseid]->fullname) . '<br>'
                . '<b>Data de conclusão:</b> ' . s($datestr) . '<br>'
                . '<b>Código de autenticidade:</b> <b>' . s($formattedcode) . '</b>'
                . '</p>'
                . '<p align="left" style="font-size:9.5pt;color:#405775;line-height:1.5;">'
                . 'Certificado emitido eletronicamente pelo Portal EaD em conformidade com a Lei nº 9.394/1996 (LDB). '
                . 'A autenticidade deste documento pode ser conferida pela leitura do QR Code ao lado ou pelo código de registro na plataforma.'
                . '</p>';
            $pdf->writeHTMLCell(175, 0, 22, 24, $backhtml, 0, 0, false, true, 'L');
            $verifyurl = (new moodle_url('/local/portal/validar-certificado.php', ['code' => $formattedcode]))->out(false);
            $style = ['border' => 2, 'vpadding' => 'auto', 'hpadding' => 'auto', 'fgcolor' => [16, 45, 87], 'bgcolor' => [255, 255, 255]];
            $pdf->write2DBarcode($verifyurl, 'QRCODE,M', 215, 126, 48, 48, $style, 'N');

            $file = $storage->create_file_from_string($record, $pdf->Output('', 'S'));
        }
    } finally {
        $lock->release();
    }
    send_stored_file($file, 0, 0, true);
}

echo $OUTPUT->header();
echo html_writer::start_div('cetam-service');
echo html_writer::div(html_writer::tag('p','Consulte e baixe os certificados emitidos após a conclusão dos seus cursos.')
    . html_writer::link(new moodle_url('/local/portal/validar-certificado.php'),'Validar um certificado',['class'=>'portal-text-action']),'portal-page-intro');
if (!$records && !$issued) {
    echo html_writer::start_div('cetam-certificate-empty');
    echo html_writer::span('', 'fa fa-certificate cetam-service-hero-icon', ['aria-hidden' => 'true']);
    echo $OUTPUT->heading('Nenhum certificado disponível', 2);
    echo html_writer::tag('p', 'Os documentos estarão disponíveis após a conclusão do curso e a emissão do certificado.');
    echo html_writer::link(new moodle_url('/my/courses.php'), 'Acessar meus cursos', ['class' => 'btn btn-primary']);
    echo html_writer::end_div();
} else {
    $count = count($records) + count($issued);
    echo html_writer::tag('p', $count . ($count === 1 ? ' certificado disponível' : ' certificados disponíveis'),
        ['class' => 'text-secondary mb-4']);
}
$rendercertificate = static function(string $title, string $date, $download): void {
    echo html_writer::start_tag('article', ['class' => 'cetam-service-card cetam-certificate-card']);
    echo html_writer::span('', 'fa fa-certificate cetam-service-icon', ['aria-hidden' => 'true']);
    echo html_writer::tag('h3', s($title));
    echo html_writer::tag('p', s($date));
    echo html_writer::link($download, html_writer::span('', 'fa fa-download', ['aria-hidden' => 'true']) . ' Baixar PDF',
        ['class' => 'btn btn-outline-primary']);
    echo html_writer::end_tag('article');
};
echo html_writer::start_div('cetam-service-grid');
foreach ($issued as $issue) {
    $title = $issue->coursename === '--' ? $issue->certificatename : $issue->coursename;
    $rendercertificate($title, 'Emitido em ' . userdate($issue->timecreated, get_string('strftimedate', 'langconfig')),
        \block_cetamcerts\issued::download_url($issue->id));
}
foreach ($records as $record) {
    $download = new moodle_url($url, ['curso' => $record->id, 'sesskey' => sesskey()]);
    $rendercertificate($record->fullname, 'Concluído em ' . userdate($record->timecompleted, get_string('strftimedate', 'langconfig')), $download);
}
echo html_writer::end_div();
echo html_writer::end_div();
echo $OUTPUT->footer();
