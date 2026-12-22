<?php
require '/var/www/html/config.php';
require_once $CFG->libdir . '/formslib.php';

class portal_support_form extends moodleform {
    public function definition() {
        $this->set_display_vertical();
        $form = $this->_form;
        $categories = \local_cetambi\ticket_service::CATEGORIES;
        $categoryoptions = ['' => 'Selecione um assunto'];
        $subtopicoptions = ['' => 'Selecione um subtópico'];
        foreach ($categories as $key => $meta) {
            $categoryoptions[$key] = $meta['label'];
            foreach ($meta['subtopics'] as $subkey => $sublabel) {
                $subtopicoptions[$subkey] = $meta['label'] . ' — ' . $sublabel;
            }
        }

        $form->addElement('html','<h3 class="portal-form-section-title">Dados para contato</h3>');
        $form->addElement('text', 'contactname', 'Nome completo', [
            'maxlength' => 120, 'autocomplete' => 'name', 'placeholder' => 'Digite seu nome completo',
        ]);
        $form->addElement('text', 'cpf', 'CPF (opcional)', [
            'maxlength' => 14, 'inputmode' => 'numeric', 'placeholder' => '000.000.000-00', 'data-cpf-mask' => '1',
        ]);
        $form->addElement('text', 'contactemail', 'E-mail para resposta', [
            'maxlength' => 254, 'autocomplete' => 'email', 'inputmode' => 'email', 'placeholder' => 'voce@exemplo.com',
        ]);
        $form->addElement('html','<h3 class="portal-form-section-title">Sua solicitação</h3>');
        $form->addElement('text', 'course', 'Curso ou turma (opcional)', [
            'maxlength' => 120, 'placeholder' => 'Ex.: Informática Básica',
        ]);
        $form->addElement('select', 'category', 'Assunto', $categoryoptions, ['data-support-category' => '1']);
        $form->addElement('select', 'subtopic', 'Subtópico', $subtopicoptions, ['data-support-subtopic' => '1']);

        $form->addElement('textarea', 'description', 'Descreva sua solicitação', [
            'rows' => 5, 'maxlength' => 3000,
            'placeholder' => 'Explique brevemente o que precisa para agilizar seu atendimento.',
        ]);

        $attachment = html_writer::start_div('portal-upload-box');
        $attachment .= html_writer::label(
            html_writer::span('', 'fa fa-paperclip', ['aria-hidden' => 'true']) . ' Anexo (opcional)',
            'portal-ticket-upload',
            true,
            ['class' => 'form-label']
        );
        $attachment .= html_writer::empty_tag('input', [
            'id' => 'portal-ticket-upload', 'type' => 'file', 'name' => 'ticketfile', 'class' => 'form-control',
            'accept' => \local_cetambi\ticket_attachment::ACCEPT, 'aria-describedby' => 'portal-ticket-upload-help',
        ]);
        $attachment .= html_writer::div(\local_cetambi\ticket_attachment::HELP, 'form-text', ['id' => 'portal-ticket-upload-help']);
        $attachment .= html_writer::end_div();
        $form->addElement('static', 'ticketfile', '', $attachment);

        foreach (['contactname', 'cpf', 'contactemail', 'category', 'subtopic', 'course', 'description'] as $field) {
            $form->setType($field, PARAM_RAW_TRIMMED);
            if (!in_array($field,['course','cpf'],true)) {
                $form->addRule($field, 'Preencha este campo.', 'required', null, 'client');
            }
        }
        $this->add_action_buttons(false, 'Enviar solicitação');
    }

    private static function valid_cpf(string $value): bool {
        $digits = preg_replace('/\D+/', '', $value);
        if (!preg_match('/^[0-9]{11}$/D', $digits)) {
            return false;
        }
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
        $categories = \local_cetambi\ticket_service::CATEGORIES;
        if (trim($data['cpf'] ?? '') !== '' && !self::valid_cpf($data['cpf'])) {
            $errors['cpf'] = 'Informe um CPF válido com 11 dígitos.';
        }
        foreach (['contactname' => 120, 'contactemail' => 254, 'course' => 120, 'description' => 3000] as $field => $limit) {
            if (core_text::strlen($data[$field] ?? '') > $limit) {
                $errors[$field] = "Use até {$limit} caracteres.";
            }
        }
        if (!validate_email($data['contactemail'] ?? '')) {
            $errors['contactemail'] = 'Informe um e-mail válido.';
        }
        $cat = $data['category'] ?? '';
        $sub = $data['subtopic'] ?? '';
        if (!isset($categories[$cat])) {
            $errors['category'] = 'Selecione um assunto.';
        } elseif (!isset($categories[$cat]['subtopics'][$sub])) {
            $errors['subtopic'] = 'Selecione um subtópico válido para ' . $categories[$cat]['label'] . '.';
        }
        foreach (['contactname', 'description'] as $field) {
            if (trim($data[$field] ?? '') === '') {
                $errors[$field] = 'Preencha este campo.';
            }
        }
        return $errors;
    }
}

