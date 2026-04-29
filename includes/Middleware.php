<?php
declare(strict_types=1);

final class Middleware
{
    public static function boot(Database $db): void
    {
        Security::sendHeaders();
        self::configureSession();
        self::ensureSchema($db);
        self::enforceSessionTimeout();
    }

    public static function configureSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_name('modern_farming_session');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => app_is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_start();
    }

    public static function ensureSchema(Database $db): void
    {
        $db->execute('CREATE TABLE IF NOT EXISTS security_login_attempts (
            attemptId INT AUTO_INCREMENT PRIMARY KEY,
            identifier VARCHAR(191) NOT NULL,
            attempts INT NOT NULL DEFAULT 0,
            locked_until DATETIME NULL,
            last_attempt_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_security_login_attempts_identifier (identifier)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        $db->execute('CREATE TABLE IF NOT EXISTS security_remember_tokens (
            tokenId INT AUTO_INCREMENT PRIMARY KEY,
            userId INT NOT NULL,
            selector_hash CHAR(64) NOT NULL,
            validator_hash CHAR(64) NOT NULL,
            user_agent_hash CHAR(64) NOT NULL,
            expires_at DATETIME NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            last_used_at TIMESTAMP NULL DEFAULT NULL,
            UNIQUE KEY uniq_selector_hash (selector_hash),
            INDEX idx_user_id (userId),
            INDEX idx_expires_at (expires_at),
            CONSTRAINT fk_security_remember_tokens_user FOREIGN KEY (userId) REFERENCES users(userId) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }

    public static function enforceSessionTimeout(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE || !isset($_SESSION['user'])) {
            return;
        }

        $lastActivity = (int) ($_SESSION['last_activity'] ?? time());
        if (time() - $lastActivity > APP_SESSION_TIMEOUT) {
            Auth::logout(false);
            return;
        }

        $_SESSION['last_activity'] = time();
    }

    public static function loginThrottleKey(string $email): string
    {
        return strtolower(trim($email)) . '|' . (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    }

    public static function isLoginLocked(Database $db, string $email): bool
    {
        $identifier = self::loginThrottleKey($email);
        $row = $db->query('SELECT attempts, locked_until FROM security_login_attempts WHERE identifier = ?', [$identifier])->fetch();

        if (!$row) {
            return false;
        }

        $lockedUntil = $row['locked_until'] ?? null;
        return $lockedUntil !== null && strtotime((string) $lockedUntil) > time();
    }

    public static function recordLoginFailure(Database $db, string $email): void
    {
        $identifier = self::loginThrottleKey($email);
        $row = $db->query('SELECT attemptId, attempts FROM security_login_attempts WHERE identifier = ?', [$identifier])->fetch();

        if ($row) {
            $attempts = ((int) $row['attempts']) + 1;
            $lockedUntil = $attempts >= APP_LOGIN_MAX_ATTEMPTS ? date('Y-m-d H:i:s', time() + APP_LOGIN_LOCK_SECONDS) : null;
            $db->query('UPDATE security_login_attempts SET attempts = ?, locked_until = ?, last_attempt_at = NOW() WHERE attemptId = ?', [$attempts, $lockedUntil, (int) $row['attemptId']]);
            return;
        }

        $lockedUntil = APP_LOGIN_MAX_ATTEMPTS <= 1 ? date('Y-m-d H:i:s', time() + APP_LOGIN_LOCK_SECONDS) : null;
        $db->query('INSERT INTO security_login_attempts (identifier, attempts, locked_until, last_attempt_at) VALUES (?, 1, ?, NOW())', [$identifier, $lockedUntil]);
    }

    public static function clearLoginFailures(Database $db, string $email): void
    {
        $identifier = self::loginThrottleKey($email);
        $db->query('DELETE FROM security_login_attempts WHERE identifier = ?', [$identifier]);
    }

    public static function requirePost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method not allowed.');
        }
    }
}
