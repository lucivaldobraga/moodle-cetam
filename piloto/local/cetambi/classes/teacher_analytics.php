<?php
namespace local_cetambi;
defined('MOODLE_INTERNAL') || die();

final class teacher_analytics {
    private const KIND_LABELS = [
        'book' => 'Apostila PDF',
        'questions' => 'Caderno de questões PDF',
        'lesson' => 'Aula (página)',
        'practice' => 'Desafio prático',
        'quiz' => 'Questionário',
        'discussion' => 'Discussão (fórum)',
    ];

    private const STATUS_LABELS = [
        'pending' => 'Pendente',
        'approved' => 'Aprovada',
        'rejected' => 'Rejeitada',
        'changes' => 'Ajustes solicitados',
    ];

    public static function render(array $courses, int $period): string {
        global $DB;
        require_capability('local/cetambi:site', \context_system::instance());
        $since = $period ? time() - $period * DAYSECS : 0;
        $people = [];
        $members = [];
        $jobtotal = 0;
        $contenttotal = 0;
        $accesstotal = 0;

        foreach ($courses as $course) {
            foreach (get_enrolled_users(\context_course::instance($course->id), 'moodle/course:manageactivities', 0, 'u.id,u.firstname,u.lastname,u.lastaccess,u.lastlogin', 'u.lastname') as $u) {
                $people[$u->id] = $u;
                $members[$u->id][$course->id] = $course->fullname;
            }
        }
        foreach ($DB->get_records_select('local_cetambi_ai_jobs', 'timecreated>=?', [$since], '', 'id,userid,courseid') as $job) {
            if (!isset($courses[$job->courseid])) {
                continue;
            }
            if (!isset($people[$job->userid])) {
                $u = \core_user::get_user($job->userid);
                if (!$u || $u->deleted) {
                    continue;
                }
                $people[$u->id] = $u;
            }
            $members[$job->userid][$job->courseid] = $courses[$job->courseid]->fullname;
        }

        $table = new \html_table();
        $table->attributes['class'] = 'generaltable cetam-bi-data-table';
        $table->head = [
            'Docente',
            'Último login',
            'Último acesso à plataforma',
            'Acessos às turmas no período',
            'Turmas',
            'Aulas e atividades criadas',
            'Gerações de IA',
            'Materiais IA · pendentes / aprovados / rejeitados',
        ];

        foreach ($people as $u) {
            $ids = array_keys($members[$u->id] ?? []);
            if (!$ids) {
                continue;
            }
            [$in, $params] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED, 'course');
            $params += ['userid' => $u->id, 'since' => $since];
            $access = $DB->count_records_sql("SELECT COUNT(*) FROM {logstore_standard_log} WHERE userid=:userid AND courseid $in AND action='viewed' AND target='course' AND timecreated>=:since", $params);
            $created = $DB->count_records_sql("SELECT COUNT(*) FROM {logstore_standard_log} WHERE userid=:userid AND courseid $in AND action='created' AND target='course_module' AND timecreated>=:since", $params);
            $jobs = $DB->count_records_sql('SELECT COUNT(*) FROM {local_cetambi_ai_jobs} WHERE userid=:userid AND courseid ' . $in . ' AND timecreated>=:since', $params);
            $accesstotal += $access;
            $jobtotal += $jobs;
            $contenttotal += $created;

            $states = ['pending' => 0, 'approved' => 0, 'rejected' => 0];
            foreach ($DB->get_records_sql('SELECT status,COUNT(*) AS quantity FROM {local_cetambi_ai_items} WHERE userid=:userid AND courseid ' . $in . ' AND timecreated>=:since GROUP BY status', $params) as $s) {
                $key = $s->status === 'changes' ? 'pending' : $s->status;
                if (isset($states[$key])) {
                    $states[$key] += (int)$s->quantity;
                }
            }

            $table->data[] = [
                '<strong>' . s(fullname($u)) . '</strong>',
                !empty($u->lastlogin) ? userdate($u->lastlogin, '%d/%m/%Y %H:%M') : 'Sem registro',
                $u->lastaccess ? userdate($u->lastaccess, '%d/%m/%Y %H:%M') : 'Sem registro',
                number_format($access, 0, ',', '.'),
                implode('<br>', array_map('format_string', $members[$u->id] ?? [])),
                number_format($created, 0, ',', '.'),
                number_format($jobs, 0, ',', '.'),
                '<span class="cetam-bi-pill cetam-bi-pill--pending">' . $states['pending'] . ' pend.</span> '
                . '<span class="cetam-bi-pill cetam-bi-pill--approved">' . $states['approved'] . ' aprov.</span> '
                . '<span class="cetam-bi-pill cetam-bi-pill--rejected">' . $states['rejected'] . ' rej.</span>',
            ];
        }

