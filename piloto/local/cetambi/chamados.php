<?php
require '/var/www/html/config.php';

require_login(null, false);
if (isguestuser()) {
    redirect(get_login_url());
}
$context = context_system::instance();
$mine = optional_param('meus', false, PARAM_BOOL);
if (!$mine) {
    if (!\local_cetambi\sector_access::can_manage()) {require_capability('local/cetambi:managetickets', $context);}
}
$owner = $mine ? ['userid' => $USER->id, 'timedeleted' => 0] : [];
$view = $mine ? '' : optional_param('acao', '', PARAM_ALPHA);
$archived = !$mine && optional_param('excluidos', false, PARAM_BOOL);
$table = 'local_cetambi_tickets';
$url = new moodle_url('/local/portal/chamados.php', $mine ? ['meus' => 1] : []);
$statuses = \local_cetambi\ticket_service::STATUSES;
$topics = \local_cetambi\ticket_service::topic_labels();
if (!$mine) {$topics = array_intersect_key($topics,array_flip(\local_cetambi\sector_access::topics()));}
$mailstatuses = \local_cetambi\ticket_service::DELIVERY;

$id = optional_param('id', 0, PARAM_INT);
$ticket = $id ? $DB->get_record($table, ['id' => $id] + $owner, '*', MUST_EXIST) : null;
if ($ticket && !$mine) {\local_cetambi\sector_access::require_ticket($ticket);}
$assignees = $mine ? [] : [0 => 'Sem responsável'] + \local_cetambi\ticket_service::assignees($ticket);
$detail = new moodle_url($url, ['id' => $id]);
$editable = !$mine && $ticket && !$ticket->timedeleted;
$replydraft = '';
$editerror = '';
$editdata = [];
$error = '';

if (data_submitted()) {
    require_capability('local/cetambi:managetickets', $context);
    require_sesskey();
    $action = required_param('action', PARAM_ALPHA);
    if (!$editable || !in_array($action, ['status', 'reply', 'retry', 'assign', 'edit', 'delete'], true)) {
        throw new moodle_exception('invalidrequest');
    }
    $key = $action === 'retry' ? '' : required_param('requestkey', PARAM_ALPHANUM);
    if ($action !== 'retry' && !preg_match('/^[a-f0-9]{32}$/D', $key)) {
        throw new moodle_exception('invalidrequest');
    }
    $message = 'Chamado atualizado.';
    $delivery = '';
    if ($action === 'status') {
        $status = required_param('setstatus', PARAM_ALPHA);
        if (!isset($statuses[$status])) {
            throw new moodle_exception('invalidrequest');
        }
        \local_cetambi\ticket_service::record($ticket, $USER->id, 'status', $key, $status);
    } elseif ($action === 'assign') {
        $assigneeid = required_param('assigneeid', PARAM_INT);
        if (!isset($assignees[$assigneeid])) {
            throw new moodle_exception('invalidrequest');
        }
        \local_cetambi\ticket_service::record($ticket, $USER->id, 'assign', $key, (string) $assigneeid);
        $message = 'Responsável atualizado.';
    } elseif ($action === 'edit') {
        $editdata = [
            'topic' => required_param('topic', PARAM_ALPHANUMEXT),
            'course' => optional_param('course', '', PARAM_TEXT),
            'description' => required_param('description', PARAM_RAW_TRIMMED),
        ];
        if (!isset($topics[$editdata['topic']]) || core_text::strlen($editdata['course']) > 120
                || $editdata['description'] === '' || core_text::strlen($editdata['description']) > 3000) {
            $editerror = 'Confira o assunto, o curso (até 120 caracteres) e a descrição (até 3.000 caracteres).';
            $view = 'editar';
        } else {
            \local_cetambi\ticket_service::record($ticket, $USER->id, 'edit', $key, $editdata);
        }
    } elseif ($action === 'delete') {
        \local_cetambi\ticket_service::record($ticket, $USER->id, 'delete', $key, '');
        redirect($url, 'Chamado excluído da fila.', null, \core\output\notification::NOTIFY_SUCCESS);
    } elseif ($action === 'reply') {
        $replydraft = required_param('reply', PARAM_RAW_TRIMMED);
        $upload = null;
        try {
            $upload = \local_cetambi\ticket_attachment::validate();
        } catch (InvalidArgumentException $exception) {
            $error = $exception->getMessage();
        } catch (\core\antivirus\scanner_exception $exception) {
            $error = 'O anexo não passou pela verificação de segurança.';
        }
        if ($replydraft === '' || core_text::strlen($replydraft) > 5000) {
            $error = 'Escreva uma resposta de até 5.000 caracteres.';
        } elseif ($error === '') {
            $replyid = \local_cetambi\ticket_service::record($ticket, $USER->id, 'reply', $key, $replydraft, $upload);
            if ($replyid) {
                $delivery = \local_cetambi\ticket_service::notify($ticket, $replyid, $USER->id);
            }
            $message = 'Resposta registrada no Moodle.';
        }
    } else {
        $replyid = required_param('replyid', PARAM_INT);
        $delivery = \local_cetambi\ticket_service::notify($ticket, $replyid, $USER->id);
        $message = 'Notificação processada.';
    }
    if ($error === '' && $editerror === '') {
        $type = \core\output\notification::NOTIFY_SUCCESS;
        if ($delivery === 'sent') {
            $message .= ' O serviço de e-mail aceitou a notificação.';
        } elseif ($delivery === 'failed' || $delivery === 'sending') {
            $message .= ' A entrega por e-mail ainda não foi confirmada.';
            $type = \core\output\notification::NOTIFY_WARNING;
        }
        redirect($detail, $message, null, $type);
    }
}

