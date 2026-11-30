<?php
namespace local_cetambi;
defined('MOODLE_INTERNAL') || die();

final class hooks {
    public static function course_styles(\core\hook\output\before_standard_head_html_generation $hook): void {
        global $PAGE;
        $PAGE->requires->css(new \moodle_url('/cetam-assets/portal-design.css', ['v' => 3]));
        if (in_array($PAGE->pagetype, ['my-index', 'my-courses'], true) && isloggedin() && !isguestuser()
                && \core_course_category::make_categories_list('moodle/course:create')) {
            $PAGE->requires->js(new \moodle_url('/cetam-assets/course-create.js'));
        }
        if (isloggedin() && !isguestuser() && str_starts_with($PAGE->pagetype ?? '', 'course-view-')) {
            $PAGE->requires->css(new \moodle_url('/cetam-assets/turma-form.css', ['v' => 1]));
        }
        if (isloggedin() && !isguestuser() && str_starts_with($PAGE->pagetype ?? '', 'course-view-')
                && has_capability('local/cetambi:view', \context_course::instance($PAGE->course->id))) {
            $PAGE->requires->css(new \moodle_url('/local/cetambi/styles.css', ['v' => 2026110604]));
        }
    }

    public static function course_indicators(\core\hook\output\before_standard_top_of_body_html_generation $hook): void {
        global $PAGE;
        if (!isloggedin() || isguestuser() || !str_starts_with($PAGE->pagetype ?? '', 'course-view-')) {
            return;
        }
        $context = \context_course::instance($PAGE->course->id);
        require_once dirname(__DIR__) . '/lib.php';
        $tools = \local_cetambi_course_tools($PAGE->course, $context);
        if ($tools) {
            $links = '';
            foreach ($tools as $label => $url) {
                $links .= \html_writer::link($url, $label, ['class' => 'btn btn-outline-primary']);
            }
            $body = \html_writer::tag('h2', 'Ferramentas da turma', ['class' => 'h5'])
                . \html_writer::div($links, 'd-flex flex-wrap gap-2');
            $hook->add_html(\html_writer::tag('template', \html_writer::div($body, 'cetam-course-tools'),
                ['id' => 'cetam-course-tools-template']));
            $PAGE->requires->js_init_code(<<<'JS'
                const courseTools = document.getElementById('cetam-course-tools-template');
                const courseHeader = document.getElementById('page-header');
                if (courseTools && courseHeader) {
                    courseHeader.after(courseTools.content);
                    courseTools.remove();
                }
                JS);
        }
        if (!has_capability('local/cetambi:view', $context)) {
            return;
        }
        $summary = report::summarize($PAGE->course, ['period' => 30, 'inactive' => 14, 'enrolment' => 'all']);
        $hook->add_html(\html_writer::tag('template', view::course_panel($summary), ['id' => 'cetam-bi-template']));
        $PAGE->requires->js_init_code(<<<'JS'
            const biSource = document.getElementById('cetam-bi-template');
            const biContent = document.getElementById('page-header');
            if (biSource && biContent) {
                biContent.before(biSource.content);
                biSource.remove();
            }
            JS);
    }
}