        // Gather all AI items in selected courses and period for full quantity breakdown.
        $items = new \html_table();
        $items->attributes['class'] = 'generaltable cetam-bi-data-table';
        $items->head = ['Docente', 'Turma', 'Material', 'Tipo', 'Gerado em', 'Revisão', 'Revisado em'];
        $count = 0;
        $bykind = array_fill_keys(array_keys(self::KIND_LABELS), 0);
        $bystatus = ['approved' => 0, 'pending' => 0, 'changes' => 0, 'rejected' => 0];

        foreach ($DB->get_records_select('local_cetambi_ai_items', 'timecreated>=?', [$since], 'timecreated DESC', '*', 0, 500) as $r) {
            if (!isset($courses[$r->courseid])) {
                continue;
            }
            $u = \core_user::get_user($r->userid);
            $kindlabel = self::KIND_LABELS[$r->kind] ?? $r->kind;
            $statuslabel = self::STATUS_LABELS[$r->status] ?? $r->status;
            $bykind[$r->kind] = ($bykind[$r->kind] ?? 0) + 1;
            $bystatus[$r->status] = ($bystatus[$r->status] ?? 0) + 1;
            $items->data[] = [
                s($u ? fullname($u) : 'Conta removida'),
                format_string($courses[$r->courseid]->fullname),
                s($r->title),
                '<span class="cetam-bi-pill cetam-bi-pill--kind">' . s($kindlabel) . '</span>',
                userdate($r->timecreated, '%d/%m/%Y %H:%M'),
                '<span class="cetam-bi-pill cetam-bi-pill--' . s($r->status) . '">' . s($statuslabel) . '</span>',
                $r->reviewedat ? userdate($r->reviewedat, '%d/%m/%Y %H:%M') : '—',
            ];
            $count++;
        }

        $out = tabs::kpis([
            ['Docentes', count($people), 'Responsáveis nas turmas filtradas', ['icon' => 'fa-users']],
            ['Turmas', count($courses), 'Cursos no recorte selecionado', ['icon' => 'fa-book']],
            ['Acessos às turmas', $accesstotal, 'Visualizações docentes no período', ['icon' => 'fa-signal']],
            ['Aulas e atividades criadas', $contenttotal, 'Criadas pelos docentes no período', ['icon' => 'fa-plus-circle']],
            ['Gerações de IA', $jobtotal, 'Execuções completas no período', ['icon' => 'fa-magic']],
            ['Materiais gerados por IA', $count, $bystatus['approved'] . ' aprov. · ' . ($bystatus['pending'] + $bystatus['changes']) . ' pend. · ' . $bystatus['rejected'] . ' rej.', ['icon' => 'fa-file-text-o']],
        ]);

        // Visual breakdown by type and review state
        $bars = static function (array $rows, array $labels, int $max): string {
            $html = '<div class="cetam-bi-mini-bars">';
            foreach ($rows as $key => $qty) {
                $pct = $max ? round(100 * $qty / $max) : 0;
                $html .= '<div><div class="cetam-bi-mini-bar-head"><span>' . s($labels[$key] ?? $key) . '</span><strong>' . $qty . '</strong></div>'
                    . '<div class="cetam-bi-mini-bar-track"><span style="width:' . max($qty ? 4 : 0, $pct) . '%"></span></div></div>';
            }
            return $html . '</div>';
        };
        $out .= '<div class="cetam-bi-breakdown-grid">'
            . '<div class="cetam-bi-breakdown-card"><h3>Materiais de IA por tipo</h3>' . $bars($bykind, self::KIND_LABELS, max(1, $count)) . '</div>'
            . '<div class="cetam-bi-breakdown-card"><h3>Situação da revisão docente</h3>' . $bars($bystatus, self::STATUS_LABELS, max(1, $count)) . '</div>'
            . '</div>';

        $out .= '<section class="cetam-bi-section"><h2>Acompanhamento docente</h2>'
            . '<p class="cetam-bi-method">Acessos, aulas criadas, gerações e materiais consideram os cursos selecionados e o período escolhido. O último login e o último acesso referem-se à plataforma.</p>'
            . ($table->data ? \html_writer::div(\html_writer::table($table), 'cetam-bi-table-scroll') : '<p class="cetam-bi-empty">Nenhum docente encontrado no recorte selecionado.</p>')
            . '</section>';

        return $out . '<section class="cetam-bi-section"><h2>Registro detalhado de materiais gerados por IA</h2>'
            . ($count ? \html_writer::div(\html_writer::table($items), 'cetam-bi-table-scroll') : '<p class="cetam-bi-empty">Nenhum material gerado por IA no período selecionado.</p>')
            . '</section>';
    }
}
