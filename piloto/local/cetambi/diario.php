<?php
require_once dirname(__DIR__, 3) . '/config.php';
require_once $CFG->dirroot . '/course/lib.php';

$id = required_param('id', PARAM_INT);
$course = get_course($id);
require_login($course);
$context = context_course::instance($id);
$edit = has_capability('moodle/course:manageactivities', $context);
if (!$edit && !is_enrolled($context, $USER, '', true)) {
    throw new require_login_exception();
}

$url = new moodle_url('/local/portal/diario.php', ['id' => $id]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_course($course);
$PAGE->set_title('Cronograma e diário de aula');
$PAGE->set_heading($course->fullname);
$PAGE->requires->css(\local_cetambi\assets::url('school-workflow.css'));

$error = '';
if (data_submitted()) {
    require_sesskey();
    try {
        require_capability('moodle/course:manageactivities', $context);
        $recordid = optional_param('recordid', 0, PARAM_INT);
        $record = $recordid
            ? $DB->get_record('local_cetambi_diary', ['id' => $recordid, 'courseid' => $id], '*', MUST_EXIST)
            : (object)['courseid' => $id, 'cmid' => 0, 'timecreated' => time()];
        $record->userid = $USER->id;
        $record->title = required_param('title', PARAM_TEXT);
        $record->state = required_param('state', PARAM_ALPHA);
        if (!in_array($record->state, ['planned', 'done', 'cancelled'], true)) {
            throw new invalid_parameter_exception('Situação inválida.');
        }
        $date = required_param('date', PARAM_TEXT);
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $date, core_date::get_user_timezone_object());
        if (!$dt) {
            throw new invalid_parameter_exception('Data inválida.');
        }
        $record->plannedstart = $dt->getTimestamp();
        $record->duration = 60 * max(1, min(600, required_param('duration', PARAM_INT)));
        $record->content = required_param('content', PARAM_TEXT);
        $record->actualcontent = optional_param('actualcontent', '', PARAM_TEXT);
        $actualdate = optional_param('actualdate', '', PARAM_TEXT);
        $actual = $actualdate ? DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $actualdate, core_date::get_user_timezone_object()) : null;
        $record->actualstart = $actual ? $actual->getTimestamp() : 0;
        if ($record->state === 'done' && !$actual) {
            throw new invalid_parameter_exception('Informe a data e o horário em que a aula aconteceu.');
        }
        if ($record->state === 'done' && trim($record->actualcontent) === '') {
            throw new invalid_parameter_exception('Registre o conteúdo ministrado antes de marcar a aula como realizada.');
        }
        $record->privatenotes = optional_param('privatenotes', '', PARAM_TEXT);
        $record->replacementid = optional_param('replacementid', 0, PARAM_INT);
        if ($record->replacementid && !$DB->record_exists('local_cetambi_diary', ['id' => $record->replacementid, 'courseid' => $id])) {
            throw new invalid_parameter_exception('Aula de origem inválida.');
        }
        $record->timemodified = time();
        if ($recordid) {
            $DB->update_record('local_cetambi_diary', $record);
        } else {
            $record->id = $DB->insert_record('local_cetambi_diary', $record);
        }
        \local_cetambi\school_diary::sync($record);
        redirect($url, 'Registro salvo.');
    } catch (invalid_parameter_exception $e) {
        $error = $e->debuginfo ?: 'Confira os dados do registro.';
    }
}

$rows = $DB->get_records('local_cetambi_diary', ['courseid' => $id], 'plannedstart,id');
$editing = $edit ? optional_param('edit', 0, PARAM_INT) : 0;
$entry = $editing ? $DB->get_record('local_cetambi_diary', ['id' => $editing, 'courseid' => $id], '*', MUST_EXIST) : null;

$plannedrows = [];
$donerows = [];
$cancelledrows = [];
foreach ($rows as $row) {
    if (in_array($row->state, ['planned', 'done'], true)) {
        $plannedrows[] = $row;
    }
    if ($row->state === 'done') {
        $donerows[] = $row;
    }
    if ($row->state === 'cancelled') {
        $cancelledrows[] = $row;
    }
}

