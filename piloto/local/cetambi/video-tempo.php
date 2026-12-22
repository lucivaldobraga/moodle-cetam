<?php
/** Time confirmed by Jitsi join/leave events and periodic connection checks. */
defined('MOODLE_INTERNAL') || die();

function local_cetambi_ensure_video_sessions(): void {
    global $DB;
    $dbman = $DB->get_manager();
    $table = new xmldb_table('local_cetambi_video_session');
    if ($dbman->table_exists($table)) { return; }
    $lock = \core\lock\lock_config::get_lock_factory('local_cetambi')->get_lock('video-session-schema', 10);
    if (!$lock) { throw new moodle_exception('locktimeout'); }
    try {
        if ($dbman->table_exists($table)) { return; }
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        foreach (['courseid', 'cmid', 'userid', 'started', 'lastseen', 'ended'] as $name) {
            $table->add_field($name, XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        }
        $table->add_field('sessionkey', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('lesson_user', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'cmid', 'userid']);
        $table->add_index('sessionkey', XMLDB_INDEX_NOTUNIQUE, ['sessionkey']);
        $dbman->create_table($table);
    } finally { $lock->release(); }
}

function local_cetambi_record_video_event(int $courseid, int $cmid, int $userid, string $sessionkey, string $event): void {
    global $DB;
    if (!preg_match('/^[a-f0-9]{32}$/D', $sessionkey) || !in_array($event, ['join', 'ping', 'leave'], true)) {
        throw new invalid_parameter_exception('Invalid video session event');
    }
    local_cetambi_ensure_video_sessions();
    $lock = \core\lock\lock_config::get_lock_factory('local_cetambi')->get_lock("attendance-$courseid-$cmid", 10);
    if (!$lock) { throw new moodle_exception('locktimeout'); }
    try {
        $now = time();
        $matches = $DB->get_records('local_cetambi_video_session', [
            'courseid' => $courseid, 'cmid' => $cmid, 'userid' => $userid, 'sessionkey' => $sessionkey,
        ], 'id DESC', '*', 0, 1);
        $session = $matches ? reset($matches) : null;
        if ($event === 'join') {
            // Duplicate join requests must not add extra accesses or overlapping sessions.
            if ($session && !$session->ended && $now - $session->lastseen <= 90) { return; }
            $DB->insert_record('local_cetambi_video_session', (object)[
                'courseid' => $courseid, 'cmid' => $cmid, 'userid' => $userid,
                'sessionkey' => $sessionkey, 'started' => $now, 'lastseen' => $now, 'ended' => 0,
            ]);
        } elseif ($session && !$session->ended) {
            if ($now - $session->lastseen > 90) {
                // Do not count an unconfirmed connection gap as attendance.
                $session->ended = $session->lastseen;
                $DB->update_record('local_cetambi_video_session', $session);
                if ($event === 'ping') {
                    $DB->insert_record('local_cetambi_video_session', (object)[
                        'courseid' => $courseid, 'cmid' => $cmid, 'userid' => $userid,
                        'sessionkey' => $sessionkey, 'started' => $now, 'lastseen' => $now, 'ended' => 0,
                    ]);
                }
            } else {
                $session->lastseen = $now;
                if ($event === 'leave') { $session->ended = $now; }
                $DB->update_record('local_cetambi_video_session', $session);
            }
        }
    } finally { $lock->release(); }
    if ($event === 'join') { local_cetambi_record_video_join($courseid, $cmid, $userid); }
}

/** Merge overlapping devices/tabs instead of counting a student twice. */
function local_cetambi_video_durations(int $courseid, int $cmid): array {
    global $DB;
    local_cetambi_ensure_video_sessions();
    $sessions = $DB->get_records('local_cetambi_video_session', ['courseid' => $courseid, 'cmid' => $cmid], 'userid, started, id');
    $ranges = [];
    foreach ($sessions as $session) {
        $ranges[$session->userid][] = [(int)$session->started, (int)$session->lastseen];
    }
    $totals = [];
    foreach ($ranges as $userid => $intervals) {
        $total = 0; $start = null; $end = null;
        foreach ($intervals as [$from, $to]) {
            if ($start === null) { $start = $from; $end = $to; }
            elseif ($from <= $end) { $end = max($end, $to); }
            else { $total += max(0, $end - $start); $start = $from; $end = $to; }
        }
        $totals[$userid] = $total + max(0, $end - $start);
    }
    return $totals;
}

function local_cetambi_video_duration_label(int $seconds): string {
    return sprintf('%02d:%02d:%02d', intdiv($seconds, 3600), intdiv($seconds % 3600, 60), $seconds % 60);
}
