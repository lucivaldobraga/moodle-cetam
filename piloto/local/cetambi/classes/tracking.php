<?php
namespace local_cetambi;
defined('MOODLE_INTERNAL') || die();

final class tracking {
    public static function classify(string $agent): array {
        $tablet = preg_match('/iPad|Tablet|Android(?!.*Mobile)|Silk/i', $agent);
        $mobile = preg_match('/Mobile|iPhone|iPod|Windows Phone/i', $agent);
        $os = match (true) {
            (bool) preg_match('/Windows Phone/i', $agent) => 'Windows Phone',
            (bool) preg_match('/Android/i', $agent) => 'Android',
            (bool) preg_match('/iPad|iPhone|iPod/i', $agent) => 'iOS / iPadOS',
            (bool) preg_match('/Windows/i', $agent) => 'Windows',
            (bool) preg_match('/CrOS/i', $agent) => 'ChromeOS',
            (bool) preg_match('/Macintosh|Mac OS/i', $agent) => 'macOS',
            (bool) preg_match('/Linux|X11/i', $agent) => 'Linux',
            default => 'Desconhecido',
        };
        return [$tablet ? 'tablet' : ($mobile ? 'mobile' : ($os !== 'Desconhecido' ? 'desktop' : 'unknown')), $os];
    }

    public static function browser(\core\hook\output\before_http_headers $hook): void {
        global $DB, $USER;
        if (CLI_SCRIPT || !isloggedin() || isguestuser() || empty($_SERVER['HTTP_USER_AGENT'])) {
            return;
        }
        [$device, $os] = self::classify(substr($_SERVER['HTTP_USER_AGENT'], 0, 512));
        $key = ['userid' => $USER->id, 'timebucket' => (int) floor(time() / HOURSECS), 'device' => $device, 'os' => $os];
        if (!$DB->record_exists('local_cetambi_devices', $key)) {
            try {
                $DB->insert_record('local_cetambi_devices', (object) ($key + ['timecreated' => time()]));
            } catch (\dml_write_exception $exception) {
                // Concurrent tabs may register the same hourly observation.
                if (!$DB->record_exists('local_cetambi_devices', $key)) {
                    throw $exception;
                }
            }
        }
    }

    public static function recovery_begin(array $credentials): array {
        global $DB, $CFG;
        $params = ['deleted' => 0, 'suspended' => 0, 'mnethostid' => $CFG->mnet_localhost_id];
        if ($credentials['username'] !== '') {
            $user = $DB->get_record('user', $params + ['username' => \core_text::strtolower($credentials['username'])]);
        } else {
            $user = $DB->get_record_sql('SELECT * FROM {user} WHERE deleted = 0 AND suspended = 0
                AND mnethostid = :host AND LOWER(email) = :email',
                ['host' => $CFG->mnet_localhost_id, 'email' => \core_text::strtolower($credentials['email'])], IGNORE_MULTIPLE);
        }
        $before = $user ? $DB->get_record('user_password_resets', ['userid' => $user->id]) : false;
        $id = $DB->insert_record('local_cetambi_resets', (object) [
            'userid' => $user->id ?? 0, 'timecreated' => time(), 'status' => 'pending',
        ]);
        return [$id, $user, $before];
    }

    public static function recovery_end(array $request, bool $failed = false): void {
        global $DB, $CFG;
        [$id, $user, $before] = $request;
        $after = $user ? $DB->get_record('user_password_resets', ['userid' => $user->id]) : false;
        $changed = $after && (!$before || $after->id != $before->id
            || $after->timererequested != $before->timererequested);
        $status = $failed ? 'failed' : (!$user || empty($user->confirmed) ? 'unavailable'
            : ($changed ? 'sent' : ($after ? 'already_sent' : 'instructions')));
        if ((!empty($CFG->noemailever) || !empty($user->emailstop)) && in_array($status, ['sent', 'instructions'], true)) {
            $status = 'disabled';
        }
        $DB->update_record('local_cetambi_resets', (object) ['id' => $id, 'status' => $status,
            'timesent' => in_array($status, ['sent', 'instructions'], true) ? time() : 0,
            'resetref' => $after->id ?? 0,
            'expires' => $after ? $after->timerequested + $CFG->pwresettime : 0]);
    }

    public static function password_used(\core\event\user_password_updated $event): void {
        if (empty($event->other['forgottenreset'])) {
            return;
        }
        self::recovery_used((int) $event->relateduserid);
    }

    public static function recovery_used(int $userid): void {
        global $DB;
        $record = $DB->get_records_select('local_cetambi_resets',
            'userid = ? AND resetref > 0 AND timesent > 0 AND expires >= ?',
            [$userid, time()], 'id DESC', '*', 0, 1);
        if ($record) {
            $record = reset($record);
            $DB->set_field('local_cetambi_resets', 'timeused', time(),
                ['userid' => $userid, 'resetref' => $record->resetref]);
        }
    }
}