$attlabels = [
    'present' => ['Presente', 'school-badge--present'],
    'late' => ['Atrasado', 'school-badge--late'],
    'excused' => ['Falta abonada', 'school-badge--excused'],
    'absent' => ['Ausente', 'school-badge--absent'],
    'pending' => ['Aguardando confirmação', 'school-badge--pending'],
];

echo $OUTPUT->header();
echo '<div class="portal-workspace">';
echo '<header class="school-page-hero">'
    . '<div class="school-page-hero-copy">'
    . '<span class="school-kicker">RESUMO DO CURSO · ' . format_string($course->shortname) . '</span>'
    . '<h2>Cronograma e diário de aula</h2>'
    . '<p>O <strong>cronograma</strong> apresenta o planejamento previsto para a turma; o <strong>diário de aula</strong> registra o que efetivamente aconteceu, incluindo conteúdo ministrado e presença.</p>'
    . '</div>'
    . '<div class="school-hero-actions">'
    . html_writer::link(\local_cetambi\lesson_classroom::url($id), 'Voltar à sala', ['class' => 'btn btn-outline-primary'])
    . html_writer::link(new moodle_url('/calendar/view.php', ['view' => 'month', 'course' => $id]), 'Calendário da turma', ['class' => 'btn btn-outline-primary'])
    . ($edit ? html_writer::link(new moodle_url('/local/portal/presenca-aula.php', ['id' => $id]), 'Lista de presença', ['class' => 'btn btn-primary']) : '')
    . '</div></header>';

if ($error) {
    echo $OUTPUT->notification(s($error), \core\output\notification::NOTIFY_ERROR);
}

echo '<section class="school-kpis">'
    . '<div class="school-kpi school-kpi--blue"><span>Aulas no cronograma</span><strong>' . count($plannedrows) . '</strong><small>Conteúdo e datas planejadas</small></div>'
    . '<div class="school-kpi school-kpi--green"><span>Aulas no diário</span><strong>' . count($donerows) . '</strong><small>Realizadas com conteúdo ministrado</small></div>'
    . '<div class="school-kpi school-kpi--amber"><span>Canceladas / adiadas</span><strong>' . count($cancelledrows) . '</strong><small>Acompanhe reposições no cronograma</small></div>'
    . '</section>';

$rendersection = function (string $state, string $heading, string $subtitle, array $list) use ($DB, $USER, $id, $edit, $url, $attlabels): void {
    echo '<section class="school-job">'
        . '<div class="school-section-head"><h3>' . s($heading) . '</h3><span>' . s($subtitle) . '</span></div>';
    if (!$list) {
        echo '<p class="text-body-secondary mb-0">Nenhuma aula registrada.</p></section>';
        return;
    }
    foreach ($list as $row) {
        $itemclass = $state === 'done' ? 'school-item--done' : ($state === 'cancelled' ? 'school-item--cancelled' : '');
        $badge = $state === 'done'
            ? '<span class="school-badge school-badge--done">Realizada</span>'
            : ($state === 'cancelled'
                ? '<span class="school-badge school-badge--cancelled">Cancelada</span>'
                : ($row->state === 'done'
                    ? '<span class="school-badge school-badge--done">Planejada · Realizada</span>'
                    : '<span class="school-badge school-badge--planned">Planejada</span>'));
        $subbadge = $row->replacementid ? '<span class="school-badge school-badge--changes">Aula substitutiva</span>' : '';

        echo '<article class="school-item ' . $itemclass . '"><div class="school-item-body">'
            . '<div class="school-item-head"><strong>' . s($row->title) . '</strong>' . $badge . $subbadge . '</div>'
            . '<p class="school-item-meta">'
            . userdate($state === 'done' && $row->actualstart ? $row->actualstart : $row->plannedstart, '%d/%m/%Y às %H:%M')
            . ' · ' . (int)($row->duration / 60) . ' min</p>'
            . '<p class="school-item-content">' . nl2br(s($state === 'done' ? ($row->actualcontent ?: $row->content) : $row->content)) . '</p>';

        if ($state === 'done' && $row->cmid) {
            $use = $DB->get_field_sql('SELECT COALESCE(SUM(activeseconds),0) FROM {local_cetambi_lesson_use} WHERE userid=? AND courseid=? AND cmid=?', [$USER->id, $id, $row->cmid]);
            echo '<div class="school-item-attendance">';
            if ($DB->get_manager()->table_exists('local_cetambi_attendance')) {
                $attendance = $DB->get_field('local_cetambi_attendance', 'status', ['courseid' => $id, 'cmid' => $row->cmid, 'userid' => $USER->id]);
                if ($attendance) {
                    [$alabel, $aclass] = $attlabels[$attendance] ?? [$attendance, 'school-badge--pending'];
                    echo '<span class="school-badge ' . $aclass . '">Sua presença: ' . s($alabel) . '</span>';
                }
            }
            echo '<small>Seu tempo ativo nesta aula: ' . \local_cetamprogress\engagement::duration((int)$use) . '. O tempo ativo não substitui o registro oficial de presença.</small></div>';
        }
        if ($edit && $row->privatenotes) {
            echo '<details><summary>Observações internas do docente</summary><p class="mb-0 mt-2">' . nl2br(s($row->privatenotes)) . '</p></details>';
        }
        echo '</div>';
        if ($edit) {
            echo html_writer::link(new moodle_url($url, ['edit' => $row->id]), 'Editar', ['class' => 'btn btn-sm btn-outline-primary']);
        }
        echo '</article>';
    }
    echo '</section>';
};

