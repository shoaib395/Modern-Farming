<?php
declare(strict_types=1);

final class Auth
{
    public static function isLoggedIn(): bool
    {
        return isset($_SESSION['user']);
    }

    public static function currentUser(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function sanitizeSessionUser(array $user): array
    {
        unset($user['password'], $user['remember_token_hash'], $user['remember_token_expires_at']);
        return $user;
    }

    public static function login(Database $db, array $user, bool $rememberMe = false): void
    {
        session_regenerate_id(true);
        $_SESSION['user'] = self::sanitizeSessionUser($user);
        $_SESSION['last_activity'] = time();

        if ($rememberMe) {
            self::issueRememberMeToken($db, (int) $user['userId']);
        }
    }

    public static function logout(bool $redirect = true): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];

            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', (bool) $params['secure'], (bool) $params['httponly']);
            }

            session_destroy();
        }

        if ($redirect) {
            session_start();
            set_flash('success', 'Logged out successfully.');
            redirect('/login.php');
        }
    }

    public static function requireLogin(): void
    {
        if (!self::isLoggedIn()) {
            set_flash('error', 'Please login first.');
            redirect('/login.php');
        }
    }

    public static function requireRole(array $roles): void
    {
        self::requireLogin();

        $user = self::currentUser();
        if (!$user || !in_array($user['role'], $roles, true)) {
            set_flash('error', 'You are not authorized to access this page.');
            redirect('/dashboard.php');
        }
    }

    public static function issueRememberMeToken(Database $db, int $userId): void
    {
        $selector = bin2hex(random_bytes(12));
        $validator = bin2hex(random_bytes(32));
        $selectorHash = hash('sha256', $selector);
        $validatorHash = hash('sha256', $validator);
        $userAgentHash = hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown'));
        $expiresAt = date('Y-m-d H:i:s', time() + (APP_REMEMBER_ME_DAYS * 86400));

        $db->query('INSERT INTO security_remember_tokens (userId, selector_hash, validator_hash, user_agent_hash, expires_at) VALUES (?, ?, ?, ?, ?)', [
            $userId,
            $selectorHash,
            $validatorHash,
            $userAgentHash,
            $expiresAt,
        ]);

        setcookie('remember_me', $selector . ':' . $validator, [
            'expires' => time() + (APP_REMEMBER_ME_DAYS * 86400),
            'path' => '/',
            'secure' => app_is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    public static function attemptRememberMeLogin(Database $db): bool
    {
        $cookie = (string) ($_COOKIE['remember_me'] ?? '');
        if ($cookie === '' || !str_contains($cookie, ':')) {
            return false;
        }

        [$selector, $validator] = explode(':', $cookie, 2);
        $selectorHash = hash('sha256', $selector);
        $validatorHash = hash('sha256', $validator);
        $userAgentHash = hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown'));

        $token = $db->query('SELECT tokenId, userId, validator_hash, user_agent_hash, expires_at FROM security_remember_tokens WHERE selector_hash = ? LIMIT 1', [$selectorHash])->fetch();
        if (!$token || strtotime((string) $token['expires_at']) < time() || !hash_equals((string) $token['user_agent_hash'], $userAgentHash) || !hash_equals((string) $token['validator_hash'], $validatorHash)) {
            self::clearRememberMeCookie();
            return false;
        }

        $user = $db->query('SELECT userId, name, email, phone, role, google_id FROM users WHERE userId = ? LIMIT 1', [(int) $token['userId']])->fetch();
        if (!$user) {
            self::clearRememberMeCookie();
            return false;
        }

        session_regenerate_id(true);
        $_SESSION['user'] = self::sanitizeSessionUser($user);
        $_SESSION['last_activity'] = time();

        $db->query('UPDATE security_remember_tokens SET last_used_at = NOW() WHERE tokenId = ?', [(int) $token['tokenId']]);
        return true;
    }

    public static function clearRememberMeCookie(): void
    {
        setcookie('remember_me', '', time() - 3600, '/', '', app_is_https(), true);
    }
}
require_once __DIR__ . '/../config/init.php';

function require_login(): void
{
    Auth::requireLogin();
}

function require_role(array $roles): void
{
    Auth::requireRole($roles);
}
