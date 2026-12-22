<?php
require_once dirname(__DIR__, 3) . '/config.php';
require_once $CFG->dirroot . '/course/lib.php';

$id = required_param('id', PARAM_INT);
$course = get_course($id);
require_login($course);
$context = context_course::instance($id);
require_capability('moodle/course:manageactivities', $context);

$jobid = optional_param('job', 0, PARAM_INT);
$job = $jobid
    ? $DB->get_record('local_cetambi_ai_jobs', ['id' => $jobid, 'courseid' => $id], '*', MUST_EXIST)
    : $DB->get_record_sql('SELECT * FROM {local_cetambi_ai_jobs} WHERE courseid=? ORDER BY id DESC', [$id], IGNORE_MULTIPLE);
$url = new moodle_url('/local/portal/curadoria.php', ['id' => $id] + ($job ? ['job' => $job->id] : []));
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_course($course);
$PAGE->set_pagelayout('standard');
$PAGE->set_title('Curadoria dos materiais');
$PAGE->set_heading($course->fullname);
$PAGE->requires->css(\local_cetambi\assets::url('school-workflow.css'));
$PAGE->requires->js(\local_cetambi\assets::url('curadoria.js'));

if ($job && optional_param('status', 0, PARAM_BOOL)) {
    require_sesskey();
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    $output = json_decode($job->outputdata ?: '{}', true);
    $input = json_decode($job->inputdata, true);
    echo json_encode([
        'state' => $job->status,
        'message' => $job->message,
        'pages' => count($output['pages'] ?? []) + 2,
        'total' => $input['pages'],
        'tokensin' => $job->inputtokens,
        'tokensout' => $job->outputtokens,
        'estimate' => \local_cetambi\classroom_ai::estimate($job),
    ]);
    exit;
}

$error = '';
if ($job && data_submitted()) {
    require_sesskey();
    $action = required_param('action', PARAM_ALPHA);
    try {
        if ($action === 'resume' && $job->status === 'failed') {
            $job->status = 'queued';
            $job->message = 'Retomando geração';
            $DB->update_record('local_cetambi_ai_jobs', $job);
            $task = new \local_cetambi\task\generate_classroom();
            $task->set_userid($job->userid);
            $task->set_custom_data(['jobid' => $job->id]);
            \core\task\manager::queue_adhoc_task($task, true);
            \local_cetambi\classroom_ai::audit($job->id, 'resumed');
        } else if ($action === 'publish') {
            \local_cetambi\classroom_materials::publish($job->id);
            redirect(\local_cetambi\lesson_classroom::url($id), 'Sala publicada com os materiais aprovados.');
        } else if ($action === 'editquestion') {
            $index = required_param('questionindex', PARAM_INT);
            $q = [
                'question' => required_param('question', PARAM_TEXT),
                'answers' => array_values(required_param_array('answers', PARAM_TEXT)),
                'correct' => required_param('correct', PARAM_INT),
                'explanation' => required_param('explanation', PARAM_TEXT),
            ];
            \local_cetambi\classroom_materials::revise_question($job, $index, $q);
            redirect($url, 'Questão e caderno atualizados. Revise novamente antes de publicar.');
        } else if ($action === 'editpage') {
            $index = required_param('pageindex', PARAM_INT);
            $values = [];
            foreach (['heading', 'text', 'example', 'practice'] as $key) {
                $values[$key] = required_param($key, PARAM_TEXT);
            }
            \local_cetambi\classroom_materials::revise_page($job, $index, $values);
            redirect($url, 'Página atualizada. A apostila e a aula precisam de nova aprovação.');
        } else if (in_array($action, ['approve', 'reject', 'changes'], true)) {
            if ($action === 'approve' && !optional_param('confirmed', 0, PARAM_BOOL)) {
                throw new invalid_parameter_exception('Confirme que revisou os materiais selecionados.');
            }
            $instruction = optional_param('instruction', '', PARAM_TEXT);
            $ids = array_values(array_unique(optional_param_array('items', [], PARAM_INT)));
            if (!$ids) {
                throw new invalid_parameter_exception('Selecione ao menos um material.');
            }
            if ($action === 'changes' && trim($instruction) === '') {
                throw new invalid_parameter_exception('Descreva o ajuste necessário.');
            }
            $selected = [];
            foreach ($ids as $itemid) {
                $item = $DB->get_record('local_cetambi_ai_items', ['id' => $itemid, 'jobid' => $job->id, 'courseid' => $id], '*', MUST_EXIST);
                $payload = json_decode($item->payload, true);
                if ($action === 'approve' && !empty($payload['native_stale'])) {
                    throw new invalid_parameter_exception('Sincronize as questões e o caderno antes de aprovar.');
                }
                $selected[] = $item;
            }
            $tx = $DB->start_delegated_transaction();
            $refreshcourse = false;
            foreach ($selected as $item) {
                $item->status = ['approve' => 'approved', 'reject' => 'rejected', 'changes' => 'changes'][$action];
                $item->reviewerid = $USER->id;
                $item->reviewedat = time();
                $item->timemodified = time();
                $DB->update_record('local_cetambi_ai_items', $item);
                if ($item->status !== 'approved') {
                    set_coursemodule_visible($item->cmid, 0);
                } else if (\local_cetambi\classroom_materials::clear_review_notice($item)) {
                    $refreshcourse = true;
                }
                \local_cetambi\classroom_ai::audit($job->id, $action, $item->id, ['instruction' => core_text::substr($instruction, 0, 5000)]);
            }
            $DB->set_field('local_cetambi_ai_jobs', 'status', 'review', ['id' => $job->id]);
            $tx->allow_commit();
            if ($refreshcourse) {
                rebuild_course_cache($id, true);
            }
        }
        redirect($url);
    } catch (Throwable $e) {
        $error = $e instanceof invalid_parameter_exception
            ? ($e->debuginfo ?: 'Revise os campos.')
            : ($e instanceof RuntimeException ? $e->getMessage() : 'Não foi possível concluir. Seus materiais foram preservados.');
    }
}

