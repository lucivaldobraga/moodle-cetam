<?php
require_once dirname(__DIR__, 3) . '/config.php';
require_once __DIR__ . '/aula-video.php';

$courseid = required_param('id', PARAM_INT);
$cmid = optional_param('cmid', 0, PARAM_INT);
$export = optional_param('export', '', PARAM_ALPHA);

$course = get_course($courseid);
require_login($course);
$context = context_course::instance($course->id);
require_capability('moodle/course:manageactivities', $context);

local_cetambi_ensure_attendance_table();

// Identificar aulas ao vivo do curso (ou permitir Chamada Geral da Turma com cmid = 0).
$modinfo = get_fast_modinfo($course);
$lessons = [0 => 'Chamada Geral da Turma (Registro Manual)'];
foreach ($modinfo->get_cms() as $cm) {
    if ($cm->modname === 'page' || ($cm->modname === 'url' && (local_cetambi_video_room($cm) || stripos($cm->name, 'aula') !== false))) {
        $sec = $modinfo->get_section_info($cm->sectionnum);
        $secname = ($sec && trim((string) $sec->name) !== '') ? trim($sec->name) : $cm->name;
        $lessons[(int) $cm->id] = format_string($secname) . ' (' . format_string($cm->name) . ')';
    }
}
if (!isset($lessons[$cmid])) {
    $lessonkeys = array_keys($lessons);
    $cmid = count($lessonkeys) > 1 ? (int) $lessonkeys[1] : 0;
}

$url = new moodle_url('/local/portal/presenca-aula.php', ['id' => $course->id, 'cmid' => $cmid]);
$PAGE->set_context($context);
$PAGE->set_url($url);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title('Lista de presença · ' . format_string($course->shortname));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->add_body_class('cetam-service-page');
$PAGE->requires->css(new moodle_url('/portal-assets/servicos.css?v=14'));
$PAGE->requires->css(new moodle_url('/portal-assets/turma-form.css?v=5'));

$statuslabels = [
    'pending' => 'Aguardando confirmação',
    'present' => 'Presente',
    'late' => 'Atrasado',
    'excused' => 'Justificado',
    'absent' => 'Ausente',
];

// Buscar estudantes inscritos na turma.
$students = get_enrolled_users($context, 'moodle/course:isincompletionreports', 0, 'u.*', 'u.firstname ASC, u.lastname ASC');
$records = $DB->get_records('local_cetambi_attendance', ['courseid' => $course->id, 'cmid' => $cmid]);
$byuser = [];
foreach ($records as $rec) {
    $byuser[(int) $rec->userid] = $rec;
}

// Processar salvamento manual da chamada pelo professor.
if (data_submitted() && optional_param('saveattendance', 0, PARAM_BOOL)) {
    require_sesskey();
    $lock = \core\lock\lock_config::get_lock_factory('local_cetambi')
        ->get_lock("attendance-$courseid-$cmid", 10);
    if (!$lock) {
        throw new moodle_exception('locktimeout');
    }
    \core_shutdown_manager::register_function(static function() use ($lock) {
        $lock->release();
    });
    $records = $DB->get_records('local_cetambi_attendance', ['courseid' => $courseid, 'cmid' => $cmid]);
    $byuser = [];
    foreach ($records as $rec) {
        $byuser[(int) $rec->userid] = $rec;
    }
    $statuses = optional_param_array('status', [], PARAM_ALPHA);
    $notes = optional_param_array('notes', [], PARAM_TEXT);
    $now = time();

    $transaction = $DB->start_delegated_transaction();
    foreach ($students as $student) {
        $uid = (int) $student->id;
        $st = $statuses[$uid] ?? 'absent';
        if (!isset($statuslabels[$st])) {
            $st = 'absent';
        }
        $note = core_text::substr(trim((string) ($notes[$uid] ?? '')), 0, 250);
        if (isset($byuser[$uid])) {
            $rec = $byuser[$uid];
            $rec->status = $st;
            $rec->notes = $note;
            $rec->teacherid = (int) $USER->id;
            $rec->timemodified = $now;
            $DB->update_record('local_cetambi_attendance', $rec);
        } else {
            $DB->insert_record('local_cetambi_attendance', (object) [
                'courseid' => $course->id,
                'cmid' => $cmid,
                'userid' => $uid,
                'status' => $st,
                'firstjoined' => 0,
                'lastjoined' => 0,
                'joincount' => 0,
                'teacherid' => (int) $USER->id,
                'notes' => $note,
                'timemodified' => $now,
            ]);
        }
    }
    $transaction->allow_commit();
    redirect($url, 'Lista de presença salva com sucesso!', null, \core\output\notification::NOTIFY_SUCCESS);
}

$durations = local_cetambi_video_durations((int)$course->id, $cmid);

