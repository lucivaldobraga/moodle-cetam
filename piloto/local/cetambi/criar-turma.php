<?php
require '/var/www/html/config.php';
require_once $CFG->dirroot . '/course/lib.php';
require_once $CFG->libdir . '/formslib.php';
require_once $CFG->dirroot . '/course/modlib.php';
require_once $CFG->libdir . '/resourcelib.php';
require_once __DIR__ . '/aula-video.php';
require_once __DIR__ . '/ebook-pdf.php';
require_once __DIR__ . '/turma-questoes.php';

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
    redirect(new moodle_url('/local/portal/ebook.php', ['id' => $courseid]));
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
    'gamified' => ['Sala gamificada', ['Boas-vindas', 'Missões de aprendizagem', 'Materiais', 'Desafio final']],
];

class local_cetambi_create_class_form extends moodleform {
    public function definition() {
        $form = $this->_form;
        $haspreview = !empty($this->_customdata['haspreview']);
        $categories = $this->_customdata['categories'];

        $form->addElement('header', 'classidentity', '1. Dados essenciais da turma');
        $form->addElement('select', 'category', 'Categoria', $categories);
        $form->setType('category', PARAM_INT);
        $form->addElement('text', 'fullname', 'Nome da turma', [
            'maxlength' => 100,
            'placeholder' => 'Ex.: Informática Básica — Turma 2026.1',
        ]);
        $form->setType('fullname', PARAM_TEXT);
        $form->addRule('fullname', 'Informe o nome da turma.', 'required', null, 'client');

        $form->addElement('text', 'shortname', 'Código / nome breve', [
            'maxlength' => 100,
            'placeholder' => 'Gerado automaticamente pelo nome (você pode editar)',
        ]);
        $form->setType('shortname', PARAM_TEXT);
        $form->addRule('shortname', 'Informe um código curto para a turma.', 'required', null, 'client');

        $form->addElement('select', 'model', 'Estrutura inicial da sala', [
            'prep' => CETAM_CLASS_MODELS['prep'][0],
            'day' => CETAM_CLASS_MODELS['day'][0],
            'units' => CETAM_CLASS_MODELS['units'][0],
            'gamified' => CETAM_CLASS_MODELS['gamified'][0],
        ]);
        $form->setType('model', PARAM_ALPHA);
        $form->addElement('static', 'modelpreview', '', '<div id="cetam-model-preview" class="cetam-model-preview" aria-live="polite"></div>');

        $form->addElement('date_time_selector', 'startdate', 'Data e hora de início');
        $form->addElement('date_time_selector', 'enddate', 'Data e hora de término (opcional)', ['optional' => true]);
        $form->addElement('advcheckbox', 'publishnow', 'Visibilidade inicial', 'Publicar turma imediatamente para os alunos (desmarcado = salvar em rascunho)');

        $form->addElement('advcheckbox','addlive','','Aula ao vivo');
        $form->addElement('advcheckbox','substitutive','','Esta sala corresponde a uma aula substitutiva');
        $form->addElement('text','replacementreference','Aula substituída (referência)');$form->setType('replacementreference',PARAM_TEXT);$form->hideIf('replacementreference','substitutive','notchecked');
        $form->addElement('header', 'classlive', '2. Aula ao vivo');
        $form->addElement('text', 'livetitle', 'Título da aula', [
            'maxlength' => 100,
            'placeholder' => 'Ex.: Aula inaugural ao vivo',
        ]);
        $form->setType('livetitle', PARAM_TEXT);
        $form->addElement('date_time_selector', 'livestart', 'Data e hora de início da aula');
        $form->addElement('date_time_selector', 'liveend', 'Data e hora de término da aula');
        $form->setDefault('liveend', time() + HOURSECS);
        $form->addElement('duration', 'liveduration', 'Duração estimada', ['defaultunit' => MINSECS]);
        $form->setDefault('liveduration', HOURSECS);
        $form->addElement('static', 'livedurationpresets', '', '<div class="cetam-duration-presets" data-duration-target="liveduration" data-start-field="livestart" data-end-field="liveend"></div>');
        $formats = ['external' => 'Link externo de reunião (Meet, Zoom, Teams...)'];
        if (local_cetambi_video_settings()) {
            $formats = ['embedded' => 'Videoconferência dentro do Moodle'] + $formats;
        }
        $form->addElement('select', 'videoformat', 'Formato da aula', $formats);
        $form->setDefault('videoformat', array_key_first($formats));
        $form->addElement('url', 'meeting', 'Link da reunião', ['placeholder' => 'https://meet.google.com/...']);
        $form->setType('meeting', PARAM_URL);
        foreach (['livetitle', 'livestart', 'liveend', 'liveduration', 'livedurationpresets', 'videoformat', 'meeting'] as $field) {
            $form->hideIf($field, 'addlive', 'notchecked');
        }
        $form->hideIf('meeting', 'videoformat', 'eq', 'embedded');

        $form->addElement('header','classai','3. Planejamento pedagógico e IA');
        $form->addElement('advcheckbox','generatecomplete','','Criar a sala completa com IA, em rascunho para revisão');$form->setDefault('generatecomplete',1);
        $form->addElement('textarea','topic','Tema da aula / unidade',['rows'=>2,'placeholder'=>'Informe o tema central e os conteúdos que devem ser abordados.']);$form->setType('topic',PARAM_TEXT);
        $form->addElement('textarea','lessontopics','Temas das aulas (um por linha)',['rows'=>4,'placeholder'=>'Opcional: informe um tema por aula. Se deixar vazio, a IA propõe a sequência para sua revisão.']);$form->setType('lessontopics',PARAM_TEXT);
        $form->addElement('select','lessoncount','Quantidade de aulas',[4=>'4 aulas',6=>'6 aulas',8=>'8 aulas']);$form->setDefault('lessoncount',8);$form->setType('lessoncount',PARAM_INT);

        $form->addElement('textarea', 'objectives', 'Objetos de aprendizagem', [
            'rows' => 3,
            'placeholder' => 'Descreva as aprendizagens esperadas e os conteúdos a desenvolver.',
        ]);
        $form->setType('objectives', PARAM_TEXT);
        $form->addElement('textarea', 'methodology', 'Metodologia de ensino', [
            'rows' => 5,
            'placeholder' => 'Descreva como as aulas devem acontecer: exemplos, projetos, prática, discussão, estudo de casos...',
        ]);
        $form->setType('methodology', PARAM_TEXT);
        $form->addElement('textarea','socialskills','Habilidades socioemocionais (opcional)',['rows'=>2]);$form->setType('socialskills',PARAM_TEXT);
        $form->addElement('select','materialtype','Materiais gerados',['book'=>'Apostila','questions'=>'Caderno de questões','both'=>'Apostila e caderno de questões']);$form->setDefault('materialtype','both');
        $form->addElement('select','materiallevel','Nível / extensão da apostila',['introductory'=>'Introdutório - aproximadamente 10 páginas','intermediate'=>'Intermediário - aproximadamente 20 páginas','advanced'=>'Avançado - aproximadamente 40 páginas']);$form->setDefault('materiallevel','introductory');
        $form->addElement('select','booktheme','Identidade visual',array_map(static fn($theme)=>$theme['label'],local_cetambi_ebook_themes()));
        $form->disabledIf('publishnow','generatecomplete','checked');
        $form->addElement('static', 'aiinfo', '', '<span class="text-body-secondary small">Ao gerar a sala, o planejamento é enviado ao provedor de IA configurado. A geração pode ter custo. Os materiais ficam ocultos até a revisão docente.</span>');
        global $USER;
        if (!\core_ai\manager::get_user_policy_status($USER->id)) {
            $form->addElement('advcheckbox', 'aiaccept', 'Termo de uso de IA', 'Aceito enviar este planejamento ao provedor de IA.');
        }
        $form->addElement('submit', 'suggest', 'Prévia rápida do planejamento');
        $form->addElement('static', 'aistatus', '', '<p id="cetam-class-status" class="mb-0" role="status"></p>');

        $form->addElement('header', 'classreview', '4. Material manual e questionário (opcional)');
        $form->addElement('textarea', 'outline', 'Material inicial editável', [
            'rows' => 7,
            'placeholder' => 'Escreva orientações, resumo das aulas ou use o rascunho gerado pela IA.',
        ]);
        $form->setType('outline', PARAM_RAW);
        $form->addElement('textarea', 'questions', 'Questões do questionário', [
            'rows' => 5,
            'placeholder' => 'Qual é a tecla de atalho para copiar? | Ctrl + C | Ctrl + V',
        ]);
        $form->setType('questions', PARAM_RAW);
        $form->addElement('static', 'questionsinfo', '',
            '<div class="cetam-questions-help">'
            . '<span>Uma questão por linha: <code>pergunta | resposta correta | alternativa incorreta</code>.</span>'
            . '<button type="button" class="btn btn-outline-primary btn-sm" data-insert-question="1">+ Inserir modelo de questão</button>'
            . '</div>');

        $bankoptions = $this->_customdata['bankoptions'];
        $form->addElement('autocomplete', 'bankquestions', 'Reaproveitar questões existentes', $bankoptions,
            ['multiple' => true, 'placeholder' => 'Busque pelo nome da questão ou categoria']);
        $form->setType('bankquestions', PARAM_INT);
        $form->addElement('static', 'bankquestionsinfo', '', '<span class="text-body-secondary small">'
            . ($bankoptions ? 'Selecione questões que você pode visualizar e usar. Até 20 questões no total, somando as digitadas acima. A versão selecionada será vinculada ao questionário; o banco original será preservado.'
                : 'Nenhuma questão pronta está disponível para sua conta. Crie questões acima ou solicite acesso ao banco do curso.')
            . '</span>');

        $form->addElement('header', 'classebook', '5. Identidade visual, Word e arquivos');
        $form->addElement('filepicker', 'document', 'Apostila em Word (.docx)', null,
            ['accepted_types' => ['.docx'], 'maxbytes' => 10 * 1024 * 1024]);
        $form->addElement('static', 'ebookinfo', '', '<span class="text-body-secondary small">Ao enviar um .docx, você verá a prévia em PDF com capa e timbrado logo após criar a turma.</span>');
        $form->addElement('filemanager', 'classfiles', 'Outros materiais da turma', null,
            ['subdirs' => 0, 'maxfiles' => 10, 'maxbytes' => 10 * 1024 * 1024]);

        $form->addElement('submit', 'submitbutton', 'Criar turma');
        $form->closeHeaderBefore('submitbutton');

        // Apenas os dados essenciais abrem expandidos para agilizar a criação; demais etapas abrem sob demanda.
        $form->setExpanded('classidentity', true);
        $form->setExpanded('classai', false);
        $form->setExpanded('classreview', $haspreview);
        $form->setExpanded('classebook', false);
        $form->setExpanded('classlive', false);

    }

