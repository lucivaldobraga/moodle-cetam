<?php
namespace local_cetambi;

defined('MOODLE_INTERNAL') || die();

final class ticket_service {
    public const EVENTS = 'local_cetambi_ticket_events';
    public const STATUSES = ['new' => 'Novo', 'inprogress' => 'Em atendimento', 'resolved' => 'Resolvido'];
    public const SUPPORT_EMAIL = 'suporte@moodleead.com.br';
    public const SUPPORT_HOURS = 'De segunda a sexta-feira, das 08h às 17h, no horário de Manaus.';
    public const DELIVERY = [
        'pending' => 'Envio pendente',
        'sent' => 'Aceito pelo serviço de e-mail',
        'failed' => 'Falha no envio',
        'sending' => 'Entrega a confirmar',
        'cancelled' => 'Notificação cancelada',
    ];
    public const CATEGORIES = [
        'secretaria' => [
            'label' => 'Secretaria',
            'subtopics' => [
                'sec_certificado' => 'Emissão de Certificados',
                'sec_historico' => 'Histórico Escolar Digital',
                'sec_declaracoes' => 'Declarações',
                'sec_outros' => 'Outros',
            ],
        ],
        'financeiro' => [
            'label' => 'Financeiro',
            'subtopics' => [
                'fin_boleto' => '2ª Via de Boleto',
                'fin_negociacao' => 'Negociação',
                'fin_comprovantes' => 'Envio de Comprovantes',
            ],
        ],
        'suporte' => [
            'label' => 'Suporte',
            'subtopics' => [
                'sup_curso' => 'Acesso ao Curso',
                'sup_sistema' => 'Acesso ao Sistema',
                'sup_atividade' => 'Curso ou Atividade',
                'sup_outro' => 'Outro Problema Técnico',
            ],
        ],
        'pedagogico' => ['label'=>'Pedagógico','subtopics'=>['ped_conteudo'=>'Conteúdo da aula','ped_atividade'=>'Atividades e avaliações','ped_acompanhamento'=>'Acompanhamento pedagógico']],
        'administrativo' => ['label'=>'Administrativo','subtopics'=>['adm_cadastro'=>'Cadastro','adm_acesso'=>'Acessos da equipe','adm_outros'=>'Outras solicitações']],
    ];

    public const LEGACY_TOPICS = [
        'acesso' => 'Acesso à plataforma',
        'curso' => 'Curso ou atividade',
        'certificado' => 'Certificado',
        'outro' => 'Outro problema técnico',
    ];

    public static function topic_labels(bool $includelegacy = true): array {
        $labels = [];
        foreach (self::CATEGORIES as $category) {
            foreach ($category['subtopics'] as $code => $sublabel) {
                $labels[$code] = $category['label'] . ' — ' . $sublabel;
            }
        }
        return $includelegacy ? $labels + self::LEGACY_TOPICS : $labels;
    }

    public static function category_for_subtopic(string $code): ?string {
        foreach (self::CATEGORIES as $catkey => $category) {
            if (isset($category['subtopics'][$code])) {
                return $catkey;
            }
        }
        return null;
    }

    public static function recent_for_category(int $userid, string $category): array {
        global $DB;
        $topics = array_keys(self::CATEGORIES[$category]['subtopics']);
        [$sql, $params] = $DB->get_in_or_equal($topics, SQL_PARAMS_NAMED, 'topic');
        $params['userid'] = $userid;
        return $DB->get_records_select('local_cetambi_tickets',
            "userid = :userid AND timedeleted = 0 AND topic $sql", $params, 'timecreated DESC, id DESC', '*', 0, 5);
    }

    public static function assignees(?\stdClass $ticket = null): array {
        $context = \context_system::instance();
        $capability = 'local/cetambi:managetickets';
        $staff = get_admins() + get_users_by_capability($context, $capability);
        foreach (array_keys(sector_access::SECTORS) as $sector) {$staff += get_users_by_capability($context, 'local/cetambi:'.$sector);}
        $options = [];
        foreach ($staff as $user) {
            if (!$user->deleted && !$user->suspended && $user->confirmed && $user->auth !== 'nologin'
                    && !isguestuser($user) && sector_access::can_manage((int)$user->id)
                    && ($ticket ? sector_access::can_ticket($ticket,(int)$user->id) : (sector_access::all_tickets() || array_intersect(sector_access::topics(),sector_access::topics((int)$user->id))))) {
                $options[$user->id] = fullname($user);
            }
        }
        natcasesort($options);
        return $options;
    }