echo '<div class="school-diary-grid">';
$rendersection('planned', 'Cronograma · aulas planejadas', 'O que está previsto para a turma', $plannedrows);
$rendersection('done', 'Diário · aulas realizadas', 'Conteúdo ministrado, data real e presença', $donerows);
echo '</div>';

if ($cancelledrows) {
    $rendersection('cancelled', 'Aulas canceladas', 'Encontros cancelados ou remarcados', $cancelledrows);
}

if ($edit) {
    $value = fn($key, $default = '') => s($entry->$key ?? $default);
    ?>
    <section class="school-job" id="registrar-aula">
      <h3><?=$entry ? 'Editar registro' : 'Registrar aula'?></h3>
      <form method="post" action="<?=$url?>">
        <input type="hidden" name="sesskey" value="<?=sesskey()?>">
        <input type="hidden" name="recordid" value="<?=$entry->id ?? 0?>">
        <div class="school-form-grid">
          <label class="school-form-full">Tema da aula<input class="form-control" name="title" required maxlength="255" value="<?=$value('title')?>"></label>
          <label>Data e horário planejados<input type="datetime-local" class="form-control" name="date" required value="<?=userdate($entry->plannedstart ?? time(), '%Y-%m-%dT%H:%M')?>"></label>
          <label>Duração em minutos<input class="form-control" type="number" name="duration" min="1" max="600" value="<?=($entry->duration ?? 3600) / 60?>"></label>
          <label>Situação<select class="form-select" name="state"><?php foreach (['planned' => 'Planejada', 'done' => 'Realizada', 'cancelled' => 'Cancelada'] as $key => $label) { echo '<option value="' . $key . '"' . (($entry->state ?? 'planned') === $key ? ' selected' : '') . '>' . $label . '</option>'; } ?></select></label>
          <label>Substitui a aula (reposição)<select class="form-select" name="replacementid"><option value="0">Nenhuma</option><?php foreach ($rows as $r) { if ($r->id !== ($entry->id ?? 0)) { echo '<option value="' . $r->id . '"' . (($entry->replacementid ?? 0) == $r->id ? ' selected' : '') . '>' . s($r->title) . '</option>'; } } ?></select></label>
          <label class="school-form-full">Conteúdo planejado (Cronograma)<textarea class="form-control" name="content" required rows="4"><?=$value('content')?></textarea></label>
          <label>Data e horário em que a aula aconteceu (Diário)<input type="datetime-local" class="form-control" name="actualdate" value="<?=!empty($entry->actualstart) ? userdate($entry->actualstart, '%Y-%m-%dT%H:%M') : ''?>"></label>
          <label class="school-form-full">Conteúdo ministrado · preencher após a aula (Diário)<textarea class="form-control" name="actualcontent" rows="4"><?=$value('actualcontent')?></textarea></label>
          <label class="school-form-full">Observações internas · somente equipe docente<textarea class="form-control" name="privatenotes" rows="3"><?=$value('privatenotes')?></textarea></label>
        </div>
        <button class="btn btn-primary mt-3" type="submit">Salvar registro</button>
      </form>
    </section>
    <?php
}
echo '</div>' . $OUTPUT->footer();
