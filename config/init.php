<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';

const BASE_URL = '/ModernFarming/public';
const OPENAI_API_KEY = '';
const GEMINI_MODEL = 'gemini-2.0-flash';
const GROQ_MODEL = 'llama-3.3-70b-versatile';
const GROQ_VISION_MODEL = 'meta-llama/llama-4-scout-17b-16e-instruct';
const GOOGLE_CLIENT_ID = '';
const GOOGLE_CLIENT_SECRET = '';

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
