<?php
define('CLI_SCRIPT', true);
require '/var/www/html/config.php';
require_once $CFG->dirroot . '/lib/testing/generator/lib.php';
require_once $CFG->libdir . '/completionlib.php';
require_once $CFG->dirroot . '/completion/criteria/completion_criteria.php';
require_once $CFG->dirroot . '/completion/criteria/completion_criteria_activity.php';
require_once $CFG->libdir . '/resourcelib.php';
require_once $CFG->libdir . '/filelib.php';
require_once $CFG->dirroot . '/course/lib.php';

use core_reportbuilder\local\helpers\report;

\core\session\manager::set_user(get_admin());
$course = $DB->get_record('course', ['shortname' => 'INFO-BASICA'], '*', MUST_EXIST);
$welcome = $DB->get_record('course_sections', ['course' => $course->id, 'section' => 0], '*', MUST_EXIST);
if (str_contains($welcome->summary, 'cetam-course-hero')) {
    $section = ['summary' => trim(file_get_contents(__DIR__ . '/boas-vindas-informatica.html')), 'summaryformat' => FORMAT_HTML];
    if ($welcome->name === 'Programação') {
        $section['name'] = 'Boas-vindas';
    }
    course_update_section($course, $welcome, $section);
}
set_config('theme', 'boost');
set_config('brandcolor', '#294d94', 'theme_boost');
set_config('scss', file_get_contents(__DIR__ . '/visual.scss') . "\n" . file_get_contents(__DIR__ . '/login.scss') . "\n" . file_get_contents(__DIR__ . '/refino.scss'), 'theme_boost');
set_config('lang', 'pt_br');
set_config('langmenu', 0);
$loginactions = [
    ['Primeiro acesso', 'https://www.youtube.com/watch?v=-375vISJwN8', 'fa-compass nomediaplugin'],
    ['Esqueci a senha', new moodle_url('/login/forgot_password.php'), 'fa-key'],
    ['Obter Suporte', new moodle_url('/local/cetam-suporte.php'), 'fa-life-ring'],
];
$loginhelp = html_writer::start_div('cetam-login-actions', ['role' => 'navigation', 'aria-label' => 'Ajuda para acessar']);
foreach ($loginactions as [$label, $href, $icon]) {
    $class = 'cetam-login-action' . ($label === 'Primeiro acesso' ? ' nomediaplugin' : '');
    $loginhelp .= html_writer::link($href, html_writer::span('', 'fa ' . $icon, ['aria-hidden' => 'true'])
        . html_writer::span(s($label)), ['class' => $class]);
}
$loginhelp .= html_writer::end_div();
set_config('auth_instructions', '<div class="cetam-welcome">'
    . '<div class="cetam-login-story"><p class="cetam-login-kicker">Educação a distância</p>'
    . '<h2>Aprenda no seu ritmo</h2><p>Acesse seus cursos, acompanhe seu progresso e encontre seus certificados.</p></div>'
    . $loginhelp . '</div>');
set_config('protectusernames', 1);

$langdir = $CFG->dataroot . '/lang/pt_br_local';
if (!is_dir($langdir) && !mkdir($langdir, 0770, true)) {
    throw new RuntimeException('Não foi possível criar a pasta de traduções locais.');
}
$langfile = $langdir . '/moodle.php';
$string = [];
if (is_file($langfile)) {
    require $langfile;
}
$translations = [
    'loginwelcomeback' => 'Acesse sua conta',
    'loginenterusernameoremail' => 'Seu usuário ou e-mail',
    'loginenterpassword' => 'Sua senha',
    'passwordforgotten' => 'Recuperar acesso',
    'passwordforgotteninstructions2' => '<h2>Recuperar acesso</h2><p>Informe seu e-mail cadastrado ou seu nome de usuário.</p>'
        . '<a href="' . (new moodle_url('/login/index.php'))->out() . '">Voltar ao login</a>',
    'searchbyemail' => 'Usar e-mail',
    'searchbyusername' => 'Usar nome de usuário',
    'emailpasswordconfirmmaybesent' => 'Se os dados corresponderem a uma conta, você receberá um link para criar uma nova senha. Confira a caixa de entrada e a pasta de spam.',
    'setpasswordinstructions' => 'Crie uma nova senha seguindo os requisitos abaixo. Depois de salvar, use a nova senha para entrar.',
    'noresetrecord' => 'Este link já foi usado ou é inválido. Solicite um novo link para redefinir a senha.',
    'resetrecordexpired' => 'Este link expirou. Solicite um novo link para redefinir a senha.',
];
$updated = array_replace($string, $translations);
$languagephp = "<?php\n\n";
foreach ($updated as $key => $translation) {
    $languagephp .= '$string[' . var_export($key, true) . '] = ' . var_export($translation, true) . ";\n";
}
if ((!is_file($langfile) || file_get_contents($langfile) !== $languagephp)
        && file_put_contents($langfile, $languagephp, LOCK_EX) === false) {
    throw new RuntimeException('Não foi possível salvar as traduções da recuperação de senha.');
}
get_string_manager()->reset_caches();
set_config('smtphosts', 'correio:1025');
set_config('noreplyaddress', 'nao-responda@cetam-piloto.test');
set_config('custommenuitems', '');
set_config('rememberusername', 0);
require __DIR__ . '/aplicar-acessibilidade.php';
set_config('enablemycourses', 1);