$PAGE->set_context($context);
$PAGE->set_url($ticket ? $detail : $url);
$PAGE->set_pagelayout('standard');
$PAGE->set_title($mine ? 'Meus chamados' : 'Chamados de suporte');
$PAGE->set_heading($mine ? 'Meus chamados' : 'Chamados de suporte');
$PAGE->add_body_class('cetam-service-page cetam-ticket-page');
$PAGE->requires->css(new moodle_url('/portal-assets/servicos.css?v=14'));
$PAGE->requires->js_init_code(<<<'JS'
    document.querySelectorAll('.cetam-ticket-actions-links[popover]').forEach((menu) => {
        const button = document.getElementById(menu.getAttribute('aria-labelledby'));
        if (!button) { return; }
        const position = () => {
            if (!menu.matches(':popover-open')) { return; }
            const anchor = button.getBoundingClientRect();
            const box = menu.getBoundingClientRect();
            const gap = 6;
            const left = Math.max(gap, Math.min(anchor.right - box.width, innerWidth - box.width - gap));
            const below = anchor.bottom + gap;
            const above = anchor.top - box.height - gap;
            const top = below + box.height <= innerHeight - gap ? below : Math.max(gap, above);
            menu.style.left = left + 'px';
            menu.style.top = top + 'px';
            menu.dataset.positioned = 'true';
        };
        menu.addEventListener('toggle', (event) => {
            if (event.newState === 'open') {
                position();
                window.addEventListener('resize', position);
                window.addEventListener('scroll', position, true);
            } else {
                delete menu.dataset.positioned;
                window.removeEventListener('resize', position);
                window.removeEventListener('scroll', position, true);
            }
        });
    });
    JS);
if ($ticket) {
    $params = ['ticketid' => $ticket->id];
    if ($mine) {
        $params['kind'] = 'reply';
    }
    $events = $DB->get_records(\local_cetambi\ticket_service::EVENTS, $params, 'id ASC');
    $replies = array_filter($events, static fn($event) => $event->kind === 'reply');
    $actors = !$mine && $events ? $DB->get_records_list('user', 'id',
        array_unique(array_column($events, 'actorid')), '', 'id,firstname,lastname') : [];
    if (!$mine && !isset($assignees[$ticket->assigneeid])) {
        $assignees[$ticket->assigneeid] = 'Responsável anterior indisponível';
    }
    $actorname = static fn($id) => isset($actors[$id]) ? fullname($actors[$id]) . " (#{$id})" : 'Equipe de suporte';
}

