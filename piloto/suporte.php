<?php
require '/var/www/html/config.php';
require_once $CFG->libdir . '/formslib.php';

class cetam_support_form extends moodleform {
    public const TOPICS = [
        'acesso' => 'Acesso à plataforma',
        'curso' => 'Curso ou atividade',
        'certificado' => 'Certificado',
        'outro' => 'Outro problema técnico',
    ];

    public function definition() {
        $form = $this->_form;
        $form->addElement('text', 'contactname', 'Nome', ['maxlength' => 120, 'autocomplete' => 'name']);
        $form->addElement('text', 'cpf', 'CPF', [
            'maxlength' => 11, 'inputmode' => 'numeric', 'pattern' => '[0-9]{11}', 'placeholder' => 'Somente números',
        ]);
        $form->addElement('static', 'cpfhint', '', 'Somente números');
        $form->addElement('text', 'contactemail', 'E-mail para resposta', [
            'maxlength' => 254, 'autocomplete' => 'email', 'inputmode' => 'email',
        ]);
        $form->addElement('select', 'topic', 'Assunto', ['' => 'Selecione um assunto'] + self::TOPICS);
        $form->addElement('text', 'course', 'Curso ou turma (opcional)', ['maxlength' => 120]);
        $attachment = html_writer::label('Anexo (opcional)', 'cetam-ticket-upload', true, ['class' => 'form-label']);
        $attachment .= html_writer::empty_tag('input', [
            'id' => 'cetam-ticket-upload', 'type' => 'file', 'name' => 'ticketfile', 'class' => 'form-control',
            'accept' => \local_cetambi\ticket_attachment::ACCEPT, 'aria-describedby' => 'cetam-ticket-upload-help',
        ]);
        $attachment .= html_writer::div(\local_cetambi\ticket_attachment::HELP, 'form-text', ['id' => 'cetam-ticket-upload-help']);
        $form->addElement('static', 'ticketfile', '', $attachment);
        $form->addElement('textarea', 'description', 'Descreva o problema', ['rows' => 5, 'maxlength' => 3000]);
        foreach (['contactname', 'cpf', 'contactemail', 'topic', 'course', 'description'] as $field) {
            $form->setType($field, PARAM_RAW_TRIMMED);
            if ($field !== 'course') {
                $form->addRule($field, 'Preencha este campo.', 'required', null, 'client');
            }
        }
        $this->add_action_buttons(false, 'Enviar chamado');
    }

    private static function valid_cpf(string $value): bool {
        if (!preg_match('/^[0-9]{11}$/D', $value)) {
            return false;
        }
        $digits = $value;
        if ($digits === str_repeat($digits[0], 11)) {
            return false;
        }
        for ($position = 9; $position <= 10; $position++) {
            $sum = 0;
            for ($index = 0; $index < $position; $index++) {
                $sum += (int) $digits[$index] * ($position + 1 - $index);
            }
            if ((int) $digits[$position] !== ($sum * 10 % 11) % 10) {
                return false;
            }
        }
        return true;
    }

    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (!self::valid_cpf($data['cpf'] ?? '')) {
            $errors['cpf'] = 'Informe um CPF válido com 11 dígitos, somente números.';
        }
        foreach (['contactname' => 120, 'contactemail' => 254, 'course' => 120, 'description' => 3000] as $field => $limit) {
            if (core_text::strlen($data[$field] ?? '') > $limit) {
                $errors[$field] = "Use até {$limit} caracteres.";
            }
        }
        if (!validate_email($data['contactemail'] ?? '')) {
            $errors['contactemail'] = 'Informe um e-mail válido.';
        }
        if (!isset(self::TOPICS[$data['topic'] ?? ''])) {
            $errors['topic'] = 'Selecione um assunto.';
        }
        foreach (['contactname', 'description'] as $field) {
            if (trim($data[$field] ?? '') === '') {
                $errors[$field] = 'Preencha este campo.';
            }
        }
        return $errors;
    }
}

const CETAM_SUPPORT_EMAIL = 'suporte.ead@edu.cetam.am.gov.br';
const CETAM_SUPPORT_HOURS = 'De segunda a sexta-feira, das 08h às 20h, no horário de Manaus.';

function cetam_support_reserve_submission(): bool {
    // Limit submissions per address even when a visitor opens a new session.
    $key = hash('sha256', getremoteaddr());
    $lock = \core\lock\lock_config::get_lock_factory('cetam_support')->get_lock($key, 3);
    if (!$lock) {
        return false;
    }
    try {
        $path = make_temp_directory('cetam-support') . '/' . $key;
        $now = time();
        $attempts = is_file($path) ? (file($path, FILE_IGNORE_NEW_LINES) ?: []) : [];
        $attempts = array_filter($attempts, static fn($attempt) => (int) $attempt > $now - HOURSECS);
        if (count($attempts) >= 5 || ($attempts && max($attempts) > $now - 45)) {
            return false;
        }
        $attempts[] = $now;
        return file_put_contents($path, implode("\n", $attempts)) !== false;
    } finally {
        $lock->release();
    }
}

