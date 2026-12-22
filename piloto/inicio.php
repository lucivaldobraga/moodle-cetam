<?php
require '/var/www/html/config.php';
require_once $CFG->dirroot . '/course/lib.php';
require_once $CFG->libdir . '/authlib.php';

redirect_if_major_upgrade_required();
$PAGE->set_context(context_system::instance());
$PAGE->set_url('/home');
if (!empty($CFG->maintenance_enabled) && !has_capability('moodle/site:maintenanceaccess', $PAGE->context)) {
    print_maintenance_message();
}

$signedin = isloggedin() && !isguestuser();
// A failed cover request must never become the destination after signing in.
if (!$signedin && !empty($SESSION->wantsurl) && preg_match('~/pluginfile\.php/[0-9]+/course/overviewfiles/~', $SESSION->wantsurl)) {
    unset($SESSION->wantsurl);
}
$entry = new moodle_url($signedin ? '/my/' : '/login/index.php');
$entrylabel = $signedin ? 'Meu painel' : 'Entrar';
$signup = !$signedin && signup_is_enabled() ? new moodle_url('/login/signup.php') : null;
$support = new moodle_url('/local/suporte.php');
$assets = new moodle_url('/portal-assets');
// Public catalogue respects hidden courses and every hidden category ancestor.
$categories = $DB->get_records('course_categories', null, 'sortorder ASC', 'id,name,path,visible,idnumber');
$courses = $DB->get_records_select('course', 'visible = 1 AND id <> :siteid', ['siteid' => SITEID], 'sortorder ASC', 'id,fullname,idnumber,summary,category');
$areas = [
 'DEMO-FINANCAS' => ['gestao', 'Gestão e finanças'],
 'DEMO-SEGURANCA' => ['tecnologia', 'Tecnologia'],
 'DEMO-PLANILHAS' => ['tecnologia', 'Tecnologia'],
 'DEMO-MATEMATICA' => ['matematica', 'Matemática'],
 'DEMO-PORTUGUES' => ['comunicacao', 'Comunicação'],
 'DEMO-ESTUDOS' => ['educacao', 'Educação'],
];
$groups = [];
foreach ($courses as $id => $course) {
    $category = $categories[$course->category] ?? null;
    $public = (bool) $category;
    if ($category) {
        foreach (array_filter(explode('/', $category->path)) as $ancestor) {
            if (empty($categories[$ancestor]->visible)) { $public = false; break; }
        }
    }
    if (!$public) { unset($courses[$id]); continue; }
    // Explicit categories created by the school take precedence over demo suggestions.
    $genericdemo = $category->idnumber === 'MOODLE-EAD-DEMO'
        && mb_strtolower(trim($category->name), 'UTF-8') === 'cursos abertos';
    $area = $genericdemo ? ($areas[$course->idnumber] ?? null) : null;
    $groupkey = $area ? 'area-' . $area[0] : (string)$category->id;
    $displaycategory = clone $category;
    if ($area) { $displaycategory->name = $area[1]; }
    $groups[$groupkey]['category'] = $displaycategory;
    $groups[$groupkey]['courses'][$id] = $course;
}
// Select only course overview images from courses already admitted to this public catalogue.
$overviewimage = static function (stdClass $course): ?stored_file {
    $listed = new core_course_list_element($course);
    foreach ($listed->get_course_overviewfiles() as $file) {
        if (in_array($file->get_mimetype(), ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/avif'], true)
                && $file->is_valid_image()) {
            return $file;
        }
    }
    return null;
};
$coverid = optional_param('capa', 0, PARAM_INT);
if ($coverid) {
    require_once $CFG->libdir . '/filelib.php';
    $file = isset($courses[$coverid]) ? $overviewimage($courses[$coverid]) : null;
    if (!$file) {
        send_file_not_found();
    }
    // Recheck catalogue visibility on every request, including after a course is hidden.
    send_stored_file($file, 0, 0, false);
}

$settings=(string)get_config('core','additionalhtmlhead');preg_match('~<!-- cetam-a11y:start -->(.*?)<!-- cetam-a11y:end -->~s',$settings,$accessibility);
$icon=static function(string $name):string {
 $paths=['arrow'=>'<path d="M5 12h14m-5-5 5 5-5 5"/>','chevron'=>'<path d="m9 18 6-6-6-6"/>','search'=>'<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>','check'=>'<path d="m5 12 4 4L19 6"/>','book'=>'<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H11v16H6.5A2.5 2.5 0 0 0 4 21.5z"/><path d="M20 5.5A2.5 2.5 0 0 0 17.5 3H13v16h4.5a2.5 2.5 0 0 1 2.5 2.5z"/>','spark'=>'<path d="m12 3 1.5 4.5L18 9l-4.5 1.5L12 15l-1.5-4.5L6 9l4.5-1.5zM19 16l.7 2.3L22 19l-2.3.7L19 22l-.7-2.3L16 19l2.3-.7z"/>','star'=>'<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9z"/>','play'=>'<path d="m9 7 8 5-8 5z"/>'];
 return '<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">'.($paths[$name]??$paths['book']).'</svg>';
};
header('Cache-Control: private, no-store');header('Content-Type: text/html; charset=utf-8');
?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="description" content="Cursos online, aulas e materiais para aprender e desenvolver novas habilidades."><title>Portal EaD | Cursos online</title><link rel="icon" href="<?= $assets->out() ?>/portal-ead-icone.png"><link rel="stylesheet" href="<?= $assets->out() ?>/design-tokens.css?v=20261216-jade"><link rel="stylesheet" href="<?= $assets->out() ?>/home-redesign.css?v=20261216-jade"><?= $accessibility[1]??'' ?></head>
<body id="page" class="home-redesign"><a class="home-skip" href="#maincontent">Ir para o conteúdo</a>
<header class="home-header"><div class="home-wrap home-nav"><a class="home-brand" href="/home"><img src="<?= $assets->out() ?>/portal-ead-logo.png" alt="Portal EaD" width="160" height="40"></a><nav aria-label="Menu principal" id="home-navigation"><a href="#cursos">Cursos</a><a href="#categorias">Áreas</a><a href="#como-funciona">Como funciona</a><a href="#duvidas">Ajuda</a></nav><div class="home-account"><?php if($signup){?><a class="home-register" href="<?= $signup->out() ?>">Criar conta</a><?php } ?><a class="home-button" href="<?= $entry->out() ?>"><?= s($entrylabel) ?></a></div><button class="home-menu-toggle" type="button" aria-label="Abrir menu" aria-expanded="false" aria-controls="home-navigation"><span aria-hidden="true"></span><span aria-hidden="true"></span><span aria-hidden="true"></span></button></div></header>
<main id="maincontent" tabindex="-1">
<section class="home-hero" aria-labelledby="home-heading">
 <div class="home-wrap home-hero-layout">
  <div class="home-hero-copy">
   <h1 id="home-heading">Aprenda hoje. <span>Transforme</span> o seu amanhã.</h1>
   <p class="home-intro">Cursos online, práticos e acessíveis para você desenvolver novas habilidades no seu ritmo.</p>
   <form class="home-hero-search" id="hero-search-form" role="search">
    <label for="hero-search"><span class="home-visually-hidden">O que você quer aprender?</span><?= $icon('search') ?><input type="search" id="hero-search" placeholder="O que você quer aprender?" autocomplete="off"></label>
    <button class="home-button" type="submit">Buscar cursos</button>
   </form>
   <div class="home-benefits"><span><?= $icon('check') ?> Aulas e materiais</span><span><?= $icon('check') ?> Estude no seu ritmo</span></div>
  </div>
  <figure class="home-hero-figure" data-home-banners aria-label="Destaques">
   <?php
   $banners = [
       ['Aprenda no seu ritmo', 'redesign/hero-learning.jpg'],
       ['Suas aulas e materiais', 'banner-aulas.jpg'],
       ['Conte com o nosso suporte', 'banner-suporte.jpg'],
   ];
   ?>
   <div class="home-photo-frame">
    <?php foreach ($banners as $index => [$label, $photo]) { ?>
     <div data-banner-slide data-banner-label="<?= s($label) ?>" <?= $index ? 'hidden' : '' ?>>
      <img src="<?= $assets->out() ?>/<?= s($photo) ?>" alt="<?= s($label) ?>" width="1200" height="896" <?= $index ? 'loading="lazy"' : 'fetchpriority="high"' ?>>
     </div>
    <?php } ?>
   </div>
   <figcaption class="home-hero-badge"><span><?= $icon('star') ?></span><div><strong><?= count($courses) ?> <?= count($courses)===1?'curso disponível':'cursos disponíveis' ?></strong><small>Explore o catálogo</small></div></figcaption>
   <div class="home-banner-controls" data-banner-controls hidden>
    <div data-banner-pages role="group" aria-label="Selecionar destaque"></div>
    <button type="button" data-banner-toggle aria-label="Pausar rotação"></button>
    <span class="home-visually-hidden" role="status" data-banner-status></span>
   </div>
  </figure>
 </div>
</section>
<section class="home-highlights" aria-label="Explore a plataforma"><div class="home-wrap"><div><strong><?= count($courses) ?></strong><span>cursos disponíveis</span></div><div><strong><?= count($groups) ?></strong><span>áreas para explorar</span></div><div><strong>Online</strong><span>aulas e materiais</span></div><div><strong>Seu espaço</strong><span>para aprender e evoluir</span></div></div></section>
<?php if($groups){?><section class="home-areas home-wrap" id="categorias" aria-labelledby="categories-title"><div class="home-section-head"><div><p class="home-section-kicker">EXPLORE POR ÁREA</p><h2 id="categories-title">Encontre seu próximo caminho</h2></div><a class="home-text-link" href="#cursos">Ver todos os cursos <?= $icon('arrow') ?></a></div><nav class="home-category-grid" aria-label="Categorias de cursos"><?php foreach($groups as $groupid=>$group){?><a href="#cursos" data-category-link="<?= s($groupid) ?>"><span class="home-category-icon" aria-hidden="true"><?= \local_cetambi\category_icons::for_category((int)$group['category']->id,(string)$group['category']->name) ?></span><strong><?= s(format_string($group['category']->name)) ?></strong><small><?= count($group['courses']) ?> <?= count($group['courses'])===1?'curso':'cursos' ?><span class="home-category-arrow"><?= $icon('chevron') ?></span></small></a><?php } ?></nav></section><?php } ?>
<div class="home-catalogue-background">
    <section class="home-wrap home-section" id="cursos" aria-labelledby="courses-title">
        <div class="home-section-head"><div><p class="home-section-kicker">CATÁLOGO DE CURSOS</p><h2 id="courses-title">Cursos para começar agora</h2></div>
            <label class="home-search" for="catalogue-search"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg><input id="catalogue-search" aria-label="Buscar cursos" type="search" placeholder="O que você quer aprender?" autocomplete="off"></label>
        </div>
        <?php if ($courses) { ?>
        <div class="home-catalogue-toolbar"><nav class="home-category-tabs" aria-label="Filtrar cursos por categoria"><button type="button" data-category-filter="" aria-pressed="true">Todos os cursos</button><?php foreach ($groups as $groupid => $group) { ?><button type="button" data-category-filter="<?= s($groupid) ?>" aria-pressed="false"><?= s(format_string($group['category']->name)) ?></button><?php } ?></nav><p id="catalogue-status" role="status"><?= count($courses) ?> cursos disponíveis</p></div>
            <div class="home-catalogue-grid">
            <?php foreach ($groups as $groupid => $group) { ?>
            <section class="home-course-group" id="categoria-<?= s($groupid) ?>" data-course-group="<?= s($groupid) ?>" aria-labelledby="category-title-<?= s($groupid) ?>">
                <h3 class="home-group-title" id="category-title-<?= s($groupid) ?>"><?= s(format_string($group['category']->name)) ?></h3>
                <div class="home-courses">
                <?php foreach ($group['courses'] as $course) {
                    $context = context_course::instance($course->id);
                    $title = format_string($course->fullname, true, ['context' => $context, 'escape' => false]);
                    $url = new moodle_url('/course/view.php', ['id' => $course->id]);
                    $image = $overviewimage($course);
                    $cover = $image ? new moodle_url('/home', ['capa' => $course->id, 'v' => $image->get_contenthash()]) : null;
                    if (!$cover && preg_match('/^DEMO-([A-Z]+)$/D', $course->idnumber, $match)) {
                        $bundled = 'curso-' . strtolower($match[1]) . '.jpg';
                        if (is_file($CFG->dirroot . '/portal-assets/' . $bundled)) {
                            $cover = new moodle_url('/portal-assets/' . $bundled);
                        }
                    }
                    $categoryname = format_string($group['category']->name, true, ['escape' => false]);
                    ?>
                    <article class="home-card" data-category-id="<?= s($groupid) ?>" data-title="<?= s($title) ?>" data-category-name="<?= s($categoryname) ?>">
                        <div class="home-course-cover<?= $cover ? ' has-course-cover' : ' without-course-cover' ?>">
                            <?php if ($cover) { ?>
                                <img src="<?= $cover->out() ?>" alt="" loading="lazy" decoding="async" width="960" height="540">
                            <?php } ?>
                            <span class="home-course-category"><?= s($categoryname) ?></span>
                        </div>
                        <div class="home-card-body">
                            <h4><a href="<?= $url->out() ?>"><?= s($title) ?></a></h4>
                            <p><?= s(trim(strip_tags($course->summary))) ?></p>
                            <div class="home-card-footer"><a href="<?= $url->out() ?>" aria-label="<?= s('Conhecer o curso: ' . $title) ?>">Conhecer curso <?= $icon('arrow') ?></a></div>
                        </div>
                    </article>
                <?php } ?>
                </div>
            </section>
            <?php } ?>
            </div>
            <p class="home-empty" id="catalogue-empty" hidden>Nenhum curso encontrado. Tente outro nome ou categoria.</p>

        <?php } else { ?>
            <p class="home-empty">Acesse sua conta para consultar os cursos disponíveis para você.</p><a class="home-button" href="<?= $entry->out() ?>"><?= s($entrylabel) ?></a>
        <?php } ?>
    </section>
</div>
<section class="home-wrap home-how" id="como-funciona" aria-labelledby="how-title"><div><p class="home-section-kicker">SIMPLES DO INÍCIO AO FIM</p><h2 id="how-title">Seu aprendizado, do seu jeito</h2><p>Uma experiência para você focar no que importa: aprender e evoluir.</p><a class="home-button" href="<?= ($signup??$entry)->out() ?>">Começar agora</a></div><div class="home-steps"><?php foreach([['01','search','Escolha seu curso','Explore as áreas e encontre o conteúdo para o seu momento.'],['02','play','Acesse suas aulas','Vídeos, materiais e atividades organizados por turma.'],['03','spark','Pratique de verdade','Acompanhe as atividades e confira seu andamento.'],['04','star','Consulte seus certificados','Após cumprir os requisitos, acesse os documentos emitidos.']] as [$number,$symbol,$title,$description]){?><article><div><span><?= $icon($symbol) ?></span><small><?= s($number) ?></small></div><h3><?= s($title) ?></h3><p><?= s($description) ?></p></article><?php } ?></div></section>
<section class="home-wrap"><div class="home-cta"><div><p class="home-section-kicker">PRONTO PARA AVANÇAR?</p><h2>Dê o próximo passo na sua jornada.</h2><p>Encontre um curso e continue aprendendo.</p></div><a class="home-button home-button-light" href="<?= ($signup??$entry)->out() ?>"><?= $signup?'Criar minha conta':s($entrylabel) ?></a></div></section>
<section class="home-help" id="duvidas" aria-labelledby="help-title"><div class="home-wrap home-help-grid"><div><p class="home-section-kicker">CENTRAL DE AJUDA</p><h2 id="help-title">Ficou com alguma dúvida?</h2><p>Encontre respostas rápidas ou fale com nossa equipe.</p><a class="home-text-link" href="<?= $support->out() ?>">Falar com o suporte</a></div><div><details open><summary>Como acesso as minhas aulas?</summary><p>Entre na sua conta e selecione <strong>Meus cursos</strong>. O conteúdo disponível estará organizado por turma.</p></details><details><summary>Como recupero minha senha?</summary><p><a href="<?= (new moodle_url('/login/forgot_password.php'))->out() ?>">Solicite um novo link</a> com os dados cadastrados na plataforma.</p></details><details><summary>Onde encontro meus certificados?</summary><p>Entre na sua conta e abra <strong>Meus certificados</strong> para consultar os documentos já emitidos.</p></details><details><summary>Posso estudar pelo celular?</summary><p>Sim. A plataforma funciona em computadores, tablets e celulares.</p></details></div></div></section>
</main><footer class="home-footer"><div class="home-wrap"><div class="home-footer-top"><div><a class="home-brand" href="/home"><img src="<?= $assets->out() ?>/portal-ead-logo.png" alt="Portal EaD" width="160" height="40"></a><p>Educação acessível para transformar vidas e abrir novos caminhos.</p></div><nav aria-label="Links do rodapé"><div><strong>PLATAFORMA</strong><a href="#cursos">Cursos</a><a href="#categorias">Categorias</a></div><div><strong>SUPORTE</strong><a href="#duvidas">Central de ajuda</a><a href="<?= $support->out() ?>">Contato</a></div><?php if(get_config('local_cetambi','legalpublished')){?><div><strong>LEGAL</strong><a href="<?= (new moodle_url('/local/portal/privacidade.php'))->out() ?>">Privacidade</a><a href="<?= (new moodle_url('/local/portal/termos.php'))->out() ?>">Termos de uso</a></div><?php } ?></nav></div><p class="home-copyright">© <?= date('Y') ?> Portal EaD. Todos os direitos reservados.</p></div></footer>
<script type="module" src="<?= $assets->out() ?>/inicio-banners.js?v=20261216-jade"></script>
<script type="module" src="<?= $assets->out() ?>/home-catalogue.js?v=20261216-jade"></script><script type="module" src="<?= $assets->out() ?>/home-redesign.js?v=20261216-jade"></script>
<?php require '/opt/portal-ead/acessibilidade.html'; ?></body></html>
