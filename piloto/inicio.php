<?php
require '/var/www/html/config.php';
require_once $CFG->dirroot . '/course/lib.php';
require_once $CFG->libdir . '/authlib.php';

redirect_if_major_upgrade_required();
$PAGE->set_context(context_system::instance());
$PAGE->set_url('/');
if (!empty($CFG->maintenance_enabled) && !has_capability('moodle/site:maintenanceaccess', $PAGE->context)) {
    print_maintenance_message();
}

$signedin = isloggedin() && !isguestuser();
$entry = new moodle_url($signedin ? '/my/' : '/login/index.php');
$entrylabel = $signedin ? 'Meu painel' : 'Entrar';
$signup = !$signedin && signup_is_enabled() ? new moodle_url('/login/signup.php') : null;
$support = new moodle_url('/local/cetam-suporte.php');
$assets = new moodle_url('/cetam-assets');
$demo = $DB->get_record('course_categories', ['idnumber' => 'MOODLE-EAD-DEMO', 'parent' => 0, 'visible' => 1], 'id,name');
$courses = $demo ? $DB->get_records('course', ['category' => $demo->id, 'visible' => 1], 'sortorder ASC',
    'id, fullname, idnumber, summary') : [];
$demoCodes = array_keys(require '/opt/cetam-piloto/cursos-abertos.php');
$courses = array_filter($courses, static fn($course) => in_array($course->idnumber, $demoCodes, true));
$settings = (string) get_config('core', 'additionalhtmlhead');
preg_match('~<!-- cetam-a11y:start -->(.*?)<!-- cetam-a11y:end -->~s', $settings, $accessibility);
header('Cache-Control: private, no-store');
header('Content-Type: text/html; charset=utf-8');
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <link rel="icon" type="image/png" href="<?= $assets->out() ?>/portal-ead-icone.png">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Conheça a plataforma de educação a distância e acesse seus cursos.">
    <title>Início | Moodle EaD</title>
    <link rel="stylesheet" href="<?= $assets->out() ?>/inicio.css?v=6">
    <?= $accessibility[1] ?? '' ?>
</head>
<body id="page">
<a class="home-skip" href="#maincontent">Ir para o conteúdo</a>
<header class="home-header">
    <div class="home-wrap home-nav">
        <a class="home-brand" href="<?= (new moodle_url('/'))->out() ?>">
            <img src="<?= $assets->out() ?>/portal-ead-logo.png" alt="Portal EaD" width="160" height="40">
        </a>
        <nav aria-label="Menu principal">
            <a href="#cursos">Cursos</a>
            <a href="#duvidas">Dúvidas</a>
            <a href="<?= $support->out() ?>">Suporte</a>
        </nav>
        <?php if ($signup) { ?>
            <a class="home-register" href="<?= $signup->out() ?>">Criar conta</a>
        <?php } ?>
        <a class="home-button" href="<?= $entry->out() ?>"><?= s($entrylabel) ?></a>
    </div>
