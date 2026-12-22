<?php
require_once __DIR__ . '/ferramentas-turma.php';
require_once __DIR__ . '/ebook-pdf.php';

class local_cetambi_ebook_form extends local_cetambi_section_form {
    public function definition() {
        global $USER;
        $form = $this->_form;
        $form->addElement('header', 'ebookupload', '1. Arquivo Word e destino na turma');
        $this->add_course_fields();

        $form->addElement('filepicker', 'document', 'Documento Word (.docx)', null,
            ['accepted_types' => ['.docx'], 'maxbytes' => 10 * 1024 * 1024]);
        $form->addRule('document', 'Selecione um documento .docx.', 'required', null, 'client');
        $form->addElement('static', 'ebookquicktip', '',
            '<span class="text-body-secondary small">Basta escolher o título, a seção e enviar o arquivo <code>.docx</code>. A capa editorial, a folha de rosto e a numeração de páginas são montadas automaticamente.</span>');

        $form->addElement('header', 'ebookcover', '2. Personalizar capa e créditos (opcional)');
        $form->addElement('text', 'subtitle', 'Subtítulo da capa', [
            'maxlength' => 160,
            'placeholder' => 'Ex.: Guia completo de estudos — Módulo 1',
        ]);
        $form->setType('subtitle', PARAM_TEXT);

        $form->addElement('text', 'author', 'Autoria / Docente', [
            'maxlength' => 120,
            'placeholder' => 'Nome do professor ou equipe pedagógica',
        ]);
        $form->setType('author', PARAM_TEXT);
        $form->setDefault('author', fullname($USER));

        $themeoptions = [];
        foreach (local_cetambi_ebook_themes() as $key => $theme) {
            $themeoptions[$key] = $theme['label'];
        }
        $form->addElement('select', 'theme', 'Estilo visual da capa', $themeoptions);
        $form->setType('theme', PARAM_ALPHANUMEXT);
        $form->setDefault('theme', 'editorial_blue');

        $form->addElement('advcheckbox', 'halftitle', 'Folha de rosto', 'Incluir folha de rosto editorial (página de créditos após a capa)');
        $form->setDefault('halftitle', 1);

        $form->setExpanded('ebookupload', true);
        $form->setExpanded('ebookcover', false);
        $this->add_action_buttons(true, 'Gerar prévia do e-book');
    }
}

$embeddedebook = !empty($embeddedebook);
[$course, $context, $url] = local_cetambi_course_tool(
    'ebook',
    'Criador de e-books',
    'mod/resource:addinstance'
);
$PAGE->requires->css(new moodle_url('/portal-assets/turma-form.css', ['v' => 5]));

$courseurl = new moodle_url('/course/view.php', ['id' => $course->id]);
$converter = new \core_files\converter();
$localconverter = local_cetambi_can_convert_word();
$usercontext = context_user::instance($USER->id);
$storage = get_file_storage();
$preview = $SESSION->cetambi_ebook[$course->id] ?? null;

// Endpoint para exibição inline da prévia em PDF dentro do iframe (evita o forcedownload do draftfile.php).
if (optional_param('inline', 0, PARAM_BOOL) || optional_param('download', 0, PARAM_BOOL)) {
    require_sesskey();
    $isdownload = (bool) optional_param('download', 0, PARAM_BOOL);
    $file = ($preview && !empty($preview->draft))
        ? $storage->get_file($usercontext->id, 'user', 'draft', (int) $preview->draft, '/', 'ebook.pdf')
        : false;
    if (!$file) {
        send_file_not_found();
    }
    \core\session\manager::write_close();
    send_stored_file($file, 0, 0, $isdownload, ['filename' => 'previa-ebook.pdf']);
}

$form = new local_cetambi_ebook_form($url, $course, 'post', '', ['id' => 'cetam-ebook-form', 'class' => 'cetam-workflow-form']);
if ($form->is_cancelled()) {
    redirect($courseurl);
}
if ($preview) {
    $form->set_data([
        'title' => $preview->title ?? '',
        'subtitle' => $preview->subtitle ?? '',
        'author' => $preview->author ?? fullname($USER),
        'theme' => $preview->theme ?? 'editorial_blue',
        'halftitle' => $preview->halftitle ?? 1,
        'section' => $preview->section ?? 1,
    ]);
}

