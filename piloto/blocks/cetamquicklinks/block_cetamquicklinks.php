<?php
defined('MOODLE_INTERNAL') || die();

class block_cetamquicklinks extends block_base {
    public function init() {
        $this->title = get_string('pluginname', 'block_cetamquicklinks');
    }

    public function applicable_formats() {
        return ['my' => true];
    }

    public function get_content() {
        global $USER;
        if ($this->page->pagelayout === 'mycourses') {
            return $this->content = (object) ['text' => '', 'footer' => ''];
        }
        if ($this->content !== null || !isloggedin() || isguestuser()) {
            return $this->content;
        }
        $html = class_exists(\local_cetamprogress\studies::class)
            ? \local_cetamprogress\studies::resume_card($USER->id) : '';
        $html .= html_writer::start_div('cetam-dashboard-links');
        $canviewbi = class_exists(\local_cetambi\report::class)
            && (bool) \local_cetambi\report::allowed_courses();
        foreach (require '/opt/cetam-piloto/painel-links.php' as [$title, $description, $href, $icon]) {
            if ($href === '/local/cetambi/dashboard.php' && !$canviewbi) {
                continue;
            }
            $html .= html_writer::link(new moodle_url($href),
                html_writer::span('', 'fa ' . $icon, ['aria-hidden' => 'true'])
                    . html_writer::tag('strong', s($title)),
                ['class' => 'cetam-dashboard-card', 'title' => $description]);
        }
        $html .= html_writer::end_div();
        $this->content = (object) ['text' => $html, 'footer' => ''];
        return $this->content;
    }
}