// Exportação em CSV.
if ($export === 'csv') {
    require_sesskey();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="presenca-turma-' . $course->id . '-aula-' . $cmid . '.csv"');
    header('Cache-Control: no-store');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Turma', 'Aula / Encontro', 'Estudante', 'E-mail', 'Situação de Presença', 'Primeira Entrada (Vídeo)', 'Última Entrada (Vídeo)', 'Acessos à Sala', 'Tempo estimado (HH:MM:SS)', 'Observações'], ';');
    foreach ($students as $student) {
        $rec = $byuser[(int) $student->id] ?? null;
        $st = $statuslabels[local_cetambi_attendance_status($rec)] ?? 'Aguardando confirmação';
        fputcsv($out, array_map(static function($value) {
            $text = (string) $value;
            return preg_match('/^[\\s]*[=+@-]/u', $text) ? "'" . $text : $text;
        }, [
            format_string($course->fullname),
            $lessons[$cmid] ?? 'Aula ao vivo',
            fullname($student),
            $student->email,
            $st,
            ($rec && $rec->firstjoined) ? userdate($rec->firstjoined, '%d/%m/%Y %H:%M', 'America/Manaus') : '—',
            ($rec && $rec->lastjoined) ? userdate($rec->lastjoined, '%d/%m/%Y %H:%M', 'America/Manaus') : '—',
            $rec ? (int) $rec->joincount : 0,
            isset($durations[$student->id]) ? local_cetambi_video_duration_label($durations[$student->id]) : '—',
            $rec ? $rec->notes : '',
        ]), ';');
    }
    fclose($out);
    exit;
}

// Calcular indicadores de presença.
$counts = ['present' => 0, 'late' => 0, 'excused' => 0, 'absent' => 0, 'pending' => 0, 'auto' => 0];
foreach ($students as $student) {
    $rec = $byuser[(int) $student->id] ?? null;
    $st = local_cetambi_attendance_status($rec);
    $counts[$st] = ($counts[$st] ?? 0) + 1;
    if ($rec && (int) $rec->joincount > 0) {
        $counts['auto']++;
    }
}

$courseurl = new moodle_url('/course/view.php', ['id' => $course->id]);

echo $OUTPUT->header();
echo html_writer::start_div('cetam-service');

echo html_writer::div(
    html_writer::div(
        html_writer::tag('span', 'CONTROLE DE FREQUÊNCIA · ' . format_string($course->shortname), ['class' => 'cetam-flow-kicker'])
        . html_writer::tag('h2', 'Registro de Presença e Participação da Aula')
        . html_writer::tag('p', 'O acesso e o tempo estimado são informados pelo navegador da videoconferência, com atualização a cada 30 segundos e sem somar abas simultâneas. Esses dados não comprovam a permanência na chamada. A frequência automática fica aguardando confirmação: revise os registros e salve a presença. Registros anteriores a este recurso podem não ter duração.', ['class' => 'mb-0']),
        'cetam-flow-intro-copy'
    )
    . html_writer::div(
        html_writer::link(new moodle_url($url, ['export' => 'csv', 'sesskey' => sesskey()]),
            html_writer::span('', 'fa fa-download', ['aria-hidden' => 'true']) . ' Exportar CSV',
            ['class' => 'btn btn-outline-primary'])
        . html_writer::link(new moodle_url('/local/portal/agendar-aula.php', ['id' => $course->id]),
            html_writer::span('', 'fa fa-video-camera', ['aria-hidden' => 'true']) . ' Nova aula ao vivo',
            ['class' => 'btn btn-outline-primary'])
        . html_writer::link($courseurl,
            html_writer::span('', 'fa fa-arrow-left', ['aria-hidden' => 'true']) . ' Voltar à turma',
            ['class' => 'btn btn-outline-primary']),
        'd-flex flex-wrap gap-2'
    ),
    'cetam-class-intro cetam-flow-header'
);

// KPIs da chamada
echo html_writer::start_div('cetam-ticket-kpis mb-4');
foreach ([
    ['Inscritos na turma', count($students), 'cetam-ticket-kpi--open'],
    ['Presentes / Atrasados', $counts['present'] + $counts['late'], 'cetam-ticket-kpi--resolved'],
    ['Entraram na videoconferência', $counts['auto'], 'cetam-ticket-kpi--newtickets'],
    ['Ausentes / Pendentes', $counts['absent'] + $counts['pending'], 'cetam-ticket-kpi--unassigned'],
] as [$klabel, $kval, $kcls]) {
    echo html_writer::div(
        html_writer::tag('dt', s($klabel)) . html_writer::tag('dd', s((string) $kval)),
        'cetam-ticket-kpi ' . $kcls
    );
}
echo html_writer::end_div();

echo html_writer::start_tag('section', ['class' => 'cetam-service-section mt-0']);

// Seletor de aula ao vivo
echo html_writer::start_tag('form', ['method' => 'get', 'action' => $url->out_omit_querystring(), 'class' => 'd-flex flex-wrap align-items-end gap-3 mb-4 pb-3 border-bottom']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'id', 'value' => $course->id]);
echo html_writer::div(
    html_writer::tag('label', 'Selecionar aula / encontro:', ['for' => 'attendance-cmid', 'class' => 'form-label fw-bold mb-1'])
    . html_writer::select($lessons, 'cmid', $cmid, false, ['id' => 'attendance-cmid', 'class' => 'form-select', 'onchange' => 'this.form.submit()']),
    'flex-grow-1'
);
echo html_writer::tag('button', 'Carregar chamada', ['type' => 'submit', 'class' => 'btn btn-outline-primary']);
echo html_writer::end_tag('form');

