<?php
require_once __DIR__ . '/ferramentas-turma.php';

class local_cetambi_live_form extends local_cetambi_section_form {
    public function definition() {
        $this->add_course_fields(false);
        $form = $this->_form;
        $form->addElement('date_time_selector', 'start', 'Data e hora da aula');
        $form->addElement('duration', 'duration', 'Duração', ['defaultunit' => MINSECS]);
        $form->setDefault('duration', HOURSECS);
        $formats = ['external' => 'Link externo'];
        if (local_cetambi_video_settings()) {
            $formats = ['embedded' => 'Videoconferência dentro do Moodle'] + $formats;
        }
        $form->addElement('select', 'videoformat', 'Como a turma vai participar?', $formats);
        $form->setDefault('videoformat', array_key_first($formats));
        $form->addElement('url', 'meeting', 'Link da reunião');
        $form->setType('meeting', PARAM_URL);
        $form->hideIf('meeting', 'videoformat', 'eq', 'embedded');
        $form->addElement('textarea', 'plan', 'Orientações para a turma', ['rows' => 4, 'maxlength' => 5000]);
        $form->setType('plan', PARAM_TEXT);
        if (has_capability('mod/folder:addinstance', context_course::instance($this->_customdata->id))) {
            $form->addElement('filemanager', 'materials', 'Arquivos da aula', null,
                ['subdirs' => 0, 'maxfiles' => 10, 'maxbytes' => 10 * 1024 * 1024]);
        }
        $this->add_action_buttons(false, 'Criar espaço da aula');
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
        if ($data['duration'] < MINSECS || $data['duration'] > DAYSECS) {
            $errors['duration'] = 'Informe uma duração entre 1 minuto e 24 horas.';
        }
        if (core_text::strlen($data['plan']) > 5000) {
            $errors['plan'] = 'Escreva até 5.000 caracteres nas orientações.';
        }
        return $errors;
    }
}

[$course, $context, $url] = local_cetambi_course_tool('agendar-aula', 'Agendar aula ao vivo', 'mod/url:addinstance');
require_capability('moodle/calendar:manageentries', $context);
require_capability('moodle/course:update', $context);
$form = new local_cetambi_live_form($url, $course);
if ($data = $form->get_data()) {
    $sectionurl = local_cetambi_schedule_lesson($course, $data);
    redirect($sectionurl, 'Aula criada no curso e no calendário. Para adicionar provas e outros recursos, ative o modo de edição nesta seção.');
}

echo $OUTPUT->header();
echo html_writer::tag('p', 'A aula terá uma seção própria com a videoconferência e os arquivos. Você pode adicionar provas, tarefas e outros materiais nessa seção.');
$form->display();
echo $OUTPUT->footer();
