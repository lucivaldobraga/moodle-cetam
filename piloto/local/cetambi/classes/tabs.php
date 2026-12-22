<?php
namespace local_cetambi;
defined('MOODLE_INTERNAL') || die();
use html_writer as html;
use moodle_url;

final class tabs {
    public const LABELS = ['general' => 'Geral', 'accesses' => 'Acessos', 'engagement' => 'Engajamento',
        'courses' => 'Cursos', 'security' => 'Segurança', 'passwords' => 'Recuperação de senhas', 'devices' => 'Dispositivos', 'operations'=>'Atendimento e serviços','teachers'=>'Docentes e IA'];
    public const PRIVATE = ['security', 'passwords', 'devices','operations','teachers'];
    public const STATUS = ['all' => 'Todos os status', 'active' => 'Ativos', 'future' => 'Não iniciados',
        'ended' => 'Encerrados', 'hidden' => 'Ocultos'];

    public static function navigation(string $tab, array $params, bool $site): string {
        $icons = ['general' => 'fa-home', 'accesses' => 'fa-users', 'engagement' => 'fa-line-chart',
            'courses' => 'fa-graduation-cap', 'security' => 'fa-shield', 'passwords' => 'fa-key', 'devices' => 'fa-mobile', 'operations'=>'fa-inbox','teachers'=>'fa-graduation-cap'];
        $out = html::start_tag('nav', ['class' => 'cetam-bi-tabs', 'aria-label' => 'Áreas do BI Acadêmico']);
        foreach (self::LABELS as $key => $label) {
            if (!$site && in_array($key, self::PRIVATE, true)) {
                continue;
            }
            $linkparams = array_replace($params, ['tab' => $key, 'page' => 0]);
            if (in_array($key, self::PRIVATE, true)) {
                $linkparams = ['tab' => $key, 'period' => $params['period']];
            }
            $attrs = ['class' => $key === $tab ? 'active' : ''];
            if ($key === $tab) {
                $attrs['aria-current'] = 'page';
            }
            $out .= html::link(new moodle_url('/local/portal/dashboard.php', $linkparams),
                html::span('', 'fa ' . $icons[$key], ['aria-hidden' => 'true']) . s($label), $attrs);
        }
        return $out . html::end_tag('nav');
    }

    public static function kpis(array $items): string {
        $out = html::start_div('cetam-bi-kpis');
        foreach ($items as $index => $item) {
            [$label, $value, $note] = $item;
            $meta = $item[3] ?? [];
            $icon = $meta['icon'] ?? self::kpi_icon($label);
            $value = is_int($value) ? number_format($value, 0, ',', '.') : (string) $value;
            $content = html::div(html::span('', 'fa ' . $icon . ' cetam-bi-kpi-icon', ['aria-hidden' => 'true'])
                . html::tag('span', s($label)), 'cetam-bi-kpi-heading');
            $content .= html::tag('strong', s($value), ['class' => 'cetam-bi-kpi-value']);
            $content .= html::tag('small', s($note), ['class' => 'cetam-bi-kpi-note']);
            if (isset($meta['series'])) {
                $content .= html::div(html::tag('small', s($meta['caption']))
                    . self::sparkline($meta['series']), 'cetam-bi-kpi-history');
            }
            $out .= html::div($content, 'cetam-bi-kpi cetam-bi-kpi-tone-' . ($index % 4));
        }
        return $out . html::end_div();
    }

    private static function kpi_icon(string $label): string {
        $label = \core_text::strtolower($label);
        return match (true) {
            str_contains($label, 'tempo') => 'fa-clock-o',
            str_contains($label, 'online') => 'fa-signal',
            str_contains($label, 'curso') => 'fa-book',
            str_contains($label, 'usuário'), str_contains($label, 'inscrito') => 'fa-users',
            str_contains($label, 'risco'), str_contains($label, 'crítico') => 'fa-exclamation-circle',
            str_contains($label, 'conclus'), str_contains($label, 'normal') => 'fa-check-circle-o',
            str_contains($label, 'token') => 'fa-key',
            str_contains($label, 'enviad') => 'fa-paper-plane-o',
            default => 'fa-bar-chart',
        };
    }

