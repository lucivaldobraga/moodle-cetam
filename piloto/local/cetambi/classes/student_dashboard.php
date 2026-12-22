<?php
namespace local_cetambi;
defined('MOODLE_INTERNAL') || die();

final class student_dashboard {
    public static function render(int $userid): string {
        global $PAGE, $DB;
        $PAGE->requires->css(assets::url('school-workflow.css'));
        $cards = '';
        $pending = [];

        if (guardians::children($userid)) {
            $cards .= '<article class="school-job school-course-card">'
                . '<div class="school-course-top"><span class="school-badge school-badge--pending">Perfil responsável</span></div>'
                . '<h3>Área do responsável</h3>'
                . '<p class="mb-2 text-body-secondary">Consulte o acompanhamento acadêmico, financeiro e documentos dos estudantes vinculados.</p>'
                . '<div class="school-course-links">'
                . \html_writer::link(new \moodle_url('/local/portal/responsaveis.php'), 'Consultar estudantes vinculados', ['class' => 'btn btn-primary'])
                . '</div></article>';
        }

        $courses = enrol_get_users_courses($userid, true, 'id,fullname,shortname,enablecompletion,startdate,enddate,visible', 'fullname');
        $hasdiary = $DB->get_manager()->table_exists('local_cetambi_diary');
        $now = time();

        foreach ($courses as $course) {
            if (!$course->visible) {
                continue;
            }
            $study = \local_cetamprogress\studies::for_course($course, $userid);
            $percent = (int)($study['percent'] ?? 0);
            $isgame = gamification::enabled((int)$course->id);
            $statusbadge = $percent >= 100 && $study['total'] > 0
                ? '<span class="school-badge school-badge--done">Concluída</span>'
                : '<span class="school-badge school-badge--pending">Em andamento</span>';
            $gamebadge = $isgame ? '<span class="school-badge school-badge--gamified">Sala gamificada</span>' : '';

            $diaryhtml = '';
            if ($hasdiary) {
                $planned = $DB->count_records_select('local_cetambi_diary', 'courseid=? AND state IN (?,?)', [$course->id, 'planned', 'done']);
                $done = $DB->count_records('local_cetambi_diary', ['courseid' => $course->id, 'state' => 'done']);
                $nextlesson = $DB->get_record_sql(
                    'SELECT title, plannedstart FROM {local_cetambi_diary} WHERE courseid=? AND state=? AND plannedstart>=? ORDER BY plannedstart ASC',
                    [$course->id, 'planned', $now - 3600],
                    IGNORE_MULTIPLE
                );
                if ($planned || $done) {
                    $diaryhtml = '<div class="school-course-diary-meta">'
                        . '<span><strong>Cronograma:</strong> ' . $planned . ' aula(s)</span>'
                        . '<span><strong>Diário:</strong> ' . $done . ' realizada(s)</span>'
                        . ($nextlesson ? '<span><strong>Próxima:</strong> ' . s($nextlesson->title) . ' (' . userdate($nextlesson->plannedstart, '%d/%m %H:%M') . ')</span>' : '')
                        . '</div>';
                }
            }

            $cards .= '<article class="school-job school-course-card">'
                . '<div class="school-course-top">' . $statusbadge . $gamebadge . '</div>'
                . '<h3>' . format_string($course->fullname) . '</h3>'
                . '<div class="school-course-progress">'
                . '<div class="school-course-progress-meta"><span>' . $study['done'] . ' de ' . $study['total'] . ' atividades concluídas</span><strong>' . $percent . '%</strong></div>'
                . '<progress max="100" value="' . $percent . '" aria-label="Progresso da disciplina"></progress>'
                . '</div>'
                . $diaryhtml
                . '<div class="school-course-links">'
                . \html_writer::link(lesson_classroom::url($course->id), 'Acessar disciplina', ['class' => 'btn btn-primary'])
                . \html_writer::link(new \moodle_url('/local/portal/diario.php', ['id' => $course->id]), 'Cronograma e diário', ['class' => 'btn btn-outline-primary'])
                . \html_writer::link(new \moodle_url('/calendar/view.php', ['view' => 'month', 'course' => $course->id]), 'Calendário', ['class' => 'btn btn-outline-primary'])
                . '</div></article>';

            foreach ($study['groups'] as $groupkey => $items) {
                foreach ($items as $item) {
                    $item['course'] = $course->fullname;
                    $item['urgency'] = $groupkey;
                    $pending[] = $item;
                }
            }
        }

        if (!$cards) {
            return '';
        }

        usort($pending, static fn($a, $b) => ($a['deadline'] ?: PHP_INT_MAX) <=> ($b['deadline'] ?: PHP_INT_MAX));
        $urgencylabels = [
            'overdue' => ['Prazo encerrado', 'school-badge--overdue'],
            'upcoming' => ['Próximo do prazo', 'school-badge--changes'],
            'pending' => ['Pendente', 'school-badge--pending'],
        ];
        $list = '';
        foreach (array_slice($pending, 0, 10) as $item) {
            [$ulabel, $uclass] = $urgencylabels[$item['urgency'] ?? 'pending'] ?? $urgencylabels['pending'];
            $deadlinetext = $item['deadline']
                ? 'Prazo: ' . userdate($item['deadline'], '%d/%m/%Y %H:%M')
                : 'Sem prazo definido';
            $list .= '<li>'
                . '<div class="school-pending-info">'
                . \html_writer::link($item['url'], format_string($item['name']))
                . '<small>' . format_string($item['course']) . ' · ' . s($item['type'] ?? 'Atividade') . ' · ' . s($deadlinetext) . '</small>'
                . '</div>'
                . '<div class="school-pending-right">'
                . '<span class="school-badge ' . $uclass . '">' . s($ulabel) . '</span>'
                . \html_writer::link($item['url'], 'Abrir', ['class' => 'btn btn-sm btn-outline-primary'])
                . '</div></li>';
        }

        $pendingcount = count($pending);
        return '<section class="school-dashboard">'
            . '<div>'
            . '<div class="school-section-head"><h2>Minhas disciplinas</h2><span>Quadro de disciplinas, andamento, cronograma e diário de aula</span></div>'
            . '<div class="school-course-grid">' . $cards . '</div>'
            . '</div>'
            . '<section class="school-job">'
            . '<div class="school-section-head"><h2>Atividades pendentes</h2><span>' . ($pendingcount ? $pendingcount . ' atividade(s) para concluir' : 'Tudo em dia') . '</span></div>'
            . ($list ? '<ul class="school-pending">' . $list . '</ul>' : '<p class="mb-0 text-body-secondary">Nenhuma atividade pendente no momento.</p>')
            . '</section></section>';
    }
}