$PAGE->set_context(context_system::instance());
$PAGE->set_url('/local/cetam-suporte.php');
$PAGE->set_pagelayout('standard');
$PAGE->set_title('Suporte');
$PAGE->set_heading('Suporte');
$PAGE->add_body_class('cetam-service-page cetam-support-page');
$PAGE->requires->css(new moodle_url('/cetam-assets/servicos.css?v=5'));
$receipt = optional_param('confirmacao', false, PARAM_BOOL) ? ($SESSION->cetam_support_receipt ?? '') : '';
if ($receipt !== '') {
    $PAGE->requires->js(new moodle_url('/cetam-assets/suporte.js?v=1'));
}
$authenticated = isloggedin() && !isguestuser();
$form = new cetam_support_form($PAGE->url, null, 'post', '', ['enctype' => 'multipart/form-data']);
if ($authenticated) {
    $form->set_data(['contactname' => fullname($USER), 'contactemail' => $USER->email]);
}
$error = '';
$data = $form->get_data();
$upload = null;
if ($data) {
    try {
        $upload = \local_cetambi\ticket_attachment::validate();
    } catch (InvalidArgumentException $exception) {
        $error = $exception->getMessage();
    } catch (\core\antivirus\scanner_exception $exception) {
        $error = 'O anexo não passou pela verificação de segurança.';
    }
}
if ($data && $error === '') {
    if (!cetam_support_reserve_submission()) {
        $error = 'Aguarde um pouco antes de enviar outro chamado.';
    } else {
        $protocol = 'EAD-' . strtoupper(bin2hex(random_bytes(8)));
        $topic = cetam_support_form::TOPICS[$data->topic];
        $name = preg_replace('/[\r\n]+/', ' ', $data->contactname);
        $now = time();
        $transaction = $DB->start_delegated_transaction();
        try {
            $ticketid = $DB->insert_record('local_cetambi_tickets', (object) [
                'userid' => $authenticated ? $USER->id : 0,
                'protocol' => $protocol,
                'contactname' => $name,
                'cpf' => $data->cpf,
                'contactemail' => $data->contactemail,
                'topic' => $data->topic,
                'course' => $data->course ?? '',
                'description' => $data->description,
                'status' => 'new',
                'mailstatus' => 'pending',
                'timecreated' => $now,
                'timemodified' => $now,
            ]);
            if ($upload) {
                \local_cetambi\ticket_attachment::store($upload, 'ticketupload', $ticketid, $authenticated ? $USER->id : 0);
            }
            $transaction->allow_commit();
        } catch (Throwable $exception) {
            $transaction->rollback($exception);
        }
        $recipient = (object) [
            'id' => core_user::SUPPORT_USER,
            'email' => CETAM_SUPPORT_EMAIL,
            'firstname' => 'Suporte técnico',
            'lastname' => 'CETAM EaD',
            'mailformat' => 0,
        ];
        $sender = clone core_user::get_noreply_user();
        $sender->firstname = 'Central de atendimento CETAM EaD';
        $sender->lastname = '';
        $cpf = $data->cpf;
        $course = $data->course ?: 'Não informado';
        $message = "Protocolo: {$protocol}\nAssunto: {$topic}\nNome: {$name}\n"
            . "CPF: {$cpf}\nE-mail para resposta: {$data->contactemail}\nCurso ou turma: {$course}\n\n"
            . "Descrição\n{$data->description}";
        if ($upload) {
            $message .= "\n\nAnexo disponível na fila do Moodle:\n"
                . (new moodle_url('/local/cetambi/chamados.php', ['id' => $ticketid]))->out(false);
        }
        $sent = false;
        try {
            $sent = empty($CFG->noemailever) && !email_should_be_diverted(CETAM_SUPPORT_EMAIL)
                && email_to_user($recipient, $sender, "[{$protocol}] {$topic}", $message,
                    '', '', '', false, $data->contactemail, $name);
        } catch (Throwable $exception) {
            // A notification error must not discard the registered ticket.
            error_log('CETAM support notification failed for ' . $protocol . ' (' . get_class($exception) . ')');
        }
        $DB->set_field('local_cetambi_tickets', 'mailstatus', $sent ? 'sent' : 'failed', ['id' => $ticketid]);
        $SESSION->cetam_support_receipt = $protocol;
        redirect(new moodle_url($PAGE->url, ['confirmacao' => 1]));
    }
}
echo $OUTPUT->header();
?>
<div class="cetam-service">
<?php if ($receipt !== ''): ?>
    <section class="cetam-service-section cetam-support-receipt" aria-labelledby="cetam-ticket-confirmation">
        <h2 id="cetam-ticket-confirmation">Chamado registrado</h2>
        <p>Guarde o protocolo para consultar a equipe sobre sua solicitação.</p>
        <p class="cetam-ticket-protocol" id="cetam-ticket-protocol"><?= s($receipt) ?></p>
        <button class="btn btn-outline-primary" type="button" id="cetam-ticket-copy" hidden>Copiar protocolo</button>
        <span id="cetam-ticket-copy-result" role="status"></span>
        <p class="mt-3">A equipe de suporte responderá no endereço de e-mail que você informou.</p>
        <?php if ($authenticated): ?>
            <p><a href="<?= (new moodle_url('/local/cetambi/chamados.php', ['meus' => 1]))->out() ?>">Acompanhar meus chamados</a></p>
        <?php endif; ?>
        <p><strong>Horário de atendimento</strong><br><?= s(CETAM_SUPPORT_HOURS) ?></p>
        <a class="btn btn-primary" href="<?= $PAGE->url->out() ?>">Voltar à central</a>
    </section>
