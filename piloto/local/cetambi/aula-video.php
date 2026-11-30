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
    $claims = $encode(json_encode([
        'iss' => $settings['appid'], 'aud' => $settings['appid'], 'sub' => $settings['host'],
        'room' => $room, 'exp' => time() + 4 * HOURSECS,
        'context' => ['user' => ['id' => (string) $user->id, 'name' => fullname($user), 'moderator' => $moderator]],
    ], JSON_THROW_ON_ERROR));
    $signed = $header . '.' . $claims;
    return $signed . '.' . $encode(hash_hmac('sha256', $signed, $settings['secret'], true));
}

function local_cetambi_can_join_video(stdClass $course): bool {
    $context = context_course::instance($course->id);
    return !isguestuser() && (is_enrolled($context, null, '', true)
        || has_capability('moodle/course:manageactivities', $context));
}
