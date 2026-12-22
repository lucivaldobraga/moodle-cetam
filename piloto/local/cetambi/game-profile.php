<?php
require_once dirname(__DIR__, 3) . '/config.php';
require_once $CFG->libdir . '/formslib.php';

$id = required_param('id', PARAM_INT);
$course = get_course($id);
require_login($course);
if (!\local_cetambi\gamification::enabled($id) || !\local_cetambi\game_identity::participant($course)) {
    throw new moodle_exception('nopermissions', 'error');
}
$lesson = optional_param('lesson', 0, PARAM_INT);
if ($lesson) {
    get_coursemodule_from_id('', $lesson, $id, false, MUST_EXIST);
}
$url = new moodle_url('/local/portal/game-profile.php', ['id' => $id, 'lesson' => $lesson]);
$PAGE->set_url($url);
$PAGE->set_context(context_course::instance($id));
$PAGE->set_course($course);
$PAGE->set_pagelayout('base');
$PAGE->add_body_class('portal-lesson-demo');
$PAGE->requires->css(\local_cetambi\assets::url('sala-demo.css'));
$PAGE->requires->css(\local_cetambi\assets::url('game-trail.css'));
$PAGE->set_title('Seu perfil de jogo');
$PAGE->set_heading($course->fullname);

class portal_game_identity_form extends moodleform {
    public function definition() {
        $m = $this->_form;
        $m->addElement('text', 'nickname', 'Apelido na trilha', [
            'maxlength' => 20,
            'autocomplete' => 'off',
            'placeholder' => 'Ex.: CometaVerde',
        ]);
        $m->setType('nickname', PARAM_TEXT);
        $m->addRule('nickname', 'Escolha um apelido.', 'required');
        $m->addElement('hidden','emote','nice');$m->setType('emote',PARAM_ALPHA);
        $m->addElement('hidden','color','mint');$m->setType('color',PARAM_ALPHA);
        $m->addElement('hidden','avatarconfig','');$m->setType('avatarconfig',PARAM_RAW);
        $this->add_action_buttons(false, 'Salvar avatar e continuar');
    }

    public function validation($d, $f) {
        $e = parent::validation($d, $f);
        $e += \local_cetambi\game_identity::errors(
            $this->_customdata['course'],
            $d['nickname'],
            $d['emote'],
            $d['color'],
            $d['avatarconfig'] ?? ''
        );
        return $e;
    }
}

$form = new portal_game_identity_form($url, ['course' => $course]);
$profile = \local_cetambi\game_identity::profile($id);
if ($profile) {
    $displayprofile=clone $profile;$displayprofile->emote='nice';
    $displayprofile->avatarconfig=json_encode(\local_cetambi\nice_avatar::from_profile($profile));
    $form->set_data($displayprofile);
} else {
    $form->set_data((object)[
        'emote' => 'nice',
        'color' => 'mint',
        'avatarconfig' => json_encode(\local_cetambi\nice_avatar::studio()['defaults'], JSON_UNESCAPED_UNICODE),
    ]);
}
if ($data = $form->get_data()) {
    require_sesskey();
    try {
        \local_cetambi\game_identity::save($course, $data->nickname, $data->emote, $data->color, $data->avatarconfig ?? '');
        redirect(\local_cetambi\lesson_classroom::url($id, $lesson ? ['lesson' => $lesson] : []));
    } catch (dml_write_exception $e) {
        $form->set_data($data);
        $error = 'O apelido acabou de ser usado por outra pessoa. Escolha outro.';
    }
}

$PAGE->requires->js(\local_cetambi\assets::url('nice-avatar.js'));
$PAGE->requires->js(\local_cetambi\assets::url('game-profile.js'));
$studiojson=json_encode(\local_cetambi\nice_avatar::studio(),JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP);

echo $OUTPUT->header();
echo '<main class="ld-identity-page ld-memoji-page"><section class="ld-identity-card ld-memoji-card" data-memoji-studio="' . s($studiojson) . '">';
echo '<header class="ld-identity-head"><div><h1>Seu avatar</h1><p>Use um apelido sem dados pessoais.</p></div>'
    . '<button type="button" class="ld-button" data-ld-theme aria-label="Alternar tema">Modo claro</button></header>';
if (!empty($error)) {
    echo $OUTPUT->notification($error);
}
$form->display();
echo '</section></main>' . $OUTPUT->footer();