if ($data = $form->get_data()) {
    $files = $storage->get_area_files($usercontext->id, 'user', 'draft', (int) $data->document, 'id', false);
    $source = reset($files);
    if (!$source || strtolower(pathinfo($source->get_filename(), PATHINFO_EXTENSION)) !== 'docx'
            || $source->get_filesize() > 10 * 1024 * 1024 || (!$localconverter && !$converter->can_convert_storedfile_to($source, 'pdf'))) {
        redirect($url, 'Envie um .docx de até 10 MB. Um conversor de documentos para PDF deve estar habilitado.',
            null, \core\output\notification::NOTIFY_WARNING);
    }

    $themes = local_cetambi_ebook_themes();
    $theme = isset($themes[$data->theme ?? '']) ? $data->theme : 'editorial_blue';
    $SESSION->cetambi_ebook[$course->id] = (object) [
        'source' => $source->get_id(),
        'title' => trim($data->title),
        'subtitle' => trim((string) ($data->subtitle ?? '')),
        'author' => trim((string) ($data->author ?? '')),
        'coursename' => format_string($course->fullname, true, ['context' => $context]),
        'theme' => $theme,
        'halftitle' => !empty($data->halftitle) ? 1 : 0,
        'section' => (int) $data->section,
        'draft' => 0,
    ];
    redirect($url);
}

