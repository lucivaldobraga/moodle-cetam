<?php
namespace local_cetambi;
defined('MOODLE_INTERNAL') || die();

final class analytics {
    /** Historical series use existing records, never simulated KPI variations. */
    public static function kpi_history(array $courses, ?array $studentids): array {
        global $DB;
        $userwhere = 'deleted = 0 AND suspended = 0 AND id <> :guest';
        if ($studentids !== null) {
            $ids = array_map('intval', $studentids);
            $userwhere .= $ids ? ' AND id IN (' . implode(',', $ids) . ')' : ' AND 1 = 0';
        }
        $registrations = self::audit_series('user', 30, $userwhere, ['guest' => guest_user()->id]);
        $courseids = array_map('intval', array_keys($courses));
        $creationwhere = $courseids ? 'id IN (' . implode(',', $courseids) . ')' : '1 = 0';
        $created = self::audit_series('course', 30, $creationwhere);
        $zone = \core_date::get_user_timezone_object();
        $start = (new \DateTimeImmutable('today', $zone))->modify('-29 days');
        $study = [];
        for ($i = 0; $i < 30; $i++) {
            $study[$start->modify("+$i days")->format('Y-m-d')] = ['seconds' => 0, 'sessions' => 0];
        }
        $now = new \DateTimeImmutable('now', $zone);
        $hourstart = $now->setTime((int) $now->format('H'), 0)->modify('-23 hours');
        $activity = [];
        for ($i = 0; $i < 24; $i++) {
            $activity[$hourstart->modify("+$i hours")->format('Y-m-d H')] = 0;
        }
        if ($DB->get_manager()->table_exists('logstore_standard_log')) {
            $scope = self::scope($courses);
            $rows = $DB->get_records_sql("SELECT FLOOR(timecreated / 3600) AS bucket,
                    SUM(CASE WHEN previous IS NOT NULL AND timecreated - previous <= 1200
                        THEN timecreated - previous ELSE 0 END) AS seconds,
                    SUM(CASE WHEN previous IS NULL OR timecreated - previous > 1200 THEN 1 ELSE 0 END) AS sessions
                FROM (SELECT timecreated, LAG(timecreated) OVER (PARTITION BY userid ORDER BY timecreated, id) AS previous
                    FROM {logstore_standard_log} WHERE $scope AND userid > 0 AND anonymous = 0 AND origin = 'web'
                    AND timecreated >= :since AND timecreated <= :until) history
                GROUP BY FLOOR(timecreated / 3600)", ['since' => $start->getTimestamp(), 'until' => time()]);
            foreach ($rows as $row) {
                $key = (new \DateTimeImmutable('@' . ((int) $row->bucket * HOURSECS)))->setTimezone($zone)->format('Y-m-d');
                if (isset($study[$key])) {
                    $study[$key]['seconds'] += (int) $row->seconds;
                    $study[$key]['sessions'] += (int) $row->sessions;
                }
            }
            $activityscope = $studentids === null ? '1 = 1' : $scope;
            $rows = $DB->get_records_sql("SELECT FLOOR(l.timecreated / 3600) AS bucket, COUNT(DISTINCT l.userid) AS amount
                FROM {logstore_standard_log} l JOIN {user} u ON u.id = l.userid
                WHERE $activityscope AND l.userid > 0 AND u.deleted = 0 AND u.suspended = 0
                AND l.anonymous = 0 AND l.origin = 'web' AND l.timecreated >= :since AND l.timecreated <= :until
                GROUP BY FLOOR(l.timecreated / 3600)", ['since' => $hourstart->getTimestamp(), 'until' => time()]);
            foreach ($rows as $row) {
                $key = (new \DateTimeImmutable('@' . ((int) $row->bucket * HOURSECS)))->setTimezone($zone)->format('Y-m-d H');
                if (array_key_exists($key, $activity)) { $activity[$key] = (int) $row->amount; }
            }
        }
        return [
            'registrations' => $registrations[1], 'courses' => $created[1],
            'study' => array_map(static fn($day) => $day['sessions']
                ? round($day['seconds'] / $day['sessions'] / MINSECS, 1) : null, array_values($study)),
            'activity' => array_values($activity),
        ];
    }

    public static function status(\stdClass $course): string {
        return !$course->visible ? 'hidden' : ($course->startdate > time() ? 'future'
            : ($course->enddate && $course->enddate < time() ? 'ended' : 'active'));
    }

    public static function scope(array $courses): string {
        $ids = array_map('intval', array_keys($courses));
        return $ids ? 'courseid IN (' . implode(',', $ids) . ')' : '1 = 0';
    }

    /** Charts use hourly aggregates, then calendar buckets in the viewer's Moodle timezone. */
    public static function timeline(array $courses, string $unit, int $count, ?string $event = null): array {
        global $DB;
        $zone = \core_date::get_user_timezone_object();
        $now = new \DateTimeImmutable('now', $zone);
        $start = match ($unit) {
            'month' => $now->modify('first day of this month')->setTime(0, 0)->modify('-' . ($count - 1) . ' months'),
            'hour' => $now->setTime((int) $now->format('H'), 0)->modify('-' . ($count - 1) . ' hours'),
            default => $now->setTime(0, 0)->modify('-' . ($count - 1) . ' days'),
        };
        $format = match ($unit) {'month' => 'Y-m', 'hour' => 'Y-m-d H', default => 'Y-m-d'};
        $data = [];
        $labels = [];
        for ($i = 0; $i < $count; $i++) {
            $date = $start->modify("+$i $unit");
            $key = $date->format($format);
            $data[$key] = 0;
            $labels[] = $date->format(match ($unit) {'month' => 'm/Y', 'hour' => 'H:00', default => 'd/m'});
        }
        if ($DB->get_manager()->table_exists('logstore_standard_log')) {
            $where = self::scope($courses);
            $params = ['since' => $start->getTimestamp(), 'until' => time()];
            if ($event !== null) {
                $where .= ' AND eventname = :event';
                $params['event'] = $event;
            }
            $rows = $DB->get_records_sql("SELECT FLOOR(timecreated / 3600) AS bucket, COUNT(*) AS amount
                FROM {logstore_standard_log} WHERE $where AND anonymous = 0 AND origin = 'web'
                AND timecreated >= :since AND timecreated <= :until GROUP BY FLOOR(timecreated / 3600)", $params);
            foreach ($rows as $row) {
                $key = (new \DateTimeImmutable('@' . ((int) $row->bucket * HOURSECS)))->setTimezone($zone)->format($format);
                if (array_key_exists($key, $data)) {
                    $data[$key] += (int) $row->amount;
                }
            }
        }
        return [$labels, array_values($data)];
    }

    public static function online(array $courses, int $minutes, bool $sitewide): int {
        global $DB;
        if ($sitewide) {
            return $DB->count_records_select('user', 'deleted = 0 AND suspended = 0 AND id <> ? AND lastaccess >= ?',
                [guest_user()->id, time() - $minutes * MINSECS]);
        }
        if (!$DB->get_manager()->table_exists('logstore_standard_log')) {
            return 0;
        }
        $scope = self::scope($courses);
        return (int) $DB->get_field_sql("SELECT COUNT(DISTINCT userid) FROM {logstore_standard_log}
            WHERE $scope AND userid > 0 AND anonymous = 0 AND origin = 'web' AND timecreated >= ?",
            [time() - $minutes * MINSECS]);
    }

    public static function mean_time(array $courses, int $days): ?float {
        global $DB;
        if (!$DB->get_manager()->table_exists('logstore_standard_log')) {
            return null;
        }
        $scope = self::scope($courses);
        $result = $DB->get_record_sql("SELECT SUM(CASE WHEN previous IS NOT NULL AND timecreated - previous <= 1200
                THEN timecreated - previous ELSE 0 END) AS seconds,
            SUM(CASE WHEN previous IS NULL OR timecreated - previous > 1200 THEN 1 ELSE 0 END) AS sessions
            FROM (SELECT timecreated, LAG(timecreated) OVER (PARTITION BY userid ORDER BY timecreated) AS previous
                FROM {logstore_standard_log} WHERE $scope AND userid > 0 AND anonymous = 0 AND origin = 'web'
                AND timecreated >= :since AND timecreated <= :until) activity",
            ['since' => time() - ($days ?: 365) * DAYSECS, 'until' => time()]);
        return !empty($result->sessions) ? (float) $result->seconds / $result->sessions / MINSECS : null;
    }

    public static function rankings(array $courses, int $days): array {
        global $DB;
        if (!$DB->get_manager()->table_exists('logstore_standard_log')) {
            return [];
        }
        $scope = self::scope($courses);
        return $DB->get_records_sql("SELECT courseid, COUNT(*) AS visits, COUNT(DISTINCT userid) AS users
            FROM {logstore_standard_log} WHERE $scope AND eventname = :event AND anonymous = 0
            AND userid > 0 AND origin = 'web' AND timecreated >= :since GROUP BY courseid ORDER BY visits DESC",
            ['event' => '\\core\\event\\course_viewed', 'since' => $days ? time() - $days * DAYSECS : 0]);
    }

    public static function audit_series(string $table, int $days, string $where = '1=1', array $params = []): array {
        global $DB;
        $start = (new \DateTimeImmutable('today', \core_date::get_user_timezone_object()))->modify('-' . ($days - 1) . ' days');
        $data = [];
        $labels = [];
        for ($i = 0; $i < $days; $i++) {
            $date = $start->modify("+$i days");
            $data[$date->format('Y-m-d')] = 0;
            $labels[] = $date->format('d/m');
        }
        $rows = $DB->get_records_sql("SELECT FLOOR(timecreated / 3600) AS bucket, COUNT(*) AS amount
            FROM {{$table}} WHERE $where AND timecreated >= :auditstart AND timecreated <= :auditend
            GROUP BY FLOOR(timecreated / 3600)", $params + ['auditstart' => $start->getTimestamp(), 'auditend' => time()]);
        foreach ($rows as $row) {
            $key = (new \DateTimeImmutable('@' . ((int) $row->bucket * HOURSECS)))
                ->setTimezone(\core_date::get_user_timezone_object())->format('Y-m-d');
            if (isset($data[$key])) {
                $data[$key] += (int) $row->amount;
            }
        }
        return [$labels, array_values($data)];
    }
}