echo $OUTPUT->header();
echo '<div class="portal-workspace">';
echo '<header class="school-page-hero">'
    . '<div class="school-page-hero-copy">'
    . '<span class="school-kicker">CURADORIA DOCENTE · MATERIAIS GERADOS COM AUXÍLIO DE IA</span>'
    . '<h2>Curadoria dos materiais da sala</h2>'
    . '<p>Os materiais abaixo foram gerados com auxílio de IA e estão em rascunho. Revise conteúdo, gabaritos, metodologia e diagramação. Somente materiais aprovados ficam disponíveis aos alunos.</p>'
    . '</div>'
    . '<div class="school-hero-actions">'
    . html_writer::link(new moodle_url('/local/portal/diario.php', ['id' => $id]), 'Revisar cronograma e diário', ['class' => 'btn btn-outline-primary'])
    . html_writer::link(\local_cetambi\lesson_classroom::url($id), 'Prévia da sala', ['class' => 'btn btn-outline-primary'])
    . '</div></header>';

if ($error) {
    echo $OUTPUT->notification(s($error), \core\output\notification::NOTIFY_ERROR);
}
if (!$job) {
    echo $OUTPUT->notification('Esta sala não tem uma geração de IA registrada.', \core\output\notification::NOTIFY_INFO);
    echo '</div>' . $OUTPUT->footer();
    exit;
}

$output = json_decode($job->outputdata ?: '{}', true);
$input = json_decode($job->inputdata, true);
$items = $DB->get_records('local_cetambi_ai_items', ['jobid' => $job->id], 'sectionnum,id');
$states = ['pending' => 'Pendente', 'approved' => 'Aprovado', 'rejected' => 'Descartado', 'changes' => 'Ajustes solicitados'];
$kindlabels = ['lesson' => 'Aula', 'practice' => 'Desafio', 'discussion' => 'Discussão', 'quiz' => 'Questionário', 'book' => 'Apostila PDF', 'questions' => 'Caderno PDF'];
$cost = \local_cetambi\classroom_ai::estimate($job);
$author = core_user::get_user($job->userid);
$counts = ['total' => count($items), 'pending' => 0, 'approved' => 0, 'changes' => 0, 'rejected' => 0];
foreach ($items as $it) {
    if (isset($counts[$it->status])) {
        $counts[$it->status]++;
    }
}
$pagesdone = count($output['pages'] ?? []) + 2;
$pagestotal = max(1, (int)($input['pages'] ?? 10));
?>
<section class="school-kpis">
  <div class="school-kpi school-kpi--blue"><span>Total de materiais</span><strong><?=$counts['total']?></strong><small>Gerado por <?=s($author ? fullname($author) : 'Docente')?> em <?=userdate($job->timecreated, '%d/%m/%Y %H:%M')?></small></div>
  <div class="school-kpi school-kpi--green"><span>Aprovados</span><strong><?=$counts['approved']?></strong><small>Prontos para publicação</small></div>
  <div class="school-kpi school-kpi--amber"><span>Pendentes / Ajustes</span><strong><?=$counts['pending'] + $counts['changes']?></strong><small><?=$counts['changes']?> com pedido de ajuste</small></div>
  <div class="school-kpi school-kpi--danger"><span>Descartados</span><strong><?=$counts['rejected']?></strong><small>Permanecem ocultos aos alunos</small></div>