echo $OUTPUT->header();
?>
<div class="cetam-service">
    <div class="portal-page-intro"><p><?= $mine ? 'Acompanhe o andamento e as respostas das suas solicitações.' : 'Organize a fila, acompanhe os prazos e responda às solicitações do seu setor.' ?></p>
    <?php if ($mine): ?><a href="<?= (new moodle_url('/local/suporte.php'))->out() ?>" class="btn btn-primary">Nova solicitação</a><?php endif; ?></div>

<?php if ($ticket): ?>
    <a href="<?= $url->out() ?>">← Voltar aos chamados</a>
    <section class="cetam-service-section">
        <h2><?= s($ticket->protocol) ?></h2>
        <dl class="row">
            <dt class="col-sm-4">Assunto</dt><dd class="col-sm-8"><?= s($topics[$ticket->topic] ?? $ticket->topic) ?></dd>
            <?php if (!$mine): ?>
            <dt class="col-sm-4">Solicitante</dt><dd class="col-sm-8"><?= s($ticket->contactname) ?></dd>
            <dt class="col-sm-4">CPF</dt><dd class="col-sm-8"><?= s($ticket->cpf) ?></dd>
            <dt class="col-sm-4">E-mail</dt><dd class="col-sm-8"><?= s($ticket->contactemail) ?></dd>
            <?php endif; ?>
            <dt class="col-sm-4">Status</dt><dd class="col-sm-8"><?= s($statuses[$ticket->status]) ?></dd>
            <dt class="col-sm-4">Curso ou turma</dt><dd class="col-sm-8"><?= s($ticket->course ?: 'Não informado') ?></dd>
            <dt class="col-sm-4">Recebido em</dt><dd class="col-sm-8"><?= s(userdate($ticket->timecreated, '', 'America/Manaus')) ?></dd>
            <?php if (!$mine): ?>
            <dt class="col-sm-4">Responsável</dt><dd class="col-sm-8"><?= s($assignees[$ticket->assigneeid]) ?></dd>
            <dt class="col-sm-4">Aviso inicial</dt><dd class="col-sm-8"><?= s($mailstatuses[$ticket->mailstatus]) ?></dd>
            <?php endif; ?>
        </dl>
        <?php if ($view === 'editar' && $editable): ?>
            <form method="post" action="<?= (new moodle_url($detail, ['acao' => 'editar']))->out() ?>" class="cetam-service-note">
                <h3 class="h5">Editar chamado</h3>
                <input type="hidden" name="sesskey" value="<?= sesskey() ?>">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="requestkey" value="<?= bin2hex(random_bytes(16)) ?>">
                <?php if ($editerror): ?><p class="text-danger" role="alert"><?= s($editerror) ?></p><?php endif; ?>
                <div class="mb-3">
                    <label for="ticket-edit-topic" class="form-label">Assunto</label>
                    <?= html_writer::select($topics, 'topic', $editdata['topic'] ?? $ticket->topic, false,
                        ['id' => 'ticket-edit-topic', 'class' => 'form-select']) ?>
                </div>
                <div class="mb-3">
                    <label for="ticket-edit-course" class="form-label">Curso ou turma</label>
                    <input id="ticket-edit-course" class="form-control" name="course" maxlength="120" value="<?= s($editdata['course'] ?? $ticket->course) ?>">
                </div>
                <div class="mb-3">
                    <label for="ticket-edit-description" class="form-label">Descrição</label>
                    <textarea id="ticket-edit-description" class="form-control" name="description" rows="5" maxlength="3000" required><?= s($editdata['description'] ?? $ticket->description) ?></textarea>
                </div>
                <button class="btn btn-primary" type="submit">Salvar alterações</button>
                <a class="btn btn-outline-primary" href="<?= $detail->out() ?>">Cancelar</a>
            </form>
        <?php elseif ($view === 'excluir' && $editable): ?>
            <form method="post" action="<?= $detail->out() ?>" class="cetam-service-note">
                <h3 class="h5">Excluir chamado?</h3>
                <p>O chamado sairá da fila e permanecerá disponível em Excluídos para consulta da auditoria.</p>
                <input type="hidden" name="sesskey" value="<?= sesskey() ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="requestkey" value="<?= bin2hex(random_bytes(16)) ?>">
                <button class="btn btn-danger" type="submit">Confirmar exclusão</button>
                <a class="btn btn-outline-primary" href="<?= $detail->out() ?>">Cancelar</a>
            </form>
        <?php endif; ?>
        <?php if ($ticket->timedeleted): ?><p class="text-danger fw-bold">Chamado excluído</p><?php endif; ?>
        <h3 class="h5">Descrição</h3>
        <p class="cetam-ticket-description"><?= s($ticket->description) ?></p>
        <?= \local_cetambi\ticket_attachment::link(\local_cetambi\ticket_attachment::get('ticketupload', $ticket->id)) ?>
        <?php if ($editable): ?>
        <div class="cetam-support-actions">
            <form method="post" action="<?= $url->out() ?>" class="d-flex flex-wrap gap-2 align-items-center">
                <input type="hidden" name="id" value="<?= (int) $ticket->id ?>">
                <input type="hidden" name="action" value="status">
                <input type="hidden" name="requestkey" value="<?= bin2hex(random_bytes(16)) ?>">
                <input type="hidden" name="sesskey" value="<?= sesskey() ?>">
                <label for="ticket-status">Status</label>
                <?= html_writer::select($statuses, 'setstatus', $ticket->status, false, ['id' => 'ticket-status', 'class' => 'form-select w-auto']) ?>
                <button class="btn btn-primary" type="submit">Salvar status</button>
            </form>
        </div>
        <form method="post" action="<?= $detail->out() ?>" id="atribuir" class="cetam-support-actions mt-3">
            <input type="hidden" name="sesskey" value="<?= sesskey() ?>">
            <input type="hidden" name="action" value="assign">
            <input type="hidden" name="requestkey" value="<?= bin2hex(random_bytes(16)) ?>">
            <label for="ticket-assignee">Responsável</label>
            <?= html_writer::select($assignees, 'assigneeid', $ticket->assigneeid, false,
                ['id' => 'ticket-assignee', 'class' => 'form-select w-auto']) ?>
            <button class="btn btn-outline-primary" type="submit">Salvar responsável</button>
        </form>
        <?php endif; ?>
    </section>
    <section class="cetam-service-section">
        <h2>Respostas</h2>
        <?php if (!$replies): ?><p>A equipe ainda não respondeu a este chamado.</p><?php endif; ?>
        <?php foreach ($replies as $reply): ?>
            <article class="cetam-service-note">
                <h3 class="h5"><?= s($mine ? 'Equipe de suporte' : $actorname($reply->actorid)) ?></h3>
                <small><?= s(userdate($reply->timecreated, '', 'America/Manaus')) ?></small>
                <p class="cetam-ticket-description mt-2"><?= s($reply->content) ?></p>
                <?= \local_cetambi\ticket_attachment::link(\local_cetambi\ticket_attachment::get('ticketreply', $reply->id)) ?>
                <?php if (!$mine): ?>
                    <p><?= s($mailstatuses[$reply->mailstatus]) ?></p>
                    <?php if ($editable && in_array($reply->mailstatus, ['pending', 'failed'], true)): ?>
                        <form method="post" action="<?= $detail->out() ?>">
                            <input type="hidden" name="sesskey" value="<?= sesskey() ?>">
                            <input type="hidden" name="action" value="retry">
                            <input type="hidden" name="replyid" value="<?= (int) $reply->id ?>">
                            <button class="btn btn-outline-primary" type="submit">Tentar enviar o e-mail novamente</button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
        <?php if ($editable): ?>
            <form method="post" action="<?= $detail->out() ?>" enctype="multipart/form-data" class="mt-3">
                <input type="hidden" name="sesskey" value="<?= sesskey() ?>">
                <input type="hidden" name="action" value="reply">
                <input type="hidden" name="requestkey" value="<?= bin2hex(random_bytes(16)) ?>">
                <label for="ticket-reply" class="form-label">Responder ao chamado</label>
                <?php if ($error !== ''): ?>
                    <p class="text-danger" id="ticket-reply-error"><?= s($error) ?></p>
                <?php endif; ?>
                <textarea id="ticket-reply" name="reply" rows="5" maxlength="5000" required
                    <?= $error !== '' ? 'aria-invalid="true" aria-describedby="ticket-reply-error"' : '' ?>
                    class="form-control"><?= s($replydraft) ?></textarea>
                <div class="mt-3 mb-3">
                    <label for="ticket-reply-file" class="form-label">Anexo (opcional)</label>
                    <input type="file" id="ticket-reply-file" name="ticketfile" class="form-control"
                        accept="<?= s(\local_cetambi\ticket_attachment::ACCEPT) ?>" aria-describedby="ticket-reply-file-help">
                    <p id="ticket-reply-file-help" class="form-text"><?= s(\local_cetambi\ticket_attachment::HELP) ?></p>
                </div>
                <p class="form-text">A resposta será registrada no Moodle e enviada para <?= s($ticket->contactemail) ?>.</p>
                <button class="btn btn-primary" type="submit">Registrar e enviar resposta</button>
            </form>
        <?php endif; ?>
    </section>
    <?php if (!$mine): ?>
        <details class="cetam-service-section">
            <summary class="fw-bold">Auditoria do atendimento</summary>
            <ol class="mt-3">
                <li>Chamado recebido · <?= s(userdate($ticket->timecreated, '', 'America/Manaus')) ?>.</li>
                <?php foreach ($events as $event): ?>
                    <li>
                        <?= s(userdate($event->timecreated, '', 'America/Manaus')) ?> · <?= s($actorname($event->actorid)) ?>
                        <?php if ($event->kind === 'notification'): ?>
                            · Notificação por e-mail · <?= s($mailstatuses[$event->mailstatus] ?? $event->mailstatus) ?>
                        <?php elseif ($event->kind === 'edit'): ?>
                            · Chamado editado (<?= s($event->content) ?>)
                        <?php elseif ($event->kind === 'delete'): ?>
                            · Chamado excluído
                        <?php elseif ($event->kind === 'assign'): ?>
                            · Responsável alterado de <?= s($assignees[$event->fromassignee] ?? ('Usuário #' . $event->fromassignee)) ?>
                            para <?= s($assignees[$event->toassignee] ?? ('Usuário #' . $event->toassignee)) ?>
                        <?php else: ?>
                            <?php if ($event->kind === 'reply'): ?>· Resposta #<?= (int) $event->id ?> registrada<?php endif; ?>
                            <?php if ($event->kind === 'status' && $event->tostatus === 'resolved' && $event->mailstatus): ?> · <?= s($mailstatuses[$event->mailstatus] ?? $event->mailstatus) ?><?php endif; ?>
                            <?php if ($event->fromstatus !== $event->tostatus): ?>
                                · <?= s($statuses[$event->fromstatus]) ?> → <?= s($statuses[$event->tostatus]) ?>
                            <?php endif; ?>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        </details>
    <?php endif; ?>
