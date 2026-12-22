<?php
namespace local_cetambi;
defined('MOODLE_INTERNAL') || die();

final class course_navigation {
    /** Only navigate to activities the current student can actually open. */
    public static function activities(\stdClass $course): array {
        $info = get_fast_modinfo($course);
        $items = [];
        foreach ($info->get_sections() as $ids) {
            foreach ($ids as $id) {
                $cm = $info->get_cm($id);
                if (!$cm->uservisible || !$cm->available || !$cm->has_view() || !$cm->url) { continue; }
                $items[] = ['id' => $cm->id, 'section' => $cm->sectionnum, 'url' => $cm->url,
                    'name' => format_string($cm->name, true, ['context' => $cm->context])];
            }
        }
        return $items;
    }

    public static function render(\core\hook\output\after_standard_main_region_html_generation $hook): void {
        global $PAGE;
        if (CLI_SCRIPT || !isloggedin() || isguestuser() || (int)$PAGE->course->id === SITEID) { return; }
        $path = $PAGE->url->get_path();
        $issection = $path === '/course/section.php';
        $iscourse = $path === '/course/view.php';
        $isactivity = preg_match('~^/mod/[^/]+/view\.php$~D', $path);
        // Active quiz attempts and submission forms keep their own save/submit navigation.
        if (!$iscourse && !$issection && !$isactivity) { return; }
        $items = self::activities($PAGE->course);
        $previous = null; $next = null;
        if ($isactivity && $PAGE->cm) {
            foreach ($items as $i => $item) {
                if ((int)$item['id'] === (int)$PAGE->cm->id) {
                    $previous = $items[$i - 1] ?? null;
                    $next = $items[$i + 1] ?? null;
                    break;
                }
            }
        } elseif ($issection) {
            $section = get_fast_modinfo($PAGE->course)->get_section_info_by_id((int)$PAGE->url->get_param('id'));
            if (!$section || !$section->uservisible) { return; }
            foreach ($items as $item) {
                if ($item['section'] < $section->section) { $previous = $item; }
                elseif (!$next) { $next = $item; }
            }
        } else { $next = $items[0] ?? null; }
        $courseurl = new \moodle_url('/course/view.php', ['id' => $PAGE->course->id]);
        $html = \html_writer::start_tag('nav', ['class' => 'portal-course-pagination', 'aria-label' => 'Navegação entre atividades']);
        $html .= $previous ? \html_writer::link($previous['url'],
            '<span aria-hidden="true">←</span><span><strong>Anterior</strong><small>' . $previous['name'] . '</small></span>',
            ['class' => 'btn btn-outline-primary portal-course-previous', 'rel' => 'prev']) : \html_writer::span('', 'portal-course-previous');
        $html .= \html_writer::link($courseurl, 'Visão geral do curso', ['class' => 'portal-course-overview']);
        $html .= $next ? \html_writer::link($next['url'],
            '<span><strong>Próximo</strong><small>' . $next['name'] . '</small></span><span aria-hidden="true">→</span>',
            ['class' => 'btn btn-primary portal-course-next', 'rel' => 'next']) : \html_writer::span('Fim das atividades disponíveis', 'portal-course-finished');
        $html .= \html_writer::end_tag('nav');
        $hook->add_html($html);
    }
}
