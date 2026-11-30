<?php
require_once __DIR__ . '/ferramentas-turma.php';
require_once __DIR__ . '/ebook-pdf.php';

class local_cetambi_ebook_form extends local_cetambi_section_form {
    public function definition() {
        $this->add_course_fields();
        $this->_form->addElement('filepicker', 'document', 'Documento Word', null,
            ['accepted_types' => ['.docx'], 'maxbytes' => 10 * 1024 * 1024]);
        $this->_form->addRule('document', 'Selecione um documento .docx.', 'required', null, 'client');
        $this->add_action_buttons(false, 'Gerar prévia em PDF');
    }
}

$embeddedebook = !empty($embeddedebook);
[$course, $context, $url] = local_cetambi_course_tool(
    $embeddedebook ? 'criar-turma' : 'ebook',
    $embeddedebook ? 'Criar turma' : 'Word para e-book',
    'mod/resource:addinstance'
);
if ($embeddedebook) {
    $PAGE->requires->css(new moodle_url('/cetam-assets/turma-form.css', ['v' => 1]));
}
$converter = new \core_files\converter();
$localconverter = local_cetambi_can_convert_word();
$form = new local_cetambi_ebook_form($url, $course);
$usercontext = context_user::instance($USER->id);
$storage = get_file_storage();

if ($data = $form->get_data()) {
    $files = $storage->get_area_files($usercontext->id, 'user', 'draft', (int) $data->document, 'id', false);
    $source = reset($files);
    if (!$source || strtolower(pathinfo($source->get_filename(), PATHINFO_EXTENSION)) !== 'docx'
            || $source->get_filesize() > 10 * 1024 * 1024 || (!$localconverter && !$converter->can_convert_storedfile_to($source, 'pdf'))) {
        redirect($url, 'Envie um .docx de até 10 MB. Um conversor de documentos para PDF deve estar habilitado.',
            null, \core\output\notification::NOTIFY_WARNING);
    }

    $SESSION->cetambi_ebook[$course->id] = (object) [
        'source' => $source->get_id(), 'title' => trim($data->title), 'section' => $data->section, 'draft' => 0,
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
        'name' => $preview->title, 'display' => RESOURCELIB_DISPLAY_OPEN, 'files' => $preview->draft,
        'printintro' => 0, 'showsize' => 0, 'showtype' => 0, 'showdate' => 0,
    ]);
    $transaction->allow_commit();
    unset($SESSION->cetambi_ebook[$course->id]);
    $destination = $embeddedebook ? $url : new moodle_url('/mod/resource/view.php', ['id' => $activity->coursemodule]);
    redirect($destination, 'E-book adicionado à sala.');
}

echo $OUTPUT->header();
if ($embeddedebook) {
    $links = html_writer::link(new moodle_url('/course/view.php', ['id' => $course->id]), 'Abrir turma',
        ['class' => 'btn btn-primary']);
    if (has_all_capabilities(['mod/url:addinstance', 'moodle/calendar:manageentries', 'moodle/course:update'], $context)) {
        $links .= html_writer::link(new moodle_url('/local/cetambi/agendar-aula.php', ['id' => $course->id]), 'Agendar aula ao vivo',
            ['class' => 'btn btn-outline-primary']);
    }
    echo html_writer::div($OUTPUT->heading(format_string($course->fullname, true, ['context' => $context]), 2)
        . html_writer::div($links, 'd-flex flex-wrap gap-2'), 'cetam-course-tools');
    echo $OUTPUT->heading('Word para e-book', 2);
}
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
                    $pdf = $localconverter ? local_cetambi_convert_word($source) : $conversion->get_destfile();
                    local_cetambi_ebook_preview($pdf, $preview, $usercontext);
                }
                $inline = moodle_url::make_draftfile_url($preview->draft, '/', 'ebook.pdf');
                echo html_writer::tag('iframe', '', ['src' => $inline->out(false),
                    'title' => 'Prévia do e-book', 'class' => 'portal-ebook-preview']);
                $download = moodle_url::make_draftfile_url($preview->draft, '/', 'ebook.pdf', true);
                echo html_writer::tag('p', html_writer::link($download, 'Baixar prévia em PDF'));
                echo $OUTPUT->single_button(new moodle_url($url, ['publish' => 1]), 'Publicar na seção selecionada');
            } elseif ($conversion->get('status') === \core_files\conversion::STATUS_FAILED) {
                echo $OUTPUT->notification('O conversor não conseguiu gerar o PDF. Tente substituir o documento.',
                    \core\output\notification::NOTIFY_WARNING);
            } else {
                echo html_writer::tag('p', 'Conversão em andamento. ' . html_writer::link($url, 'Verificar estado'));
            }
        } catch (Exception $e) {
            $preview->draft = 0;
            echo $OUTPUT->notification('Não foi possível preparar a prévia do e-book.',
                \core\output\notification::NOTIFY_WARNING);
        }
    }
}
echo html_writer::tag('p', $localconverter ? 'Envie um .docx de até 10 MB. O arquivo é convertido neste servidor.'
    : 'Envie um .docx de até 10 MB. O Moodle usa o conversor configurado pela administração, que pode ser externo.');
$form->display();
echo $OUTPUT->footer();

