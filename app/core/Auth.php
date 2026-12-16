<?php
/**
 * Auth – Session-based admin authentication helper.
 */
class Auth
{
    public static function login(string $username): void
    {
        session_regenerate_id(true);
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_user']      = $username;
        $_SESSION['admin_time']      = time();
    }

    public static function logout(): void
    {
        unset($_SESSION['admin_logged_in'], $_SESSION['admin_user'], $_SESSION['admin_time'], $_SESSION['csrf_token']);
        session_regenerate_id(true);
    }

    public static function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function csrfField(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(self::csrfToken(), ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function verifyCsrf(?string $token = null): bool
    {
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        $submitted    = $token ?? ($_POST['csrf_token'] ?? '');
        return $sessionToken !== '' && is_string($submitted) && hash_equals($sessionToken, $submitted);
    }

    public static function isLoggedIn(): bool
    {
        return !empty($_SESSION['admin_logged_in']);
    }

    public static function requireLogin(): void
    {
        if (!self::isLoggedIn()) {
            $base = defined('BASE_PATH') ? BASE_PATH : rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
            header('Location: ' . $base . '/admin/login');
            exit;
        }
    }

    public static function user(): string
    {
        return $_SESSION['admin_user'] ?? '';
    }
}
