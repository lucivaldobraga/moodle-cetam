<?php
defined('MOODLE_INTERNAL') || die();

const LOCAL_CETAMBI_VIDEO_PREFIX = 'cetambi-video-';

function local_cetambi_video_settings(): ?array {
    global $CFG;
    $path = $CFG->local_cetambi_jitsi_settings_file ?? $CFG->dataroot . '/cetambi-jitsi.json';
    if (!is_readable($path)) {
        return null;
    }
    $settings = json_decode(file_get_contents($path), true);
    if (is_array($settings) && isset($settings['secret_encrypted'])) {
        try {
            $settings['secret'] = \core\encryption::decrypt((string)$settings['secret_encrypted']);
        } catch (\Throwable $e) {
            return null; // Fail closed without disclosing credentials or cipher details.
        }
    }
    if (!is_array($settings) || !is_string($settings['host'] ?? null)
            || !preg_match('/^(?:[a-z0-9-]+\.)+[a-z]{2,}$/D', $settings['host'])
            || !is_string($settings['appid'] ?? null) || $settings['appid'] === ''
            || !is_string($settings['secret'] ?? null) || strlen($settings['secret']) < 32) {
        return null;
    }
    return $settings;
}

function local_cetambi_video_room(cm_info $cm): ?string {
    if ($cm->modname !== 'url' || !preg_match('/^cetambi-video-[a-f0-9]{32}$/D', (string) $cm->idnumber)) {
        return null;
    }
    return $cm->idnumber . '-' . $cm->id;
}

function local_cetambi_video_token(array $settings, string $room, stdClass $user, bool $moderator = false): string {
    $encode = static fn(string $value): string => rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    $header = $encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT'], JSON_THROW_ON_ERROR));
    $affiliation = $moderator ? 'owner' : 'member';
    $claims = $encode(json_encode([
        'iss' => $settings['appid'],
        'aud' => $settings['appid'],
        'sub' => $settings['host'],
        'room' => $room,
        'exp' => time() + 4 * HOURSECS,
        'nbf' => time() - 30,
        'affiliation' => $affiliation,
        'moderator' => $moderator,
        'context' => [
            'user' => [
                'id' => (string) $user->id,
                'name' => fullname($user),
                'moderator' => $moderator,
                'affiliation' => $affiliation,
            ],
        ],
    ], JSON_THROW_ON_ERROR));
    $signed = $header . '.' . $claims;
    return $signed . '.' . $encode(hash_hmac('sha256', $signed, $settings['secret'], true));
}

function local_cetambi_can_join_video(stdClass $course): bool {
    $context = context_course::instance($course->id);
    return !isguestuser() && (is_enrolled($context, null, '', true)
        || has_capability('moodle/course:manageactivities', $context));
}

/**
 * Garante a existência da tabela de registro de participação/presença em aulas ao vivo.
 */
function local_cetambi_ensure_attendance_table(): void {
    global $DB;
    $dbman = $DB->get_manager();
    $table = new xmldb_table('local_cetambi_attendance');
    if ($dbman->table_exists($table)) {
        return;
    }
    $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
    $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $table->add_field('cmid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $table->add_field('status', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'present');
    $table->add_field('firstjoined', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $table->add_field('lastjoined', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $table->add_field('joincount', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $table->add_field('teacherid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $table->add_field('notes', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, '');
    $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

    $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
    $table->add_index('course_cm_user', XMLDB_INDEX_UNIQUE, ['courseid', 'cmid', 'userid']);
    $dbman->create_table($table);
}

/**
 * Registra automaticamente a participação do estudante quando ele entra na aula ao vivo.
 */
function local_cetambi_record_video_join(int $courseid, int $cmid, int $userid): void {
    global $DB;
    $lock = \core\lock\lock_config::get_lock_factory('local_cetambi')
        ->get_lock("attendance-$courseid-$cmid", 10);
    if (!$lock) {
        throw new moodle_exception('locktimeout');
    }
    try {
        local_cetambi_ensure_attendance_table();
        $now = time();
        $existing = $DB->get_record('local_cetambi_attendance', [
            'courseid' => $courseid,
            'cmid' => $cmid,
            'userid' => $userid,
        ]);
        if ($existing) {
            $existing->lastjoined = $now;
            $existing->joincount = (int) $existing->joincount + 1;
            if ((int) $existing->firstjoined === 0) {
                $existing->firstjoined = $now;
            }
            if (!$existing->teacherid && in_array($existing->status, ['absent', 'present'], true)) {
                $existing->status = 'pending';
            }
            $existing->timemodified = $now;
            $DB->update_record('local_cetambi_attendance', $existing);
        } else {
            $DB->insert_record('local_cetambi_attendance', (object) [
                'courseid' => $courseid,
                'cmid' => $cmid,
                'userid' => $userid,
                'status' => 'pending',
                'firstjoined' => $now,
                'lastjoined' => $now,
                'joincount' => 1,
                'teacherid' => 0,
                'notes' => 'Entrada registrada automaticamente; frequência a confirmar pelo professor.',
                'timemodified' => $now,
            ]);
        }
    } catch (Throwable $e) {
        error_log('Falha ao registrar entrada na aula: ' . $e->getMessage());
        throw $e;
    } finally {
        $lock->release();
    }
}

require_once __DIR__ . '/video-tempo.php';

/** A browser connection report alone must not certify academic attendance. */
function local_cetambi_attendance_status(?stdClass $record): string {
    if (!$record) { return 'absent'; }
    if ($record->status === 'present' && empty($record->teacherid) && !empty($record->joincount)) {
        return 'pending';
    }
    return $record->status;
}
