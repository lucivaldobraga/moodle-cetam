<?php
namespace local_cetambi;
defined('MOODLE_INTERNAL') || die();

final class hooks {
    public static function course_layout(\core\hook\output\before_http_headers $hook): void {
        global $PAGE,$DB;
        $path=$PAGE->url->get_path();
        if (!CLI_SCRIPT && $PAGE->course->format==='portal' && $path==='/course/view.php' && !optional_param('manage',0,PARAM_BOOL)) {
            $PAGE->add_body_class('portal-lesson-demo');
            if(isloggedin()&&!isguestuser())game_identity::require_profile($PAGE->course);
        }
        $frame=optional_param('portalframe',0,PARAM_BOOL) || (($_SERVER['HTTP_SEC_FETCH_DEST']??'')==='iframe' && str_starts_with($path,'/mod/'));
        if (!CLI_SCRIPT && $frame && lesson_classroom::enabled($PAGE->course)) {$PAGE->add_body_class('portal-classroom-frame');}
        if (!CLI_SCRIPT && !$frame && ($_SERVER['REQUEST_METHOD']??'GET')==='GET' && isloggedin() && !isguestuser() && lesson_classroom::enabled($PAGE->course)
                && !optional_param('manage',0,PARAM_BOOL) && !optional_param('edit',0,PARAM_BOOL)) {
            $path=$PAGE->url->get_path();
              if ($path==='/course/modedit.php' && ($_SERVER['REQUEST_METHOD']??'GET')==='GET'
                      && !optional_param('advanced',0,PARAM_BOOL) && $PAGE->cm && $PAGE->cm->modname==='page'
                      && has_capability('moodle/course:manageactivities',$PAGE->cm->context)
                      && preg_match('/<(?:video|iframe)\b/i',$DB->get_field('page','content',['id'=>$PAGE->cm->instance])?:'')) {
                  header('Location: '.(new \moodle_url('/local/portal/sala-video.php',
                      ['id'=>$PAGE->course->id,'lesson'=>$PAGE->cm->id]))->out(false),true,302);
                  exit;
              }
            if (($path === '/course/view.php' && $PAGE->course->format!=='portal') || (preg_match('~^/mod/[^/]+/view\.php$~D',$path) && $PAGE->cm
                    && !lesson_classroom::is_discussion($PAGE->cm,lesson_classroom::manifest($PAGE->course->id)))) {
                $params=['id'=>$PAGE->course->id];
                if($path==='/course/view.php' && optional_param('lesson',0,PARAM_INT)){$params['lesson']=optional_param('lesson',0,PARAM_INT);}
                if ($path !== '/course/view.php' && $PAGE->cm) { $params['lesson']=$PAGE->cm->id; }
                $target=lesson_classroom::url($PAGE->course->id,array_diff_key($params,['id'=>true]));
                header('Location: '.$target->out(false),true,302);
                exit;
            }
        }
        if (isloggedin() && !isguestuser() && (int)$PAGE->course->id !== SITEID
                && in_array($PAGE->pagelayout, ['course', 'incourse'], true)) {
            $PAGE->add_body_class('portal-course-layout');
        }
    }

    public static function course_styles(\core\hook\output\before_standard_head_html_generation $hook): void {
        global $PAGE;
        category_icons::form_assets($hook);
        if((int)$PAGE->course->id!==SITEID && gamification::enabled((int)$PAGE->course->id)) {
            $PAGE->requires->js(assets::url('nice-avatar.js'));
        }
        if (str_contains((string)$PAGE->bodyclasses,'portal-classroom-frame')) {
            $PAGE->requires->css(\local_cetambi\assets::url('classroom-frame.css'));
            $PAGE->requires->js(\local_cetambi\assets::url('classroom-frame.js'));
        }
        if (isloggedin() && !isguestuser() && (int)$PAGE->course->id !== SITEID
                && in_array($PAGE->pagelayout, ['course', 'incourse'], true)) {
            $PAGE->requires->css(\local_cetambi\assets::url('course-layout.css'));
            $PAGE->requires->js(\local_cetambi\assets::url('course-layout.js'));
        }
        $PAGE->requires->css(\local_cetambi\assets::url('portal-design.css'));
        if ($PAGE->course->format==='portal' && $PAGE->url->get_path()==='/course/view.php' && !optional_param('manage',0,PARAM_BOOL)) {
            $PAGE->requires->css(\local_cetambi\assets::url('sala-demo.css'));
            $PAGE->requires->js(\local_cetambi\assets::url('sala-demo.js'));
            $PAGE->requires->css(assets::url('game-trail.css'));$PAGE->requires->js(assets::url('game-progress.js'));
        }
        if (in_array($PAGE->pagetype, ['my-index', 'my-courses'], true) && isloggedin() && !isguestuser()
                && \core_course_category::make_categories_list('moodle/course:create')) {
            $PAGE->requires->js(\local_cetambi\assets::url('course-create.js'));
        }
        if (isloggedin() && !isguestuser() && str_starts_with($PAGE->pagetype ?? '', 'course-view-')) {
            $PAGE->requires->css(\local_cetambi\assets::url('turma-form.css'));
        }
        if (isloggedin() && !isguestuser() && str_starts_with($PAGE->pagetype ?? '', 'course-view-')
                && has_capability('local/cetambi:view', \context_course::instance($PAGE->course->id))) {
            $PAGE->requires->css(new \moodle_url('/local/portal/styles.css', ['v' => 2026110604]));
        }
    }

    public static function course_indicators(\core\hook\output\before_standard_top_of_body_html_generation $hook): void {
        global $PAGE;
        if ($PAGE->course->format==='portal' && !optional_param('manage',0,PARAM_BOOL)) {return;}
        if (!isloggedin() || isguestuser() || !str_starts_with($PAGE->pagetype ?? '', 'course-view-')) {
            return;
        }
        $context = \context_course::instance($PAGE->course->id);
        require_once dirname(__DIR__) . '/lib.php';
        $tools = \local_cetambi_course_tools($PAGE->course, $context);
        if ($tools) {
            $icons = [
                'Agendar aula ao vivo' => 'fa-video-camera',
                'Word para e-book' => 'fa-file-pdf-o',
                'Microcertificações' => 'fa-certificate',
            ];
            $links = '';
            foreach ($tools as $label => $url) {
                $icon = $icons[$label] ?? 'fa-wrench';
                $links .= \html_writer::link(
                    $url,
                    \html_writer::span('', 'fa ' . $icon, ['aria-hidden' => 'true']) . ' ' . s($label),
                    ['class' => 'btn btn-outline-primary']
                );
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
