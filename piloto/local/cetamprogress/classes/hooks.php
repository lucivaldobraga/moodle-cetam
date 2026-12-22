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
        if(class_exists(\local_cetambi\guardians::class)&&\local_cetambi\guardians::children()&&!enrol_get_users_courses($GLOBALS['USER']->id,true)&&!\local_cetambi\sector_access::available()){
            $nodes=[];foreach($navigation->children as $node)$nodes[]=$node;foreach($nodes as $node)$node->remove();$navigation->add('Área do responsável',new \moodle_url('/local/portal/responsaveis.php'),\navigation_node::TYPE_CUSTOM,null,'portal-guardian');return;
        }

        if (class_exists(\local_cetambi\sector_access::class)) {
            $areas=\local_cetambi\sector_access::available();
            $active=\local_cetambi\sector_access::active();
            if ($areas && ($active || !\local_cetambi\sector_access::all_tickets())) {
                $nodes=[];foreach($navigation->children as $node){$nodes[]=$node;}foreach($nodes as $node){$node->remove();}
                foreach($areas as $key=>$meta){$navigation->add($meta[0],new \moodle_url('/acesso/'.$key),\navigation_node::TYPE_CUSTOM,null,'portal-sector-'.$key);}
                if(has_capability('local/cetambi:site',\context_system::instance())){$navigation->add('Indicadores',new \moodle_url('/local/portal/dashboard.php'),\navigation_node::TYPE_CUSTOM,null,'portal-indicators');}
                if($active==='administrativo' && has_capability('moodle/site:config',\context_system::instance())){$navigation->add('Administração do site',new \moodle_url('/admin/search.php'),\navigation_node::TYPE_CUSTOM,null,'portal-administration');}
                return;
            }
        }
        if ($home = $navigation->get('home')) {
            $home->remove();
        }
        $admin = $navigation->get('siteadminnode');
        if ($admin) {
            $admin->remove();
        }
        $navigation->add('Meus certificados', new \moodle_url('/local/certificados.php'),
            \navigation_node::TYPE_CUSTOM, null, 'cetamcertificates');
        if (class_exists(\local_cetambi\report::class) && \local_cetambi\report::allowed_courses()) {
            $navigation->add('BI Acadêmico', new \moodle_url('/local/portal/dashboard.php'),
                \navigation_node::TYPE_CUSTOM, null, 'cetambi');
        }
        if ($admin) {
            $navigation->add_node($admin);
        }
        $manage=class_exists(\local_cetambi\sector_access::class) && \local_cetambi\sector_access::can_manage();
        $navigation->add('Atendimento',new \moodle_url($manage?'/local/portal/chamados.php':'/local/suporte.php'),\navigation_node::TYPE_CUSTOM,null,'cetamsupport');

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

        $coursecontext=\context_course::instance($course->id);
        $canreport=has_capability('report/progress:view',$coursecontext);
        $reportuserid=(int)$USER->id;
        $reportuser=$USER;
        if ($course->format==='portal' && !optional_param('manage',0,PARAM_BOOL)) {
            self::lesson_progress($hook,$course,$completion);
            return;
        }
        $managerpreview = !$completion->is_tracked_user($reportuserid) && !engagement::has_completion((int)$course->id,$reportuserid);
        if ($managerpreview && !has_capability('report/progress:view', \context_course::instance($course->id))) {
            return;
        }
        $tracked = $completion->get_user_activities_with_completion($reportuserid);
        $total = count($tracked);
        if (!$total) {
            return;
        }

        $completed = $managerpreview ? 0 : $completion->count_modules_completed($reportuserid, array_keys($tracked));
        $percent = (int) floor(100 * $completed / $total);
        $next = null;
        foreach ($completion->get_activities() as $cm) {
            if (!$managerpreview && isset($tracked[$cm->id]) && $cm->uservisible && $cm->url
                    && (int) $completion->get_data($cm, true, $reportuserid)->completionstate === COMPLETION_INCOMPLETE) {
                $next = $cm;
                break;
            }
        }

        $label = html_writer::span('Progresso acadêmico', 'cetam-progress-label')
            . html_writer::span(format_string($course->fullname), 'cetam-progress-count');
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
        $selector='';
        $detail = $selector.html_writer::tag('p',$nextlink);
        if (!$managerpreview) {
            $gradeitems = $DB->get_records_select('grade_items',
                'courseid = :courseid AND itemtype = :itemtype AND itemnumber = 0 AND gradetype > 0',
                ['courseid' => $course->id, 'itemtype' => 'mod'], '', 'id, itemmodule, iteminstance');
            $gradedinstances = [];
            foreach ($gradeitems as $item) {
                $gradedinstances[$item->itemmodule . ':' . $item->iteminstance] = true;
            }
            $graded = [];
            $modinfo = get_fast_modinfo($course,$reportuserid);
            foreach (array_keys($tracked) as $cmid) {
                $cm = $modinfo->get_cm($cmid);
                if (isset($gradedinstances[$cm->modname . ':' . $cm->instance])) {
                    $graded[] = $cmid;
                }
            }
            $gradedcompleted = $graded ? $completion->count_modules_completed($reportuserid, $graded) : 0;
            $breakdown = self::metric('Atividades com nota', $gradedcompleted . ' / ' . count($graded))
                . self::metric('Atividades sem nota', ($completed - $gradedcompleted) . ' / ' . ($total - count($graded)));
            $ring = html_writer::div(html_writer::tag('strong', $percent . '%'), 'cetam-progress-ring',
                ['style' => "--cetam-progress: {$percent}%", 'aria-hidden' => 'true']);
            $intro = html_writer::tag('h3', 'Olá, ' . s($reportuser->firstname) . '!')
                . html_writer::tag('p', "{$completed} de {$total} atividades concluídas")
                . html_writer::div($breakdown, 'cetam-progress-breakdown');
            $detail = $selector.html_writer::div(html_writer::div($intro) . $ring, 'cetam-progress-overview');

            $last = $DB->get_field('user_lastaccess', 'timeaccess', ['userid' => $reportuserid, 'courseid' => $course->id]);
            $access = $DB->get_manager()->table_exists('logstore_standard_log') ? $DB->get_record_sql(
                'SELECT COUNT(*) AS visits, MIN(timecreated) AS firstaccess
                   FROM {logstore_standard_log}
                  WHERE courseid = :courseid AND userid = :userid AND eventname = :event AND anonymous = 0',
                ['courseid' => $course->id, 'userid' => $reportuserid, 'event' => '\\core\\event\\course_viewed']
            ) : null;
            $metrics = self::metric('Primeiro acesso registrado', !empty($access->firstaccess)
                ? userdate($access->firstaccess, get_string('strftimedatetimeshort', 'langconfig')) : 'Sem registro')
                . self::metric('Último acesso', $last
                    ? userdate($last, get_string('strftimedatetimeshort', 'langconfig')) : 'Sem registro')
                . self::metric('Acessos registrados', !empty($access->visits) ? (string) $access->visits : 'Sem registro');
            $now = time();
            $end = (int) $course->enddate;
            $time=engagement::time((int)$course->id,(int)$reportuserid);
            $metrics .= self::metric('Tempo dedicado (estimado)',engagement::duration($time['seconds']))
                .self::metric('Dedicação média (estimada)',engagement::duration($time['sessions']?(int)round($time['seconds']/$time['sessions']):0))
                .self::metric('Tempo restante', $end ? max(0,(int)ceil(($end-$now)/DAYSECS)).' dias' : 'Sem prazo definido')
                . self::metric('Situação', $completion->is_course_complete($reportuserid) ? 'Curso concluído'
                    : ($end && $now > $end ? 'Prazo encerrado' : 'Em andamento'));
            $detail .= html_writer::div($metrics, 'cetam-progress-metrics') . html_writer::tag('p', $nextlink,
                ['class' => 'cetam-progress-next']);
        }
        $panel = html_writer::tag('details', $summary . html_writer::div($detail, 'cetam-progress-detail'
            . ' cetam-progress-student'),
            ['class' => 'cetam-course-progress','open'=>$reportuserid!=$USER->id?true:null]);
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

    private static function lesson_progress($hook,\stdClass $course,\completion_info $completion): void {
        global $USER,$DB,$PAGE;
        if(\local_cetambi\gamification::enabled($course->id)&&!optional_param('lesson',0,PARAM_INT))return;
        $manifest=\local_cetambi\lesson_classroom::manifest($course->id);
        $lessons=\local_cetambi\lesson_classroom::lessons($course,$manifest);
        if(!$lessons)return;
        $first=\local_cetambi\lesson_classroom::first($course,$lessons);
        $id=optional_param('lesson',$first,PARAM_INT);$ids=array_column($lessons,'cmid');if(!in_array($id,$ids))return;
        $cm=get_fast_modinfo($course)->get_cm($id);if(!$cm->uservisible)return;
        $state=$cm->completion?(int)$completion->get_data($cm,true,$USER->id)->completionstate:0;
        $access=$DB->get_record_sql('SELECT COUNT(*) AS visits,MIN(timecreated) AS firstaccess,MAX(timecreated) AS lastaccess FROM {local_cetambi_lesson_use} WHERE courseid=? AND cmid=? AND userid=?',[$course->id,$id,$USER->id]);
        $seconds=(int)$DB->get_field_sql('SELECT COALESCE(SUM(activeseconds),0) FROM {local_cetambi_lesson_use} WHERE courseid=? AND cmid=? AND userid=?',[$course->id,$id,$USER->id]);
        $metrics=self::metric('Primeiro acesso registrado',!empty($access->firstaccess)?userdate($access->firstaccess,'%d/%m/%Y %H:%M'):'Sem registro')
            .self::metric('Último acesso',!empty($access->lastaccess)?userdate($access->lastaccess,'%d/%m/%Y %H:%M'):'Sem registro')
            .self::metric('Acessos a esta aula',(string)($access->visits??0))
            .self::metric('Tempo ativo nesta aula (estimado)',engagement::duration($seconds));
        $panel=html_writer::div(html_writer::div($metrics,'cetam-progress-metrics'),'cetam-lesson-metrics-wrap');
        $hook->add_html(html_writer::tag('template',$panel,['id'=>'cetam-progress-template']));
        $PAGE->requires->js_init_code("const s=document.getElementById('cetam-progress-template'),slot=document.getElementById('ld-progress-slot');if(s&&slot){slot.replaceChildren(s.content);const btn=document.querySelector('[data-ld-tab=\"progress\"]');if(btn)btn.hidden=false;s.remove();}");
    }

    private static function metric(string $label, string $value): string {
        return html_writer::div(html_writer::tag('span', s($label)) . html_writer::tag('strong', s($value)),
            'cetam-progress-stat');
    }
}
