<?php
declare(strict_types=1);

final class Security
{
    public static function sendHeaders(): void
    {
        if (headers_sent()) {
            return;
        }

        header('X-Frame-Options: DENY');
        header('X-Content-Type-Options: nosniff');
        header('X-XSS-Protection: 1; mode=block');
        header('Referrer-Policy: strict-origin-when-cross-origin');

        if (app_is_https()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }

        header(self::contentSecurityPolicyHeader());
    }

    public static function contentSecurityPolicyHeader(): string
    {
        return "Content-Security-Policy: default-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'; object-src 'none'; img-src 'self' data: https:; font-src 'self' data: https:; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline' https://accounts.google.com https://www.google.com https://www.gstatic.com; connect-src 'self' https:; upgrade-insecure-requests";
    }

    public static function h(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    public static function stripHtml(?string $value): string
    {
        return trim(strip_tags((string) $value));
    }

    public static function sanitizeText(?string $value, int $maxLength = 0): string
    {
        $text = self::stripHtml($value);
        $text = preg_replace('/[\x00-\x1F\x7F]/u', '', $text) ?? '';

        if ($maxLength > 0) {
            $text = mb_substr($text, 0, $maxLength);
        }

        return $text;
    }

    public static function validateEmail(string $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function validateUrl(string $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_URL) !== false;
    }

    public static function validateInteger(mixed $value, ?int $min = null, ?int $max = null): bool
    {
        if (filter_var($value, FILTER_VALIDATE_INT) === false) {
            return false;
        }

        $intValue = (int) $value;
        if ($min !== null && $intValue < $min) {
            return false;
        }

        if ($max !== null && $intValue > $max) {
            return false;
        }

        return true;
    }

    public static function validateNumber(mixed $value, ?float $min = null, ?float $max = null): bool
    {
        if (!is_numeric($value)) {
            return false;
        }

        $number = (float) $value;
        if ($min !== null && $number < $min) {
            return false;
        }

        if ($max !== null && $number > $max) {
            return false;
        }

        return true;
    }

    public static function validateLength(string $value, int $minLength = 0, ?int $maxLength = null): bool
    {
        $length = mb_strlen($value);
        if ($length < $minLength) {
            return false;
        }

        if ($maxLength !== null && $length > $maxLength) {
            return false;
        }

        return true;
    }

    public static function validateAllowedCharacters(string $value, string $pattern): bool
    {
        return preg_match($pattern, $value) === 1;
    }

    public static function csrfToken(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return '';
        }

        if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || $_SESSION['csrf_token'] === '') {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    public static function csrfField(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . self::h(self::csrfToken()) . '">';
    }

    public static function verifyCsrf(?string $token): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return false;
        }

        $stored = $_SESSION['csrf_token'] ?? '';
        return is_string($stored) && $stored !== '' && is_string($token) && $token !== '' && hash_equals($stored, $token);
    }

    public static function requireCsrf(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }

        $token = (string) ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if (!self::verifyCsrf($token)) {
            http_response_code(419);
            exit('CSRF validation failed.');
        }
    }

    public static function securePasswordHash(string $password): string
    {
        $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
        return password_hash($password, $algo);
    }

    public static function validateUpload(array $file, int $maxBytes = APP_MAX_UPLOAD_BYTES, ?array $allowedMimeTypes = null): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'File upload failed.'];
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > $maxBytes) {
            return ['ok' => false, 'error' => 'File exceeds the allowed size.'];
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');
        $mime = '';

        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $mime = (string) finfo_file($finfo, $tmpName);
                finfo_close($finfo);
            }
        }

        $mimeWhitelist = $allowedMimeTypes ?? APP_ALLOWED_UPLOAD_MIME_TYPES;
        if ($mime !== '' && !in_array($mime, $mimeWhitelist, true)) {
            return ['ok' => false, 'error' => 'Unsupported file type.'];
        }

        $extension = strtolower((string) pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        $randomName = bin2hex(random_bytes(16)) . ($extension !== '' ? '.' . $extension : '');

        return [
            'ok' => true,
            'mime' => $mime,
            'name' => $randomName,
        ];
    }
}
