<?php
declare(strict_types=1);

const APP_SESSION_TIMEOUT = 1800;
const APP_LOGIN_MAX_ATTEMPTS = 5;
const APP_LOGIN_LOCK_SECONDS = 900;
const APP_REMEMBER_ME_DAYS = 30;
const APP_MAX_UPLOAD_BYTES = 2097152;
const APP_ALLOWED_UPLOAD_MIME_TYPES = [
    'image/jpeg',
    'image/png',
    'image/gif',
    'image/webp',
    'application/pdf',
];

function app_is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (string) ($_SERVER['SERVER_PORT'] ?? '') === '443';
}

function app_base_url(): string
{
    $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    if ($scriptName === '') {
        return '';
    }

    $publicPos = strpos($scriptName, '/public/');
    if ($publicPos !== false) {
        $base = substr($scriptName, 0, $publicPos);
        return $base === '/' ? '' : rtrim($base, '/');
    }

    $base = rtrim(str_replace('/index.php', '', $scriptName), '/');
    return $base === '/' ? '' : $base;
}

function app_csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return '';
    }

    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || $_SESSION['csrf_token'] === '') {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(app_csrf_token()) . '">';
}

function require_csrf_token(): void
{
    Security::requireCsrf();
}

function h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function strip_html_tags_safe(?string $value): string
{
    return trim(strip_tags((string) $value));
}

function sanitize_text_input(?string $value, int $maxLength = 0): string
{
    $text = strip_html_tags_safe($value);
    $text = preg_replace('/[\x00-\x1F\x7F]/u', '', $text) ?? '';

    if ($maxLength > 0) {
        $text = mb_substr($text, 0, $maxLength);
    }

    return $text;
}

function validate_email_address(string $value): bool
{
    return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
}

function validate_url_address(string $value): bool
{
    return filter_var($value, FILTER_VALIDATE_URL) !== false;
}

function validate_integer_value(mixed $value, ?int $min = null, ?int $max = null): bool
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

function validate_numeric_value(mixed $value, ?float $min = null, ?float $max = null): bool
{
    if (!is_numeric($value)) {
        return false;
    }

    $floatValue = (float) $value;
    if ($min !== null && $floatValue < $min) {
        return false;
    }

    if ($max !== null && $floatValue > $max) {
        return false;
    }

    return true;
}

function validate_string_length(string $value, int $minLength = 0, ?int $maxLength = null): bool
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

function validate_allowed_characters(string $value, string $pattern): bool
{
    return preg_match($pattern, $value) === 1;
}
