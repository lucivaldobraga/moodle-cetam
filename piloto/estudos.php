<?php
require '/var/www/html/config.php';
require_once $CFG->libdir . '/completionlib.php';

$courseid = optional_param('course', 0, PARAM_INT);
if ($courseid) {
    $course = get_course($courseid);
    require_login($course);
    $context = context_course::instance($course->id);
    $courses = [$course];
} else {
    require_login();
    $context = context_user::instance($USER->id);
    $courses = enrol_get_users_courses($USER->id, true, 'id,fullname,shortname,enablecompletion,enddate', 'visible DESC,fullname ASC');
}
$PAGE->set_context($context);
$PAGE->set_url('/local/cetam-estudos.php', $courseid ? ['course' => $courseid] : []);
$PAGE->set_pagelayout('standard');
$PAGE->set_heading($courseid ? $course->fullname : 'Seu acompanhamento');
$PAGE->set_title('Retornar aos estudos');
$PAGE->add_body_class('cetam-studies-page');
$PAGE->requires->css(new moodle_url('/cetam-assets/estudos.css?v=1'));
$summaries = [];
$counts = ['courses' => 0, 'pending' => 0, 'overdue' => 0, 'upcoming' => 0];
foreach ($courses as $course) {
    if (!$course->visible && !has_capability('moodle/course:viewhiddencourses', context_course::instance($course->id))) {
        continue;
    }
    $summary = \local_cetamprogress\studies::for_course($course, $USER->id);
    $summaries[] = $summary;
    $counts['courses']++;
    foreach ($summary['groups'] as $key => $items) {
        $counts[$key] += count($items);
    }
}
echo $OUTPUT->header();
echo html_writer::start_div('cetam-studies');
echo $OUTPUT->heading('Retornar aos estudos', 2);
echo html_writer::tag('p', 'Acompanhe seu progresso e consulte as atividades que precisam de atenção.');
echo html_writer::start_div('cetam-studies-stats');
foreach ([
    'courses' => ['Cursos disponíveis', 'fa-book'],
    'pending' => ['Outras pendências', 'fa-list'],
    'overdue' => ['Atrasadas', 'fa-exclamation-circle'],
    'upcoming' => ['Próximos 7 dias', 'fa-calendar'],
] as $key => [$label, $icon]) {
    echo html_writer::div(html_writer::span('', 'fa ' . $icon, ['aria-hidden' => 'true'])
        . html_writer::div(html_writer::tag('strong', $counts[$key]) . html_writer::tag('span', $label)),
        'cetam-studies-stat ' . $key);
}
echo html_writer::end_div();
if (!$summaries) {
    echo $OUTPUT->notification('Seus cursos aparecerão aqui quando você estiver matriculado.', 'info', false);
}
foreach ($summaries as $summary) {
    $course = $summary['course'];
    echo html_writer::start_tag('article', ['class' => 'cetam-study-course']);
    echo html_writer::start_div('cetam-study-heading');
    echo html_writer::div(html_writer::tag('small', format_string($course->shortname))
        . $OUTPUT->heading(format_string($course->fullname), 3));
    echo html_writer::link(new moodle_url('/course/view.php', ['id' => $course->id]), 'Abrir curso',
        ['class' => 'btn btn-primary']);
    echo html_writer::end_div();
    echo html_writer::start_div('cetam-study-body');
    if (!$summary['tracked']) {
        echo $OUTPUT->notification('O progresso individual é registrado para estudantes de cursos com acompanhamento de conclusão ativado.',
            'info', false);
    } else {
        echo html_writer::div(html_writer::span('Último acesso: ' . ($summary['lastaccess']
            ? userdate($summary['lastaccess'], get_string('strftimedatetimeshort', 'langconfig')) : 'Sem registro'))
            . html_writer::tag('strong', 'Progresso: ' . $summary['percent'] . '%'), 'cetam-study-meta');
        echo html_writer::tag('progress', $summary['percent'] . '%', [
            'value' => $summary['percent'], 'max' => 100, 'aria-label' => 'Progresso em ' . $course->fullname,
        ]);
        echo html_writer::tag('p', $summary['done'] . ' de ' . $summary['total'] . ' atividades concluídas',
            ['class' => 'small text-body-secondary']);
        if ($summary['next']) {
            echo html_writer::link($summary['next'], 'Continuar estudos', ['class' => 'btn btn-outline-primary mb-3']);
        }
        echo html_writer::start_div('cetam-study-groups');
        foreach (['overdue' => 'Atrasadas', 'upcoming' => 'Próximos 7 dias', 'pending' => 'Outras pendências'] as $key => $label) {
            $items = $summary['groups'][$key];
            echo html_writer::start_tag('section');
            echo $OUTPUT->heading($label . ' (' . count($items) . ')', 4);
            if (!$items) {
                echo html_writer::tag('p', 'Nenhuma atividade nesta categoria.', ['class' => 'small text-body-secondary']);
            }
            foreach ($items as $item) {
                $content = html_writer::tag('strong', format_string($item['name']))
                    . html_writer::tag('small', s($item['type']) . ($item['deadline'] ? ' · '
                        . s(userdate($item['deadline'], get_string('strftimedatetimeshort', 'langconfig'))) : ' · Sem prazo definido'));
                echo html_writer::link($item['url'], $content, ['class' => 'cetam-study-activity']);
            }
            echo html_writer::end_tag('section');
        }
        echo html_writer::end_div();
    }
    echo html_writer::end_div();
    echo html_writer::end_tag('article');
}
echo html_writer::end_div();
echo $OUTPUT->footer();