    private static function sparkline(array $values): string {
        static $sequence = 0;
        $known = array_values(array_filter($values, static fn($v) => $v !== null));
        if (!$known) { return html::div('Sem histórico disponível', 'cetam-bi-sparkline-empty'); }
        $maximum = max(1, max($known));
        $count = count($values);
        $line = '';
        $area = '';
        $segment = [];
        $points = '';
        foreach ($values as $index => $value) {
            if ($value === null) {
                if ($segment) {
                    $area .= self::sparkline_area($segment);
                    $segment = [];
                }
                continue;
            }
            $x = round(3 + 234 * $index / max(1, $count - 1), 2);
            $y = round(39 - 33 * max(0, (float) $value) / $maximum, 2);
            $line .= ($segment ? ' L ' : ' M ') . $x . ',' . $y;
            $segment[] = [$x, $y];
            $points .= '<circle cx="' . $x . '" cy="' . $y . '" r="1.5" />';
        }
        if ($segment) { $area .= self::sparkline_area($segment); }
        $id = 'cetam-spark-' . ++$sequence;
        return '<svg class="cetam-bi-sparkline" viewBox="0 0 240 46" preserveAspectRatio="none" aria-hidden="true">'
            . '<defs><linearGradient id="' . $id . '" x1="0" y1="0" x2="0" y2="1">'
            . '<stop offset="0%" stop-color="currentColor" stop-opacity=".2" />'
            . '<stop offset="100%" stop-color="currentColor" stop-opacity=".02" /></linearGradient></defs>'
            . '<path d="' . $area . '" fill="url(#' . $id . ')" />'
            . '<path d="' . $line . '" fill="none" stroke="currentColor" stroke-width="1.6" vector-effect="non-scaling-stroke" />'
            . '<g fill="currentColor">' . $points . '</g></svg>';
    }

    private static function sparkline_area(array $segment): string {
        $path = ' M ' . $segment[0][0] . ',44';
        foreach ($segment as [$x, $y]) { $path .= ' L ' . $x . ',' . $y; }
        return $path . ' L ' . $segment[count($segment) - 1][0] . ',44 Z';
    }

    public static function chart(string $title, array $data, string $type = 'bar', string $seriesname = 'Registros'): string {
        global $OUTPUT;
        [$labels, $values] = $data;
        $chart = match ($type) {'line' => new \core\chart_line(), 'pie' => new \core\chart_pie(), default => new \core\chart_bar()};
        $series = new \core\chart_series($seriesname, array_values($values));
        $series->set_colors($type === 'pie'
            ? ['#294d94', '#16a085', '#ecaa32', '#7b6bc5', '#d65c72', '#6986a8', '#47a7bc'] : ['#294d94']);
        $chart->add_series($series);
        $chart->set_labels(array_map('strval', array_values($labels)));
        $note = array_sum($values) === 0 ? html::tag('p', 'Nenhum registro encontrado neste recorte.', ['class' => 'cetam-bi-empty']) : '';
        return html::div(html::tag('h2', s($title)) . $note . $OUTPUT->render($chart), 'cetam-bi-chart');
    }

    public static function table(array $head, array $rows, string $label): string {
        $table = new \html_table();
        $table->head = $head;
        $table->data = $rows ?: [[new \html_table_cell('Nenhum registro encontrado.')]];
        if (!$rows) {
            $table->data[0][0]->colspan = count($head);
        }
        $table->attributes['class'] = 'generaltable cetam-bi-data-table';
        return html::div(html::table($table), 'cetam-bi-table-scroll', ['tabindex' => 0, 'aria-label' => $label]);
    }

    public static function render(string $tab, array $courses, array $summaries, array $total, array $params): string {
        return match ($tab) {
            'general' => self::general($courses, $total, $params),
            'engagement' => self::engagement($courses, $total, $params),
            'courses' => self::courses($courses, $summaries, $total, $params),
            'teachers' => teacher_analytics::render($courses,(int)$params['period']),
            'operations' => operations::render((int)$params['period']),
            'security' => self::security(), 'passwords' => self::passwords(), 'devices' => self::devices($params['period']),
            default => '',
        };
    }

