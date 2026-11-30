<?php
require '/var/www/html/config.php';
require_once $CFG->dirroot . '/course/lib.php';
require_once $CFG->libdir . '/formslib.php';
require_once $CFG->dirroot . '/course/modlib.php';
require_once $CFG->libdir . '/resourcelib.php';
require_once __DIR__ . '/aula-video.php';
require_once __DIR__ . '/ebook-pdf.php';

function local_cetambi_class_json(array $result, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($result, JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    exit;
}

require_login(null, false);
$courseid = optional_param('id', 0, PARAM_INT);
if ($courseid) {
    $embeddedebook = true;
    require __DIR__ . '/ebook.php';
    exit;
}
$categories = core_course_category::make_categories_list('moodle/course:create');
if (!$categories) {
    redirect(new moodle_url('/my/'), 'Sua conta precisa de permissão para criar cursos em uma categoria.',
        null, \core\output\notification::NOTIFY_WARNING);
}

const CETAM_CLASS_MODELS = [
    'prep' => ['Preparatório', ['Boas-vindas', 'Materiais de estudo', 'Aula ao vivo', 'Exercícios e simulados']],
    'day' => ['Dia de aula EaD', ['Avisos e orientações', 'Material da aula', 'Encontro ao vivo', 'Atividade do dia']],
    'units' => ['Curso por módulos', ['Apresentação', 'Módulo 1', 'Módulo 2', 'Avaliação']],
];

class local_cetambi_create_class_form extends moodleform {
    public function definition() {
        $form = $this->_form;
        $form->addElement('header', 'classidentity', 'Dados da turma');
        $form->addElement('select', 'category', 'Categoria', $this->_customdata);
        $form->setType('category', PARAM_INT);
        foreach (['fullname' => 'Nome da turma', 'shortname' => 'Nome breve'] as $field => $label) {
            $form->addElement('text', $field, $label, ['maxlength' => 100]);
            $form->setType($field, PARAM_TEXT);
            $form->addRule($field, 'Campo obrigatório.', 'required', null, 'client');
        }
        $form->addElement('select', 'model', 'Modelo', [
            'prep' => CETAM_CLASS_MODELS['prep'][0],
            'day' => CETAM_CLASS_MODELS['day'][0],
            'units' => CETAM_CLASS_MODELS['units'][0],
        ]);
        $form->setType('model', PARAM_ALPHA);
        $form->addElement('date_selector', 'startdate', 'Início');
        $form->addElement('date_selector', 'enddate', 'Término', ['optional' => true]);
        $form->addElement('header', 'classai', 'Planejamento com IA');
        $form->addElement('textarea', 'objectives', 'Objetivos de aprendizagem', ['rows' => 3]);
        $form->setType('objectives', PARAM_TEXT);
        $form->addElement('textarea', 'source', 'Trechos da apostila para gerar sugestões', ['rows' => 5]);
        $form->setType('source', PARAM_RAW);
        $form->addElement('static', 'aiinfo', '', 'Ao gerar sugestões, os objetivos e trechos serão enviados ao provedor de IA configurado no Moodle.');
        global $USER;
        if (!\core_ai\manager::get_user_policy_status($USER->id)) {
            $form->addElement('advcheckbox', 'aiaccept', 'Uso de IA', 'Aceito enviar estes trechos ao provedor de IA.');
        }
        $form->addElement('submit', 'suggest', 'Gerar sugestões com IA');
        $form->addElement('static', 'aistatus', '', '<p id="cetam-class-status" class="mb-0" role="status"></p>');
        $form->addElement('header', 'classreview', 'Material e questionário');
        $form->addElement('textarea', 'outline', 'Material inicial editável', ['rows' => 8]);
        $form->setType('outline', PARAM_RAW);
        $form->addElement('textarea', 'questions', 'Questões editáveis', ['rows' => 5]);
        $form->setType('questions', PARAM_RAW);
        $form->addElement('static', 'questionsinfo', '', 'Uma questão por linha, no formato: pergunta | resposta correta | alternativa incorreta.');
        $form->addElement('header', 'classebook', 'E-book e arquivos');
        $form->addElement('filepicker', 'document', 'Apostila em Word', null,
            ['accepted_types' => ['.docx'], 'maxbytes' => 10 * 1024 * 1024]);
        $form->addElement('static', 'ebookinfo', '', 'O PDF com capa e timbrado ficará disponível para revisão antes de adicionar à turma.');
        $form->addElement('filemanager', 'classfiles', 'Outros materiais', null,
            ['subdirs' => 0, 'maxfiles' => 10, 'maxbytes' => 10 * 1024 * 1024]);
        $form->addElement('header', 'classlive', 'Aula ao vivo');
        $form->addElement('advcheckbox', 'addlive', '', 'Agendar uma aula junto com a turma');
        $form->addElement('text', 'livetitle', 'Título da aula', ['maxlength' => 100]);
        $form->setType('livetitle', PARAM_TEXT);
        $form->addElement('date_time_selector', 'livestart', 'Data e hora');
        $form->addElement('duration', 'liveduration', 'Duração', ['defaultunit' => MINSECS]);
        $form->setDefault('liveduration', HOURSECS);
        $formats = ['external' => 'Link de reunião'];
        if (local_cetambi_video_settings()) {
            $formats = ['embedded' => 'Videoconferência dentro do Moodle'] + $formats;
        }
        $form->addElement('select', 'videoformat', 'Formato', $formats);
        $form->setDefault('videoformat', array_key_first($formats));
        $form->addElement('url', 'meeting', 'Link da reunião');
        $form->setType('meeting', PARAM_URL);
        foreach (['livetitle', 'livestart', 'liveduration', 'videoformat', 'meeting'] as $field) {
            $form->hideIf($field, 'addlive', 'notchecked');
        }
        $form->hideIf('meeting', 'videoformat', 'eq', 'embedded');
        $form->setExpanded('classidentity', true);
        $form->setExpanded('classai', true);
        $form->setExpanded('classreview', true);
        $form->setExpanded('classebook', true);
        $form->setExpanded('classlive', true);
        $this->add_action_buttons(true, 'Criar turma e preparar materiais');
    }

    public function validation($data, $files) {
        global $DB, $USER;
        $errors = parent::validation($data, $files);
        if (!isset($this->_customdata[$data['category']])) {
            $errors['category'] = 'Escolha uma categoria disponível.';
        }
        if ($data['enddate'] && $data['enddate'] < $data['startdate']) {
            $errors['enddate'] = 'O término deve ser na data de início ou depois.';
        }
        if (!isset(CETAM_CLASS_MODELS[$data['model']])) {
            $errors['model'] = 'Selecione um modelo.';
        }
        if (!empty($data['suggest']) && !\core_ai\manager::get_user_policy_status($USER->id) && empty($data['aiaccept'])) {
            $errors['aiaccept'] = 'Confirme o uso de IA para gerar sugestões.';
        }
        if (!empty($data['suggest']) && (trim($data['source']) === '' || trim($data['objectives']) === '')) {
            $errors['source'] = 'Informe os objetivos e inclua um trecho da apostila.';
        }
        if (core_text::strlen($data['source']) > 20000 || core_text::strlen($data['objectives']) > 2000) {
            $errors['source'] = 'O limite é de 20.000 caracteres para a apostila e 2.000 para os objetivos.';
        }
        $rows = preg_split('/\R/u', trim($data['questions']), -1, PREG_SPLIT_NO_EMPTY);
        if (count($rows) > 20 || core_text::strlen($data['outline']) > 30000 || core_text::strlen($data['questions']) > 12000) {
            $errors['questions'] = 'Use até 20 questões e reduza o tamanho do material ou das perguntas.';
        }
        foreach ($rows as $row) {
            $parts = array_map('trim', explode('|', $row));
            if (count($parts) !== 3 || in_array('', $parts, true) || $parts[1] === $parts[2]) {
                $errors['questions'] = 'Cada linha precisa de uma pergunta e duas alternativas diferentes.';
                break;
            }
        }
        if ($DB->record_exists('course', ['shortname' => trim($data['shortname'])])) {
            $errors['shortname'] = 'Já existe um curso com esse nome breve.';
        }
        if (empty($data['suggest']) && !empty($data['addlive'])) {
            if (trim($data['livetitle']) === '' || core_text::strlen($data['livetitle']) > 100) {
                $errors['livetitle'] = 'Informe um título de até 100 caracteres.';
            }
            if ($data['liveduration'] < MINSECS || $data['liveduration'] > DAYSECS) {
                $errors['liveduration'] = 'Use uma duração entre 1 minuto e 24 horas.';
            }
            if (!in_array($data['videoformat'], ['embedded', 'external'], true)
                    || ($data['videoformat'] === 'embedded' && !local_cetambi_video_settings())) {
                $errors['videoformat'] = 'Selecione um formato disponível.';
            }
            if ($data['videoformat'] === 'external' && !preg_match('~^https://~i', $data['meeting'])) {
                $errors['meeting'] = 'Informe um link começando com https://.';
            }
        }
        return $errors;
    }
}

$url = new moodle_url('/local/cetambi/criar-turma.php');
$PAGE->set_context(context_system::instance());
$PAGE->set_url($url);
$PAGE->set_pagelayout('standard');
$PAGE->set_title('Criar turma');
$PAGE->set_heading('Criar turma');
$PAGE->requires->js(new moodle_url('/cetam-assets/turma-ia.js', ['v' => 2]));
$PAGE->requires->css(new moodle_url('/cetam-assets/turma-form.css', ['v' => 2]));
$async = data_submitted() && ($_SERVER['HTTP_X_CETAM_CLASS'] ?? '') === 'suggest';
$form = new local_cetambi_create_class_form($url, $categories, 'post', '', ['id' => 'cetam-class-form']);
if ($form->is_cancelled()) {
    redirect(new moodle_url('/my/courses.php'));
}
if ($data = $form->get_data()) {
    require_capability('moodle/course:create', context_coursecat::instance($data->category));
    if ($async && empty($data->suggest)) {
        local_cetambi_class_json(['success' => false, 'message' => 'Pedido de geração inválido.'], 400);
    }
    if (!empty($data->suggest)) {
        require_once __DIR__ . '/turma-atividades.php';
        local_cetambi_suggest_class($data, context_coursecat::instance($data->category), $url, $async);
    }
    require_once __DIR__ . '/turma-atividades.php';
    $usercontext = context_user::instance($USER->id);
    $storage = get_file_storage();
    $documentfiles = !empty($data->document)
        ? $storage->get_area_files($usercontext->id, 'user', 'draft', (int) $data->document, 'id', false) : [];
    $sourcefile = reset($documentfiles);
    $ebookdraft = null;
    if ($sourcefile) {
        if (strtolower(pathinfo($sourcefile->get_filename(), PATHINFO_EXTENSION)) !== 'docx'
                || $sourcefile->get_filesize() > 10 * 1024 * 1024) {
            throw new moodle_exception('invalidfiletype', 'error');
        }
        $ebookdraft = (object) ['source' => $sourcefile->get_id(), 'title' => trim($data->fullname),
            'section' => 2, 'draft' => 0];
    }
    $transaction = $DB->start_delegated_transaction();
    $data->shortname = trim($data->shortname);
    $data->format = 'topics';
    $data->visible = 0;
    $course = create_course($data);
    $context = context_course::instance($course->id);
    if (!empty($CFG->creatornewroleid) && !is_siteadmin() && !is_viewing($context, null, 'moodle/role:assign')) {
        enrol_try_internal_enrol($course->id, $USER->id, $CFG->creatornewroleid);
    }
    $sections = CETAM_CLASS_MODELS[$data->model][1];
    course_create_sections_if_missing($course, range(1, count($sections)));
    foreach ($sections as $index => $name) {
        $section = get_fast_modinfo($course)->get_section_info($index + 1, MUST_EXIST);
        course_update_section($course, $section, ['name' => $name]);
    }
    local_cetambi_populate_class($course, $data);
    if (!empty($data->classfiles) && $storage->get_area_files($usercontext->id, 'user', 'draft',
            (int) $data->classfiles, 'id', false)) {
        require_capability('mod/folder:addinstance', $context);
        local_cetambi_add_activity($course, 'folder', 2, ['name' => 'Materiais da turma', 'files' => $data->classfiles, 'display' => 0]);
    }
    if (!empty($data->addlive)) {
        local_cetambi_schedule_lesson($course, (object) [
            'title' => trim($data->livetitle), 'start' => $data->livestart, 'duration' => $data->liveduration,
            'videoformat' => $data->videoformat, 'meeting' => $data->meeting, 'plan' => '',
        ]);
    }
    $transaction->allow_commit();
    if ($ebookdraft) {
        $SESSION->cetambi_ebook[$course->id] = $ebookdraft;
    }
    $next = has_all_capabilities(['moodle/course:manageactivities', 'mod/resource:addinstance'], $context)
        ? new moodle_url('/local/cetambi/criar-turma.php', ['id' => $course->id])
        : new moodle_url('/course/view.php', ['id' => $course->id]);
    redirect($next, 'Turma criada em rascunho. Revise as atividades antes de disponibilizar o curso.');
}

if ($async) {
    local_cetambi_class_json(['success' => false,
        'message' => 'Confira os campos da turma, os objetivos e o trecho da apostila. Aceite o uso da IA se solicitado.'], 422);
}

if (isset($SESSION->cetambi_class_preview)) {
    $form->set_data($SESSION->cetambi_class_preview);
    unset($SESSION->cetambi_class_preview);
}
echo $OUTPUT->header();
echo html_writer::start_div('portal-workspace');
$tabs = '';
foreach (['classidentity' => 'Dados da turma', 'classai' => 'Planejamento', 'classreview' => 'Atividades',
        'classebook' => 'Materiais', 'classlive' => 'Aula ao vivo'] as $anchor => $label) {
    $tabs .= html_writer::link('#id_' . $anchor, $label, ['class' => 'portal-section-link']);
}
echo html_writer::tag('nav', $tabs, ['class' => 'portal-section-nav', 'aria-label' => 'Seções da criação de turma']);
echo html_writer::div(html_writer::tag('p', 'O curso começa como rascunho oculto. Você pode montar o material manualmente ou usar a IA e revisar as sugestões antes de salvar.')
    . html_writer::tag('p', 'Preencha os dados, revise o planejamento e inclua os materiais e a aula ao vivo aqui. O e-book terá uma prévia antes de ser publicado.', ['class' => 'mb-0']),
    'cetam-class-intro');
$form->display();
echo html_writer::end_div();
echo $OUTPUT->footer();