$preview = $SESSION->cetambi_ebook[$course->id] ?? null;
$published = data_submitted() && optional_param('publish', 0, PARAM_BOOL);
if ($published) {
    require_sesskey();
    $file = $preview && $preview->draft
        ? $storage->get_file($usercontext->id, 'user', 'draft', $preview->draft, '/', 'ebook.pdf')
        : false;
    if (!$file) {
        redirect($url, 'Gere uma prévia antes de publicar.');
    }
    $transaction = $DB->start_delegated_transaction();
    $activity = local_cetambi_add_activity($course, 'resource', (int) $preview->section, [
        'name' => $preview->title, 'display' => RESOURCELIB_DISPLAY_NEW, 'files' => $preview->draft,
        'printintro' => 0, 'showsize' => 0, 'showtype' => 0, 'showdate' => 0,
    ]);
    $transaction->allow_commit();
    unset($SESSION->cetambi_ebook[$course->id]);
    $destination = $courseurl;
    redirect($destination, 'E-book publicado na sala.', null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo html_writer::start_div('portal-workspace');

$headeractions = html_writer::link($courseurl,
    html_writer::span('', 'fa fa-arrow-left', ['aria-hidden' => 'true']) . ' Abrir turma',
    ['class' => 'btn btn-outline-primary']);
if (has_all_capabilities(['mod/url:addinstance', 'moodle/calendar:manageentries', 'moodle/course:update'], $context)) {
    $headeractions .= html_writer::link(new moodle_url('/local/portal/agendar-aula.php', ['id' => $course->id]),
        html_writer::span('', 'fa fa-video-camera', ['aria-hidden' => 'true']) . ' Agendar aula ao vivo',
        ['class' => 'btn btn-outline-primary']);
}

echo html_writer::div(
    html_writer::div(
        html_writer::tag('span', 'CRIADOR DE E-BOOKS · ' . format_string($course->shortname, true, ['context' => $context]), ['class' => 'cetam-flow-kicker'])
        . html_writer::tag('h2', format_string($course->fullname, true, ['context' => $context]))
        . html_writer::tag('p', $localconverter
            ? 'Transforme seu documento Word (.docx) em um e-book PDF editorial com capa personalizada, folha de rosto, cabeçalho e paginação automática.'
            : 'Envie um documento .docx (até 10 MB) para gerar o e-book em PDF com layout editorial.', ['class' => 'mb-0']),
        'cetam-flow-intro-copy'
    )
    . html_writer::div($headeractions, 'd-flex flex-wrap gap-2'),
    'cetam-class-intro cetam-flow-header'
);

$hasreadypreview = false;
if ($preview) {
    $source = $storage->get_file_by_id($preview->source);
    if (!$source || (int) $source->get_contextid() !== (int) $usercontext->id
            || $source->get_component() !== 'user' || $source->get_filearea() !== 'draft') {
        unset($SESSION->cetambi_ebook[$course->id]);
        echo $OUTPUT->notification('O arquivo temporário não está mais disponível. Envie o Word novamente.',
            \core\output\notification::NOTIFY_WARNING);
    } else {
        try {
            $conversion = $localconverter ? null : $converter->start_conversion($source, 'pdf');
            if ($localconverter || $conversion->get('status') === \core_files\conversion::STATUS_COMPLETE) {
                if (!$preview->draft) {
                    $preview->draft = file_get_unused_draft_itemid();
                    if (empty($preview->coursename)) {
                        $preview->coursename = format_string($course->fullname, true, ['context' => $context]);
                    }
                    $pdf = $localconverter ? local_cetambi_convert_word($source) : $conversion->get_destfile();
                    local_cetambi_ebook_preview($pdf, $preview, $usercontext);
                }
                $hasreadypreview = true;
                $inline = new moodle_url($url, ['inline' => 1, 'sesskey' => sesskey(), 't' => $preview->draft]);
                $download = new moodle_url($url, ['download' => 1, 'sesskey' => sesskey()]);
                echo html_writer::start_div('cetam-ebook-preview-card');
                echo html_writer::div(
                    html_writer::div(
                        html_writer::tag('span', 'PASSO 2 DE 2 · REVISAR E PUBLICAR', ['class' => 'cetam-flow-kicker'])
                        . html_writer::tag('h3', 'Prévia do e-book pronta: ' . s($preview->title))
                        . html_writer::tag('p', 'Revise o PDF abaixo. Se estiver tudo certo, clique em Publicar e-book na turma.', ['class' => 'text-body-secondary small mb-0'])
                    )
                    . html_writer::div(
                        $OUTPUT->single_button(new moodle_url($url, ['publish' => 1]), 'Publicar e-book na turma', 'post', ['type' => single_button::BUTTON_PRIMARY])
                        . html_writer::link($download,
                            html_writer::span('', 'fa fa-download', ['aria-hidden' => 'true']) . ' Baixar PDF',
                            ['class' => 'btn btn-outline-primary'])
                        . html_writer::link($inline,
                            html_writer::span('', 'fa fa-external-link', ['aria-hidden' => 'true']) . ' Abrir em nova aba',
                            ['class' => 'btn btn-outline-primary', 'target' => '_blank', 'rel' => 'noopener']),
                        'cetam-ebook-actions'
                    ),
                    'd-flex flex-wrap align-items-center justify-content-between gap-3 mb-2'
                );
                echo html_writer::tag('iframe', '', [
                    'src' => $inline->out(false),
                    'title' => 'Prévia do e-book em PDF',
                    'class' => 'portal-ebook-preview',
                ]);
                echo html_writer::end_div();
            } elseif ($conversion->get('status') === \core_files\conversion::STATUS_FAILED) {
                echo $OUTPUT->notification('O conversor não conseguiu gerar o PDF. Tente substituir o documento.',
                    \core\output\notification::NOTIFY_WARNING);
            } else {
                echo html_writer::tag('p', 'Conversão em andamento. ' . html_writer::link($url, 'Verificar estado', ['class' => 'btn btn-outline-primary btn-sm']));
            }
        } catch (Exception $e) {
            $preview->draft = 0;
            echo $OUTPUT->notification('Não foi possível preparar a prévia do e-book.',
                \core\output\notification::NOTIFY_WARNING);
        }
    }
}
if ($hasreadypreview) {
    echo html_writer::start_tag('details', ['class' => 'cetam-ebook-preview-card']);
    echo html_writer::tag('summary',
        html_writer::span('', 'fa fa-sliders me-2', ['aria-hidden' => 'true'])
        . 'Alterar estilo da capa, título ou substituir arquivo Word (.docx)',
        ['class' => 'fw-bold', 'style' => 'cursor:pointer;color:#102d57;']);
    echo html_writer::start_div('mt-3');
    $form->display();
    echo html_writer::end_div();
    echo html_writer::end_tag('details');
} else {
    $form->display();
}
echo html_writer::end_div();
echo $OUTPUT->footer();