<?php else: ?>
    <section class="cetam-service-hero cetam-service-hero-with-icon">
        <span class="cetam-service-hero-icon"><span class="fa fa-life-ring" aria-hidden="true"></span></span>
        <div>
        <h2>Como podemos ajudar?</h2>
        <p>Abra um chamado se precisar de ajuda para acessar o Moodle, realizar atividades ou emitir seu certificado.</p>
        <div class="cetam-support-actions">
            <a class="btn btn-primary" href="#abrir-chamado">Abrir chamado</a>
            <?php if ($authenticated): ?>
                <a class="btn btn-outline-primary" href="<?= (new moodle_url('/local/cetambi/chamados.php', ['meus' => 1]))->out() ?>">Meus chamados</a>
            <?php endif; ?>
            <?php if (has_capability('local/cetambi:managetickets', context_system::instance())): ?>
                <a class="btn btn-outline-primary" href="<?= (new moodle_url('/local/cetambi/chamados.php'))->out() ?>">Fila de chamados</a>
            <?php endif; ?>
        </div>
        </div>
    </section>
    <section id="abrir-chamado" class="cetam-service-section cetam-support-form" aria-labelledby="cetam-support-form-title">
        <h2 id="cetam-support-form-title">Abrir chamado</h2>
        <p class="cetam-support-guidance">Informe um e-mail que você consiga acessar. Use o campo de CPF para identificação e mantenha senhas e códigos fora da descrição.</p>
        <?php
        if ($error !== '') {
            echo $OUTPUT->notification($error, 'error', false);
        }
        $form->display();
        ?>
    </section>
    <div class="cetam-service-grid cetam-service-grid-two cetam-support-grid">
        <section class="cetam-service-card">
            <span class="fa fa-users cetam-service-icon" aria-hidden="true"></span>
            <h2>Secretaria EaD</h2>
            <p>Orientações sobre dados cadastrais, requerimentos, matrícula, cancelamento e questões administrativas.</p>
            <a class="btn btn-outline-primary" href="mailto:secretariaead@edu.cetam.am.gov.br?subject=SOLICITA%C3%87%C3%83O%20%C3%80%20SECRETARIA%20EAD"><span class="fa fa-envelope-o" aria-hidden="true"></span> Contatar secretaria</a>
        </section>
        <section class="cetam-service-card">
            <span class="fa fa-key cetam-service-icon" aria-hidden="true"></span>
            <h2>Minha senha</h2>
            <?php if ($authenticated): ?>
            <p>Altere sua senha de acesso à plataforma.</p>
            <a class="btn btn-outline-primary" href="<?php echo (new moodle_url('/login/change_password.php'))->out(); ?>">Alterar minha senha</a>
            <?php else: ?>
            <p>Recupere o acesso à sua conta.</p>
            <a class="btn btn-outline-primary" href="<?php echo (new moodle_url('/login/forgot_password.php'))->out(); ?>">Esqueci minha senha</a>
            <?php endif; ?>
        </section>
    </div>
    <section class="cetam-service-note">
        <h2>Antes de entrar em contato</h2>
        <p>Consulte as <a href="<?php echo (new moodle_url('/local/cetam-orientacoes.php'))->out(); ?>">Orientações Gerais da EaD</a>.
            Ao descrever o problema, informe o nome da atividade e a mensagem de erro, se houver.</p>
        <p class="mb-0"><strong>Horário de atendimento</strong><br><?= s(CETAM_SUPPORT_HOURS) ?></p>
    </section>
<?php endif; ?>
</div>
<?php
echo $OUTPUT->footer();
