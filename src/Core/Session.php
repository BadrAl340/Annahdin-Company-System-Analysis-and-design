<?php
// src/Core/Session.php - إدارة الجلسات الآمنة والمهلة الزمنية و CSRF (NFR-006)

namespace App\Core;

class Session
{
    public static function start(array $securityConfig = []): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $name = $securityConfig['session_name'] ?? 'ALNAHDAIN_SESS';
        session_name($name);
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        // التحقق من مهلة عدم النشاط (NFR-006)
        $timeout = (int)($securityConfig['session_timeout_seconds'] ?? 1800);
        if (isset($_SESSION['_last_activity']) && (time() - (int)$_SESSION['_last_activity']) > $timeout) {
            $wasLoggedIn = isset($_SESSION['user_id']);
            self::destroy();
            session_start();
            if ($wasLoggedIn) {
                self::flash('warning', 'تم إنهاء الجلسة تلقائياً بسبب عدم النشاط. يرجى تسجيل الدخول مجدداً.');
            }
        }
        $_SESSION['_last_activity'] = time();

        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    public static function set(string $key, $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function get(string $key, $default = null)
    {
        return array_key_exists($key, $_SESSION) ? $_SESSION[$key] : $default;
    }

    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }

    public static function flash(string $type, string $message): void
    {
        if (!isset($_SESSION['_flashes'])) {
            $_SESSION['_flashes'] = [];
        }
        $_SESSION['_flashes'][] = ['type' => $type, 'message' => $message];
    }

    public static function pullFlashes(): array
    {
        $flashes = $_SESSION['_flashes'] ?? [];
        unset($_SESSION['_flashes']);
        return $flashes;
    }

    public static function csrfToken(): string
    {
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }

    public static function verifyCsrf(?string $token): bool
    {
        if (empty($_SESSION['_csrf_token']) || empty($token)) {
            return false;
        }
        return hash_equals($_SESSION['_csrf_token'], $token);
    }
}
