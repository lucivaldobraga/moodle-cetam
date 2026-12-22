<?php
defined('MOODLE_INTERNAL') || die();

class block_cetambanners extends block_base {
    public function init() {
        $this->title = get_string('pluginname', 'block_cetambanners');
    }

    public function applicable_formats() {
        return ['my' => true];
    }

    public function has_config() {
        return true;
    }

    public function get_content() {
        global $USER, $OUTPUT;

        if ($this->page->pagelayout === 'mycourses') {
            return $this->content = (object) ['text' => '', 'footer' => ''];
        }
        if ($this->content !== null || !isloggedin() || isguestuser()) {
            return $this->content;
        }
        $this->content = (object) ['text' => '', 'footer' => ''];
        $context = context_system::instance();
        $config = get_config('block_cetambanners');
        $slides = [];
        $highlights = [
            ['Continue aprendendo', 'Aulas e materiais da sua turma, em um só lugar.', '/my/courses.php', 'banner-aulas.jpg', 'Seus cursos'],
            ['Provas e atividades', 'Confira as atividades e organize sua revisão.', '/my/courses.php', 'banner-estudos.jpg', 'Sua aprendizagem'],
            ['Seu calendário', 'Consulte aulas e prazos para planejar sua semana.', '/calendar/view.php', 'banner-cursos.jpg', 'Sua agenda'],
        ];
        foreach ($highlights as $idx => [$title, $description, $destination, $photo, $kicker]) {
            $image = html_writer::empty_tag('img', [
                'src' => new moodle_url('/portal-assets/' . $photo),
                'alt' => '',
                'decoding' => 'async',
            ]);
            $content = html_writer::tag('span', s($kicker), ['class' => 'ead-banner-kicker'])
                . html_writer::tag('h3', s($title))
                . html_writer::tag('p', s($description))
                . html_writer::link(new moodle_url($destination), $idx === 2 ? 'Abrir calendário' : 'Acessar meus cursos', [
                    'class' => 'home-button home-button-light ead-banner-action',
                ]);
            $inner = $image . html_writer::div($content, 'ead-banner-content');
            $link = html_writer::div($inner, 'ead-banner-link');
            $classes = 'cetam-banner-slide ead-dashboard-banner' . ($idx === 0 ? ' is-active' : '');
            $attrs = $idx === 0 ? ['aria-hidden' => 'false'] : ['aria-hidden' => 'true', 'hidden' => 'hidden'];
            $slides[] = html_writer::div($link, $classes, $attrs);
        }
        $customslots = !empty($config->showcustom) ? range(1, 5) : [];
        foreach ($customslots as $slot) {
            $area = 'image' . $slot;
            $files = get_file_storage()->get_area_files($context->id, 'block_cetambanners', $area, 0, 'id', false);
            if (!$files) {
                continue;
            }
            $file = reset($files);
            $src = moodle_url::make_pluginfile_url($context->id, 'block_cetambanners', $area, 0, '/', $file->get_filename());
            $title = trim($config->{'title' . $slot} ?? '') ?: 'Comunicado ' . $slot;
            $link = $config->{'link' . $slot} ?? '';
            $image = html_writer::empty_tag('img', ['src' => $src->out(false), 'alt' => $title, 'decoding' => 'async']);
            $slides[] = html_writer::div(preg_match('~^https?://~i', $link)
                ? html_writer::link($link, $image) : $image, 'cetam-banner-slide cetam-custom-banner', ['aria-hidden' => 'true', 'hidden' => 'hidden']);
        }
        $settings = '';
        if (has_capability('moodle/site:config', $context)) {
            $settings = html_writer::link(
                new moodle_url('/admin/settings.php', ['section' => 'blocksettingcetambanners']),
                $OUTPUT->pix_icon('i/settings', ''),
                ['class' => 'cetam-banner-settings', 'title' => 'Configurar banners', 'aria-label' => 'Configurar banners']
            );
        }
        $this->content->text = '';
        if (!$slides) {
            return $this->content;
        }
        $this->page->requires->css(new moodle_url('/portal-assets/dashboard-banners.css?v=20261204r3'));
        $this->page->requires->js(\local_cetambi\assets::url('banners.js'));
        $this->content->text .= html_writer::div(
            html_writer::div(implode('', $slides), 'cetam-banners-stage') . $settings,
            'cetam-banners',
            ['data-cetam-banners' => '1', 'data-interval' => '5000', 'role' => 'region', 'aria-label' => 'Destaques do painel', 'aria-roledescription' => 'carrossel']
        );
        return $this->content;
    }
}