    private static function general(array $courses, array $total, array $params): string {
        global $DB;
        $sitewide = !$params['course'] && !$params['category'] && has_capability('local/cetambi:site', \context_system::instance());
        if ($sitewide) {
            $users = $DB->count_records_select('user', 'deleted = 0 AND suspended = 0 AND id <> ?', [guest_user()->id]);
        } else {
            $ids = [];
            foreach ($courses as $course) {
                foreach (report::rows($course, ['period' => $params['period'], 'inactive' => $params['inactive'], 'enrolment' => $params['enrolment']]) as $row) {
                    $ids[$row->id] = true;
                }
            }
            $users = count($ids);
        }
        $active = count(array_filter($courses, fn($c) => analytics::status($c) === 'active'));
        $mean = analytics::mean_time($courses, $params['period']);
        $history = analytics::kpi_history($courses, $sitewide ? null : array_keys($ids));
        $out = self::kpis([
            ['Usuários inscritos', $users, $sitewide ? 'Contas ativas da plataforma' : 'Estudantes nos cursos selecionados',
                ['icon' => 'fa-users', 'series' => $history['registrations'], 'caption' => 'Cadastros por dia · 30 dias']],
            ['Cursos ativos', $active, 'Dentro do período de oferta',
                ['icon' => 'fa-book', 'series' => $history['courses'], 'caption' => 'Novos cursos por dia · 30 dias']],
            ['Tempo médio estimado', $mean === null ? 'Sem dados' : number_format($mean, 1, ',', '.') . ' min', 'Estimativa por sessão de estudo',
                ['icon' => 'fa-clock-o', 'series' => $history['study'], 'caption' => 'Média diária de minutos · 30 dias']],
            ['Usuários online', analytics::online($courses, 5, $sitewide), 'Ativos nos últimos 5 minutos',
                ['icon' => 'fa-signal', 'series' => $history['activity'], 'caption' => 'Usuários ativos por hora · 24h']],
        ]);
        $out .= html::start_div('cetam-bi-chart-grid');
        $out .= self::chart('Atividade por hora · últimas 24 horas', analytics::timeline($courses, 'hour', 24));
        $rows = [];
        foreach ([15, 30, 60, 120] as $minutes) {
            $rows[] = ["Últimos $minutes minutos", analytics::online($courses, $minutes, $sitewide)];
        }
        $out .= html::div(html::tag('h2', 'Usuários com atividade recente') . self::table(['Janela', 'Usuários distintos'], $rows, 'Atividade recente'), 'cetam-bi-chart');
        $out .= html::end_div();

        // Funil visual de percurso acadêmico
        $tot = max(1, (int) $total['total']);
        $participated = max(0, (int) $total['accessed'] - (int) $total['access_no_activity']);
        $certified = max(0, (int) $total['completed'] - (int) $total['completed_no_certificate']);
        $funnelSteps = [
            ['Matrículas ativas no recorte', (int) $total['total'], 100, '#1e4b8f'],
            ['Acessaram a plataforma', (int) $total['accessed'], round(100 * $total['accessed'] / $tot, 1), '#2962b8'],
            ['Realizaram atividades avaliativas', $participated, round(100 * $participated / $tot, 1), '#17657b'],
            ['Concluíram o curso', (int) $total['completed'], round(100 * $total['completed'] / $tot, 1), '#126e5b'],
            ['Certificado emitido', $certified, round(100 * $certified / $tot, 1), '#20835e'],
        ];
        $funnelHtml = html::tag('h2', 'Funil de percurso e certificação dos estudantes');
        $funnelHtml .= html::start_div('cetam-bi-funnel');
        foreach ($funnelSteps as [$flabel, $fcount, $fpct, $fcolor]) {
            $pct = $total['total'] ? $fpct : 0;
            $funnelHtml .= html::div(
                html::div(
                    html::tag('span', s($flabel), ['class' => 'fw-semibold'])
                    . html::tag('strong', number_format($fcount, 0, ',', '.') . ' (' . number_format((float) $pct, 1, ',', '.') . '%)'),
                    'cetam-bi-funnel-meta'
                )
                . html::div(
                    html::tag('span', '', ['style' => 'width:' . min(100, max(2, (float) $pct)) . '%;background:' . $fcolor]),
                    'cetam-bi-funnel-track'
                ),
                'cetam-bi-funnel-row'
            );
        }
        $funnelHtml .= html::end_div();
        $out .= html::div($funnelHtml, 'cetam-bi-chart');

        return $out . html::tag('p', 'Atividade por hora conta eventos web nos cursos selecionados. Tempo médio é uma estimativa: '
            . 'intervalos de até 20 minutos entre eventos formam uma sessão; intervalos maiores iniciam outra. '
            . 'Não mede atenção nem tempo exato assistindo a vídeos. O período escolhido limita essa estimativa.', ['class' => 'cetam-bi-method']);
    }

