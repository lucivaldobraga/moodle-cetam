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
        if(class_exists(\local_cetambi\guardians::class)&&\local_cetambi\guardians::children()&&!enrol_get_users_courses($USER->id,true)&&!\local_cetambi\sector_access::available()){
            return $this->content=(object)['text'=>html_writer::div(html_writer::tag('h3','Área do responsável').html_writer::tag('p','Consulte o acompanhamento e os documentos dos estudantes vinculados à sua conta.').html_writer::link(new moodle_url('/local/portal/responsaveis.php'),'Consultar estudantes',['class'=>'btn btn-primary']),'cetam-dashboard-resume'),'footer'=>''];
        }
        $html = class_exists(\local_cetamprogress\studies::class)
            ? \local_cetamprogress\studies::resume_card($USER->id) : '';
        $html .= \local_cetambi\student_dashboard::render($USER->id);
        $html .= html_writer::start_div('cetam-dashboard-links');
        $canviewbi = class_exists(\local_cetambi\report::class)
            && ((bool) \local_cetambi\report::allowed_courses()
                || has_capability('local/cetambi:site', context_system::instance()));
        foreach (require '/opt/portal-ead/painel-links.php' as [$title, $description, $href, $icon]) {
            if ($href === '/local/portal/dashboard.php' && !$canviewbi) {
                continue;
            }
            $html .= html_writer::link(new moodle_url($href),
                html_writer::span('', 'fa ' . $icon, ['aria-hidden' => 'true'])
                    . html_writer::tag('strong', s($title)),
                ['class' => 'cetam-dashboard-card', 'title' => $description]);
        }
        $toggle = html_writer::tag('summary',
            html_writer::span('', 'fa fa-users', ['aria-hidden' => 'true'])
                . html_writer::tag('strong', 'Suas Turmas'),
            ['class' => 'cetam-dashboard-card', 'title' => 'Ver turmas, entrar na sala e emitir declaração']);
        $html .= html_writer::tag('details', $toggle . self::render_enrolled_classes($USER->id),
            ['class' => 'cetam-classes-shortcut', 'id' => 'suas-turmas']);
        $html .= html_writer::end_div();
        $this->content = (object) ['text' => $html, 'footer' => ''];
        return $this->content;
    }

    private static function render_enrolled_classes(int $userid): string {
        global $DB;
        $courses = enrol_get_users_courses($userid, true, 'id,fullname,shortname,enablecompletion,startdate,enddate,visible', 'visible DESC, fullname ASC');
        $completions = $DB->get_records_menu('course_completions', ['userid' => $userid], '', 'course,timecompleted');
        $items = '';
        foreach ($courses as $course) {
            if (!$course->visible && !has_capability('moodle/course:viewhiddencourses', context_course::instance($course->id))) {
                continue;
            }
            $study = class_exists(\local_cetamprogress\studies::class)
                ? \local_cetamprogress\studies::for_course($course, $userid)
                : ['tracked' => false, 'percent' => 0, 'done' => 0, 'total' => 0, 'next' => null];

            $percent = (int) ($study['percent'] ?? 0);
            $iscompleted = !empty($completions[$course->id]);
            $statuslabel = $iscompleted ? 'Concluída' : ($course->startdate > time() ? 'Início em breve' : 'Em andamento');
            $statusclass = $iscompleted ? 'is-completed' : ($course->startdate > time() ? 'is-upcoming' : 'is-active');

            $progresshtml = '';
            if (!empty($study['tracked']) && $study['total'] > 0) {
                $progresshtml = html_writer::div(
                    html_writer::div(
                        html_writer::tag('span', $study['done'] . '/' . $study['total'] . ' atividades')
                        . html_writer::tag('strong', $percent . '%'),
                        'portal-class-item-progress-meta'
                    )
                    . html_writer::div(
                        html_writer::tag('span', '', ['style' => 'width:' . min(100, max(0, $percent)) . '%']),
                        'portal-class-item-progress-track'
                    ),
                    'portal-class-item-progress'
                );
            } else {
                $dates = $course->startdate ? 'Início: ' . userdate($course->startdate, '%d/%m/%Y') : 'Acesso liberado';
                $progresshtml = html_writer::div(html_writer::tag('small', s($dates), ['class' => 'text-body-secondary']), 'portal-class-item-progress');
            }

            $courseurl = new moodle_url('/course/view.php', ['id' => $course->id]);
            $buttons = html_writer::link($courseurl,
                html_writer::span('', 'fa fa-sign-in', ['aria-hidden' => 'true']) . ' Entrar na sala',
                ['class' => 'btn btn-sm btn-primary']);
            $buttons .= html_writer::link(new moodle_url('/local/secretaria.php', [
                'doc' => $iscompleted ? 'conclusao' : 'matricula', 'course' => $course->id, 'sesskey' => sesskey(),
            ]), html_writer::span('', 'fa fa-file-pdf-o', ['aria-hidden' => 'true']) . ' Declaração',
                ['class' => 'btn btn-sm btn-outline-primary']);
            if ($iscompleted) {
                $buttons .= html_writer::link(new moodle_url('/local/certificados.php'),
                    html_writer::span('', 'fa fa-certificate', ['aria-hidden' => 'true']) . ' Certificado',
                    ['class' => 'btn btn-sm btn-outline-primary']);
            }

            $items .= html_writer::div(
                html_writer::div(
                    html_writer::tag('span', s($course->shortname), ['class' => 'portal-class-code'])
                    . html_writer::tag('span', $statuslabel, ['class' => 'portal-class-status ' . $statusclass]),
                    'portal-class-item-top'
                )
                . html_writer::tag('h4', html_writer::link($courseurl, format_string($course->fullname)), ['class' => 'portal-class-item-title'])
                . $progresshtml
                . html_writer::div($buttons, 'portal-class-item-footer'),
                'portal-class-item'
            );
        }

        if ($items === '') {
            return html_writer::div('Você ainda não tem turmas disponíveis.', 'portal-my-classes-empty');
        }

        $grid = html_writer::div($items, 'portal-my-classes-grid');
        return html_writer::tag('section', $grid, ['class' => 'portal-my-classes-card', 'aria-label' => 'Turmas vinculadas']);
    }
}