</header>
<main id="maincontent" tabindex="-1">
<div id="region-main">
    <?php if ($signedin) { ?>
        <p class="home-wrap home-greeting">Olá, <?= s($USER->firstname) ?>!</p>
    <?php } ?>
    <?php
    $banners = [
        ['Educação a distância', 'Aprenda de onde você estiver.', 'Conheça os cursos e encontre o próximo passo para os seus estudos.',
            'Explorar cursos', '#cursos', 'banner-cursos.jpg'],
        ['Área do estudante', 'Volte para suas aulas.', 'Acompanhe as atividades da sua turma e consulte seus certificados.',
            $entrylabel, $entry->out(), 'banner-aulas.jpg'],
        ['Central de ajuda', 'Precisa de ajuda para acessar?', 'Encontre orientações para recuperar sua senha ou abra um chamado.',
            'Falar com o suporte', $support->out(), 'banner-suporte.jpg'],
        ['Materiais de estudo', 'Organize sua rotina de estudos.', 'Encontre os materiais e as atividades da sua turma em um só lugar.',
            $entrylabel, $entry->out(), 'banner-estudos.jpg'],
    ];
    ?>
    <section class="home-hero" aria-label="Destaques" data-home-banners>
        <?php foreach ($banners as $index => [$label, $title, $description, $action, $link, $photo]) { ?>
            <div class="home-slide" data-banner-slide data-banner-label="<?= s($label) ?>" <?= $index ? 'hidden' : '' ?>>
                <img src="<?= $assets->out() ?>/<?= s($photo) ?>" alt="" <?= $index ? 'loading="lazy"' : 'fetchpriority="high"' ?>>
                <div class="home-wrap home-slide-content">
                    <p class="home-eyebrow"><?= s($label) ?></p>
                    <?php if ($index === 0) { ?>
                        <h1><?= s($title) ?></h1>
                    <?php } else { ?>
                        <h2><?= s($title) ?></h2>
                    <?php } ?>
                    <p class="home-intro"><?= s($description) ?></p>
                    <a class="home-button home-button-light" href="<?= $link ?>"><?= s($action) ?></a>
                </div>
            </div>
        <?php } ?>
        <div class="home-wrap home-banner-controls" data-banner-controls hidden>
            <div data-banner-pages role="group" aria-label="Selecionar banner"></div>
            <button type="button" data-banner-toggle aria-label="Pausar rotação"></button>
            <span class="home-visually-hidden" role="status" data-banner-status></span>
        </div>
    </section>
    <script type="module" src="<?= $assets->out() ?>/inicio-banners.js?v=4"></script>
    <section class="home-wrap home-section" id="cursos" aria-labelledby="courses-title">
        <div class="home-section-head">
            <h2 id="courses-title">Explore os cursos</h2>
        </div>
        <?php if ($courses) { ?>
            <div id="catalogue-filters"></div>
            <script type="module" src="<?= $assets->out() ?>/catalogo.js?v=1"></script>
            <div class="home-courses">
                <?php foreach ($courses as $course) {
                    $context = context_course::instance($course->id);
                    $title = format_string($course->fullname, true, ['context' => $context, 'escape' => false]);
                    $url = new moodle_url('/course/view.php', ['id' => $course->id]);
                    $cover = 'curso-' . strtolower(substr($course->idnumber, 5)) . '.jpg';
                    ?>
                    <article class="home-card" data-category-id="<?= (int)  $demo->id ?>"
                        data-category="<?= s($demo->name) ?>" data-title="<?= s($title) ?>">
                        <img class="home-cover" src="<?= $assets->out() ?>/<?= s($cover) ?>" alt="" loading="lazy" decoding="async" width="960" height="400">
                        <div class="home-card-body">
                            <p><?= s($demo->name) ?></p>
                            <h3><?= s($title) ?></h3>
                            <p><?= s(trim(strip_tags($course->summary))) ?></p>
                        </div>
                        <div class="home-card-footer">
                            <a href="<?= $url->out() ?>" aria-label="<?= s('Ver curso: ' . $title) ?>">Ver curso</a>
                        </div>
                    </article>
                <?php } ?>
            </div>
        <?php } else { ?>
            <p class="home-empty">Acesse sua conta para consultar os cursos disponíveis para você.</p>
            <a class="home-button" href="<?= $entry->out() ?>"><?= s($entrylabel) ?></a>
        <?php } ?>
    </section>
    <section class="home-about" aria-labelledby="about-title">
        <div class="home-wrap home-help-grid">
            <div>
                <h2 id="about-title">Sobre o Moodle EaD</h2>
                <p>Este é um ambiente de educação a distância. Aqui, estudantes acessam as aulas, acompanham as atividades e consultam os certificados emitidos.</p>
            </div>
            <div class="home-about-action">
                <a class="home-button home-button-light" href="<?= $entry->out() ?>"><?= s($entrylabel) ?></a>
            </div>
        </div>
    </section>
    <section class="home-help" id="duvidas" aria-labelledby="help-title">
        <div class="home-wrap home-help-grid">
            <div>
                <h2 id="help-title">Dúvidas frequentes</h2>
                <p>Precisa de ajuda com seu acesso, curso ou certificado?</p>
                <a href="<?= $support->out() ?>">Falar com o suporte</a>
            </div>
            <div>
                <details>
                    <summary>Como acesso as minhas aulas?</summary>
                    <p>Entre na sua conta e escolha sua turma em <strong>Meus cursos</strong>.</p>
                </details>
                <details>
                    <summary>Como recupero minha senha?</summary>
                    <p><a href="<?= (new moodle_url('/login/forgot_password.php'))->out() ?>">Solicite a recuperação de senha</a> com os dados cadastrados na plataforma.</p>
                </details>
                <details>
                    <summary>Onde encontro meus certificados?</summary>
                    <p>Entre na sua conta e abra <strong>Meus certificados</strong> para consultar os documentos já emitidos.</p>
                </details>
            </div>
        </div>
    </section>
</div>
</main>
<footer class="home-footer">
    <div class="home-wrap"><strong>Portal EaD</strong><a href="<?= $support->out() ?>">Suporte</a>
        <?php if (get_config('local_cetambi', 'legalpublished')) { ?>
            <a href="<?= (new moodle_url('/local/cetambi/privacidade.php'))->out() ?>">Privacidade</a>
            <a href="<?= (new moodle_url('/local/cetambi/termos.php'))->out() ?>">Termos de uso</a>
        <?php } ?>
    </div>
</footer>
<?php require '/opt/cetam-piloto/acessibilidade.html'; ?>
</body>
</html>
