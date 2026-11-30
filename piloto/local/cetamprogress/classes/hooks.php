<?php
namespace local_cetamprogress;

defined('MOODLE_INTERNAL') || die();

use core\hook\output\before_standard_top_of_body_html_generation;
use html_writer;

final class hooks {
    public static function primary_navigation(\core\hook\navigation\primary_extend $hook): void {
        if (!isloggedin() || isguestuser()) {
            return;
        }
        $navigation = $hook->get_primaryview();
        if ($home = $navigation->get('home')) {
            $home->remove();
        }
        $admin = $navigation->get('siteadminnode');
        if ($admin) {
            $admin->remove();
        }
        $navigation->add('Meus certificados', new \moodle_url('/local/cetam-certificados.php'),
            \navigation_node::TYPE_CUSTOM, null, 'cetamcertificates');
        if (class_exists(\local_cetambi\report::class) && \local_cetambi\report::allowed_courses()) {
            $navigation->add('BI Acadêmico', new \moodle_url('/local/cetambi/dashboard.php'),
                \navigation_node::TYPE_CUSTOM, null, 'cetambi');
        }
        if ($admin) {
            $navigation->add_node($admin);
        }
        $navigation->add('Suporte', new \moodle_url('/local/cetam-suporte.php'),
            \navigation_node::TYPE_CUSTOM, null, 'cetamsupport');
        if (has_capability('local/cetambi:managetickets', \context_system::instance())) {
            $navigation->add('Central de Atendimento', new \moodle_url('/local/cetambi/chamados.php'),
                \navigation_node::TYPE_CUSTOM, null, 'cetamtickets');
        }
    }

