<?php
defined('MOODLE_INTERNAL') || die();

/** Render the reviewed public documents, or restrict drafts to site administrators. */
function local_cetambi_legal_page(string $document): void {
    global $CFG;
    $titles = ['privacidade' => 'Política de privacidade', 'termos' => 'Termos de uso'];
    if (!array_key_exists($document, $titles)) {
        throw new coding_exception('Documento desconhecido.');
    }
    $published = (bool) get_config('local_cetambi', 'legalpublished');
    if (!$published) {
        require_login();
        require_capability('moodle/site:config', context_system::instance());
    }
    $documents = require __DIR__ . '/legal-content.php';
    $content = $documents[$document];
    if ($published) {
        $content = str_replace('Versão para aprovação · 25 de novembro de 2026',
            'Atualizado em 25 de novembro de 2026', $content);
    }
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    header('X-Robots-Tag: ' . ($published ? 'index,follow' : 'noindex,nofollow'));
    $assets = new moodle_url('/cetam-assets');
    $home = new moodle_url('/');
    $privacy = new moodle_url('/local/cetambi/privacidade.php');
    $terms = new moodle_url('/local/cetambi/termos.php');
    ?>
<!doctype html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= s($titles[$document]) ?> | Portal EaD</title>
<link rel="stylesheet" href="<?= $assets->out() ?>/legal.css?v=1">
<link rel="icon" href="<?= $assets->out() ?>/portal-ead-icone.png" type="image/png"></head>
<body><header><a href="<?= $home->out() ?>" aria-label="Página inicial do Portal EaD"><img src="<?= $assets->out() ?>/portal-ead-logo.png" alt="Portal EaD" width="190" height="48"></a></header>
<main><?php if (!$published) { ?><div class="review"><strong>Prévia restrita à administração</strong><br>Texto preparado para aprovação. A publicação e o cadastro dos endereços no Google Cloud aguardam sua revisão.</div><?php } ?>
<?= $content ?>
</main><footer><nav class="legal-nav" aria-label="Documentos do portal"><a href="<?= $privacy->out() ?>">Política de privacidade</a><a href="<?= $terms->out() ?>">Termos de uso</a><a href="<?= $home->out() ?>">Voltar ao portal</a></nav></footer></body></html>
<?php
}
