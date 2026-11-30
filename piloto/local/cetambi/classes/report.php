<?php
namespace local_cetambi;
defined('MOODLE_INTERNAL') || die();

final class report {
    public const GROUPS = [
        'all' => 'Todos os estudantes',
        'never' => 'Nunca acessaram',
        'failed' => 'Reprovados',
        'participated_incomplete' => 'Fizeram atividades e não concluíram',
        'completed_no_certificate' => 'Concluíram sem certificado emitido',
        'access_no_activity' => 'Acessaram sem realizar atividades',
        'approved' => 'Aprovados',
        'inactive' => 'Sem acesso recente',
        'completed' => 'Concluíram o curso',
        'belowpass' => 'Em andamento, abaixo da nota mínima',
    ];

    /** Course memberships, loaded once per export to avoid per-student queries. */
    public static function group_names_by_student(int $courseid): array {
        global $DB;
        $memberships = $DB->get_recordset_sql('SELECT gm.userid, g.id AS groupid, g.name
            FROM {groups_members} gm JOIN {groups} g ON g.id = gm.groupid
            WHERE g.courseid = :courseid ORDER BY g.name, g.id, gm.userid', ['courseid' => $courseid]);
        $names = [];
        try {
            foreach ($memberships as $membership) {
                $names[$membership->userid][] = $membership->name;
            }
        } finally {
            $memberships->close();
        }
        return $names;
    }

    public static function allowed_courses(): array {
        global $USER;
        $courses = get_user_capability_course('local/cetambi:view', $USER->id, true,
            'id,fullname,shortname,category,startdate,enddate,visible,enablecompletion', 'fullname ASC');
        return array_column(array_filter($courses ?: [], static fn($c) => $c->id != SITEID), null, 'id');
    }

    private static function participation_sql(int $courseid): string {
        global $DB;
        $sources = [
            'quiz' => "SELECT a.userid, a.timefinish AS activitytime FROM {quiz_attempts} a JOIN {quiz} m ON m.id = a.quiz
                WHERE m.course = $courseid AND a.preview = 0 AND a.state = 'finished'",
            'assign' => "SELECT a.userid, a.timemodified AS activitytime FROM {assign_submission} a JOIN {assign} m ON m.id = a.assignment
                WHERE m.course = $courseid AND a.status = 'submitted' AND a.userid > 0",
            'forum' => "SELECT a.userid, a.created AS activitytime FROM {forum_posts} a JOIN {forum_discussions} d ON d.id = a.discussion
                JOIN {forum} m ON m.id = d.forum WHERE m.course = $courseid",
            'feedback' => "SELECT a.userid, a.timemodified AS activitytime FROM {feedback_completed} a JOIN {feedback} m ON m.id = a.feedback
                WHERE m.course = $courseid AND a.userid > 0",
            'lesson' => "SELECT a.userid, a.timeseen AS activitytime FROM {lesson_attempts} a JOIN {lesson} m ON m.id = a.lessonid
                WHERE m.course = $courseid",
            'h5pactivity' => "SELECT a.userid, a.timemodified AS activitytime FROM {h5pactivity_attempts} a
                JOIN {h5pactivity} m ON m.id = a.h5pactivityid WHERE m.course = $courseid AND a.completion = 1",
            'choice' => "SELECT a.userid, a.timemodified AS activitytime FROM {choice_answers} a JOIN {choice} m ON m.id = a.choiceid
                WHERE m.course = $courseid",
            'data' => "SELECT a.userid, a.timemodified AS activitytime FROM {data_records} a JOIN {data} m ON m.id = a.dataid
                WHERE m.course = $courseid",
        ];
        foreach (array_keys($sources) as $module) {
            if (!$DB->get_manager()->table_exists($module)) {
                unset($sources[$module]);
            }
        }
        if ($DB->get_manager()->table_exists('assign')) {
            $sources[] = "SELECT gm.userid, a.timemodified AS activitytime FROM {assign_submission} a
                JOIN {assign} m ON m.id = a.assignment JOIN {groups_members} gm ON gm.groupid = a.groupid
                WHERE m.course = $courseid AND a.status = 'submitted' AND a.userid = 0 AND a.groupid > 0";
        }
        if ($DB->get_manager()->table_exists('scorm_scoes_value')) {
            $sources[] = "SELECT a.userid, MAX(v.timemodified) AS activitytime FROM {scorm_attempt} a
                JOIN {scorm} m ON m.id = a.scormid JOIN {scorm_scoes_value} v ON v.attemptid = a.id
                JOIN {scorm_element} el ON el.id = v.elementid
                WHERE m.course = $courseid AND el.element IN ('cmi.core.lesson_status', 'cmi.completion_status', 'cmi.success_status')
                AND v.value IN ('completed', 'passed', 'failed') GROUP BY a.id, a.userid";
        }
        return $sources ? implode(' UNION ALL ', $sources) : 'SELECT id AS userid, 0 AS activitytime FROM {user} WHERE id = -1';
    }

    public static function rows(\stdClass $course, array $filters): \Generator {
        global $CFG, $DB;
        $courseid = (int) $course->id;
        $now = time();
        $days = (int) $filters['period'];
        $from = $days ? $now - $days * DAYSECS : 0;
        $previous = $days ? $from - $days * DAYSECS : 0;
        [$enrolledsql, $params] = get_enrolled_sql(\context_course::instance($courseid),
            'moodle/course:isincompletionreports', 0, $filters['enrolment'] === 'active');
        $participation = self::participation_sql($courseid);
        $certificates = $DB->get_manager()->table_exists('simplecertificate_issues')
            ? "SELECT i.userid, COUNT(DISTINCT i.id) AS issued FROM {simplecertificate_issues} i
                JOIN {simplecertificate} c ON c.id = i.certificateid
                JOIN {files} f ON f.pathnamehash = i.pathnamehash AND f.itemid = i.id AND f.userid = i.userid
                WHERE c.course = $courseid AND COALESCE(i.timedeleted, 0) = 0
                    AND f.component = 'mod_simplecertificate' AND f.filearea = 'issues' AND f.filename <> '.'
                GROUP BY i.userid"
            : 'SELECT id AS userid, 0 AS issued FROM {user} WHERE id = -1';
        $logs = $DB->get_manager()->table_exists('logstore_standard_log')
            ? "SELECT userid, MAX(timecreated) AS lastlogged,
                  MAX(CASE WHEN timecreated >= $from THEN 1 ELSE 0 END) AS currentperiod,
                  MAX(CASE WHEN timecreated >= $previous AND timecreated < $from THEN 1 ELSE 0 END) AS previousperiod,
                  SUM(CASE WHEN timecreated >= $from THEN 1 ELSE 0 END) AS events
               FROM {logstore_standard_log} WHERE courseid = $courseid AND userid > 0 AND anonymous = 0
                   AND timecreated <= $now GROUP BY userid"
            : 'SELECT id AS userid, 0 AS lastlogged, 0 AS currentperiod, 0 AS previousperiod, 0 AS events FROM {user} WHERE id = -1';
        $namefields = implode(', ', array_map(static fn($field) => 'u.' . $field, \core_user\fields::get_name_fields()));
        $sql = "SELECT u.id, $namefields, u.email, ua.timeaccess, cc.timecompleted,
                    gi.gradepass, gi.grademin, gi.grademax, gi.gradetype, gi.needsupdate, gg.finalgrade,
                    p.activitytime, p.participations, cert.issued, logs.lastlogged,
                    logs.currentperiod, logs.previousperiod, logs.events
                FROM {user} u JOIN ($enrolledsql) enrolled ON enrolled.id = u.id
                LEFT JOIN {user_lastaccess} ua ON ua.userid = u.id AND ua.courseid = $courseid
                LEFT JOIN {course_completions} cc ON cc.userid = u.id AND cc.course = $courseid
                LEFT JOIN {grade_items} gi ON gi.courseid = $courseid AND gi.itemtype = 'course'
                LEFT JOIN {grade_grades} gg ON gg.userid = u.id AND gg.itemid = gi.id
                LEFT JOIN (SELECT userid, MAX(activitytime) AS activitytime, COUNT(*) AS participations
                    FROM ($participation) actions GROUP BY userid) p ON p.userid = u.id
                LEFT JOIN ($certificates) cert ON cert.userid = u.id
                LEFT JOIN ($logs) logs ON logs.userid = u.id
                WHERE u.deleted = 0 AND u.suspended = 0 ORDER BY u.lastname, u.firstname, u.id";
        $admins = array_flip(array_map('intval', explode(',', $CFG->siteadmins)));
        $recordset = $DB->get_recordset_sql($sql, $params);
        try {
            foreach ($recordset as $record) {
                if (!isset($admins[$record->id])) {
                    yield self::classify($record, $course, $filters, $now);
                }
            }
        } finally {
            $recordset->close();
        }
    }

    public static function classify(\stdClass $row, \stdClass $course, array $filters, int $now): \stdClass {
        $row->lastaccess = max((int) $row->timeaccess, (int) $row->lastlogged, (int) $row->activitytime);
        $row->completed = !empty($row->timecompleted);
        $row->certificate = !empty($row->issued);
        $row->participated = !empty($row->participations);
        $row->gradevalid = $row->finalgrade !== null && !$row->needsupdate && (int) $row->gradetype === 1;
        $row->criterion = (float) $row->gradepass > 0;
        $closed = $row->completed || ($course->enddate > 0 && $course->enddate < $now);
        $row->approved = $closed && $row->criterion && $row->gradevalid && (float) $row->finalgrade >= (float) $row->gradepass;
        $row->failed = $closed && $row->criterion && $row->gradevalid && (float) $row->finalgrade < (float) $row->gradepass;
        $row->currentperiod = !empty($row->currentperiod) || ($row->lastaccess
            && (!$filters['period'] || $row->lastaccess >= $now - $filters['period'] * DAYSECS));
        $row->previousperiod = !empty($row->previousperiod) || ($filters['period'] && $row->lastaccess
            && $row->lastaccess >= $now - 2 * $filters['period'] * DAYSECS
            && $row->lastaccess < $now - $filters['period'] * DAYSECS);
        $row->groups = [
            'never' => !$row->lastaccess,
            'failed' => $row->failed,
            'participated_incomplete' => $row->participated && !$row->completed,
            'completed_no_certificate' => $row->completed && !$row->certificate,
            'access_no_activity' => (bool) $row->lastaccess && !$row->participated,
            'approved' => $row->approved,
            'inactive' => $row->lastaccess > 0 && $row->lastaccess < $now - $filters['inactive'] * DAYSECS
                && !$row->completed && (!$course->startdate || $course->startdate <= $now),
            'completed' => $row->completed,
            'belowpass' => !$closed && $row->criterion && $row->gradevalid && (float) $row->finalgrade < (float) $row->gradepass,
        ];
        $row->course = $course;
        $row->status = $row->approved ? 'Aprovado' : ($row->failed ? 'Reprovado'
            : ($row->completed ? 'Concluído · aprovação não classificada' : 'Em andamento'));
        return $row;
    }

    public static function empty_summary(\stdClass $course): array {
        return ['course' => $course, 'total' => 0, 'accessed' => 0, 'currentperiod' => 0, 'previousperiod' => 0,
            'certificates' => 0, 'unclassified' => 0, 'needsupdate' => 0]
            + array_fill_keys(array_keys(self::GROUPS), 0);
    }

    public static function accumulate(array &$summary, \stdClass $row): void {
        $summary['total']++;
        $summary['accessed'] += (int) (bool) $row->lastaccess;
        $summary['currentperiod'] += (int) $row->currentperiod;
        $summary['previousperiod'] += (int) $row->previousperiod;
        $summary['certificates'] += (int) $row->certificate;
        $summary['unclassified'] += (int) (!$row->criterion);
        $summary['needsupdate'] += (int) (bool) $row->needsupdate;
        foreach ($row->groups as $key => $matches) {
            $summary[$key] += (int) $matches;
        }
    }

    public static function summarize(\stdClass $course, array $filters): array {
        $summary = self::empty_summary($course);
        foreach (self::rows($course, $filters) as $row) {
            self::accumulate($summary, $row);
        }
        return $summary;
    }

    public static function matches(\stdClass $row, string $group, string $search): bool {
        return ($group === 'all' || !empty($row->groups[$group]))
            && ($search === '' || str_contains(\core_text::strtolower(fullname($row) . ' ' . $row->email),
                \core_text::strtolower($search)));
    }
}