if (!$students) {
    echo html_writer::div('Nenhum participante inscrito nesta turma até o momento.', 'ticket-empty');
} else {
    echo html_writer::start_tag('form', ['method' => 'post', 'action' => $url->out(false), 'id' => 'portal-attendance-form']);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'saveattendance', 'value' => '1']);

    echo html_writer::div(
        html_writer::tag('span', count($students) . ' participantes listados', ['class' => 'fw-bold text-body-secondary'])
        . html_writer::div(
            html_writer::tag('button',
                html_writer::span('', 'fa fa-check-circle-o me-1', ['aria-hidden' => 'true']) . 'Marcar todos como Presentes',
                ['type' => 'button', 'class' => 'btn btn-sm btn-outline-primary', 'data-mark-all' => 'present'])
            . html_writer::tag('button',
                html_writer::span('', 'fa fa-save me-1', ['aria-hidden' => 'true']) . 'Salvar lista de presença',
                ['type' => 'submit', 'class' => 'btn btn-sm btn-primary']),
            'd-flex flex-wrap gap-2'
        ),
        'd-flex flex-wrap align-items-center justify-content-between gap-2 mb-3'
    );

    $table = new html_table();
    $table->attributes['class'] = 'generaltable table align-middle';
    $table->head = ['Participante', 'Acesso automático ao vídeo', 'Tempo estimado', 'Situação na chamada', 'Observação (opcional)'];

    foreach ($students as $student) {
        $uid = (int) $student->id;
        $rec = $byuser[$uid] ?? null;
        $currentstatus = local_cetambi_attendance_status($rec);

        $studentcell = html_writer::tag('strong', s(fullname($student)))
            . html_writer::empty_tag('br')
            . html_writer::tag('small', s($student->email), ['class' => 'text-body-secondary']);

        if ($rec && (int) $rec->joincount > 0) {
            $videocell = html_writer::span(
                html_writer::span('', 'fa fa-video-camera me-1', ['aria-hidden' => 'true'])
                . 'Entrou (' . (int) $rec->joincount . 'x)',
                'ticket-status ticket-status--resolved'
            )
            . html_writer::empty_tag('br')
            . html_writer::tag('small',
                '1ª entrada: ' . userdate($rec->firstjoined, '%d/%m %H:%M', 'America/Manaus')
                . ($rec->lastjoined > $rec->firstjoined ? ' · Última: ' . userdate($rec->lastjoined, '%H:%M', 'America/Manaus') : ''),
                ['class' => 'text-body-secondary']);
        } else {
            $videocell = html_writer::span('Sem entrada automática', 'text-body-secondary small');
        }

        $statusselect = html_writer::select(
            $statuslabels,
            "status[{$uid}]",
            $currentstatus,
            false,
            ['class' => 'form-select form-select-sm', 'data-attendance-select' => '1', 'aria-label' => 'Presença de ' . fullname($student)]
        );

        $noteinput = html_writer::empty_tag('input', [
            'type' => 'text',
            'name' => "notes[{$uid}]",
            'value' => $rec ? $rec->notes : '',
            'maxlength' => 250,
            'class' => 'form-control form-control-sm',
            'placeholder' => 'Ex.: Participou das atividades / Justificou',
            'aria-label' => 'Observação sobre ' . fullname($student),
        ]);

        $table->data[] = [$studentcell, $videocell, isset($durations[$uid]) ? local_cetambi_video_duration_label($durations[$uid]) : '—', $statusselect, $noteinput];
    }

    echo html_writer::div(html_writer::table($table), 'table-responsive');
    echo html_writer::div(
        html_writer::tag('button',
            html_writer::span('', 'fa fa-save me-1', ['aria-hidden' => 'true']) . 'Salvar lista de presença',
            ['type' => 'submit', 'class' => 'btn btn-primary'])
        . html_writer::link(new moodle_url($url, ['export' => 'csv', 'sesskey' => sesskey()]),
            html_writer::span('', 'fa fa-download me-1', ['aria-hidden' => 'true']) . 'Exportar lista em CSV',
            ['class' => 'btn btn-outline-primary']),
        'd-flex flex-wrap gap-2 mt-3'
    );
    echo html_writer::end_tag('form');
}

echo html_writer::end_tag('section');

echo html_writer::tag('script', "
document.querySelectorAll('[data-mark-all]').forEach(btn => {
    btn.addEventListener('click', () => {
        const val = btn.getAttribute('data-mark-all');
        document.querySelectorAll('[data-attendance-select]').forEach(sel => {
            sel.value = val;
        });
    });
});
");

echo html_writer::end_div();
echo $OUTPUT->footer();
