<?php
require_once __DIR__ . '/ferramentas-turma.php';

class local_cetambi_live_form extends local_cetambi_section_form {
    public function definition() {
        $form = $this->_form;
        $form->addElement('header', 'livebasics', '1. Dados da aula ao vivo');
        $this->add_course_fields(false);
        $form->addElement('date_time_selector', 'start', 'Data e hora de início da aula');
        $form->addElement('date_time_selector', 'end', 'Data e hora de término da aula');
        $form->setDefault('end', time() + HOURSECS);
        $form->addElement('duration', 'duration', 'Duração estimada', ['defaultunit' => MINSECS]);
        $form->setDefault('duration', HOURSECS);
        $form->addElement('static', 'durationpresets', '', '<div class="cetam-duration-presets" data-duration-target="duration" data-start-field="start" data-end-field="end"></div>');

        $formats = ['external' => 'Link externo (Meet, Zoom, Teams...)'];
        if (local_cetambi_video_settings()) {
            $formats = ['embedded' => 'Videoconferência dentro do Moodle'] + $formats;
        }
        $form->addElement('select', 'videoformat', 'Como a turma vai participar?', $formats);
        $form->setDefault('videoformat', array_key_first($formats));
        $form->addElement('url', 'meeting', 'Link da reunião', ['placeholder' => 'https://meet.google.com/...']);
        $form->setType('meeting', PARAM_URL);
        $form->hideIf('meeting', 'videoformat', 'eq', 'embedded');
        $form->addElement('advcheckbox', 'substitutive', '', 'Esta aula é uma reposição / aula substitutiva');
        $form->addElement('text', 'replacementreference', 'Aula substituída (referência)', [
            'maxlength' => 150,
            'placeholder' => 'Ex.: Aula 03 — 12/11 (reposição)',
        ]);
        $form->setType('replacementreference', PARAM_TEXT);
        $form->hideIf('replacementreference', 'substitutive', 'notchecked');

        $form->addElement('header', 'livematerials', '2. Orientações e arquivos da aula (opcional)');
        $form->addElement('textarea', 'plan', 'Orientações para a turma', [
            'rows' => 4,
            'maxlength' => 5000,
            'placeholder' => 'Informe tópicos do encontro, recomendações ou materiais prévios.',
        ]);
        $form->setType('plan', PARAM_TEXT);
        if (has_capability('mod/folder:addinstance', context_course::instance($this->_customdata->id))) {
            $form->addElement('filemanager', 'materials', 'Arquivos da aula', null,
                ['subdirs' => 0, 'maxfiles' => 10, 'maxbytes' => 10 * 1024 * 1024]);
        }

        $form->setExpanded('livebasics', true);
        $form->setExpanded('livematerials', false);
        $this->add_action_buttons(true, 'Criar aula ao vivo');
    }

    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (!in_array($data['videoformat'] ?? '', ['embedded', 'external'], true)
                || ($data['videoformat'] === 'embedded' && !local_cetambi_video_settings())) {
            $errors['videoformat'] = 'A videoconferência integrada está indisponível.';
        }
        if (($data['videoformat'] ?? '') === 'external' && (!filter_var($data['meeting'], FILTER_VALIDATE_URL) || !preg_match('~^https://~i', $data['meeting']))) {
            $errors['meeting'] = 'Informe o endereço completo da reunião, começando com https://.';
        }
        if (!empty($data['end']) && $data['end'] <= $data['start']) {
            $errors['end'] = 'A hora de término deve ser posterior à hora de início.';
        }
        $dur = (!empty($data['end']) && $data['end'] > $data['start']) ? ($data['end'] - $data['start']) : (int) $data['duration'];
        if ($dur < MINSECS || $dur > DAYSECS) {
            $errors['duration'] = 'Informe uma duração entre 1 minuto e 24 horas.';
        }
        if (core_text::strlen($data['plan']) > 5000) {
            $errors['plan'] = 'Escreva até 5.000 caracteres nas orientações.';
        }
        if (!empty($data['substitutive']) && trim($data['replacementreference'] ?? '') === '') {
            $errors['replacementreference'] = 'Informe qual aula esta reposição substitui.';
        }
        return $errors;
    }
}

[$course, $context, $url] = local_cetambi_course_tool('agendar-aula', 'Agendar aula ao vivo', 'mod/url:addinstance');
require_capability('moodle/calendar:manageentries', $context);
require_capability('moodle/course:update', $context);
$PAGE->requires->css(\local_cetambi\assets::url('turma-form.css'));
$PAGE->requires->js(\local_cetambi\assets::url('turma-ia.js'));

$courseurl = new moodle_url('/course/view.php', ['id' => $course->id]);
$form = new local_cetambi_live_form($url, $course, 'post', '', ['id' => 'cetam-lesson-form', 'class' => 'cetam-workflow-form']);
if ($form->is_cancelled()) {
    redirect($courseurl);
}
if ($data = $form->get_data()) {
    if (!empty($data->end) && $data->end > $data->start) {
        $data->duration = $data->end - $data->start;
    }
    $sectionurl = local_cetambi_schedule_lesson($course, $data);
    redirect($sectionurl, 'Aula criada na sala e adicionada ao calendário da turma.', null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo html_writer::start_div('portal-workspace');
echo html_writer::div(
    html_writer::div(
        html_writer::tag('span', 'AULA AO VIVO · ' . format_string($course->shortname, true, ['context' => $context]), ['class' => 'cetam-flow-kicker'])
        . html_writer::tag('h2', 'Agendar encontro da turma')
        . html_writer::tag('p', 'A aula ganha uma seção própria na sala e aparece automaticamente no calendário dos estudantes.', ['class' => 'mb-0']),
        'cetam-flow-intro-copy'
    )
    . html_writer::link($courseurl,
        html_writer::span('', 'fa fa-arrow-left', ['aria-hidden' => 'true']) . ' Voltar à turma',
        ['class' => 'btn btn-outline-primary']),
    'cetam-class-intro cetam-flow-header'
);
$form->display();
echo html_writer::end_div();
echo $OUTPUT->footer();
