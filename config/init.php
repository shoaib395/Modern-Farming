<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';

// Load environment variables from .env file
if (file_exists(__DIR__ . '/../.env')) {
    $lines = file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        // Skip comments
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        
        // Parse KEY=value pairs
        $parts = explode('=', $line, 2);
        if (count($parts) === 2) {
            $key = trim($parts[0]);
            $value = trim($parts[1]);
            putenv("$key=$value");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }
}

// Define constants from environment variables
const BASE_URL = '/ModernFarming/public';
const GEMINI_MODEL = '';
const GROQ_MODEL = '';
const GROQ_VISION_MODEL = '';
const GOOGLE_CLIENT_ID = '';
const GOOGLE_CLIENT_SECRET = '';

// Set constants from environment if available
if (getenv('OPENWEATHER_API_KEY')) define('OPENWEATHER_API_KEY', getenv('OPENWEATHER_API_KEY'));
if (getenv('GEMINI_API_KEY')) define('GEMINI_API_KEY', getenv('GEMINI_API_KEY'));
if (getenv('GEMINI_MODEL')) define('GEMINI_MODEL', getenv('GEMINI_MODEL'));
if (getenv('GROQ_API_KEY')) define('GROQ_API_KEY', getenv('GROQ_API_KEY'));
if (getenv('GROQ_MODEL')) define('GROQ_MODEL', getenv('GROQ_MODEL'));
if (getenv('GROQ_VISION_MODEL')) define('GROQ_VISION_MODEL', getenv('GROQ_VISION_MODEL'));
if (getenv('GOOGLE_CLIENT_ID')) define('GOOGLE_CLIENT_ID', getenv('GOOGLE_CLIENT_ID'));
if (getenv('GOOGLE_CLIENT_SECRET')) define('GOOGLE_CLIENT_SECRET', getenv('GOOGLE_CLIENT_SECRET'));

require_once __DIR__ . '/../includes/google_oauth.php';

ensure_google_oauth_schema($pdo);

function redirect(string $path): void
{
    header('Location: ' . BASE_URL . $path);
    exit;
}

function is_logged_in(): bool
{
    return isset($_SESSION['user']);
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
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
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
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