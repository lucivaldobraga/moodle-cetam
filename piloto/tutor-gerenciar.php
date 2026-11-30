<?php
defined('MOODLE_INTERNAL') || die();

require_capability('moodle/course:manageactivities', $context);
$PAGE->set_url('/local/cetam-tutor.php', ['id' => $course->id, 'fontes' => 1]);
$PAGE->set_title('Fontes do assistente');
$storage = get_file_storage();
$preview = [];
$sourceerror = '';
$search = '';

if (data_submitted()) {
    require_sesskey();
    $operation = required_param('operacao', PARAM_ALPHA);
    if ($operation === 'buscar') {
        $search = trim(required_param('consulta', PARAM_TEXT));
        if (core_text::strlen($search) <= 500) {
            $preview = cetam_tutor_find_sources($course, $context, $search, false);
        }
    } elseif ($operation === 'salvar') {
        try {
            if (count($storage->get_area_files($context->id, 'local_cetam', 'tutorfontes', 0, 'id', false)) >= 25) {
                throw new RuntimeException('O curso atingiu o limite de 25 fontes. Exclua uma fonte para cadastrar outra.');
            }
            $title = trim(required_param('titulo', PARAM_TEXT));
            $description = trim(optional_param('descricao', '', PARAM_TEXT));
            $version = trim(optional_param('versao', '', PARAM_TEXT));
            $upload = $_FILES['documento'] ?? null;
            if (!$upload || $upload['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])
                    || $upload['size'] > 12 * 1024 * 1024) {
                throw new RuntimeException('Envie um arquivo de até 12 MB, dentro do limite de upload do servidor.');
            }
            $filename = clean_param($upload['name'], PARAM_FILE);
            $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            if ($title === '' || core_text::strlen($title) > 160 || core_text::strlen($description) > 500
                    || core_text::strlen($version) > 40 || !in_array($extension, ['pdf', 'txt', 'md', 'html', 'htm'], true)) {
                throw new RuntimeException('Confira o título, a descrição, a versão e o tipo de arquivo permitido.');
            }
            $text = cetam_tutor_extract_text($upload['tmp_name'], $extension);
            $record = ['contextid' => $context->id, 'component' => 'local_cetam', 'itemid' => 0,
                'filepath' => '/' . random_string(16) . '/', 'userid' => $USER->id];
            $metadata = ['title' => $title, 'description' => $description, 'version' => $version,
                'active' => (bool) optional_param('ativa', 0, PARAM_BOOL)];
            $original = $storage->create_file_from_pathname($record + ['filearea' => 'tutorfontes',
                'filename' => $filename, 'source' => json_encode($metadata, JSON_THROW_ON_ERROR)], $upload['tmp_name']);
            try {
                $storage->create_file_from_string($record + ['filearea' => 'tutortexto', 'filename' => 'texto.txt'], $text);
            } catch (Throwable $e) {
                $original->delete();
                throw $e;
            }
            redirect($PAGE->url, 'Fonte cadastrada e indexada.');
        } catch (RuntimeException $e) {
            $sourceerror = $e->getMessage();
        }
    } elseif (in_array($operation, ['alternar', 'excluir'], true)) {
        $file = $storage->get_file_by_id(required_param('fonte', PARAM_INT));
        if (!$file || $file->get_contextid() != $context->id || $file->get_component() !== 'local_cetam'
                || $file->get_filearea() !== 'tutorfontes' || $file->is_directory()) {
            throw new moodle_exception('filenotfound');
        }
        if ($operation === 'alternar') {
            $meta = cetam_tutor_source_metadata($file);
            $meta['active'] = empty($meta['active']);
            $file->set_source(json_encode($meta, JSON_THROW_ON_ERROR));
        } else {
            $index = $storage->get_file($context->id, 'local_cetam', 'tutortexto', 0, $file->get_filepath(), 'texto.txt');
            if ($index) {
                $index->delete();
            }
            $file->delete();
        }
        redirect($PAGE->url);
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading('Fontes do assistente');
echo html_writer::link(new moodle_url('/local/cetam-tutor.php', ['id' => $course->id]), 'Voltar ao tutor');
if ($sourceerror !== '') {
    echo $OUTPUT->notification(s($sourceerror), 'error');
}
$action = $PAGE->url->out();
$key = sesskey();
?>
<section class="card p-3 mt-3 mb-3">
    <h3>Cadastrar fonte</h3>
    <p>Envie um PDF com texto pesquisável, TXT, Markdown ou HTML. A extração lê até as primeiras 60 páginas do PDF. As fontes ativas ficam disponíveis neste curso.</p>
    <form method="post" action="<?= $action ?>" enctype="multipart/form-data">
        <input type="hidden" name="sesskey" value="<?= s($key) ?>">
        <input type="hidden" name="operacao" value="salvar">
        <label for="titulo">Título da fonte</label>
        <input class="form-control mb-2" id="titulo" name="titulo" maxlength="160" required>
        <label for="descricao">Descrição</label>
        <textarea class="form-control mb-2" id="descricao" name="descricao" maxlength="500" rows="2"></textarea>
        <label for="versao">Versão</label>
        <input class="form-control mb-2" id="versao" name="versao" maxlength="40">
        <label for="documento">Arquivo</label>
        <input class="form-control mb-2" id="documento" name="documento" type="file" accept=".pdf,.txt,.md,.html,.htm" required>
        <label class="d-block mb-3"><input type="checkbox" name="ativa" value="1" checked> Fonte ativa</label>
        <button class="btn btn-primary" type="submit">Salvar fonte</button>
    </form>
</section>
<section class="card p-3 mb-3">
    <h3>Testar recuperação de conteúdo</h3>
    <form method="post" action="<?= $action ?>">
        <input type="hidden" name="sesskey" value="<?= s($key) ?>">
        <input type="hidden" name="operacao" value="buscar">
        <label for="consulta">Pergunta de teste</label>
        <input class="form-control mb-2" id="consulta" name="consulta" value="<?= s($search) ?>" maxlength="500" required>
        <button class="btn btn-outline-primary" type="submit">Buscar trechos</button>
    </form>
    <?php if ($search !== '' && !$preview) { ?>
        <p class="mt-3">Nenhum trecho de fonte ativa foi encontrado.</p>
    <?php } ?>
    <?php foreach ($preview as $result) { ?>
        <details class="mt-3">
            <summary><?= s($result['title']) ?> · trecho <?= (int) $result['part'] ?></summary>
            <p><?= s($result['text']) ?></p>
        </details>
    <?php } ?>
</section>
<h3>Fontes cadastradas no curso</h3>
<?php
$files = $storage->get_area_files($context->id, 'local_cetam', 'tutorfontes', 0, 'id DESC', false);
if (!$files) {
    echo html_writer::tag('p', 'Ainda não há fontes cadastradas.');
}
foreach ($files as $file) {
    $meta = cetam_tutor_source_metadata($file);
    $index = $storage->get_file($context->id, 'local_cetam', 'tutortexto', 0, $file->get_filepath(), 'texto.txt');
    $text = $index ? $index->get_content() : '';
    ?>
    <section class="card p-3 mb-2">
        <h4><?= s($meta['title'] ?? $file->get_filename()) ?></h4>
        <p><?= s($file->get_filename()) ?> · <?= empty($meta['active']) ? 'Inativa' : 'Ativa' ?>
            · <?= core_text::strlen($text) ?> caracteres · <?= count(cetam_tutor_chunks($text)) ?> trechos</p>
        <?php if (!empty($meta['version'])) { ?><p>Versão <?= s($meta['version']) ?></p><?php } ?>
        <?php if (!empty($meta['description'])) { ?><p><?= s($meta['description']) ?></p><?php } ?>
        <form method="post" action="<?= $action ?>" class="d-flex gap-2 flex-wrap">
            <input type="hidden" name="sesskey" value="<?= s($key) ?>">
            <input type="hidden" name="fonte" value="<?= $file->get_id() ?>">
            <button name="operacao" value="alternar" class="btn btn-outline-primary">
                <?= empty($meta['active']) ? 'Ativar' : 'Desativar' ?>
            </button>
            <button name="operacao" value="excluir" class="btn btn-outline-danger">Excluir</button>
        </form>
    </section>
    <?php
}
echo $OUTPUT->footer();