</section>

<section class="school-job" data-job-state="<?=s($job->status)?>" data-status-url="<?=new moodle_url($url, ['status' => 1, 'sesskey' => sesskey()])?>">
  <strong data-job-message><?=s($job->message)?></strong>
  <p data-job-progress><?=$pagesdone?> / <?=$pagestotal?> páginas previstas · <?=s($job->model ?: 'Modelo configurado')?></p>
  <div class="school-job-progress-wrap"><progress class="school-progress-bar" max="<?=$pagestotal?>" value="<?=min($pagestotal, $pagesdone)?>"></progress></div>
  <small>Consumo registrado: <?=number_format($job->inputtokens, 0, ',', '.')?> tokens de entrada / <?=number_format($job->outputtokens, 0, ',', '.')?> de saída. <?=$cost !== null ? 'Estimativa: US$ ' . number_format($cost, 4, '.', '') : 'Custo ainda não calculado.'?> A cobrança efetiva depende do provedor.</small>
</section>

<?php if ($job->status === 'failed'): ?>
  <form method="post" action="<?=$url?>" class="mb-3"><input type="hidden" name="sesskey" value="<?=sesskey()?>"><input type="hidden" name="action" value="resume"><button class="btn btn-primary">Retomar geração</button></form>
<?php endif; ?>

<?php if ($items && !empty($output['pages'])): ?>
  <details class="school-edit-pages">
    <summary>Editar páginas da apostila diagramada (<?=count($output['pages'])?> páginas de conteúdo)</summary>
    <form method="get" action="<?=$url?>"><input type="hidden" name="id" value="<?=$id?>"><input type="hidden" name="job" value="<?=$job->id?>">
      <label for="review-page">Selecione a página</label>
      <select class="form-select" name="editpage" id="review-page"><?php foreach ($output['pages'] as $index => $page): ?><option value="<?=$index + 1?>">Página <?=$index + 3?> · <?=s($page['heading'])?></option><?php endforeach; ?></select>
      <button class="btn btn-outline-primary">Abrir editor da página</button>
    </form>
  </details>
<?php endif; ?>

<?php $editindex = optional_param('editpage', 0, PARAM_INT) - 1; if ($items && isset($output['pages'][$editindex])): $page = $output['pages'][$editindex]; ?>
  <form class="school-page-editor" method="post" action="<?=$url?>">
    <h2>Editar página <?=$editindex + 3?></h2>
    <input type="hidden" name="sesskey" value="<?=sesskey()?>">
    <input type="hidden" name="action" value="editpage">
    <input type="hidden" name="pageindex" value="<?=$editindex?>">
    <?php foreach (['heading' => 'Título', 'text' => 'Explicação', 'example' => 'Exemplo resolvido', 'practice' => 'Pratique'] as $key => $label): ?>
      <label for="review-<?=$key?>"><?=$label?></label>
      <textarea class="form-control" id="review-<?=$key?>" name="<?=$key?>" rows="<?=$key === 'text' ? 10 : 3?>"><?=s($page[$key])?></textarea>
    <?php endforeach; ?>
    <button class="btn btn-primary">Salvar e atualizar diagramação</button>
  </form>
<?php endif; ?>

<?php if ($items && !empty($output['plan']['questions'])): ?>
  <details class="school-job">
    <summary>Revisar questões e gabaritos (<?=count($output['plan']['questions'])?> questões)</summary>
    <form class="school-inline-picker" method="get" action="<?=$url?>"><input type="hidden" name="id" value="<?=$id?>"><input type="hidden" name="job" value="<?=$job->id?>">
      <label>Selecione a questão<select class="form-select" name="editquestion"><?php foreach ($output['plan']['questions'] as $i => $q): ?><option value="<?=$i + 1?>">Questão <?=$i + 1?></option><?php endforeach; ?></select></label>
      <button class="btn btn-outline-primary">Editar questão</button>
    </form>
  </details>
