<?php
require '/var/www/html/config.php';
require_once $CFG->libdir . '/authlib.php';
require_once $CFG->libdir . '/formslib.php';
require_once $CFG->dirroot . '/login/lib.php';
require_once $CFG->dirroot . '/login/set_password_form.php';

class cetam_password_recovery_form extends moodleform {
    public function definition() {
        $form = $this->_form;
        core_login_extend_forgot_password_form($form);
        $form->addElement('text', 'identificador', 'CPF ou e-mail', [
            'placeholder' => 'Digite seu CPF ou e-mail', 'autocomplete' => 'username', 'maxlength' => 254,
        ]);
        $form->setType('identificador', PARAM_RAW_TRIMMED);
        $form->addRule('identificador', 'Informe seu CPF ou e-mail.', 'required', null, 'client');
        if (forgotpassword_captcha_enabled()) {
            $form->addElement('recaptcha', 'recaptcha_element', '');
        }
        $form->addElement('submit', 'submitbutton', 'Enviar solicitação');
    }

    public static function credentials(string $value): array {
        $value = trim($value);
        $cpf = preg_replace('/[.\-\s]/', '', $value);
        return str_contains($value, '@')
            ? ['username' => '', 'email' => $value]
            : ['username' => preg_match('/^\d{11}$/D', $cpf) ? $cpf : $value, 'email' => ''];
    }

    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $credentials = self::credentials($data['identificador'] ?? '');
        if (trim($data['identificador'] ?? '') === '') {
            $errors['identificador'] = 'Informe seu CPF ou e-mail.';
        } elseif ($credentials['email'] !== '' && !validate_email($credentials['email'])) {
            $errors['identificador'] = 'Confira o endereço de e-mail.';
        }
        if (forgotpassword_captcha_enabled()) {
            $captcha = $this->_form->getElement('recaptcha_element');
            $response = $this->_form->_submitValues['g-recaptcha-response'] ?? '';
            if (!$response || !$captcha->verify($response)) {
                $errors['recaptcha_element'] = get_string('incorrectpleasetryagain', 'auth');
            }
        }
        return $errors + core_login_validate_extend_forgot_password_form($data + $credentials);
    }
}

$PAGE->set_url('/login/forgot_password.php');
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('standard');
$PAGE->set_title('Recuperação de senha');
$PAGE->set_heading('Recuperação de senha');
$PAGE->add_body_class('cetam-password-recovery');
$PAGE->requires->css(new moodle_url('/portal-assets/recuperar.css?v=3'));

if (!empty($CFG->forgottenpasswordurl)) {
    redirect($CFG->forgottenpasswordurl);
}
if (isloggedin() && !isguestuser()) {
    redirect(new moodle_url('/my/'));
}
$token = optional_param('token', '', PARAM_ALPHANUM);
$tokeninsession = false;
if (!empty($SESSION->password_reset_token)) {
    $token = $SESSION->password_reset_token;
    unset($SESSION->password_reset_token);
    $tokeninsession = true;
}
if ($token !== '') {
    if (!$tokeninsession && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $SESSION->password_reset_token = $token;
        redirect($PAGE->url);
    }
    core_login_process_password_set($token);
    exit;
}

$form = new cetam_password_recovery_form();
$sent = false;
$failure = false;
if ($data = $form->get_data()) {
    $credentials = cetam_password_recovery_form::credentials($data->identificador);
    $audit = \local_cetambi\tracking::recovery_begin($credentials);
    try {
        core_login_process_password_reset($credentials['username'], $credentials['email']);
        \local_cetambi\tracking::recovery_end($audit);
        core_login_post_forgot_password_requests((object) ((array) $data + $credentials));
        $sent = true;
    } catch (\moodle_exception $exception) {
        \local_cetambi\tracking::recovery_end($audit, true);
        if ($exception->errorcode !== 'cannotmailconfirm') {
            throw $exception;
        }
        // Keep the response identical even if delivery fails for an existing account.
        $sent = !empty($CFG->protectusernames);
        $failure = !$sent;
    }
}

echo $OUTPUT->header();
echo html_writer::start_div('cetam-recovery-content');
if ($sent) {
    echo $OUTPUT->notification('Se os dados corresponderem a uma conta ativa, você receberá as orientações no e-mail cadastrado. Confira também as pastas de spam e lixo eletrônico.', 'success', false);
    echo html_writer::link(get_login_url(), 'Voltar ao login', ['class' => 'btn btn-primary mb-4']);
} else {
    echo html_writer::start_div('cetam-recovery-form');
    echo $OUTPUT->heading('Solicitar novo link', 2);
    echo html_writer::tag('p', 'Informe seu CPF ou e-mail cadastrado. As instruções serão enviadas para o e-mail da sua conta.');
    if ($failure) {
        echo $OUTPUT->notification('Não foi possível concluir o envio. Tente novamente mais tarde ou entre em contato com o suporte.', 'error', false);
    }
    $form->display();
    echo html_writer::link(get_login_url(), 'Voltar ao login', ['class' => 'cetam-recovery-back']);
    echo html_writer::end_div();
}
?>
<section class="cetam-recovery-help" aria-labelledby="recovery-help-title">
    <h2 id="recovery-help-title">Não conseguiu redefinir sua senha?</h2>
    <p>Confira a caixa de entrada, o spam e o lixo eletrônico.</p>
    <p>Se o link não chegar ou você perdeu o acesso ao e-mail cadastrado, abra um chamado e informe o que aconteceu.</p>
    <a class="btn btn-outline-primary" href="<?= (new moodle_url('/local/suporte.php', [], 'abrir-chamado'))->out() ?>">Falar com o suporte</a>
</section>
<?php
echo html_writer::end_div();
echo $OUTPUT->footer();
