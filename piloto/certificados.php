<?php
require '/var/www/html/config.php';
require_once $CFG->libdir . '/filelib.php';
require_login(null, false);
if (isguestuser()) {
    throw new moodle_exception('noguest');
}

$context = context_user::instance($USER->id);
$url = new moodle_url('/local/cetam-certificados.php');
$PAGE->set_context($context);
$PAGE->set_url($url);
$PAGE->set_pagelayout('standard');
$PAGE->add_body_class('cetam-service-page cetam-certificates-page');
$PAGE->requires->css(new moodle_url('/cetam-assets/servicos.css?v=4'));
$PAGE->set_title('Meus certificados');
$PAGE->set_heading('Meus certificados');
$storage = get_file_storage();
$issueid = optional_param('emissao', 0, PARAM_INT);
$hasissuedblock = class_exists(\block_cetamcerts\issued::class);
if ($issueid) {
    require_sesskey();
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
if ($hasissuedblock) {
    $certifiedcourses = $DB->get_fieldset_select('simplecertificate', 'course', '1 = 1');
    $records = array_diff_key($records, array_flip($certifiedcourses));
}

$courseid = optional_param('curso', 0, PARAM_INT);
if ($courseid) {
    require_sesskey();
    if (!isset($records[$courseid])) {
        throw new moodle_exception('invalidcourseid');
    }
    $filename = "certificado-{$courseid}.pdf";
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
            $pdf = new pdf('L', 'mm', 'A4', true, 'UTF-8');
            $pdf->setPrintHeader(false);
            $pdf->setPrintFooter(false);
            $pdf->SetMargins(24, 28, 24);
            $pdf->AddPage();
            $pdf->SetFont('freesans', 'B', 26);
            $pdf->SetTextColor(9, 101, 79);
            $pdf->MultiCell(0, 16, 'Certificado de conclusão', 0, 'C');
            $pdf->SetFont('freesans', '', 15);
            $pdf->SetTextColor(18, 51, 52);
            $pdf->Ln(12);
            $pdf->MultiCell(0, 12, fullname($USER), 0, 'C');
            $pdf->MultiCell(0, 12, 'Concluiu o curso ' . $records[$courseid]->fullname, 0, 'C');
            $pdf->MultiCell(0, 12, userdate($records[$courseid]->timecompleted, get_string('strftimedate', 'langconfig')), 0, 'C');
            $pdf->Ln(12);
            $pdf->MultiCell(0, 12, 'CETAM EaD Piloto · Certificado de demonstração', 0, 'C');
            $file = $storage->create_file_from_string($record, $pdf->Output('', 'S'));
        }
    } finally {
        $lock->release();
    }
    send_stored_file($file, 0, 0, true);
}

echo $OUTPUT->header();
echo html_writer::start_div('cetam-service');
if (!$records && !$issued) {
    echo html_writer::start_div('cetam-certificate-empty');
    echo html_writer::span('', 'fa fa-certificate cetam-service-hero-icon', ['aria-hidden' => 'true']);
    echo $OUTPUT->heading('Seus certificados ficam aqui', 2);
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
