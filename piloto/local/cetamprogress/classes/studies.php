<?php
namespace local_cetamprogress;

defined('MOODLE_INTERNAL') || die();

final class studies {
    public static function resume_card(int $userid): string {
        global $DB;
        $courses = enrol_get_users_courses($userid, true, 'id,fullname,enablecompletion,startdate,enddate', 'fullname ASC');
        $access = $DB->get_records_menu('user_lastaccess', ['userid' => $userid], '', 'courseid,timeaccess');
        uasort($courses, static fn($a, $b) => ($access[$b->id] ?? 0) <=> ($access[$a->id] ?? 0));
        foreach ($courses as $course) {
            if (!$course->visible || $course->startdate > time() || ($course->enddate && $course->enddate < time())) {
                continue;
            }
            $study = self::for_course($course, $userid);
            if (!$study['nextitem']) {
                continue;
            }
            $item = $study['nextitem'];
            $remaining = max(0, $study['total'] - $study['done']);
            $meta = ($item['deadline'] ? 'Prazo: ' . userdate($item['deadline'], '%d/%m/%Y às %H:%M', 'America/Manaus') . ' (Manaus)'
                : 'Sem prazo definido') . ' · ' . $remaining . ($remaining === 1 ? ' atividade restante' : ' atividades restantes');
            return \html_writer::tag('section',
                \html_writer::div(\html_writer::tag('strong', format_string($course->fullname))
                    . \html_writer::tag('p', 'Próxima atividade: ' . format_string($item['name']), ['class' => 'mb-1'])
                    . \html_writer::tag('small', s($meta)))
                . \html_writer::link($item['url'], 'Continuar de onde parei', ['class' => 'btn btn-primary']),
                ['class' => 'cetam-dashboard-resume']);
        }
        return '';
    }

    public static function for_course(\stdClass $course, int $userid): array {
        global $CFG, $DB;
        require_once $CFG->libdir . '/completionlib.php';
        $completion = new \completion_info($course);
        $tracked = $completion->is_enabled() && $completion->is_tracked_user($userid)
            ? $completion->get_user_activities_with_completion($userid) : [];
        $modinfo = get_fast_modinfo($course, $userid);
        $now = time();
        $done = 0;
        $groups = ['overdue' => [], 'upcoming' => [], 'pending' => []];
        $next = null;
        $nextitem = null;
        foreach ($tracked as $cmid => $unused) {
            $cm = $modinfo->get_cm($cmid);
            if (in_array((int)$completion->get_data($cm,true,$userid)->completionstate,[COMPLETION_COMPLETE,COMPLETION_COMPLETE_PASS],true)) {
                $done++;
                continue;
            }
            if (!$cm->uservisible || !$cm->url || in_array($cm->modname, ['cetamstudies', 'cetamtutor'], true)) {
                continue;
            }
            $next ??= $cm->url;
            $dates = \core\activity_dates::get_dates_for_module($cm, $userid);
            $deadline = 0;
            foreach (['duedate', 'timeclose', 'cutoffdate'] as $field) {
                foreach ($dates as $date) {
                    if (($date['dataid'] ?? '') === $field && !empty($date['timestamp'])) {
                        $deadline = (int) $date['timestamp'];
                        break 2;
                    }
                }
            }
            $deadline = $deadline ?: (int) $cm->completionexpected;
            $group = $deadline && $deadline < $now ? 'overdue'
                : ($deadline && $deadline <= $now + WEEKSECS ? 'upcoming' : 'pending');
            $item = ['name' => $cm->name, 'url' => $cm->url, 'deadline' => $deadline,
                'type' => get_string('modulename', $cm->modname)];
            $groups[$group][] = $item;
            $nextitem ??= $item;
        }
        foreach ($groups as &$activities) {
            usort($activities, static fn($a, $b) => ($a['deadline'] ?: PHP_INT_MAX) <=> ($b['deadline'] ?: PHP_INT_MAX));
        }
        unset($activities);
        $last = $DB->get_field('user_lastaccess', 'timeaccess', ['userid' => $userid, 'courseid' => $course->id]);
        return [
            'course' => $course, 'total' => count($tracked), 'done' => $done,
            'percent' => $tracked ? (int) floor(100 * $done / count($tracked)) : 0,
            'groups' => $groups, 'next' => $next, 'nextitem' => $nextitem, 'lastaccess' => $last,
            'tracked' => $completion->is_enabled() && $completion->is_tracked_user($userid),
        ];
    }
}