<?php endif; ?>

<?php $qi = optional_param('editquestion', 0, PARAM_INT) - 1; if ($items && isset($output['plan']['questions'][$qi])): $q = $output['plan']['questions'][$qi]; ?>
  <form class="school-job" method="post" action="<?=$url?>">
    <h3>Questão <?=$qi + 1?></h3>
    <input type="hidden" name="sesskey" value="<?=sesskey()?>">
    <input type="hidden" name="action" value="editquestion">
    <input type="hidden" name="questionindex" value="<?=$qi?>">
    <label>Enunciado<textarea class="form-control" name="question" rows="4" required><?=s($q['question'])?></textarea></label>
    <?php foreach ($q['answers'] as $a => $answer): ?>
      <label>Alternativa <?=chr(65 + $a)?><input class="form-control" name="answers[<?=$a?>]" value="<?=s($answer)?>" required></label>
    <?php endforeach; ?>
    <label>Alternativa correta<select class="form-select" name="correct"><?php for ($a = 0; $a < 4; $a++): ?><option value="<?=$a?>" <?=$q['correct'] === $a ? 'selected' : ''?>><?=chr(65 + $a)?></option><?php endfor; ?></select></label>
    <label>Gabarito comentado<textarea class="form-control" name="explanation" rows="3" required><?=s($q['explanation'])?></textarea></label>
    <button class="btn btn-primary mt-3">Salvar questão e atualizar caderno</button>
  </form>
<?php endif; ?>

<?php if ($items): ?>
  <form method="post" action="<?=$url?>">
    <input type="hidden" name="sesskey" value="<?=sesskey()?>">
    <label class="school-review-select-all"><input type="checkbox" data-review-all> Selecionar todos os materiais (<?=$counts['total']?>)</label>
    <div class="school-review-list">
      <?php foreach ($items as $item): $cm = get_coursemodule_from_id(null, $item->cmid, $id, false, IGNORE_MISSING); ?>
        <article class="school-review-item">
          <label>
            <input type="checkbox" name="items[]" value="<?=$item->id?>">
            <span>
              <strong><?=s($item->title)?></strong>
              <?php if ($item->reviewedat): ?><small class="d-block">Revisado em <?=userdate($item->reviewedat, '%d/%m/%Y %H:%M')?></small><?php endif; ?>
            </span>
          </label>
          <span class="school-badge school-badge--kind"><?=s($kindlabels[$item->kind] ?? $item->kind)?></span>
          <span class="school-review-state school-review-state--<?=s($item->status)?>"><?=s($states[$item->status] ?? $item->status)?></span>
          <div class="school-review-item-actions">
            <?php if ($cm): ?>
              <a class="btn btn-outline-primary btn-sm" href="<?=$cm->url ?? \local_cetambi\lesson_classroom::url($id, ['lesson' => $cm->id])?>" target="_blank" rel="noopener">Visualizar</a>
              <a class="btn btn-outline-primary btn-sm" href="<?=new moodle_url('/course/modedit.php', ['update' => $cm->id, 'return' => 1, 'advanced' => 1])?>">Editar atividade</a>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <div class="school-review-actions">
      <label>Orientações para ajustes<textarea name="instruction" class="form-control" rows="2" placeholder="Informe o que deve ser corrigido nos itens selecionados."></textarea></label>
      <label><input type="checkbox" name="confirmed" value="1"> Confirmo que revisei o conteúdo e os gabaritos dos materiais selecionados.</label>
      <button class="btn btn-primary" name="action" value="approve">Aprovar selecionados</button>
      <button class="btn btn-outline-primary" name="action" value="changes">Solicitar ajustes</button>
      <button class="btn btn-outline-secondary" name="action" value="reject">Descartar selecionados</button>
    </div>
  </form>

  <form class="school-publish" method="post" action="<?=$url?>">
    <div>
      <strong>Pronto para liberar aos alunos?</strong>
      <p>Somente os itens com status <strong>Aprovado</strong> ficarão visíveis na turma. Todos os itens precisam de decisão antes da publicação.</p>
    </div>
    <input type="hidden" name="sesskey" value="<?=sesskey()?>">
    <input type="hidden" name="action" value="publish">
    <button class="btn btn-primary">Publicar sala com materiais aprovados</button>
  </form>
<?php endif; ?>
</div>
<?php echo $OUTPUT->footer();
