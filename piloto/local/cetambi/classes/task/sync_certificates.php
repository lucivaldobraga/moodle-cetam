<?php
namespace local_cetambi\task;
defined('MOODLE_INTERNAL') || die();

class sync_certificates extends \core\task\scheduled_task {
    public function get_name(): string {
        return 'Sincronizar certificados dos cursos';
    }

    public function execute(): void {
        global $DB;
        require_once dirname(__DIR__, 2) . '/certificado-auto.php';
        $courses = $DB->get_recordset_select('course', 'id <> :site', ['site' => SITEID]);
        try {
            foreach ($courses as $course) {
                if($course->idnumber==='PORTAL-GAME-DEMO-20261210'||!$course->visible || $DB->record_exists_select('local_cetambi_ai_jobs','courseid=? AND status<>?',[$course->id,'published']))continue;
                local_cetambi_ensure_course_certificate($course);
            }
        } finally {
            $courses->close();
        }
    }
}
