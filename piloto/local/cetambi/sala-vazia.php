<?php
defined('MOODLE_INTERNAL') || die();
$context=context_course::instance($id);$canedit=has_capability('moodle/course:manageactivities',$context);
if (!$nativecourse) {
$PAGE->set_url('/local/portal/sala-demo.php',['id'=>$id]);$PAGE->set_context($context);$PAGE->set_course($course);
$PAGE->set_pagelayout('base');$PAGE->add_body_class('portal-lesson-demo');$PAGE->set_title($course->fullname);$PAGE->set_heading($course->fullname);
$PAGE->requires->css(new moodle_url('/portal-assets/sala-demo.css',['v'=>22]));$PAGE->requires->js(new moodle_url('/portal-assets/sala-demo.js',['v'=>22]));
echo $OUTPUT->header();
}
?>
<div class="ld-shell"><header class="ld-topbar"><div class="ld-breadcrumb"><?=format_string($course->fullname)?></div><button class="ld-button" type="button" data-ld-theme aria-label="Ativar modo claro">Modo claro</button></header>
<main class="ld-empty-room"><h1><?=format_string($course->fullname)?></h1><p><?=$canedit?'Adicione a primeira aula ou organize os materiais da turma.':'O conteúdo desta turma será disponibilizado em breve.'?></p>
<?php if($canedit): ?><div class="ld-actions"><a class="ld-button ld-primary" href="<?=new moodle_url('/local/portal/sala-video.php',['id'=>$id])?>">Adicionar videoaula</a><a class="ld-button" href="<?=new moodle_url('/editmode.php',['setmode'=>1,'context'=>$context->id,'pageurl'=>'/course/view.php?id='.$id.'&manage=1','sesskey'=>sesskey()])?>">Outros conteúdos</a></div><?php endif; ?>
</main></div><?php if (!$nativecourse) {echo $OUTPUT->footer();}