    public static function add_progress(before_standard_top_of_body_html_generation $hook): void {
        global $CFG, $DB, $PAGE, $USER;

        if ($PAGE->pagetype === null || !str_starts_with($PAGE->pagetype, 'course-view-')
                || !isloggedin() || isguestuser()) {
            return;
        }

        require_once $CFG->libdir . '/completionlib.php';
        $course = $PAGE->course;
        $completion = new \completion_info($course);
        if (!$completion->is_enabled()) {
            return;
        }

        $managerpreview = !$completion->is_tracked_user($USER->id);
        if ($managerpreview && !has_capability('report/progress:view', \context_course::instance($course->id))) {
            return;
        }
        $tracked = $completion->get_user_activities_with_completion($USER->id);
        $total = count($tracked);
        if (!$total) {
            return;
        }

        $completed = $managerpreview ? 0 : $completion->count_modules_completed($USER->id, array_keys($tracked));
        $percent = (int) floor(100 * $completed / $total);
        $next = null;
        foreach ($completion->get_activities() as $cm) {
            if (!$managerpreview && isset($tracked[$cm->id]) && $cm->uservisible && $cm->url
                    && (int) $completion->get_data($cm, true, $USER->id)->completionstate === COMPLETION_INCOMPLETE) {
                $next = $cm;
                break;
            }
        }

        $label = html_writer::span('Progresso acadêmico', 'cetam-progress-label')
            . html_writer::span($managerpreview ? "{$total} atividades acompanhadas no curso"
                : format_string($course->fullname), 'cetam-progress-count');
        $meter = html_writer::tag('progress', $percent . '%', [
            'max' => 100, 'value' => $percent, 'aria-label' => 'Percentual de atividades concluídas',
        ]);
        $summary = html_writer::tag('summary', html_writer::span('', 'fa fa-graduation-cap cetam-progress-icon', ['aria-hidden' => 'true'])
            . html_writer::span($label, 'cetam-progress-copy')
            . ($managerpreview ? html_writer::span('Visão de gestão', 'cetam-progress-count')
                : html_writer::span($meter . html_writer::tag('strong', $percent . '%'), 'cetam-progress-meter')));
        $nextlink = $managerpreview
            ? html_writer::link(new \moodle_url('/report/progress/index.php', ['course' => $course->id]),
                'Abrir relatório de conclusão dos alunos')
            : ($next
            ? 'Próxima atividade disponível: ' . html_writer::link($next->url, format_string($next->name))
            : ($completed === $total ? 'Todas as atividades acompanhadas foram concluídas.'
                : 'Consulte as unidades para ver as atividades restantes.'));
        $detail = $nextlink;
        if (!$managerpreview) {
            $gradeitems = $DB->get_records_select('grade_items',
                'courseid = :courseid AND itemtype = :itemtype AND itemnumber = 0 AND gradetype > 0',
                ['courseid' => $course->id, 'itemtype' => 'mod'], '', 'id, itemmodule, iteminstance');
            $gradedinstances = [];
            foreach ($gradeitems as $item) {
                $gradedinstances[$item->itemmodule . ':' . $item->iteminstance] = true;
            }
            $graded = [];
            $modinfo = get_fast_modinfo($course);
            foreach (array_keys($tracked) as $cmid) {
                $cm = $modinfo->get_cm($cmid);
                if (isset($gradedinstances[$cm->modname . ':' . $cm->instance])) {
                    $graded[] = $cmid;
                }
            }
            $gradedcompleted = $graded ? $completion->count_modules_completed($USER->id, $graded) : 0;
            $breakdown = self::metric('Atividades com nota', $gradedcompleted . ' / ' . count($graded))
                . self::metric('Atividades sem nota', ($completed - $gradedcompleted) . ' / ' . ($total - count($graded)));
            $ring = html_writer::div(html_writer::tag('strong', $percent . '%'), 'cetam-progress-ring',
                ['style' => "--cetam-progress: {$percent}%", 'aria-hidden' => 'true']);
            $intro = html_writer::tag('h3', 'Olá, ' . s($USER->firstname) . '!')
                . html_writer::tag('p', "{$completed} de {$total} atividades concluídas")
                . html_writer::div($breakdown, 'cetam-progress-breakdown');
            $detail = html_writer::div(html_writer::div($intro) . $ring, 'cetam-progress-overview');

            $last = $DB->get_field('user_lastaccess', 'timeaccess', ['userid' => $USER->id, 'courseid' => $course->id]);
            $access = $DB->get_manager()->table_exists('logstore_standard_log') ? $DB->get_record_sql(
                'SELECT COUNT(*) AS visits, MIN(timecreated) AS firstaccess
                   FROM {logstore_standard_log}
                  WHERE courseid = :courseid AND userid = :userid AND eventname = :event AND anonymous = 0',
                ['courseid' => $course->id, 'userid' => $USER->id, 'event' => '\\core\\event\\course_viewed']
            ) : null;
            $metrics = self::metric('Primeiro acesso registrado', !empty($access->firstaccess)
                ? userdate($access->firstaccess, get_string('strftimedatetimeshort', 'langconfig')) : 'Sem registro')
                . self::metric('Último acesso', $last
                    ? userdate($last, get_string('strftimedatetimeshort', 'langconfig')) : 'Sem registro')
                . self::metric('Acessos registrados', !empty($access->visits) ? (string) $access->visits : 'Sem registro');
            $now = time();
            $end = (int) $course->enddate;
            $metrics .= self::metric('Prazo do curso', $end ? userdate($end, get_string('strftimedate', 'langconfig')) : 'Sem prazo definido')
                . self::metric('Situação', $completion->is_course_complete($USER->id) ? 'Curso concluído'
                    : ($end && $now > $end ? 'Prazo encerrado' : 'Em andamento'));
            $detail .= html_writer::div($metrics, 'cetam-progress-metrics') . html_writer::tag('p', $nextlink,
                ['class' => 'cetam-progress-next']);
        }
        $panel = html_writer::tag('details', $summary . html_writer::div($detail, 'cetam-progress-detail'
            . ($managerpreview ? '' : ' cetam-progress-student')),
            ['class' => 'cetam-course-progress']);
        $hook->add_html(html_writer::tag('template', $panel, ['id' => 'cetam-progress-template']));

        $PAGE->requires->js_init_code(<<<'JS'
            const source = document.getElementById('cetam-progress-template');
            const main = document.getElementById('region-main');
            if (source && main) {
                const content = main.querySelector('.course-content');
                if (content) {
                    content.before(source.content);
                } else {
                    main.prepend(source.content);
                }
                source.remove();
            }
            JS);
    }

    private static function metric(string $label, string $value): string {
        return html_writer::div(html_writer::tag('span', s($label)) . html_writer::tag('strong', s($value)),
            'cetam-progress-stat');
    }
}