const PORTAL_SUPPORT_EMAIL = \local_cetambi\ticket_service::SUPPORT_EMAIL;
const PORTAL_SUPPORT_HOURS = \local_cetambi\ticket_service::SUPPORT_HOURS;

function portal_support_reserve_submission(): bool {
    $key = hash('sha256', getremoteaddr());
    $lock = \core\lock\lock_config::get_lock_factory('portal_support')->get_lock($key, 3);
    if (!$lock) {
        return false;
    }
    try {
        $path = make_temp_directory('portal-support') . '/' . $key;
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
$PAGE->set_url('/local/suporte.php');
$PAGE->set_pagelayout('standard');
$PAGE->set_title('Suporte');
$PAGE->set_heading('Suporte');
$PAGE->add_body_class('cetam-service-page cetam-support-page');
$PAGE->requires->css(new moodle_url('/portal-assets/servicos.css?v=14'));
$PAGE->requires->js(new moodle_url('/portal-assets/suporte.js?v=4'));
$receipt = optional_param('confirmacao', false, PARAM_BOOL) ? ($SESSION->portal_support_receipt ?? '') : '';
$precat = optional_param('categoria', '', PARAM_ALPHA);
$presub = optional_param('subtopico', '', PARAM_ALPHANUMEXT);

$authenticated = isloggedin() && !isguestuser();
$form = new portal_support_form($PAGE->url, null, 'post', '', [
    'enctype' => 'multipart/form-data',
    'id' => 'portal-support-form',
    'data-support-categories' => json_encode(\local_cetambi\ticket_service::CATEGORIES, JSON_UNESCAPED_UNICODE),
]);
$defaults = [];
if ($authenticated) {
    $defaults['contactname'] = fullname($USER);
    $defaults['contactemail'] = $USER->email;
}
if (isset(\local_cetambi\ticket_service::CATEGORIES[$precat])) {
    $defaults['category'] = $precat;
    if (isset(\local_cetambi\ticket_service::CATEGORIES[$precat]['subtopics'][$presub])) {
        $defaults['subtopic'] = $presub;
    }
}
if ($defaults) {
    $form->set_data($defaults);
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
    if (!portal_support_reserve_submission()) {
        $error = 'Aguarde um pouco antes de enviar outro chamado.';
    } else {
        $protocol = 'EAD-' . strtoupper(bin2hex(random_bytes(8)));
        $topics = \local_cetambi\ticket_service::topic_labels();
        $topiclabel = $topics[$data->subtopic] ?? $data->subtopic;
        $name = preg_replace('/[\r\n]+/', ' ', $data->contactname);
        $cpf = preg_replace('/\D+/', '', (string) $data->cpf);
        $now = time();
        $transaction = $DB->start_delegated_transaction();
        try {
            $ticketid = $DB->insert_record('local_cetambi_tickets', (object) [
                'userid' => $authenticated ? $USER->id : 0,
                'protocol' => $protocol,
                'contactname' => $name,
                'cpf' => $cpf,
                'contactemail' => $data->contactemail,
                'topic' => $data->subtopic,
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
            'email' => PORTAL_SUPPORT_EMAIL,
            'firstname' => 'Central de Atendimento',
            'lastname' => 'Portal EaD',
            'mailformat' => 0,
        ];
        $sender = clone core_user::get_noreply_user();
        $sender->firstname = 'Central de Atendimento · Portal EaD';
        $sender->lastname = '';
        $maskedcpf = substr($cpf, 0, 3) . '.***.***-' . substr($cpf, -2);
        $course = $data->course ?: 'Não informado';
        $message = "Protocolo: {$protocol}\nAssunto: {$topiclabel}\nNome: {$name}\n"
            . "CPF: {$maskedcpf}\nE-mail para resposta: {$data->contactemail}\nCurso ou turma: {$course}\n\n"
            . "Descrição\n{$data->description}";
        if ($upload) {
            $message .= "\n\nAnexo disponível na fila de atendimento:\n"
                . (new moodle_url('/local/portal/chamados.php', ['id' => $ticketid]))->out(false);
        }
        $sent = false;
        try {
            $sent = empty($CFG->noemailever) && !email_should_be_diverted(PORTAL_SUPPORT_EMAIL)
                && email_to_user($recipient, $sender, "[{$protocol}] {$topiclabel}", $message,
                    '', '', '', false, $data->contactemail, $name);
        } catch (Throwable $exception) {
            error_log('Portal support notification failed for ' . $protocol . ' (' . get_class($exception) . ')');
        }
        $DB->set_field('local_cetambi_tickets', 'mailstatus', $sent ? 'sent' : 'failed', ['id' => $ticketid]);
        $SESSION->portal_support_receipt = $protocol;
        redirect(new moodle_url($PAGE->url, ['confirmacao' => 1]));
    }
}
echo $OUTPUT->header();
?>
<div class="cetam-service">
<?php if ($receipt !== ''): ?>
    <section class="cetam-service-section cetam-support-receipt" aria-labelledby="portal-ticket-confirmation">
        <span class="portal-receipt-badge" aria-hidden="true"><span class="fa fa-check"></span></span>
        <h2 id="portal-ticket-confirmation">Solicitação registrada com sucesso</h2>
        <p>Guarde o protocolo abaixo para acompanhar o andamento do seu atendimento.</p>
        <div class="portal-protocol-box">
            <p class="cetam-ticket-protocol mb-0" id="portal-ticket-protocol"><?= s($receipt) ?></p>
            <button class="btn btn-outline-primary btn-sm" type="button" id="portal-ticket-copy" hidden>
                <span class="fa fa-copy" aria-hidden="true"></span> Copiar protocolo
            </button>
        </div>
        <span id="portal-ticket-copy-result" class="d-block small text-success mt-2" role="status"></span>
        <p class="mt-3">Nossa equipe responderá no endereço de e-mail informado.</p>
        <p class="portal-hours-pill">
            <span class="fa fa-clock-o" aria-hidden="true"></span>
            <span><strong>Horário de atendimento:</strong> <?= s(PORTAL_SUPPORT_HOURS) ?></span>
        </p>
        <div class="d-flex flex-wrap gap-2 mt-4">
            <?php if ($authenticated): ?>
                <a class="btn btn-primary" href="<?= (new moodle_url('/local/portal/chamados.php', ['meus' => 1]))->out() ?>">Acompanhar meus chamados</a>
            <?php endif; ?>
            <a class="btn btn-outline-primary" href="<?= $PAGE->url->out() ?>">Enviar nova solicitação</a>
        </div>
    </section>
<?php else: ?>
    <div class="portal-page-intro"><p>Envie sua solicitação para o setor responsável. Você pode acompanhar o retorno por e-mail e pela plataforma.</p>
    <?php if ($authenticated): ?><a href="<?= (new moodle_url('/local/portal/chamados.php',['meus'=>1]))->out() ?>" class="portal-text-action">Meus chamados</a><?php endif; ?></div>


    <div class="portal-support-layout">
        <section id="abrir-chamado" class="cetam-service-section cetam-support-form" aria-labelledby="portal-support-form-title">
            <div class="portal-support-form-head">
                <h2 id="portal-support-form-title">Nova solicitação</h2>
                <p class="cetam-support-guidance mb-0">Informe um e-mail ativo para receber nossa resposta e preencha os dados abaixo.</p>
            </div>
            <?php
            if ($error !== '') {
                echo $OUTPUT->notification($error, 'error', false);
            }
            $form->display();
            ?>
        </section>

        <aside class="portal-support-sidebar" aria-label="Informações de atendimento">
            <section class="cetam-service-card portal-sidebar-card">
                <span class="fa fa-clock-o cetam-service-icon" aria-hidden="true"></span>
                <h3>Horário de atendimento</h3>
                <p class="mb-0"><?= s(PORTAL_SUPPORT_HOURS) ?></p>
            </section>

            <section class="cetam-service-card portal-sidebar-card">
                <span class="fa fa-key cetam-service-icon" aria-hidden="true"></span>
                <h3>Minha senha</h3>
                <?php if ($authenticated): ?>
                    <p>Precisa atualizar sua senha de acesso à plataforma?</p>
                    <a class="btn btn-outline-primary w-100" href="<?= (new moodle_url('/login/change_password.php'))->out() ?>">Alterar minha senha</a>
                <?php else: ?>
                    <p>Esqueceu ou não consegue entrar com sua senha atual?</p>
                    <a class="btn btn-outline-primary w-100" href="<?= (new moodle_url('/login/forgot_password.php'))->out() ?>">Recuperar minha senha</a>
                <?php endif; ?>
            </section>

            <section class="cetam-service-card portal-sidebar-card portal-sidebar-tip">
                <span class="fa fa-shield cetam-service-icon" aria-hidden="true"></span>
                <h3>Proteção de dados</h3>
                <p class="mb-0">Para sua segurança, nunca informe senhas ou códigos de verificação na descrição da solicitação.</p>
            </section>
        </aside>
    </div>
<?php endif; ?>
</div>
<?php
echo $OUTPUT->footer();
