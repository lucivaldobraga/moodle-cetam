<?php
namespace local_cetambi;
defined('MOODLE_INTERNAL') || die();

/** Public verification discloses only the information printed on the certificate. */
final class certificate_verification {
    public static function normalise(string $code): string {
        return strtoupper(preg_replace('/[\s-]+/u', '', trim($code)));
    }

    public static function legacy_code(int $userid, int $courseid, int $completed): string {
        return strtoupper(substr(hash('sha256', "$userid|cert|$courseid|$completed"), 0, 12));
    }

    public static function find(string $input): ?array {
        global $DB;
        $code = self::normalise($input);
        if (!preg_match('/^[A-Z0-9]{12,64}$/D', $code)) {
            return null;
        }
        if ($DB->get_manager()->table_exists('simplecertificate_issues')) {
            $issue = $DB->get_record_sql("SELECT i.id, i.userid, i.coursename, i.timecreated,
                    u.firstname, u.lastname, u.firstnamephonetic, u.lastnamephonetic, u.middlename, u.alternatename
                  FROM {simplecertificate_issues} i JOIN {user} u ON u.id = i.userid
                 WHERE UPPER(REPLACE(i.code, '-', '')) = :code
                   AND COALESCE(i.timedeleted, 0) = 0 AND u.deleted = 0", ['code' => $code]);
            if ($issue) {
                return ['name' => fullname($issue), 'course' => $issue->coursename,
                    'date' => (int)$issue->timecreated, 'code' => $input];
            }
        }
        if (strlen($code) !== 12) {
            return null;
        }
        // Compatibility with PDFs already downloaded before a public verifier existed.
        // Require both a completion and its issued PDF, never just a matching hash.
        $rows = $DB->get_recordset_sql("SELECT cc.id, cc.userid, cc.course, cc.timecompleted, c.fullname,
                    u.firstname, u.lastname, u.firstnamephonetic, u.lastnamephonetic, u.middlename, u.alternatename
              FROM {course_completions} cc JOIN {course} c ON c.id = cc.course
              JOIN {user} u ON u.id = cc.userid
             WHERE cc.timecompleted > 0 AND u.deleted = 0 AND EXISTS (
                SELECT 1 FROM {files} f JOIN {context} ctx ON ctx.id = f.contextid
                 WHERE ctx.contextlevel = :level AND ctx.instanceid = cc.userid
                   AND f.component = :component AND f.filearea = :area AND f.itemid = cc.course
                   AND f.filename = CONCAT('certificado-v2-', CAST(cc.course AS VARCHAR), '.pdf'))",
            ['level' => CONTEXT_USER, 'component' => 'local_cetam', 'area' => 'certificados']);
        try {
            foreach ($rows as $row) {
                if (hash_equals(self::legacy_code((int)$row->userid, (int)$row->course, (int)$row->timecompleted), $code)) {
                    return ['name' => fullname($row), 'course' => $row->fullname,
                        'date' => (int)$row->timecompleted, 'code' => implode('-', str_split($code, 4))];
                }
            }
        } finally {
            $rows->close();
        }
        return null;
    }

    /** Old QR codes and external links remain usable, including anonymous visitors. */
    public static function redirect_legacy(\core\hook\output\before_http_headers $hook): void {
        global $PAGE;
        if (CLI_SCRIPT || $PAGE->url->get_path() !== '/mod/simplecertificate/verify.php') {
            return;
        }
        redirect(new \moodle_url('/local/portal/validar-certificado.php',
            ['code' => optional_param('code', '', PARAM_ALPHANUMEXT)]));
    }
}