    private static function engagement(array $courses, array $total, array $params): string {
        $ranking = analytics::rankings($courses, $params['period']);
        $top = $ranking ? reset($ranking) : null;
        $out = self::kpis([
            ['Curso mais acessado', $top ? $courses[$top->courseid]->shortname : 'Sem acessos', 'Aberturas da página do curso no período selecionado'],
            ['Acessos ao curso líder', $top->visits ?? 0, ($top->users ?? 0) . ' usuários distintos'],
            ['Risco de desistência', $total['inactive'], 'Matrículas sem conclusão e sem acesso há ' . $params['inactive'] . ' dias'],
            ['Adesão aos cursos', $total['total'] ? round(100 * $total['accessed'] / $total['total'], 1) . '%' : 'Sem matrículas', 'Matrículas com ao menos um acesso registrado'],
        ]);
        $out .= self::chart('Acessos por mês · últimos 12 meses', analytics::timeline($courses, 'month', 12, '\\core\\event\\course_viewed'), 'line', 'Aberturas de curso');
        $out .= html::tag('p', 'O gráfico mensal mostra uma janela fixa de 12 meses. Os KPIs e a classificação abaixo usam o período escolhido. '
            . 'Risco de desistência é um sinal para acompanhamento, não uma previsão nem confirmação de evasão.', ['class' => 'cetam-bi-method']);
        $out .= html::link(new moodle_url('/local/portal/dashboard.php', array_replace($params, ['tab' => 'accesses', 'group' => 'inactive'])),
            'Ver estudantes que precisam de acompanhamento', ['class' => 'btn btn-primary']);
        $rows = [];
        foreach (array_slice($ranking, 0, 10) as $r) {
            $rows[] = [s($courses[$r->courseid]->fullname), (int) $r->visits, (int) $r->users];
        }
        return $out . html::div(html::tag('h2', 'Cursos mais acessados')
            . self::table(['Curso', 'Acessos', 'Usuários distintos'], $rows, 'Ranking de cursos'), 'cetam-bi-section');
    }

    private static function courses(array $courses, array $summaries, array $total, array $params): string {
        global $DB;
        $ranking = analytics::rankings($courses, $params['period']);
        $mostaccess = $ranking ? reset($ranking) : null;
        $mostenrolled = $summaries;
        usort($mostenrolled, fn($a, $b) => $b['total'] <=> $a['total']);
        $leader = reset($mostenrolled);
        $out = self::kpis([
            ['Total de cursos', count($courses), 'No recorte selecionado'],
            ['Cursos ativos', count(array_filter($courses, fn($c) => analytics::status($c) === 'active')), 'Visíveis e dentro das datas de oferta'],
            ['Taxa de conclusão', $total['total'] ? round(100 * $total['completed'] / $total['total'], 1) . '%' : 'Sem matrículas', 'Conclusões oficiais por matrícula'],
            ['Curso mais acessado', $mostaccess ? $courses[$mostaccess->courseid]->shortname : 'Sem acessos', ($mostaccess->visits ?? 0) . ' acessos no período'],
            ['Curso com mais inscritos', $leader && $leader['total'] ? $leader['course']->shortname : 'Sem matrículas', ($leader['total'] ?? 0) . ' matrículas de estudantes'],
        ]);
        $categories = $DB->get_records('course_categories', [], '', 'id,name');
        $counts = [];
        foreach ($courses as $course) {
            $name = $categories[$course->category]->name ?? 'Sem categoria';
            $counts[$name] = ($counts[$name] ?? 0) + 1;
        }
        $out .= self::chart('Cursos por categoria', [array_keys($counts), array_values($counts)]);
        $rows = [];
        $page = max(0, optional_param('page', 0, PARAM_INT));
        foreach (array_slice($summaries, $page * 25, 25) as $summary) {
            $course = $summary['course'];
            $context = \context_course::instance($course->id);
            $actions = html::link(new moodle_url('/local/portal/dashboard.php', ['tab' => 'accesses', 'course' => $course->id]), 'Relatório do curso', ['class' => 'btn btn-sm btn-outline-primary'])
                . html::link(new moodle_url('/local/portal/presenca-aula.php', ['id' => $course->id]), 'Lista de presença', ['class' => 'btn btn-sm btn-outline-primary'])
                . html::link(new moodle_url('/course/view.php', ['id' => $course->id]), 'Visualizar o curso', ['class' => 'btn btn-sm btn-outline-primary']);
            if (has_capability('moodle/course:update', $context)) {
                $actions .= html::link(new moodle_url('/course/edit.php', ['id' => $course->id]), 'Configurações do curso', ['class' => 'btn btn-sm btn-outline-primary']);
            }
            $rows[] = [format_string($course->fullname, true, ['context' => $context]), s($course->shortname), $summary['total'],
                self::STATUS[analytics::status($course)], $course->startdate ? userdate($course->startdate, '%d/%m/%Y') : 'Sem data',
                $course->enddate ? userdate($course->enddate, '%d/%m/%Y') : 'Sem término', html::div($actions, 'cetam-bi-row-actions')];
        }
        global $OUTPUT;
        return $out . html::div(html::tag('h2', 'Catálogo de cursos')
            . self::table(['Curso', 'Nome breve', 'Inscritos', 'Status', 'Início', 'Término', 'Ações'], $rows, 'Catálogo de cursos')
            . $OUTPUT->paging_bar(count($summaries), $page, 25, new moodle_url('/local/portal/dashboard.php', $params)), 'cetam-bi-section');
    }

