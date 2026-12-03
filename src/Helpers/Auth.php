<?php

namespace App\Helpers;

use App\Config\Database;
use App\Models\ActivityLog;

class Auth
{
    private const REMEMBER_COOKIE = 'jalanyuk_remember';
    private const REMEMBER_DAYS = 30;
    private static bool $rememberChecked = false;

    public static function initSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Auto-login via "Ingat Saya" persistent cookie if session is empty
        if (!isset($_SESSION['user_id']) && !self::$rememberChecked) {
            self::$rememberChecked = true;
            self::loginFromRememberCookie();
        }
    }

    public static function check(): bool
    {
        self::initSession();
        return isset($_SESSION['user_id']);
    }

    public static function user(): ?array
    {
        self::initSession();
        if (!isset($_SESSION['user_id'])) {
            return null;
        }

        if (!isset($_SESSION['user_data'])) {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare("
                SELECT id, username, email, role, full_name, bio, avatar_path,
                       social_instagram, social_tiktok, social_youtube, social_twitter, social_website, created_at
                FROM users WHERE id = :id
            ");
            $stmt->execute([':id' => $_SESSION['user_id']]);
            $user = $stmt->fetch();
            if (!$user) {
                self::logout();
                return null;
            }
            $_SESSION['user_data'] = $user;
        }

        return $_SESSION['user_data'];
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user ? (int)$user['id'] : null;
    }

    public static function role(): string
    {
        $user = self::user();
        return $user['role'] ?? 'Guest';
    }

    public static function isAdmin(): bool
    {
        return self::role() === 'Admin';
    }

    public static function isModerator(): bool
    {
        $role = self::role();
        return $role === 'Moderator' || $role === 'Admin';
    }

    public static function isContributor(): bool
    {
        return self::role() === 'Contributor';
    }

    public static function canManageLocation(array $location): bool
    {
        if (self::isAdmin() || self::isModerator()) {
            return true;
        }
        return self::id() !== null && (int)$location['user_id'] === self::id();
    }

    public static function login(string $usernameOrEmail, string $password, bool $remember = false): bool
    {
        self::initSession();
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username OR email = :email LIMIT 1");
        $stmt->execute([
            ':username' => $usernameOrEmail,
            ':email' => $usernameOrEmail,
        ]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            self::setSessionUser($user);

            if ($remember) {
                self::createRememberToken((int)$user['id']);
            }
            return true;
        }

        return false;
    }

    private static function setSessionUser(array $user): void
    {
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['user_data'] = [
            'id' => (int)$user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'role' => $user['role'],
            'full_name' => $user['full_name'] ?? null,
            'bio' => $user['bio'] ?? null,
            'avatar_path' => $user['avatar_path'] ?? null,
            'social_instagram' => $user['social_instagram'] ?? null,
            'social_tiktok' => $user['social_tiktok'] ?? null,
            'social_youtube' => $user['social_youtube'] ?? null,
            'social_twitter' => $user['social_twitter'] ?? null,
            'social_website' => $user['social_website'] ?? null,
            'created_at' => $user['created_at'] ?? null,
        ];
    }

    public static function createRememberToken(int $userId): void
    {
        try {
            $pdo = Database::getConnection();
            $selector = bin2hex(random_bytes(12));
            $validator = bin2hex(random_bytes(24));
            $validatorHash = hash('sha256', $validator);
            $expiresAt = date('Y-m-d H:i:s', time() + (self::REMEMBER_DAYS * 86400));

            $stmt = $pdo->prepare("
                INSERT INTO remember_tokens (user_id, selector, validator_hash, expires_at)
                VALUES (:user_id, :selector, :validator_hash, :expires_at)
            ");
            $stmt->execute([
                ':user_id' => $userId,
                ':selector' => $selector,
                ':validator_hash' => $validatorHash,
                ':expires_at' => $expiresAt,
            ]);

            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

            setcookie(self::REMEMBER_COOKIE, $selector . ':' . $validator, [
                'expires' => time() + (self::REMEMBER_DAYS * 86400),
                'path' => '/',
                'secure' => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        } catch (\Throwable $e) {
            error_log('[RememberToken Create Error] ' . $e->getMessage());
        }
    }

    private static function loginFromRememberCookie(): void
    {
        $cookieVal = $_COOKIE[self::REMEMBER_COOKIE] ?? '';
        if ($cookieVal === '' || !str_contains($cookieVal, ':')) {
            return;
        }

        [$selector, $validator] = explode(':', $cookieVal, 2);
        if ($selector === '' || $validator === '') {
            self::expireRememberCookie();
            return;
        }

        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare("SELECT * FROM remember_tokens WHERE selector = :selector LIMIT 1");
            $stmt->execute([':selector' => $selector]);
            $token = $stmt->fetch();

            if (!$token || strtotime($token['expires_at']) < time()) {
                if ($token) {
                    $del = $pdo->prepare("DELETE FROM remember_tokens WHERE id = :id");
                    $del->execute([':id' => $token['id']]);
                }
                self::expireRememberCookie();
                return;
            }

            if (!hash_equals($token['validator_hash'], hash('sha256', $validator))) {
                $del = $pdo->prepare("DELETE FROM remember_tokens WHERE id = :id");
                $del->execute([':id' => $token['id']]);
                self::expireRememberCookie();
                return;
            }

            $uStmt = $pdo->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
            $uStmt->execute([':id' => $token['user_id']]);
            $user = $uStmt->fetch();
            if (!$user) {
                self::expireRememberCookie();
                return;
            }

            session_regenerate_id(true);
            self::setSessionUser($user);
            ActivityLog::record('AUTO_LOGIN', 'auth', (int)$user['id'], 'Login otomatis melalui cookie Ingat Saya', (int)$user['id'], $user['username']);
        } catch (\Throwable $e) {
            error_log('[RememberToken Verify Error] ' . $e->getMessage());
        }
    }

    private static function clearRememberToken(): void
    {
        $cookieVal = $_COOKIE[self::REMEMBER_COOKIE] ?? '';
        if ($cookieVal !== '' && str_contains($cookieVal, ':')) {
            [$selector] = explode(':', $cookieVal, 2);
            try {
                $pdo = Database::getConnection();
                $stmt = $pdo->prepare("DELETE FROM remember_tokens WHERE selector = :selector");
                $stmt->execute([':selector' => $selector]);
            } catch (\Throwable $e) {
                // ignore
            }
        }
        self::expireRememberCookie();
    }

    private static function expireRememberCookie(): void
    {
        if (!headers_sent()) {
            setcookie(self::REMEMBER_COOKIE, '', [
                'expires' => time() - 3600,
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
        unset($_COOKIE[self::REMEMBER_COOKIE]);
    }

    public static function logout(): void
    {
        self::initSession();
        self::clearRememberToken();
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }
        session_destroy();
    }

    public static function refresh(): void
    {
        self::initSession();
        unset($_SESSION['user_data']);
        self::user();
    }

    public static function setFlash(string $type, string $message): void
    {
        self::initSession();
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    public static function getFlash(): ?array
    {
        self::initSession();
        if (isset($_SESSION['flash'])) {
            $flash = $_SESSION['flash'];
            unset($_SESSION['flash']);
            return $flash;
        }
        return null;
    }

    public static function sanitizeInternalUrl(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }
        $url = trim($url);
        if ($url === '' || !str_starts_with($url, '/') || str_starts_with($url, '//')) {
            return null;
        }
        $path = parse_url($url, PHP_URL_PATH) ?: '';
        if (in_array($path, ['/login', '/register', '/logout', '/forgot-password', '/reset-password'], true)) {
            return null;
        }
        return $url;
    }

    public static function setIntendedUrl(?string $url): void
    {
        self::initSession();
        $safe = self::sanitizeInternalUrl($url);
        if ($safe !== null) {
            $_SESSION['intended_url'] = $safe;
        }
    }

    public static function pullIntendedUrl(string $default = '/'): string
    {
        self::initSession();
        $url = $_SESSION['intended_url'] ?? null;
        unset($_SESSION['intended_url']);
        return self::sanitizeInternalUrl($url) ?? $default;
    }

    public static function redirectToLogin(?string $intendedUrl = null, ?string $message = null): void
    {
        $target = self::sanitizeInternalUrl($intendedUrl ?? ($_SERVER['REQUEST_URI'] ?? '/'));
        if ($target !== null) {
            self::setIntendedUrl($target);
        }
        if ($message !== null) {
            self::setFlash('warning', $message);
        }
        $loginUrl = $target ? '/login?redirect=' . urlencode($target) : '/login';
        header('Location: ' . $loginUrl);
        exit;
    }
}
