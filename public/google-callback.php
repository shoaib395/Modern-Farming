<?php
require_once __DIR__ . '/../config/init.php';

if (is_logged_in()) {
    redirect(role_home(current_user()['role']));
}

if (!google_oauth_configured()) {
    set_flash('error', 'Google login is not configured yet.');
    redirect('/login.php');
}

$error = $_GET['error'] ?? '';
if ($error !== '') {
    set_flash('error', 'Google login was cancelled or denied.');
    redirect('/login.php');
}

$state = (string) ($_GET['state'] ?? '');
$storedState = $_SESSION['google_oauth_state'] ?? '';
unset($_SESSION['google_oauth_state']);

if ($state === '' || $storedState === '' || !hash_equals($storedState, $state)) {
    set_flash('error', 'Google login could not be verified. Please try again.');
    redirect('/login.php');
}

$code = trim((string) ($_GET['code'] ?? ''));
if ($code === '') {
    set_flash('error', 'Google login did not return an authorization code.');
    redirect('/login.php');
}

try {
    $tokenResponse = google_oauth_exchange_code($code);
    $tokenBody = $tokenResponse['body'] ?? null;

    if (!$tokenResponse['ok'] || !is_array($tokenBody) || empty($tokenBody['access_token'])) {
        $message = $tokenBody['error_description'] ?? $tokenBody['error'] ?? 'Unable to complete Google login.';
        throw new RuntimeException($message);
    }

    $profileResponse = google_oauth_fetch_profile((string) $tokenBody['access_token']);
    $profileBody = $profileResponse['body'] ?? null;

    if (!$profileResponse['ok'] || !is_array($profileBody)) {
        $message = $profileBody['error_description'] ?? $profileBody['error'] ?? 'Unable to fetch the Google profile.';
        throw new RuntimeException($message);
    }

    if (isset($profileBody['email_verified']) && !$profileBody['email_verified']) {
        throw new RuntimeException('Google email address is not verified.');
    }

    $user = google_oauth_sync_user($pdo, [
        'google_id' => $profileBody['sub'] ?? '',
        'email' => $profileBody['email'] ?? '',
        'name' => $profileBody['name'] ?? ($profileBody['given_name'] ?? 'Google User'),
    ]);

    unset($user['password']);
    $_SESSION['user'] = $user;

    set_flash('success', 'Logged in with Google successfully.');
    redirect(role_home($user['role']));
} catch (Throwable $e) {
    set_flash('error', 'Google login failed. ' . $e->getMessage());
    redirect('/login.php');
}