    private static function security(): string {
        global $DB, $CFG;
        $counts = ['critical' => 0, 'warning' => 0, 'ok' => 0, 'info' => 0];
        $cards = '';
        foreach (\core\check\manager::get_checks('security') as $check) {
            // Local demonstration has no publicly reachable origin for the HTTP path probe.
            if ($check instanceof \core\check\environment\publicpaths && str_contains($CFG->wwwroot, 'localhost')) {
                $result = new \core\check\result('unknown', 'A verificação dos caminhos públicos requer uma origem HTTP acessível ao servidor.');
            } else {
                $result = $check->get_result();
            }
            $status = $result->get_status();
            $group = match ($status) {'critical', 'error' => 'critical', 'warning' => 'warning', 'ok' => 'ok', default => 'info'};
            $counts[$group]++;
            $label = ['critical' => 'Crítico', 'warning' => 'Moderado', 'ok' => 'Normal', 'info' => 'Informação / não verificado'][$group];
            $cards .= html::div(html::span($label, 'cetam-bi-audit-status ' . $group)
                . html::tag('h3', s($check->get_name())) . html::tag('p', clean_text($result->get_summary()))
                . html::tag('details', html::tag('summary', 'Detalhes') . clean_text($result->get_details())), 'cetam-bi-audit-card');
        }
        $out = self::kpis([['Crítico', $counts['critical'], 'Checagens que exigem atenção'],
            ['Moderado', $counts['warning'], 'Configurações a revisar'], ['Normal', $counts['ok'], 'Checagens sem alertas'],
            ['Informação', $counts['info'], 'Inclui checagens não verificadas']]);
        $out .= html::tag('p', 'Auditoria baseada nas checagens nativas do Moodle. Um resultado normal não garante ausência de vulnerabilidades. '
            . 'Verificações não realizadas são identificadas, sem gerar uma pontuação artificial de segurança.', ['class' => 'cetam-bi-method']);
        $out .= html::div($cards, 'cetam-bi-audit-grid');
        if ($DB->get_manager()->table_exists('logstore_standard_log')) {
            $event = '\\core\\event\\user_login_failed';
            $out .= self::chart('Falhas de login · últimos 30 dias', analytics::audit_series('logstore_standard_log', 30,
                'eventname = :event', ['event' => $event]), 'line', 'Falhas de login');
            $rows = $DB->get_records_sql('SELECT MIN(id) AS id, userid, other, COUNT(*) AS failures, MAX(timecreated) AS lastfailure
                FROM {logstore_standard_log} WHERE eventname = :event AND timecreated >= :since
                GROUP BY userid, other ORDER BY failures DESC', ['event' => $event, 'since' => time() - 30 * DAYSECS]);
            $rank = [];
            foreach ($rows as $row) {
                $other = json_decode($row->other ?? '', true) ?: [];
                $identifier = \core_text::substr(trim((string) ($other['username'] ?? '')), 0, 100);
                $key = $row->userid > 0 ? 'user:' . $row->userid : 'identifier:' . \core_text::strtolower($identifier);
                if (!isset($rank[$key])) {
                    $user = $row->userid > 0 ? $DB->get_record('user', ['id' => $row->userid, 'deleted' => 0]) : null;
                    $rank[$key] = ['name' => $user ? fullname($user) : ($identifier ?: 'Não identificado nos logs'), 'failures' => 0, 'last' => 0];
                }
                $rank[$key]['failures'] += $row->failures;
                $rank[$key]['last'] = max($rank[$key]['last'], $row->lastfailure);
            }
            usort($rank, fn($a, $b) => $b['failures'] <=> $a['failures']);
            $data = array_map(fn($r) => [s($r['name']), $r['failures'], userdate($r['last'], '%d/%m/%Y %H:%M')], array_slice($rank, 0, 10));
            $out .= html::div(html::tag('h2', 'Top 10 · falhas de login por identificação informada')
                . self::table(['Conta / identificação informada', 'Falhas', 'Última ocorrência'], $data, 'Falhas de login')
                . html::tag('p', 'A identificação digitada pode não corresponder a uma conta real. Tentativas sem identificação são agrupadas; não representam uma única pessoa.'), 'cetam-bi-section');
        }
        return $out . html::link(new moodle_url('/report/security/index.php'), 'Abrir relatório de segurança do Moodle', ['class' => 'btn btn-outline-primary']);
    }

    public static function reset_status(string $status): string {
        return ['sent' => 'Aceita pelo SMTP', 'instructions' => 'Orientações aceitas pelo SMTP', 'pending' => 'Pendente',
            'failed' => 'Falha no envio', 'unavailable' => 'Conta indisponível / não identificada',
            'already_sent' => 'Link já solicitado', 'disabled' => 'Envio desabilitado'][$status] ?? 'Não identificado';
    }

    private static function passwords(): string {
        global $DB;
        $count = $DB->count_records('local_cetambi_resets');
        $sent = $DB->count_records_select('local_cetambi_resets', 'timesent > 0');
        $pending = $DB->count_records('local_cetambi_resets', ['status' => 'pending']);
        $used = $DB->get_field_sql('SELECT COUNT(DISTINCT resetref) FROM {local_cetambi_resets} WHERE timeused > 0 AND resetref > 0');
        $out = self::kpis([['Total de solicitações', $count, 'Histórico registrado pelo piloto'],
            ['Solicitações enviadas', $sent, 'Aceitas pelo serviço SMTP, sem confirmação de entrega'],
            ['Pendentes', $pending, 'Solicitações ainda em processamento'], ['Tokens utilizados', $used, 'Redefinições confirmadas pelo Moodle']]);
        $out .= self::history_note();
        $out .= html::start_div('cetam-bi-chart-grid');
        $out .= self::chart('Solicitações · últimos 30 dias', analytics::audit_series('local_cetambi_resets', 30), 'line');
        $statuses = $DB->get_records_sql('SELECT status, COUNT(*) AS amount FROM {local_cetambi_resets} GROUP BY status ORDER BY amount DESC');
        $out .= self::chart('Solicitações por status', [array_map(fn($r) => self::reset_status($r->status), array_values($statuses)),
            array_map(fn($r) => (int) $r->amount, array_values($statuses))], 'pie');
        $hours = array_fill(0, 24, 0);
        $hourrows = $DB->get_records_sql('SELECT FLOOR(timecreated / 3600) AS bucket, COUNT(*) AS amount FROM {local_cetambi_resets}
            WHERE timecreated >= ? GROUP BY FLOOR(timecreated / 3600)', [time() - 30 * DAYSECS]);
        foreach ($hourrows as $row) {
            $date = (new \DateTimeImmutable('@' . ((int) $row->bucket * HOURSECS)))->setTimezone(\core_date::get_user_timezone_object());
            $hours[(int) $date->format('H')] += $row->amount;
        }
        $out .= self::chart('Solicitações por hora do dia · últimos 30 dias', [array_map(fn($h) => sprintf('%02d:00', $h), range(0, 23)), $hours]);
        $top = $DB->get_records_sql('SELECT r.userid, COUNT(*) AS amount FROM {local_cetambi_resets} r
            JOIN {user} u ON u.id = r.userid WHERE r.timecreated >= ? AND u.deleted = 0
            GROUP BY r.userid ORDER BY amount DESC', [time() - 10 * DAYSECS], 0, 10);
        $data = [];
        foreach ($top as $r) {
            $u = $DB->get_record('user', ['id' => $r->userid]);
            $data[] = [s(fullname($u)), s($u->email), (int) $r->amount];
        }
        $out .= html::div(html::tag('h2', 'Mais solicitações · últimos 10 dias')
            . self::table(['Usuário', 'E-mail', 'Solicitações'], $data, 'Usuários com mais solicitações'), 'cetam-bi-chart');
        $out .= html::end_div();
        $data = [];
        foreach ($DB->get_records('local_cetambi_resets', [], 'id DESC', '*', 0, 50) as $r) {
            $u = $r->userid ? $DB->get_record('user', ['id' => $r->userid, 'deleted' => 0]) : null;
            $data[] = [$u ? s(fullname($u)) : 'Não identificado', $u ? s($u->email) : '—', s(self::reset_status($r->status)),
                userdate($r->timecreated, '%d/%m/%Y %H:%M'), $r->timesent ? userdate($r->timesent, '%d/%m/%Y %H:%M') : '—',
                $r->timeused ? 'Sim · ' . userdate($r->timeused, '%d/%m/%Y %H:%M') : 'Não'];
        }
        return $out . html::div(html::tag('h2', 'Solicitações recentes · últimas 50')
            . self::table(['Usuário', 'E-mail', 'Status', 'Solicitada em', 'Enviada em', 'Token utilizado'], $data, 'Recuperações recentes'), 'cetam-bi-section');
    }

    private static function history_note(): string {
        $since = get_config('local_cetambi', 'historysince');
        return html::tag('p', 'Coleta disponível a partir de ' . ($since ? userdate($since, '%d/%m/%Y %H:%M') : 'sua ativação')
            . '. Retenção de 180 dias. Registros anteriores não são reconstruídos. Não armazenamos senhas, valores de tokens, IP ou o texto completo do navegador.', ['class' => 'cetam-bi-method']);
    }

    private static function devices(int $period): string {
        global $DB;
        $where = $period ? 'timecreated >= :since' : '1=1';
        $params = $period ? ['since' => time() - $period * DAYSECS] : [];
        $devices = $DB->get_records_sql("SELECT device, COUNT(*) AS amount FROM {local_cetambi_devices} WHERE $where GROUP BY device", $params);
        $os = $DB->get_records_sql("SELECT os, COUNT(*) AS amount FROM {local_cetambi_devices} WHERE $where GROUP BY os ORDER BY amount DESC", $params);
        $total = array_sum(array_map(fn($r) => (int) $r->amount, $devices));
        $names = ['mobile' => 'Celular', 'desktop' => 'Computador', 'tablet' => 'Tablet', 'unknown' => 'Não identificado'];
        $labels = $values = $rows = [];
        foreach ($names as $key => $name) {
            $amount = (int) ($devices[$key]->amount ?? 0);
            $percent = $total ? round(100 * $amount / $total, 1) : 0;
            $labels[] = "$name · $amount ($percent%)";
            $values[] = $amount;
            $rows[] = [s($name), $amount, $percent . '%'];
        }
        $out = self::history_note() . html::tag('p', 'Distribuição dos registros de navegação da plataforma, identificados pelo navegador. '
            . 'Deduplicação por usuário, dispositivo, sistema operacional e hora. Não representa aparelhos físicos únicos; iPads em modo computador podem ser classificados como macOS.', ['class' => 'cetam-bi-method']);
        $out .= html::start_div('cetam-bi-chart-grid');
        $out .= self::chart('Dispositivos · quantidade e percentual', [$labels, $values], 'pie');
        $out .= html::div(html::tag('h2', 'Distribuição dos dispositivos') . self::table(['Dispositivo', 'Quantidade', 'Percentual'], $rows, 'Distribuição dos dispositivos'), 'cetam-bi-chart');
        $out .= self::chart('Registros por sistema operacional', [array_keys($os), array_map(fn($r) => (int) $r->amount, array_values($os))]);
        $rows = [];
        foreach ($os as $r) {
            $rows[] = [s($r->os), ($total ? round(100 * $r->amount / $total, 1) : 0) . '%', (int) $r->amount];
        }
        $out .= html::div(html::tag('h2', 'Sistemas operacionais') . self::table(['Sistema operacional', 'Percentual', 'Quantidade'], $rows, 'Sistemas operacionais'), 'cetam-bi-chart');
        return $out . html::end_div();
    }
}
