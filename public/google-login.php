<?php
require_once __DIR__ . '/../config/init.php';

if (is_logged_in()) {
    redirect(role_home(current_user()['role']));
}

if (!google_oauth_configured()) {
    set_flash('error', 'Google login is not configured yet. Add the Google client credentials in config/init.php or environment variables.');
    redirect('/login.php');
}

try {
    $state = bin2hex(random_bytes(16));
    $_SESSION['google_oauth_state'] = $state;

    header('Location: ' . google_oauth_authorize_url($state));
    exit;
} catch (Throwable $e) {
    set_flash('error', 'Unable to start Google login.');
    redirect('/login.php');
}