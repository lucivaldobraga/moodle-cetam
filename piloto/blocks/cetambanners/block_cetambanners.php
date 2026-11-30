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
        global $USER;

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
            ['Provas e simulados', 'Confira as avaliações da sua turma e reserve tempo para revisar.', '/my/courses.php', 'curso-matematica.jpg', 'Ver meus cursos'],
            ['Calendário do curso', 'Acompanhe datas de entrega, avaliações e encontros da turma.', '/calendar/view.php', 'curso-estudos.jpg', 'Abrir calendário'],
            ['Materiais de estudo', 'Volte às aulas, consulte as apostilas e pratique o que aprendeu.', '/my/courses.php', 'curso-planilhas.jpg', 'Consultar meus cursos'],
        ];
        foreach ($highlights as [$title, $description, $destination, $photo, $action]) {
            $image = html_writer::empty_tag('img', [
                'src' => new moodle_url('/cetam-assets/' . $photo), 'alt' => '', 'decoding' => 'async',
            ]);
            $content = html_writer::tag('h3', s($title)) . html_writer::tag('p', s($description))
                . html_writer::link(new moodle_url($destination), s($action), ['class' => 'btn btn-light']);
            $slides[] = html_writer::div($image . html_writer::div($content, 'ead-banner-content'),
                'cetam-banner-slide ead-dashboard-banner', $slides ? ['hidden' => 'hidden'] : []);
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
                ? html_writer::link($link, $image) : $image, 'cetam-banner-slide', ['hidden' => 'hidden']);
        }
        if (has_capability('moodle/site:config', $context)) {
            $this->content->footer = html_writer::link(
                new moodle_url('/admin/settings.php', ['section' => 'blocksettingcetambanners']), 'Configurar banners'
            );
        }
        $this->content->text = html_writer::tag('h2', s('Olá, ' . $USER->firstname . '!'), ['class' => 'cetam-dashboard-greeting']);
        if (!$slides) {
            return $this->content;
        }
        $this->page->requires->js(new moodle_url('/cetam-assets/banners.js?v=2'));
        $this->content->text .= html_writer::div(implode('', $slides), 'cetam-banners', ['data-cetam-banners' => '1']);
        return $this->content;
    }
}