    public static function metrics(): \stdClass {
        global $DB;
        return $DB->get_record_sql(
            "SELECT COUNT(CASE WHEN status <> 'resolved' THEN 1 END) AS open,
                    COUNT(CASE WHEN status = 'new' THEN 1 END) AS newtickets,
                    COUNT(CASE WHEN status = 'inprogress' THEN 1 END) AS inprogress,
                    COUNT(CASE WHEN status = 'resolved' THEN 1 END) AS resolved,
                    COUNT(CASE WHEN status <> 'resolved' AND assigneeid = 0 THEN 1 END) AS unassigned
               FROM {local_cetambi_tickets}
              WHERE timedeleted = 0"
        );
    }

    public static function record(\stdClass $ticket, int $actor, string $action, string $key, string|array $value, ?array $upload = null): int {
        global $DB;
        $lock = \core\lock\lock_config::get_lock_factory('portal_ticket')->get_lock('ticket-' . $ticket->id, 5);
        if (!$lock) {
            throw new \moodle_exception('locktimeout');
        }
        try {
            $ticket = $DB->get_record('local_cetambi_tickets', ['id' => $ticket->id], '*', MUST_EXIST);
            if ($ticket->timedeleted || $DB->record_exists(self::EVENTS, ['requestkey' => $key])) {
                return 0;
            }
            sector_access::require_ticket($ticket, $actor);
            if ($action === 'edit' && !in_array($value['topic'] ?? '', sector_access::topics($actor), true)) {throw new \invalid_parameter_exception('Assunto indisponível para este setor.');}
            if ($action === 'assign' && (int)$value && !sector_access::can_ticket($ticket,(int)$value)) {throw new \invalid_parameter_exception('Responsável de outro setor.');}
            $now = time();
            $status = $ticket->status;
            $assignee = (int) $ticket->assigneeid;
            if ($action === 'status') {
                $status = $value;
            } elseif ($action === 'reply' && $status === 'new') {
                $status = 'inprogress';
            } elseif ($action === 'assign') {
                $assignee = (int) $value;
            }
            if (in_array($action, ['status', 'assign'], true) && $status === $ticket->status && $assignee === (int) $ticket->assigneeid) {
                return 0;
            }
            $changes = [];
            if ($action === 'edit') {
                $changes = array_diff_assoc(array_intersect_key($value,
                    ['topic' => true, 'course' => true, 'description' => true]), (array) $ticket);
                if (!$changes) {
                    return 0;
                }
            } elseif ($action === 'delete') {
                $changes['timedeleted'] = $now;
            }
            $labels = ['topic' => 'Assunto', 'course' => 'Curso ou turma', 'description' => 'Descrição'];
            $content = match ($action) {
                'reply' => $value,
                'edit' => implode(', ', array_intersect_key($labels, $changes)),
                default => null,
            };
            $transaction = $DB->start_delegated_transaction();
            try {
                $id = $DB->insert_record(self::EVENTS, (object) [
                    'ticketid' => $ticket->id, 'actorid' => $actor, 'kind' => $action,
                    'content' => $content,
                    'fromstatus' => $ticket->status, 'tostatus' => $status,
                    'fromassignee' => $action === 'assign' ? $ticket->assigneeid : 0,
                    'toassignee' => $action === 'assign' ? $assignee : 0,
                    'mailstatus' => ($action === 'reply' || ($action === 'status' && $status === 'resolved')) ? 'pending' : '',
                    'requestkey' => $key, 'timecreated' => $now,
                ]);
                if ($action === 'reply' && $upload) {
                    ticket_attachment::store($upload, 'ticketreply', $id, $actor);
                }
                $DB->update_record('local_cetambi_tickets', (object) ([
                    'id' => $ticket->id, 'status' => $status, 'assigneeid' => $assignee, 'timemodified' => $now,
                ] + $changes));
                if ($action === 'status' && $status === 'resolved') {
                    $task = new \local_cetambi\task\ticket_notification();
                    $task->set_component('local_cetambi');
                    $task->set_custom_data(['ticketid'=>$ticket->id,'eventid'=>$id,'actorid'=>$actor]);
                    \core\task\manager::queue_adhoc_task($task);
                }
                $transaction->allow_commit();
            } catch (\Throwable $exception) {
                $transaction->rollback($exception);
            }
            return $id;
        } finally {
            $lock->release();
        }
    }

