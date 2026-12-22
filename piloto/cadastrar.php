<?php
require '/var/www/html/config.php';
require_once $CFG->dirroot . '/user/editlib.php';
require_once $CFG->dirroot . '/user/profile/lib.php';
require_once $CFG->libdir . '/authlib.php';
require_once $CFG->libdir . '/formslib.php';
require_once $CFG->dirroot . '/login/lib.php';

function cetam_signup_valid_cpf(string $digits): bool {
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

function cetam_signup_open_courses(): array {
    global $DB;
    if (!enrol_is_enabled('self')) {
        return [];
    }
    $sql = "SELECT DISTINCT c.id, c.fullname
              FROM {course} c
              JOIN {enrol} e ON e.courseid = c.id
             WHERE c.id <> :siteid
               AND c.visible = 1
               AND e.enrol = 'self'
               AND e.status = :enabled
               AND e.customint6 = 1
               AND (e.password IS NULL OR e.password = '')
               AND (e.enrolstartdate = 0 OR e.enrolstartdate <= :now1)
               AND (e.enrolenddate = 0 OR e.enrolenddate >= :now2)
          ORDER BY c.fullname ASC";
    $now = time();
    $records = $DB->get_records_sql($sql, [
        'siteid' => SITEID,
        'enabled' => ENROL_INSTANCE_ENABLED,
        'now1' => $now,
        'now2' => $now,
    ]);
    $options = [];
    foreach ($records as $course) {
        $options[(int) $course->id] = format_string($course->fullname, true, [
            'context' => context_course::instance($course->id),
        ]);
    }
    return $options;
}

function cetam_signup_reserve_attempt(): bool {
    $key = hash('sha256', 'signup:' . getremoteaddr());
    $lock = \core\lock\lock_config::get_lock_factory('cetam_signup')->get_lock($key, 3);
    if (!$lock) {
        return false;
    }
    try {
        $path = make_temp_directory('cetam-signup') . '/' . $key;
        $now = time();
        $attempts = is_file($path) ? (file($path, FILE_IGNORE_NEW_LINES) ?: []) : [];
        $attempts = array_filter($attempts, static fn($attempt) => (int) $attempt > $now - HOURSECS);
        if (count($attempts) >= 8) {
            return false;
        }
        $attempts[] = $now;
        return file_put_contents($path, implode("\n", $attempts)) !== false;
    } finally {
        $lock->release();
    }
}

class cetam_student_signup_form extends moodleform {
    public function definition() {
        global $CFG;
        $form = $this->_form;
        $opencourses = $this->_customdata['opencourses'] ?? [];

        $form->addElement('text', 'firstname', 'Nome', [
            'maxlength' => 100, 'autocomplete' => 'given-name', 'placeholder' => 'Seu primeiro nome',
        ]);
        $form->setType('firstname', core_user::get_property_type('firstname'));
        $form->addRule('firstname', 'Informe seu nome.', 'required', null, 'client');

        $form->addElement('text', 'lastname', 'Sobrenome', [
            'maxlength' => 100, 'autocomplete' => 'family-name', 'placeholder' => 'Seu sobrenome',
        ]);
        $form->setType('lastname', core_user::get_property_type('lastname'));
        $form->addRule('lastname', 'Informe seu sobrenome.', 'required', null, 'client');

        $form->addElement('text', 'cpf', 'CPF (será seu usuário de acesso)', [
            'maxlength' => 14, 'inputmode' => 'numeric', 'autocomplete' => 'username',
            'placeholder' => '000.000.000-00', 'data-cpf-mask' => '1',
        ]);
        $form->setType('cpf', PARAM_RAW_TRIMMED);
        $form->addRule('cpf', 'Informe um CPF válido.', 'required', null, 'client');

        $form->addElement('text', 'email', 'E-mail', [
            'maxlength' => 100, 'autocomplete' => 'email', 'inputmode' => 'email',
            'placeholder' => 'voce@exemplo.com',
        ]);
        $form->setType('email', core_user::get_property_type('email'));
        $form->addRule('email', 'Informe um e-mail válido.', 'required', null, 'client');

        $form->addElement('select', 'sexo', 'Sexo', ['' => 'Selecione (opcional)', 0 => 'Feminino', 1 => 'Masculino', 2 => 'Outro', 3 => 'Prefiro não informar']);
        $form->setType('sexo', PARAM_RAW_TRIMMED);
        $form->addElement('text', 'birthdate', 'Data de nascimento (opcional)', ['autocomplete' => 'bday', 'placeholder' => 'aaaa-mm-dd']);
        $form->getElement('birthdate')->updateAttributes(['min' => '1900-01-01', 'max' => (new DateTimeImmutable('today', new DateTimeZone('America/Manaus')))->format('Y-m-d')]);
        $form->setType('birthdate', PARAM_RAW_TRIMMED);

        $form->addElement('password', 'password', 'Crie uma senha', [
            'maxlength' => MAX_PASSWORD_CHARACTERS, 'autocomplete' => 'new-password',
            'placeholder' => 'Digite uma senha segura', 'data-password-field' => '1',
        ]);
        $form->setType('password', core_user::get_property_type('password'));
        $form->addRule('password', 'Crie uma senha.', 'required', null, 'client');

        $form->addElement('password', 'passwordconfirm', 'Confirme a senha', [
            'maxlength' => MAX_PASSWORD_CHARACTERS, 'autocomplete' => 'new-password',
            'placeholder' => 'Digite a senha novamente', 'data-password-field' => '1',
        ]);
        $form->setType('passwordconfirm', core_user::get_property_type('password'));
        $form->addRule('passwordconfirm', 'Confirme sua senha.', 'required', null, 'client');

        if (!empty($CFG->passwordpolicy)) {
            $form->addElement('static', 'passwordpolicyinfo', '',
                html_writer::div(print_password_policy(), 'cetam-signup-policy'));
        }

        $form->addElement('text', 'city', 'Cidade', [
            'maxlength' => 120, 'autocomplete' => 'address-level2', 'placeholder' => 'Ex.: Manaus',
        ]);
        $form->setType('city', core_user::get_property_type('city'));
        $form->setDefault('city', !empty($CFG->defaultcity) ? $CFG->defaultcity : 'Manaus');
        $form->addRule('city', 'Informe sua cidade.', 'required', null, 'client');

        if ($opencourses) {
            $form->addElement('select', 'courseid', 'Curso para autoinscrição (opcional)',
                [0 => 'Escolher depois no catálogo'] + $opencourses);
            $form->setType('courseid', PARAM_INT);
            $form->setDefault('courseid', (int) ($this->_customdata['preselectcourse'] ?? 0));
        }

        if (signup_captcha_enabled()) {
            $form->addElement('recaptcha', 'recaptcha_element', get_string('security_question', 'auth'));
        }

        core_login_extend_signup_form($form);

        $manager = new \core_privacy\local\sitepolicy\manager();
        $manager->signup_form($form);

        $form->addElement('submit', 'submitbutton', 'Criar minha conta');
    }

    public function validation($data, $files) {
        global $DB, $CFG;
        $errors = parent::validation($data, $files);
        $errors = array_merge($errors, \local_cetambi\signup_profile::validate($data));

        $cpfdigits = preg_replace('/\D+/', '', (string) ($data['cpf'] ?? ''));
        if (!cetam_signup_valid_cpf($cpfdigits)) {
            $errors['cpf'] = 'Informe um CPF válido com 11 dígitos.';
        } elseif ($DB->record_exists('user', ['username' => $cpfdigits, 'mnethostid' => $CFG->mnet_localhost_id])) {
            $errors['cpf'] = 'Já existe uma conta cadastrada com este CPF. Tente entrar ou recuperar sua senha.';
        }

        if (trim($data['firstname'] ?? '') === '') {
            $errors['firstname'] = 'Informe seu nome.';
        }
        if (trim($data['lastname'] ?? '') === '') {
            $errors['lastname'] = 'Informe seu sobrenome.';
        }
        if (($data['password'] ?? '') !== ($data['passwordconfirm'] ?? '')) {
            $errors['passwordconfirm'] = 'As senhas não coincidem.';
        }

        $payload = [
            'username' => $cpfdigits,
            'password' => $data['password'] ?? '',
            'email' => trim((string) ($data['email'] ?? '')),
            'email2' => trim((string) ($data['email'] ?? '')),
            'firstname' => trim((string) ($data['firstname'] ?? '')),
            'lastname' => trim((string) ($data['lastname'] ?? '')),
            'city' => trim((string) ($data['city'] ?? '')),
            'country' => !empty($CFG->country) ? $CFG->country : 'BR',
        ];

        $coreerrors = signup_validate_data($payload, $files);
        foreach ($coreerrors as $field => $message) {
            if ($field === 'username') {
                $errors['cpf'] ??= $message;
            } elseif ($field === 'email2') {
                $errors['email'] ??= $message;
            } else {
                $errors[$field] ??= $message;
            }
        }

        if (signup_captcha_enabled()) {
            $recaptchaelement = $this->_form->getElement('recaptcha_element');
            if (!empty($this->_form->_submitValues['g-recaptcha-response'])) {
                if (!$recaptchaelement->verify($this->_form->_submitValues['g-recaptcha-response'])) {
                    $errors['recaptcha_element'] = get_string('incorrectpleasetryagain', 'auth');
                }
            } else {
                $errors['recaptcha_element'] = get_string('missingrecaptchachallengefield');
            }
        }

        $errors = array_merge($errors, core_login_validate_extend_signup_form($data + $payload));
        return $errors;
    }
}

$PAGE->set_url('/login/signup.php');
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('standard');
$PAGE->set_title('Cadastrar');
$PAGE->set_heading('Criar conta');
$PAGE->add_body_class('cetam-signup-page');
$PAGE->requires->css(new moodle_url('/portal-assets/cadastrar.css', ['v' => 2026120103]));
$PAGE->requires->js(new moodle_url('/portal-assets/cadastrar.js', ['v' => 2026120103]));

if (isloggedin() && !isguestuser()) {
    redirect(new moodle_url('/my/'));
}

$authplugin = signup_is_enabled();
if (!$authplugin) {
    echo $OUTPUT->header();
    echo html_writer::start_div('cetam-signup-shell');
    echo html_writer::div(
        html_writer::tag('h2', 'Autocadastro indisponível')
        . html_writer::tag('p', 'O cadastro direto de novas contas está desativado no momento. Entre em contato com o suporte para solicitar acesso.')
        . html_writer::div(
            html_writer::link(new moodle_url('/login/index.php'), 'Voltar ao login', ['class' => 'btn btn-primary'])
            . html_writer::link(new moodle_url('/local/suporte.php'), 'Falar com o suporte', ['class' => 'btn btn-outline-primary']),
            'd-flex flex-wrap gap-2 mt-3'
        ),
        'cetam-signup-card'
    );
    echo html_writer::end_div();
    echo $OUTPUT->footer();
    exit;
}

if (empty($SESSION->wantsurl)) {
    $SESSION->wantsurl = $CFG->wwwroot . '/my/';
} else {
    $wantsurl = new moodle_url($SESSION->wantsurl);
    if ($PAGE->url->compare($wantsurl, URL_MATCH_BASE)) {
        $SESSION->wantsurl = $CFG->wwwroot . '/my/';
    }
}

core_login_pre_signup_requests();

$opencourses = cetam_signup_open_courses();
$preselect = optional_param('course', 0, PARAM_INT);
if (!isset($opencourses[$preselect])) {
    $preselect = 0;
}

$form = new cetam_student_signup_form($PAGE->url, [
    'opencourses' => $opencourses,
    'preselectcourse' => $preselect,
], 'post', '', ['id' => 'cetam-signup-form']);

$createdemail = '';
$enrolledcourse = '';
$error = '';

if ($data = $form->get_data()) {
    if (!cetam_signup_reserve_attempt()) {
        $error = 'Muitas tentativas em pouco tempo. Aguarde alguns minutos e tente novamente.';
    } else {
        $cpfdigits = preg_replace('/\D+/', '', (string) $data->cpf);
        $user = new stdClass();
        $user->username = $cpfdigits;
        $user->password = $data->password;
        $user->email = trim($data->email);
        $user->firstname = trim($data->firstname);
        $user->lastname = trim($data->lastname);
        $user->city = trim($data->city);
        $user->country = !empty($CFG->country) ? $CFG->country : 'BR';
        $user->lang = !empty($CFG->lang) ? $CFG->lang : 'pt_br';
        $user = signup_setup_new_user($user);

        \local_cetambi\signup_profile::apply($user, (array) $data);
        core_login_post_signup_requests($user);

        $chosen = (int) ($data->courseid ?? 0);
        if ($chosen && isset($opencourses[$chosen])) {
            $SESSION->wantsurl = (new moodle_url('/course/view.php', ['id' => $chosen]))->out(false);
        }

        try {
            $authplugin->user_signup($user, false);
            $createdemail = $user->email;

            if ($chosen && isset($opencourses[$chosen]) && !empty($user->id)) {
                $selfplugin = enrol_get_plugin('self');
                $instance = $DB->get_record('enrol', [
                    'courseid' => $chosen,
                    'enrol' => 'self',
                    'status' => ENROL_INSTANCE_ENABLED,
                ]);
                if ($selfplugin && $instance && empty($instance->password) && (int) $instance->customint6 === 1) {
                    $selfplugin->enrol_user($instance, $user->id, $instance->roleid);
                    $enrolledcourse = $opencourses[$chosen];
                }
            }
        } catch (\moodle_exception $exception) {
            $error = $exception->getMessage() ?: 'Não foi possível concluir o cadastro agora. Tente novamente em instantes.';
        }
    }
}

echo $OUTPUT->header();
echo html_writer::start_div('cetam-signup-shell');

if ($createdemail !== '') {
    echo html_writer::start_div('cetam-signup-card cetam-signup-success');
    echo html_writer::div(html_writer::span('', 'fa fa-check', ['aria-hidden' => 'true']), 'cetam-signup-badge-ok');
    echo html_writer::tag('h2', 'Cadastro realizado! Falta confirmar seu e-mail');
    echo html_writer::tag('p', 'Enviamos um link de confirmação para ' . html_writer::tag('strong', s($createdemail)) . '.');
    if ($enrolledcourse !== '') {
        echo html_writer::tag('p', 'Sua autoinscrição no curso ' . html_writer::tag('strong', s($enrolledcourse))
            . ' já foi registrada. Assim que confirmar o e-mail, você entrará direto na turma.');
    } else {
        echo html_writer::tag('p', 'Abra sua caixa de entrada (e verifique a pasta de spam) e clique no link para ativar sua conta.');
    }
    echo html_writer::div(
        html_writer::link(new moodle_url('/login/index.php'), 'Ir para o login', ['class' => 'btn btn-primary'])
        . html_writer::link(new moodle_url('/'), 'Voltar ao início', ['class' => 'btn btn-outline-primary']),
        'd-flex flex-wrap gap-2 mt-4'
    );
    echo html_writer::end_div();
} else {
    echo html_writer::start_div('cetam-signup-grid');
    echo html_writer::start_div('cetam-signup-card');

    echo html_writer::tag('h1', 'Crie sua conta');
    echo html_writer::tag('p', 'Informe seus dados. Depois, confirme seu e-mail para acessar o portal.', ['class' => 'cetam-signup-lead']);
    if ($error !== '') {
        echo $OUTPUT->notification(s($error), \core\output\notification::NOTIFY_ERROR, false);
    }
    $form->display();
    echo html_writer::div(
        'Já possui conta? ' . html_writer::link(new moodle_url('/login/index.php'), 'Entrar agora'),
        'cetam-signup-login-link'
    );
    if (get_config('local_cetambi', 'legalpublished')) {
        echo html_writer::tag('p',
            'Ao criar sua conta, você concorda com os '
            . html_writer::link(new moodle_url('/local/portal/termos.php'), 'Termos de uso')
            . ' e a '
            . html_writer::link(new moodle_url('/local/portal/privacidade.php'), 'Política de privacidade') . '.',
            ['class' => 'cetam-signup-legal']
        );
    }
    echo html_writer::end_div();


    echo html_writer::end_div();
}

echo html_writer::end_div();
echo $OUTPUT->footer();