    public function validation($data, $files) {
        global $DB, $USER;
        $errors = parent::validation($data, $files);
        $categories = $this->_customdata['categories'];
        if (!isset($categories[$data['category']])) {
            $errors['category'] = 'Escolha uma categoria disponível.';
        }
        if ($data['enddate'] && $data['enddate'] < $data['startdate']) {
            $errors['enddate'] = 'O término deve ser na data de início ou depois.';
        }
        if (!isset(CETAM_CLASS_MODELS[$data['model']])) {
            $errors['model'] = 'Selecione um modelo.';
        }
        if ((!empty($data['suggest']) || !empty($data['generatecomplete'])) && !\core_ai\manager::get_user_policy_status($USER->id) && empty($data['aiaccept'])) {
            $errors['aiaccept'] = 'Confirme o uso de IA para gerar sugestões.';
        }
        if ((!empty($data['suggest']) || !empty($data['generatecomplete'])) && (trim($data['methodology']??'') === '' || trim($data['objectives']) === '' || trim($data['topic']??'')==='')) {
            $errors['methodology'] = 'Informe tema, objetos de aprendizagem e metodologia.';
        }
        if (core_text::strlen($data['methodology']) > 12000 || core_text::strlen($data['objectives']) > 2000) {
            $errors['methodology'] = 'Use até 12.000 caracteres na metodologia e 2.000 nos objetos de aprendizagem.';
        }
        $topics=preg_split('/\R/u',trim($data['lessontopics']??''),-1,PREG_SPLIT_NO_EMPTY);if($topics&&count($topics)!==(int)$data['lessoncount'])$errors['lessontopics']='Informe um tema para cada aula, conforme a quantidade selecionada.';
        if(core_text::strlen($data['lessontopics']??'')>4000)$errors['lessontopics']='Use até 4.000 caracteres.';
        if(core_text::strlen($data['topic']??'')>500)$errors['topic']='Use até 500 caracteres no tema.';
        if(core_text::strlen($data['socialskills']??'')>4000)$errors['socialskills']='Use até 4.000 caracteres.';
        if(!empty($data['substitutive'])&&trim($data['replacementreference']??'')==='')$errors['replacementreference']='Identifique a aula substituída.';
        $rows = preg_split('/\R/u', trim($data['questions']), -1, PREG_SPLIT_NO_EMPTY);
        if (count($rows) + count((array)($data['bankquestions'] ?? [])) > 20 || core_text::strlen($data['outline']) > 30000 || core_text::strlen($data['questions']) > 12000) {
            $errors['questions'] = 'Use até 20 questões e reduza o tamanho do material ou das perguntas.';
        }
        try {
            local_cetambi_reusable_questions((array)($data['bankquestions'] ?? []));
        } catch (invalid_parameter_exception $e) {
            $errors['bankquestions'] = 'Selecione novamente as questões disponíveis para sua conta.';
        }
        foreach ($rows as $row) {
            $parts = array_map('trim', explode('|', $row));
            if (count($parts) !== 3 || in_array('', $parts, true) || $parts[1] === $parts[2]) {
                $errors['questions'] = 'Cada linha precisa de uma pergunta e duas alternativas diferentes.';
                break;
            }
        }
        if ($DB->record_exists('course', ['shortname' => trim($data['shortname'])])) {
            $errors['shortname'] = 'Já existe um curso com esse nome breve. Altere o código para um valor único.';
        }
        if (empty($data['suggest']) && !empty($data['addlive'])) {
            if (trim($data['livetitle']) === '' || core_text::strlen($data['livetitle']) > 100) {
                $errors['livetitle'] = 'Informe um título de até 100 caracteres.';
            }
            if (!empty($data['liveend']) && $data['liveend'] <= $data['livestart']) {
                $errors['liveend'] = 'A hora de término da aula deve ser posterior à hora de início.';
            }
            $computedduration = !empty($data['liveend']) && $data['liveend'] > $data['livestart']
                ? ($data['liveend'] - $data['livestart'])
                : (int) $data['liveduration'];
            if ($computedduration < MINSECS || $computedduration > DAYSECS) {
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

$url = new moodle_url('/local/portal/criar-turma.php');
$PAGE->set_context(context_system::instance());
$PAGE->set_url($url);
$PAGE->set_pagelayout('standard');
$PAGE->set_title('Criar turma');
$PAGE->set_heading('Criar turma');
$PAGE->requires->js(\local_cetambi\assets::url('turma-ia.js'));
$PAGE->requires->css(\local_cetambi\assets::url('turma-form.css'));
$async = data_submitted() && ($_SERVER['HTTP_X_CETAM_CLASS'] ?? '') === 'suggest';
$haspreview = isset($SESSION->cetambi_class_preview);
$form = new local_cetambi_create_class_form(
    $url,
    ['categories' => $categories, 'haspreview' => $haspreview, 'bankoptions' => local_cetambi_reusable_question_options()],
    'post',
    '',
    ['id' => 'cetam-class-form', 'class' => 'cetam-workflow-form']
);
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
        $ebookdraft = (object) [
            'source' => $sourcefile->get_id(),
            'title' => trim($data->fullname),
            'subtitle' => '',
            'author' => fullname($USER),
            'coursename' => trim($data->fullname),
            'theme' => 'editorial_blue',
            'halftitle' => 1,
            'section' => 2,
            'draft' => 0,
        ];
    }
    $transaction = $DB->start_delegated_transaction();
    $data->shortname = trim($data->shortname);
    $data->format = 'portal';
    $data->enablecompletion=1;
    $data->numsections=empty($data->generatecomplete)?count(CETAM_CLASS_MODELS[$data->model][1]):0;
    $data->visible = !empty($data->publishnow) && empty($data->generatecomplete) ? 1 : 0;
    $course = create_course($data);
    $context = context_course::instance($course->id);
    if (!empty($CFG->creatornewroleid) && !is_siteadmin() && !is_viewing($context, null, 'moodle/role:assign')) {
        enrol_try_internal_enrol($course->id, $USER->id, $CFG->creatornewroleid);
    }
    $sections = CETAM_CLASS_MODELS[$data->model][1];
    if(empty($data->generatecomplete))course_create_sections_if_missing($course, range(1, count($sections)));
    foreach (empty($data->generatecomplete)?$sections:[] as $index => $name) {
        $section = get_fast_modinfo($course)->get_section_info($index + 1, MUST_EXIST);
        course_update_section($course, $section, ['name' => $name]);
    }
    if(empty($data->generatecomplete)){local_cetambi_populate_class($course, $data);}
    set_config('school_plan_'.$course->id,json_encode(['topic'=>$data->topic??'','lessontopics'=>$data->lessontopics??'','objects'=>$data->objectives,'methodology'=>$data->methodology??'','social'=>$data->socialskills??'','substitutive'=>!empty($data->substitutive),'replacementreference'=>$data->replacementreference??''],JSON_UNESCAPED_UNICODE),'local_cetambi');
    if (!empty($data->classfiles) && $storage->get_area_files($usercontext->id, 'user', 'draft',
            (int) $data->classfiles, 'id', false)) {
        require_capability('mod/folder:addinstance', $context);
        local_cetambi_add_activity($course, 'folder', 2, ['name' => 'Materiais da turma', 'files' => $data->classfiles, 'display' => 0]);
    }
    if (!empty($data->addlive)) {
        $livedur = (!empty($data->liveend) && $data->liveend > $data->livestart)
            ? ($data->liveend - $data->livestart)
            : (int) $data->liveduration;
        local_cetambi_schedule_lesson($course, (object) [
            'title' => trim($data->livetitle), 'start' => $data->livestart, 'duration' => $livedur,
            'videoformat' => $data->videoformat, 'meeting' => $data->meeting, 'plan' => '',
        ]);
    }
    $transaction->allow_commit();
    if($ebookdraft)$SESSION->cetambi_ebook[$course->id]=$ebookdraft;
    if(!empty($data->generatecomplete)){
        if(!\core_ai\manager::get_user_policy_status($USER->id) && !empty($data->aiaccept)){\core_ai\manager::user_policy_accepted($USER->id,$context->id);}
        $jobid=\local_cetambi\classroom_ai::queue($course,$data);
        redirect(new moodle_url('/local/portal/curadoria.php',['id'=>$course->id,'job'=>$jobid]),'Sala criada em rascunho. A geração será acompanhada na curadoria.');
    }
    if ($ebookdraft) {
        $SESSION->cetambi_ebook[$course->id] = $ebookdraft;
    }
    $canpreviewebook = $ebookdraft && has_all_capabilities(['moodle/course:manageactivities', 'mod/resource:addinstance'], $context);
    $next = $canpreviewebook
        ? new moodle_url('/local/portal/ebook.php', ['id' => $course->id])
        : new moodle_url('/course/view.php', ['id' => $course->id]);
    $notice = !empty($data->publishnow)
        ? 'Turma criada e publicada! Você já pode gerenciar atividades e matrículas.'
        : 'Turma criada em rascunho. Revise as atividades e publique quando estiver pronta.';
    redirect($next, $notice, null, \core\output\notification::NOTIFY_SUCCESS);
}

if ($async) {
    local_cetambi_class_json(['success' => false,
        'message' => 'Confira os dados da turma e o planejamento pedagógico. Aceite o uso da IA se solicitado.'], 422);
}

if (isset($SESSION->cetambi_class_preview)) {
    $form->set_data($SESSION->cetambi_class_preview);
    unset($SESSION->cetambi_class_preview);
}

$modeldata = [];
foreach (CETAM_CLASS_MODELS as $key => [$label, $sections]) {
    $modeldata[$key] = ['label' => $label, 'sections' => $sections];
}

echo $OUTPUT->header();
echo html_writer::start_div('portal-workspace', [
    'data-cetam-models' => json_encode($modeldata, JSON_UNESCAPED_UNICODE),
]);
echo html_writer::div(
    html_writer::div(
        html_writer::tag('span', 'CRIAÇÃO RÁPIDA DE TURMA', ['class' => 'cetam-flow-kicker'])
        . html_writer::tag('h2', 'Monte uma nova turma em poucos passos')
        . html_writer::tag('p', 'Preencha os dados da turma e, se desejar, inclua materiais, questões e uma aula ao vivo. Ao terminar, use Criar turma no fim do formulário.', ['class' => 'mb-0']),
        'cetam-flow-intro-copy'
    )
    . html_writer::link(new moodle_url('/my/courses.php'),
        html_writer::span('', 'fa fa-arrow-left', ['aria-hidden' => 'true']) . ' Meus cursos',
        ['class' => 'btn btn-outline-primary']),
    'cetam-class-intro cetam-flow-header'
);

$steps = [
    'classidentity' => ['1', 'Dados essenciais'],
    'classlive' => ['2', 'Aula ao vivo'],
    'classai' => ['3', 'Planejamento e IA'],
    'classreview' => ['4', 'Material manual'],
    'classebook' => ['5', 'Identidade e arquivos'],
];
$tabs = '';
foreach ($steps as $anchor => [$num, $label]) {
    $tabs .= html_writer::link(
        '#id_' . $anchor,
        html_writer::span($num, 'portal-step-num') . html_writer::span($label),
        ['class' => 'portal-section-link' . ($anchor === 'classidentity' ? ' is-active' : ''), 'data-step-target' => 'id_' . $anchor]
    );
}
echo html_writer::tag('nav', $tabs, ['class' => 'portal-section-nav', 'aria-label' => 'Etapas da criação de turma']);
$form->display();
echo html_writer::end_div();
echo $OUTPUT->footer();