    /** Shared HTML and plain-text versions; no passwords or CPF are included. */
    public static function notification_content(\stdClass $ticket, \stdClass $event): array {
        $resolved = $event->kind === 'status' && $event->tostatus === 'resolved';
        $protocol = preg_replace('/[\r\n]+/', '', $ticket->protocol);
        $topic = self::topic_labels()[$ticket->topic] ?? 'Atendimento';
        $status = $resolved ? 'Resolvido' : (self::STATUSES[$ticket->status] ?? 'Em atendimento');
        $title = $resolved ? 'Seu chamado foi resolvido' : 'Uma resposta para o seu chamado';
        $subject = 'Chamado ' . $protocol . ($resolved ? ' resolvido' : ' · Nova resposta') . ' · Portal EaD';
        $intro = $resolved ? 'A equipe concluiu o atendimento da sua solicitação.' : 'A equipe enviou uma nova resposta para sua solicitação.';
        $message = $event->kind === 'reply' ? trim((string)$event->content) : '';
        $url = $ticket->userid ? new \moodle_url('/local/portal/chamados.php',['meus'=>1,'id'=>$ticket->id]) : new \moodle_url('/local/suporte.php');
        $action = $ticket->userid ? 'Consultar chamado' : 'Falar com o atendimento';
        $ending = $resolved ? 'Se ainda precisar de ajuda, abra uma nova solicitação e informe este protocolo.' : 'Consulte o andamento do atendimento pelo portal.';
        $text = 'Olá, '.$ticket->contactname.".\n\n".$intro."\n\nProtocolo: ".$protocol."\nAssunto: ".$topic."\nSituação: ".$status;
        if ($message !== '') {$text .= "\n\nResposta da equipe:\n".$message;}
        $text .= "\n\n".$action.': '.$url->out(false)."\n\n".$ending."\n\n".self::SUPPORT_HOURS."\nPortal EaD";
        $html = '<div style="background:#f5f6f8;padding:28px 12px;font-family:Arial,sans-serif;color:#273247"><table role="presentation" style="width:100%;max-width:600px;margin:auto;border-collapse:collapse;background:#fff;border:1px solid #e1e5eb;border-top:4px solid #007f6c"><tr><td style="padding:28px 32px">'
            . '<p style="font-size:16px;font-weight:bold;color:#19234b;margin:0 0 28px">Portal EaD <span style="font-weight:normal;color:#667085">· Atendimento</span></p>'
            . '<h1 style="font-size:24px;line-height:1.3;color:#19234b;margin:0 0 20px">'.s($title).'</h1><p>Olá, '.s($ticket->contactname).'.</p><p>'.s($intro).'</p>'
            . '<table role="presentation" style="width:100%;background:#f7f9fa;border-collapse:collapse;margin:24px 0"><tr><td style="padding:16px;font-size:14px;line-height:1.8"><b>Protocolo:</b> '.s($protocol).'<br><b>Assunto:</b> '.s($topic).'<br><b>Situação:</b> '.s($status).'</td></tr></table>'
            . ($message !== '' ? '<h2 style="font-size:16px;color:#19234b">Resposta da equipe</h2><p style="line-height:1.7">'.nl2br(s($message)).'</p>' : '')
            . '<p style="margin:28px 0"><a href="'.$url->out().'" style="display:inline-block;background:#19234b;color:#fff;padding:13px 20px;text-decoration:none;border-radius:6px;font-weight:bold">'.s($action).'</a></p>'
            . '<p style="font-size:14px;line-height:1.7;color:#667085">'.s($ending).'</p><p style="font-size:12px;color:#667085;border-top:1px solid #e1e5eb;padding-top:20px;margin-top:28px">'.s(self::SUPPORT_HOURS).'</p></td></tr></table></div>';
        return [$subject,$text,$html];
    }

