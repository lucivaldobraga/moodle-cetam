<?php
namespace local_cetambi;
defined('MOODLE_INTERNAL') || die();

use html_writer as html;
use moodle_url;

final class view {
    public static function metrics(array $summary, array $params): string {
        $html = html::start_div('cetam-bi-metrics');
        foreach ([
            'never' => ['Nunca acessaram', 'Sem acesso registrado no curso'],
            'failed' => ['Reprovados', 'Nota abaixo da mínima em curso encerrado ou concluído'],
            'participated_incomplete' => ['Fizeram atividades e não concluíram', 'Participação registrada, sem conclusão do curso'],
            'completed_no_certificate' => ['Concluíram sem certificado', 'Conclusão registrada, sem PDF emitido disponível'],
            'access_no_activity' => ['Acessaram sem realizar atividades', 'Acesso registrado, sem participação identificada'],
            'approved' => ['Aprovados', 'Nota mínima atingida em curso encerrado ou concluído'],
        ] as $key => [$label, $description]) {
            $icons = ['never' => 'fa-user-o', 'failed' => 'fa-exclamation-circle',
                'participated_incomplete' => 'fa-pencil-square-o', 'completed_no_certificate' => 'fa-certificate',
                'access_no_activity' => 'fa-eye', 'approved' => 'fa-check-circle'];
            $url = new moodle_url('/local/cetambi/dashboard.php', array_replace($params, ['group' => $key, 'page' => 0, 'tab' => 'accesses']), 'bi-estudantes');
            $html .= html::link($url, html::div(html::span('', 'fa ' . $icons[$key] . ' cetam-bi-kpi-icon', ['aria-hidden' => 'true'])
                . html::tag('span', $label), 'cetam-bi-kpi-heading')
                . html::tag('strong', number_format($summary[$key], 0, ',', '.'))
                . html::tag('small', $description), ['class' => 'cetam-bi-metric ' . $key]);
        }
        return $html . html::end_div();
    }

    public static function course_panel(array $summary): string {
        $course = $summary['course'];
        $url = new moodle_url('/local/cetambi/dashboard.php', ['course' => $course->id, 'tab' => 'accesses']);
        $html = html::tag('summary', html::span('', 'fa fa-bar-chart', ['aria-hidden' => 'true'])
            . html::span('Administração do curso · BI Acadêmico'));
        $html .= html::start_div('cetam-bi-panel-body');
        $html .= html::tag('p', $summary['total'] . ' matrículas de estudantes analisadas · '
            . $summary['accessed'] . ' já acessaram · ' . $summary['completed'] . ' concluíram.');
        $html .= self::metrics($summary, ['course' => $course->id]);
        $html .= html::link($url, 'Abrir BI deste curso e exportar dados', ['class' => 'btn btn-primary']);
        $html .= html::end_div();
        return html::tag('details', $html, ['class' => 'cetam-bi-course-panel']);
    }

    public static function student_table(array $rows): string {
        $table = new \html_table();
        $table->attributes['class'] = 'generaltable cetam-bi-table';
        $table->head = ['Curso', 'Estudante', 'Situação acadêmica', 'Último acesso', 'Participações', 'Conclusão / certificado'];
        $table->data = [];
        foreach ($rows as $row) {
            $student = html::link(new moodle_url('/user/view.php', ['id' => $row->id, 'course' => $row->course->id]),
                s(fullname($row))) . html::tag('small', s($row->email));
            $grade = $row->gradevalid ? number_format((float) $row->finalgrade, 2, ',', '.') . ' / '
                . number_format((float) $row->grademax, 2, ',', '.') : 'Sem nota válida para classificação';
            $table->data[] = [
                html::link(new moodle_url('/course/view.php', ['id' => $row->course->id]), format_string($row->course->fullname)),
                $student,
                s($row->status) . html::tag('small', s($grade)),
                $row->lastaccess ? s(userdate($row->lastaccess, get_string('strftimedatetimeshort', 'langconfig'))) : 'Nunca acessou',
                (int) $row->participations . html::tag('small', $row->activitytime
                    ? s(userdate($row->activitytime, get_string('strftimedatetimeshort', 'langconfig'))) : 'Sem registro'),
                ($row->completed ? 'Curso concluído' : 'Sem conclusão') . html::tag('small',
                    $row->certificate ? 'Certificado emitido' : 'Sem certificado emitido'),
            ];
        }
        return html::div(html::table($table), 'cetam-bi-table-scroll', ['tabindex' => 0, 'aria-label' => 'Lista de estudantes']);
    }
}
