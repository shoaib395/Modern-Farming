<?php
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/../includes/Database.php';
require_once __DIR__ . '/../includes/Security.php';
require_once __DIR__ . '/../includes/Middleware.php';
require_once __DIR__ . '/../includes/Auth.php';

if (file_exists(__DIR__ . '/../.env')) {
    $lines = file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $trimmedLine = trim($line);
        if ($trimmedLine === '' || strpos($trimmedLine, '#') === 0) {
            continue;
        }

        $parts = explode('=', $trimmedLine, 2);
        if (count($parts) === 2) {
            $key = trim($parts[0]);
            $value = trim($parts[1]);
            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }
}

require_once __DIR__ . '/db.php';

if (!defined('BASE_URL')) {
    define('BASE_URL', app_base_url());
}

if (!defined('OPENWEATHER_API_KEY')) {
    define('OPENWEATHER_API_KEY', getenv('OPENWEATHER_API_KEY') ?: '');
}

if (!defined('GEMINI_API_KEY')) {
    define('GEMINI_API_KEY', getenv('GEMINI_API_KEY') ?: '');
}

if (!defined('GEMINI_MODEL')) {
    define('GEMINI_MODEL', getenv('GEMINI_MODEL') ?: 'gemini-2.0-flash');
}

if (!defined('GROQ_API_KEY')) {
    define('GROQ_API_KEY', getenv('GROQ_API_KEY') ?: '');
}

if (!defined('GROQ_MODEL')) {
    define('GROQ_MODEL', getenv('GROQ_MODEL') ?: 'llama-3.3-70b-versatile');
}

if (!defined('GROQ_VISION_MODEL')) {
    define('GROQ_VISION_MODEL', getenv('GROQ_VISION_MODEL') ?: 'meta-llama/llama-4-scout-17b-16e-instruct');
}

if (!defined('GOOGLE_CLIENT_ID')) {
    define('GOOGLE_CLIENT_ID', getenv('GOOGLE_CLIENT_ID') ?: '');
}

if (!defined('GOOGLE_CLIENT_SECRET')) {
    define('GOOGLE_CLIENT_SECRET', getenv('GOOGLE_CLIENT_SECRET') ?: '');
}

require_once __DIR__ . '/../includes/google_oauth.php';

if ($pdo instanceof PDO) {
    $pdo = new Database($pdo);
}

Middleware::boot($pdo);

ensure_google_oauth_schema($pdo);

function redirect(string $path): void
{
    header('Location: ' . BASE_URL . $path);
    exit;
}

function is_logged_in(): bool
{
    return Auth::isLoggedIn();
}

function current_user(): ?array
{
    return Auth::currentUser();
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function esc(?string $value): string
{
    return h($value);
}

function role_home(string $role): string
{
    return match ($role) {
        'admin' => '/admin.php',
        'buyer' => '/buyer.php',
        'farmer' => '/farmer.php',
        'supplier' => '/supplier.php',
        'advisor' => '/advisor.php',
        default => '/dashboard.php',
    };
}