$system = context_system::instance();
$dashboardblocks = $DB->get_records('block_instances', [
    'blockname' => 'html', 'parentcontextid' => $system->id, 'pagetypepattern' => 'my-index',
]);
$cards = require __DIR__ . '/painel-links.php';
$dashboardtext = '<div class="cetam-dashboard-links">';
foreach ($cards as [$title, $description, $href, $icon]) {
    $dashboardtext .= html_writer::link($href,
        html_writer::tag('span', '', ['class' => 'fa ' . $icon, 'aria-hidden' => 'true'])
        . html_writer::tag('strong', s($title)),
        ['class' => 'cetam-dashboard-card']);
}
$dashboardtext .= '</div>';
$dashboardconfig = (object) ['title' => 'Acesso rápido', 'text' => $dashboardtext, 'format' => FORMAT_HTML];
if ($DB->record_exists('block', ['name' => 'cetamquicklinks'])) {
    require_once __DIR__ . '/painel-blocos.php';
    cetam_repair_dashboard_blocks();
}
if (!$DB->record_exists('block', ['name' => 'cetamquicklinks'])
        && !in_array(base64_encode(serialize($dashboardconfig)), array_column($dashboardblocks, 'configdata'), true)) {
    $PAGE->set_context($system);
    $PAGE->set_url('/my/index.php');
    $PAGE->set_pagelayout('mydashboard');
    $PAGE->set_pagetype('my-index');
    $PAGE->blocks->add_region('content');
    $block = null;
    foreach ($dashboardblocks as $instance) {
        $config = $instance->configdata === '' ? null
            : unserialize(base64_decode($instance->configdata), ['allowed_classes' => [stdClass::class]]);
        $isPilotBlock = $instance->defaultweight == -10 && $instance->showinsubcontexts
            && (!$config || ((str_contains($config->text ?? '', '/local/cetam-certificados.php')
                || str_contains($config->text ?? '', 'cetam-dashboard-links'))
                && in_array($config->title ?? '', ['Meus certificados', 'Acesso rápido'], true)));
        if ($isPilotBlock) {
            $block = block_instance('html', $instance, $PAGE);
            break;
        }
    }
    $block ??= $PAGE->blocks->add_block('html', 'content', -10, true, 'my-index');
    $block->instance_config_save((object) [
        'title' => $dashboardconfig->title,
        'text' => ['text' => $dashboardtext, 'format' => FORMAT_HTML, 'itemid' => 0],
        'format' => FORMAT_HTML,
    ]);
}

if (class_exists(\block_cetamcerts\issued::class) && !$DB->record_exists('block_instances', [
    'blockname' => 'cetamcerts', 'parentcontextid' => $system->id, 'pagetypepattern' => 'my-index',
])) {
    $blockpage = new moodle_page();
    $blockpage->set_context($system);
    $blockpage->set_url('/my/index.php');
    $blockpage->set_pagelayout('mydashboard');
    $blockpage->set_pagetype('my-index');
    $blockpage->blocks->add_region('content');
    $blockpage->blocks->add_block('cetamcerts', 'content', 4, true, 'my-index');
}

$activities = [];
foreach (get_fast_modinfo($course)->get_cms() as $cm) {
    if (in_array($cm->modname, ['page', 'quiz'], true) && $cm->completion) {
        $activities[$cm->id] = 1;
    }
}
if ($activities && !$DB->record_exists('course_completion_criteria', ['course' => $course->id])) {
    $criteria = new completion_criteria_activity();
    $data = (object) ['id' => $course->id, 'criteria_activity' => $activities];
    $criteria->update_config($data);
}

$name = 'Acompanhamento de turmas';
if (!$DB->record_exists('reportbuilder_report', ['name' => $name])) {
    $source = \core_course\reportbuilder\datasource\participants::class;
    $transaction = $DB->start_delegated_transaction();
    $model = report::create_report((object) ['name' => $name, 'source' => $source], true);
    $reportid = $model->get('id');
    foreach (['group:name', 'completion:completed', 'completion:timecompleted', 'access:timeaccess'] as $column) {
        report::add_report_column($reportid, $column);
    }
    foreach (['course:fullname', 'group:name'] as $filter) {
        report::add_report_filter($reportid, $filter);
    }
    $transaction->allow_commit();
}

$name = 'Tutor de estudos';
$advanced = $DB->get_record('course', ['shortname' => 'Q-IA-2026-A-002']);
foreach (array_filter([$course, $advanced]) as $tutorcourse) {
    if ($DB->record_exists('url', ['course' => $tutorcourse->id, 'name' => $name])) {
        continue;
    }
    $generator = new testing_data_generator();
    $generator->create_module('url', [
        'course' => $tutorcourse->id,
        'section' => 1,
        'name' => $name,
        'intro' => '<p>Tire uma dúvida sobre o material da aula.</p>',
        'externalurl' => (new moodle_url('/local/cetam-tutor.php', ['id' => $tutorcourse->id]))->out(false),
        'display' => RESOURCELIB_DISPLAY_OPEN,
    ]);
}
theme_reset_all_caches();
