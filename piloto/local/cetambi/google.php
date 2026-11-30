<?php
require_once dirname(__DIR__, 3) . '/config.php';
require_once $CFG->libdir . '/adminlib.php';
require_once $CFG->libdir . '/formslib.php';
admin_externalpage_setup('local_cetambi_google');
$issuers = \core\oauth2\issuer::get_records(['servicetype' => 'google'], 'id');
$issuer = reset($issuers) ?: null;
class local_cetambi_google_form extends moodleform {
    public function definition() {
        $form = $this->_form;
        $form->addElement('text', 'clientid', 'ID do cliente Google', ['size' => 60]);
        $form->setType('clientid', PARAM_RAW_TRIMMED);
        $form->addRule('clientid', 'Informe o ID do cliente.', 'required');
        $form->addElement('passwordunmask', 'clientsecret', 'Chave secreta do cliente');
        $form->setType('clientsecret', PARAM_RAW_TRIMMED);
        $form->addElement('static', 'secretinfo', '', 'Para manter a chave atual, deixe este campo vazio.');
        $form->addElement('advcheckbox', 'enablegoogle', 'Cadastro com Google', 'Permitir criar conta e entrar com o Google');
        $this->add_action_buttons(false, 'Salvar configuração do Google');
    }
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (!preg_match('/^[a-zA-Z0-9._-]+\.apps\.googleusercontent\.com$/D', $data['clientid'])) {
            $errors['clientid'] = 'Use o ID de um cliente OAuth do tipo Aplicativo da Web.';
        }
        if (empty($data['clientsecret']) && empty($this->_customdata)) {
            $errors['clientsecret'] = 'Informe a chave fornecida pelo Google Cloud.';
        }
        return $errors;
    }
}
$form = new local_cetambi_google_form(null, $issuer && $issuer->get('clientsecret') !== '');
if ($data = $form->get_data()) {
    $transaction = $DB->start_delegated_transaction();
    if (!$issuer) {
        $issuer = \core\oauth2\api::create_standard_issuer('google');
    }
    $issuer->set('clientid', $data->clientid);
    if ($data->clientsecret !== '') {
        $issuer->set('clientsecret', $data->clientsecret);
    }
    $issuer->set('enabled', (bool) $data->enablegoogle);
    $issuer->set('showonloginpage', \core\oauth2\issuer::EVERYWHERE);
    $issuer->set('loginpagename', 'Google');
    $issuer->set('loginscopes', 'openid profile email');
    $issuer->update();
    if ($data->enablegoogle) {
        $enabled = array_filter(explode(',', $CFG->auth));
        $enabled[] = 'oauth2';
        set_config('auth', implode(',', array_unique($enabled)));
        set_config('authpreventaccountcreation', 0);
    }
    $transaction->allow_commit();
    redirect($PAGE->url, 'Configuração salva. Teste o acesso com uma conta Google em uma janela privada.');
}
$form->set_data(['clientid' => $issuer ? $issuer->get('clientid') : '',
    'enablegoogle' => $issuer && $issuer->is_available_for_login() && is_enabled_auth('oauth2')]);
echo $OUTPUT->header();
echo $OUTPUT->heading('Cadastro e acesso com Google');
echo html_writer::tag('p', 'No Google Cloud, configure um cliente OAuth do tipo Aplicativo da Web e a tela de consentimento. Cadastre o endereço de retorno abaixo e preencha as credenciais nesta página.');
echo html_writer::tag('code', (new moodle_url('/admin/oauth2callback.php'))->out(false));
echo html_writer::tag('p', 'O primeiro acesso cria a conta. A matrícula em cada curso segue as opções da turma. Contas existentes usam a confirmação de vínculo do Moodle.');
echo html_writer::tag('p', html_writer::link(new moodle_url('/admin/tool/oauth2/issuers.php'), 'Gerenciar todos os serviços OAuth'));
$form->display();
echo $OUTPUT->footer();