    public static function notify(\stdClass $ticket, int $replyid, int $actor): string {
        global $CFG, $DB;
        $ticket=$DB->get_record('local_cetambi_tickets',['id'=>$ticket->id],'*',MUST_EXIST);
        sector_access::require_ticket($ticket, $actor);
        $lock = \core\lock\lock_config::get_lock_factory('portal_ticket')->get_lock('reply-' . $replyid, 5);
        if (!$lock) {
            return 'sending';
        }
        try {
            if ($DB->get_field('local_cetambi_tickets', 'timedeleted', ['id' => $ticket->id], MUST_EXIST)) {
                return 'failed';
            }
            $reply = $DB->get_record(self::EVENTS,
                ['id' => $replyid, 'ticketid' => $ticket->id], '*', MUST_EXIST);
            if ($reply->kind !== 'reply' && !($reply->kind === 'status' && $reply->tostatus === 'resolved')) {throw new \invalid_parameter_exception('Notificação inválida.');}
            if ($reply->kind === 'status' && $ticket->status !== 'resolved') {$DB->set_field(self::EVENTS,'mailstatus','cancelled',['id'=>$replyid]);return 'cancelled';}
            if (!in_array($reply->mailstatus, ['pending', 'failed'], true)) {
                return $reply->mailstatus;
            }
            $transaction = $DB->start_delegated_transaction();
            try {
                $attempt = $DB->insert_record(self::EVENTS, (object) [
                    'ticketid' => $ticket->id, 'actorid' => $actor, 'kind' => 'notification',
                    'replyid' => $replyid, 'mailstatus' => 'sending',
                    'requestkey' => bin2hex(random_bytes(16)), 'timecreated' => time(),
                ]);
                $DB->set_field(self::EVENTS, 'mailstatus', 'sending', ['id' => $replyid]);
                $transaction->allow_commit();
            } catch (\Throwable $exception) {
                $transaction->rollback($exception);
            }
            $sender = clone \core_user::get_noreply_user();
            $sender->firstname = 'Central de Atendimento · Portal EaD';
            $sender->lastname = '';
            $recipient = (object) [
                'id' => \core_user::SUPPORT_USER, 'email' => $ticket->contactemail,
                'firstname' => $ticket->contactname, 'lastname' => '', 'mailformat' => 1,
            ];
            [$subject,$body,$html] = self::notification_content($ticket,$reply);
            $sent = false;
            $temp = '';
            try {
                $file = $reply->kind === 'reply' ? ticket_attachment::get('ticketreply', $replyid) : false;
                if ($file) {
                    $temp = $file->copy_content_to_temp('portal-support');
                    if (!$temp) {
                        throw new \RuntimeException('Could not prepare ticket attachment');
                    }
                }
                $sent = empty($CFG->noemailever) && !email_should_be_diverted($recipient->email)
                    && email_to_user($recipient, $sender, $subject, $body,
                        $html, $temp, $file ? $file->get_filename() : '', false, self::SUPPORT_EMAIL, 'Atendimento Portal EaD');
            } catch (\Throwable $exception) {
                error_log('Portal support response notification failed for ' . $ticket->protocol
                    . ' (' . get_class($exception) . ')');
            } finally {
                if ($temp) {
                    unlink($temp);
                }
            }
            $status = $sent ? 'sent' : 'failed';
            $transaction = $DB->start_delegated_transaction();
            try {
                $DB->set_field(self::EVENTS, 'mailstatus', $status, ['id' => $replyid]);
                $DB->set_field(self::EVENTS, 'mailstatus', $status, ['id' => $attempt]);
                $transaction->allow_commit();
            } catch (\Throwable $exception) {
                $transaction->rollback($exception);
            }
            return $status;
        } finally {
            $lock->release();
        }
    }
}
