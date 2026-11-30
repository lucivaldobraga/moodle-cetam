<?php
namespace local_cetambi;

defined('MOODLE_INTERNAL') || die();

final class ticket_service {
    public const EVENTS = 'local_cetambi_ticket_events';
    public const STATUSES = ['new' => 'Novo', 'inprogress' => 'Em atendimento', 'resolved' => 'Resolvido'];
    public const DELIVERY = [
        'pending' => 'Envio pendente',
        'sent' => 'Aceito pelo serviço de e-mail',
        'failed' => 'Falha no envio',
        'sending' => 'Entrega a confirmar',
    ];

    public static function assignees(): array {
        $context = \context_system::instance();
        $capability = 'local/cetambi:managetickets';
        $staff = get_admins() + get_users_by_capability($context, $capability);
        $options = [];
        foreach ($staff as $user) {
            if (!$user->deleted && !$user->suspended && $user->confirmed && $user->auth !== 'nologin'
                    && !isguestuser($user) && has_capability($capability, $context, $user)) {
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
        $lock = \core\lock\lock_config::get_lock_factory('cetam_ticket')->get_lock('ticket-' . $ticket->id, 5);
        if (!$lock) {
            throw new \moodle_exception('locktimeout');
        }
        try {
            $ticket = $DB->get_record('local_cetambi_tickets', ['id' => $ticket->id], '*', MUST_EXIST);
            if ($ticket->timedeleted || $DB->record_exists(self::EVENTS, ['requestkey' => $key])) {
                return 0;
            }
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
                    'mailstatus' => $action === 'reply' ? 'pending' : '',
                    'requestkey' => $key, 'timecreated' => $now,
                ]);
                if ($action === 'reply' && $upload) {
                    ticket_attachment::store($upload, 'ticketreply', $id, $actor);
                }
                $DB->update_record('local_cetambi_tickets', (object) ([
                    'id' => $ticket->id, 'status' => $status, 'assigneeid' => $assignee, 'timemodified' => $now,
                ] + $changes));
                $transaction->allow_commit();
            } catch (\Throwable $exception) {
                $transaction->rollback($exception);
            }
            return $id;
        } finally {
            $lock->release();
        }
    }

    public static function notify(\stdClass $ticket, int $replyid, int $actor): string {
        global $CFG, $DB;
        $lock = \core\lock\lock_config::get_lock_factory('cetam_ticket')->get_lock('reply-' . $replyid, 5);
        if (!$lock) {
            return 'sending';
        }
        try {
            if ($DB->get_field('local_cetambi_tickets', 'timedeleted', ['id' => $ticket->id], MUST_EXIST)) {
                return 'failed';
            }
            $reply = $DB->get_record(self::EVENTS,
                ['id' => $replyid, 'ticketid' => $ticket->id, 'kind' => 'reply'], '*', MUST_EXIST);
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
            $sender->firstname = 'Central de Atendimento CETAM EaD';
            $sender->lastname = '';
            $recipient = (object) [
                'id' => \core_user::SUPPORT_USER, 'email' => $ticket->contactemail,
                'firstname' => 'Estudante', 'lastname' => '', 'mailformat' => 0,
            ];
            $body = "Olá!\n\nA equipe respondeu ao chamado {$ticket->protocol}.\n\n{$reply->content}\n\n"
                . 'Atendimento de segunda a sexta-feira, das 08h às 20h, no horário de Manaus.';
            if ($ticket->userid) {
                $url = new \moodle_url('/local/cetambi/chamados.php', ['meus' => 1, 'id' => $ticket->id]);
                $body .= "\n\nAcompanhe seu chamado no Moodle:\n" . $url->out(false);
            }
            $sent = false;
            $temp = '';
            try {
                $file = ticket_attachment::get('ticketreply', $replyid);
                if ($file) {
                    $temp = $file->copy_content_to_temp('cetam-support');
                    if (!$temp) {
                        throw new \RuntimeException('Could not prepare ticket attachment');
                    }
                }
                $sent = empty($CFG->noemailever) && !email_should_be_diverted($recipient->email)
                    && email_to_user($recipient, $sender, "[{$ticket->protocol}] Resposta do suporte CETAM EaD", $body,
                        '', $temp, $file ? $file->get_filename() : '', false, 'suporte.ead@edu.cetam.am.gov.br', 'Suporte CETAM EaD');
            } catch (\Throwable $exception) {
                error_log('CETAM support response notification failed for ' . $ticket->protocol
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
