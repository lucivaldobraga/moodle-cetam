<?php
namespace local_cetambi;
defined('MOODLE_INTERNAL') || die();
/** Server-side burst protection. Caddy supplies the trusted client IP in production. */
final class auth_guard {
    public static function check(\core\hook\after_config $hook): void {
        if (CLI_SCRIPT || (defined('PHPUNIT_TEST') && PHPUNIT_TEST) || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') return;
        $path = parse_url($_SERVER['SCRIPT_NAME'] ?? '', PHP_URL_PATH);
        $limits = ['/login/index.php'=>60, '/login/forgot_password.php'=>10, '/login/signup.php'=>12];
        if (!isset($limits[$path])) return;
        if (!self::reserve($path . ':' . getremoteaddr(), $limits[$path], 900)) {
            http_response_code(429);
            header('Retry-After: 900'); header('Cache-Control: no-store');
            header('Content-Type: text/html; charset=utf-8');
            echo '<!doctype html><html lang="pt-BR"><meta charset="utf-8"><title>Tente novamente</title><p>Muitas tentativas. Aguarde 15 minutos antes de tentar novamente.</p></html>';
            exit;
        }
    }
    public static function reserve(string $scope, int $limit, int $window): bool {
        $key = hash('sha256', $scope);
        $lock = \core\lock\lock_config::get_lock_factory('local_cetambi_auth')->get_lock($key, 3);
        if (!$lock) return false;
        try {
            $path = make_localcache_directory('local_cetambi_auth') . '/' . $key;
            $now = time();
            $state = is_file($path) ? json_decode(file_get_contents($path), true) : null;
            if (!is_array($state) || ($state['until'] ?? 0) <= $now) $state = ['until'=>$now+$window, 'count'=>0];
            if ($state['count'] >= $limit) return false;
            $state['count']++;
            if (file_put_contents($path, json_encode($state), LOCK_EX) === false) return false;
            @chmod($path, 0600);
            return true;
        } finally { $lock->release(); }
    }
}
