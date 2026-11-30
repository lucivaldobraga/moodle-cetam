<?php
defined('MOODLE_INTERNAL') || die();

class block_cetamcerts extends block_base {
    public function init() {
        $this->title = get_string('pluginname', 'block_cetamcerts');
    }

    public function applicable_formats() {
        return ['my' => true];
    }

    public function get_content() {
        global $USER;
        if ($this->content !== null || !isloggedin() || isguestuser()) {
            return $this->content;
        }

        $links = [];
        foreach (\block_cetamcerts\issued::for_user($USER->id, 3) as $issue) {
            $title = $issue->coursename === '--' ? $issue->certificatename : $issue->coursename;
            $links[] = html_writer::link(\block_cetamcerts\issued::download_url($issue->id), s($title),
                ['class' => 'list-group-item list-group-item-action', 'title' => 'Baixar certificado em PDF']);
        }
        $this->content = (object) [
            'text' => $links ? html_writer::div(implode('', $links), 'list-group mb-3')
                : html_writer::tag('p', 'Seus certificados emitidos aparecerão aqui.'),
            'footer' => html_writer::link(new moodle_url('/local/cetam-certificados.php'), 'Ver todos os certificados',
                ['class' => 'btn btn-outline-primary']),
        ];
        return $this->content;
    }
}