<?php else:
    $protocol = strtoupper(trim(optional_param('protocol', '', PARAM_TEXT)));
    $status = optional_param('status', '', PARAM_ALPHA);
    $topic = optional_param('topic', '', PARAM_ALPHANUMEXT);
    $page = max(0, optional_param('page', 0, PARAM_INT));
    $filters = array_filter([
        'protocol' => substr($protocol, 0, 20),
        'status' => isset($statuses[$status]) ? $status : '',
        'topic' => isset($topics[$topic]) ? $topic : '',
    ]) + $owner;
    $assigned = $mine ? '' : optional_param('assigned', '', PARAM_RAW_TRIMMED);
    if ($assigned !== '' && ctype_digit($assigned) && isset($assignees[(int) $assigned])) {
        $filters['assigneeid'] = (int) $assigned;
    }
    $waiting = !$mine && !$archived && optional_param('aguardando', false, PARAM_BOOL);
    $days = optional_param('periodo', 0, PARAM_INT);
    $periods = [0 => 'Todo o período', 7 => 'Últimos 7 dias', 30 => 'Últimos 30 dias', 90 => 'Últimos 90 dias'];
    $days = isset($periods[$days]) ? $days : 0;
    $perpage = 25;
    unset($filters['timedeleted']);
    $clauses = array_map(static fn($field) => "{$field} = :{$field}", array_keys($filters));
    $clauses[] = $archived ? 'timedeleted > 0' : 'timedeleted = 0';
    $params = $filters;
    if (!$mine) {[$scope,$scopeparams] = \local_cetambi\sector_access::topic_scope();$clauses[]=$scope;$params += $scopeparams;}
    if ($waiting) {
        $clauses[] = "status <> :waitingresolved AND id NOT IN (
            SELECT ticketid FROM {local_cetambi_ticket_events} WHERE kind = :waitingreply)";
        $params += ['waitingresolved' => 'resolved', 'waitingreply' => 'reply'];
    }
    if ($days) {
        $clauses[] = 'timecreated >= :openedafter';
        $params['openedafter'] = time() - $days * DAYSECS;
    }
    $where = implode(' AND ', $clauses);
    $count = $DB->count_records_select($table, $where, $params);
    if (!$mine && !$archived) {
        $statuscounts = $DB->get_records_sql_menu("SELECT status, COUNT(*) FROM {{$table}} WHERE $where GROUP BY status", $params);
        $topiccounts = $DB->get_records_sql_menu("SELECT topic, COUNT(*) FROM {{$table}} WHERE $where GROUP BY topic", $params);
        $replytime = $DB->get_record_sql(
            "SELECT COUNT(*) AS answered, AVG(firstreply.repliedat - tickets.timecreated) AS seconds
               FROM (SELECT id, timecreated FROM {{$table}} WHERE $where) tickets
               JOIN (SELECT ticketid, MIN(timecreated) AS repliedat
                       FROM {local_cetambi_ticket_events}
                      WHERE kind = :firstreplykind GROUP BY ticketid) firstreply ON firstreply.ticketid = tickets.id",
            $params + ['firstreplykind' => 'reply']
        );
        $cards = [
            ['Total de chamados', $count, 'open'],
            ['Novos', $statuscounts['new'] ?? 0, 'newtickets'],
            ['Em atendimento', $statuscounts['inprogress'] ?? 0, 'inprogress'],
            ['Resolvidos', $statuscounts['resolved'] ?? 0, 'resolved'],
            ['Média da primeira resposta',
                $replytime->answered ? ($replytime->seconds < 60 ? 'Menos de 1 min' : format_time((int) floor($replytime->seconds / 60) * 60)) : 'Sem respostas', 'response'],
        ];
    }
    $page = min($page, max(0, (int) ceil($count / $perpage) - 1));
    $tickets = $DB->get_records_select($table, $where, $params, $waiting ? 'timecreated ASC, id ASC' : 'id DESC',
        'id,protocol,topic,status,mailstatus,timecreated,assigneeid', $page * $perpage, $perpage);
    $answered = [];
    if (!$mine && !$archived && $tickets) {
        [$insql, $inparams] = $DB->get_in_or_equal(array_keys($tickets));
        $answered = array_fill_keys($DB->get_fieldset_select(\local_cetambi\ticket_service::EVENTS,
            'ticketid', "ticketid $insql AND kind = ?", [...$inparams, 'reply']), true);
    }
    ?>
    <?php if (!$mine && !$archived): ?>
        <section class="cetam-service-section" aria-labelledby="ticket-metrics">
            <h2 id="ticket-metrics">Resumo da fila</h2>
            <dl class="cetam-ticket-kpis">
                <?php foreach ($cards as [$label, $value, $style]): ?>
                    <div class="cetam-ticket-kpi cetam-ticket-kpi--<?= s($style) ?>">
                        <dt><?= s($label) ?></dt>
                        <dd><?= s((string) $value) ?></dd>
                        <?php if ($style === 'response'): ?>
                            <dd class="cetam-ticket-kpi-note"><?= (int) $replytime->answered ?> com resposta · tempo corrido</dd>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </dl>
        </section>
    <?php endif; ?>
    <section class="cetam-service-section">
        <h2><?= $mine ? 'Seus chamados' : ($archived ? 'Chamados excluídos' : 'Fila de atendimento') ?></h2>
        <?php if (!$mine): ?>
            <p><a href="<?= (new moodle_url($url, $archived ? [] : ['excluidos' => 1]))->out() ?>"><?= $archived ? 'Voltar à fila' : 'Ver excluídos' ?></a></p>
        <?php endif; ?>
        <?php if (!$mine && !$archived): ?>
            <nav class="cetam-support-actions mb-3" aria-label="Atalhos da fila">
                <a class="btn btn-outline-primary" href="<?= (new moodle_url($url, ['assigned' => $USER->id]))->out() ?>">Meus atendimentos</a>
                <a class="btn btn-outline-primary" href="<?= (new moodle_url($url, ['aguardando' => 1]))->out() ?>">Aguardando primeira resposta</a>
            </nav>
        <?php endif; ?>
        <details class="ticket-filter-panel" <?= ($protocol !== '' || $status !== '' || $topic !== '' || $assigned !== '' || $waiting || $days) ? 'open' : '' ?>>
            <summary>Filtros da fila</summary>
        <form method="get" action="<?= $url->out() ?>" class="cetam-ticket-filters">
            <?php if ($mine): ?><input type="hidden" name="meus" value="1"><?php endif; ?>
            <?php if ($archived): ?><input type="hidden" name="excluidos" value="1"><?php endif; ?>
            <div><label for="ticket-protocol">Protocolo</label>
            <input class="form-control" id="ticket-protocol" name="protocol" maxlength="20" value="<?= s($filters['protocol'] ?? '') ?>" placeholder="EAD-…"></div>
            <div><label for="ticket-filter-status">Status</label>
            <?= html_writer::select($statuses, 'status', $status, ['' => 'Todos'], ['id' => 'ticket-filter-status', 'class' => 'form-select']) ?></div>
            <div><label for="ticket-filter-topic">Assunto</label>
            <?= html_writer::select($topics, 'topic', $topic, ['' => 'Todos'], ['id' => 'ticket-filter-topic', 'class' => 'form-select']) ?></div>
            <?php if (!$mine): ?>
                <div><label for="ticket-filter-assignee">Responsável</label>
                <?= html_writer::select($assignees, 'assigned', $assigned, ['' => 'Todos'],
                    ['id' => 'ticket-filter-assignee', 'class' => 'form-select']) ?></div>
            <?php endif; ?>
            <?php if (!$mine && !$archived): ?>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="ticket-waiting" name="aguardando" value="1" <?= $waiting ? 'checked' : '' ?>>
                    <label class="form-check-label" for="ticket-waiting">Aguardando primeira resposta</label>
                </div>
            <?php endif; ?>
            <div><label for="ticket-period">Abertura do chamado</label>
                <?= html_writer::select($periods, 'periodo', $days, false, ['id' => 'ticket-period', 'class' => 'form-select']) ?>
            </div>
            <div class="cetam-ticket-filter-actions">
                <button type="submit" class="btn btn-primary">Aplicar filtros</button>
                <a class="btn btn-outline-primary" href="<?= (new moodle_url($url, $archived ? ['excluidos' => 1] : []))->out() ?>">Limpar filtros</a>
            </div>
        </form>
        </details>
        <p class="ticket-result-count"><?= (int) $count ?> <?= (int) $count === 1 ? 'chamado' : 'chamados' ?></p>
        <?php if (!$tickets): ?>
            <p class="ticket-empty">Nenhum chamado corresponde aos filtros.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th scope="col">Protocolo</th><th scope="col">Assunto</th><th scope="col">Status</th><?php if (!$mine): ?><th scope="col">Responsável</th><th scope="col">Aviso inicial</th><?php endif; ?><th scope="col">Data (Manaus)</th><?php if (!$mine && !$archived): ?><th scope="col">Ações</th><?php endif; ?></tr></thead>
                    <tbody>
                    <?php foreach ($tickets as $item): ?>
                        <tr>
                            <th scope="row"><a href="<?= (new moodle_url($url, ['id' => $item->id]))->out() ?>"><?= s($item->protocol) ?></a></th>
                            <td><?= s($topics[$item->topic] ?? $item->topic) ?></td>
                            <td><span class="ticket-status ticket-status--<?= s($item->status) ?>"><?= s($statuses[$item->status]) ?></span>
                                <?php if (!$mine && !$archived && $item->status !== 'resolved' && !isset($answered[$item->id])): ?>
                                    <span class="badge bg-warning text-dark d-block mt-1 text-wrap">Aguardando há <?= s(format_time(max(0, time() - $item->timecreated))) ?></span>
                                <?php endif; ?>
                            </td>
                            <?php if (!$mine): ?><td><?= s($assignees[$item->assigneeid] ?? 'Indisponível') ?></td><td><?= s($mailstatuses[$item->mailstatus]) ?></td><?php endif; ?>
                            <td><?= s(userdate($item->timecreated, '%d/%m/%Y · %H:%M', 'America/Manaus')) ?></td>
                            <?php if (!$mine && !$archived): ?>
                                <td>
                                    <?php $menustring = 'ticket-actions-' . (int) $item->id; ?>
                                    <div class="cetam-ticket-actions">
                                        <button type="button" class="btn btn-outline-primary" id="<?= $menustring ?>-button"
                                            popovertarget="<?= $menustring ?>" aria-label="<?= s('Ações do chamado ' . $item->protocol) ?>">⋯</button>
                                        <div class="cetam-ticket-actions-links" id="<?= $menustring ?>" popover="auto"
                                            aria-labelledby="<?= $menustring ?>-button">
                                            <a href="<?= (new moodle_url($url, ['id' => $item->id, 'acao' => 'editar']))->out() ?>">Editar</a>
                                            <a href="<?= (new moodle_url($url, ['id' => $item->id, 'acao' => 'excluir']))->out() ?>" class="text-danger">Excluir</a>
                                            <a href="<?= (new moodle_url($url, ['id' => $item->id], 'atribuir'))->out() ?>">Atribuir</a>
                                        </div>
                                    </div>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?= $OUTPUT->paging_bar($count, $page, $perpage, new moodle_url($url, array_diff_key($filters, $owner, ['assigneeid' => 0]) + ($assigned !== '' ? ['assigned' => $assigned] : []) + ($archived ? ['excluidos' => 1] : []) + ($waiting ? ['aguardando' => 1] : []) + ($days ? ['periodo' => $days] : []))) ?>
        <?php endif; ?>
    </section>
    <?php if (!$mine && !$archived): ?>
        <details class="cetam-service-section ticket-analysis">
            <summary>Distribuição por status e assunto</summary>
            <div class="cetam-ticket-charts">
                <?php foreach ([['Por status', $statuses, $statuscounts], ['Por assunto', $topics, $topiccounts]] as [$title, $labels, $values]): ?>
                    <section class="cetam-ticket-chart">
                        <h3><?= s($title) ?></h3>
                        <?php foreach ($labels as $key => $label):
                            $value = (int) ($values[$key] ?? 0); ?>
                            <div class="cetam-ticket-chart-row">
                                <span><?= s($label) ?></span><strong><?= $value ?></strong>
                                    <div class="ticket-chart-track" aria-hidden="true"><span style="width: <?= $count ? (int) round(100 * $value / $count) : 0 ?>%"></span></div>
                            </div>
                        <?php endforeach; ?>
                    </section>
                <?php endforeach; ?>
            </div>
        </details>
    <?php endif; ?>

<?php endif; ?>
</div>
<?php
echo $OUTPUT->footer();
