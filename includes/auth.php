<?php
require_once __DIR__ . '/../config/init.php';

function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('error', 'Please login first.');
        redirect('/login.php');
    }
}

function require_role(array $roles): void
{
    require_login();

    $user = current_user();
    if (!$user || !in_array($user['role'], $roles, true)) {
        set_flash('error', 'You are not authorized to access this page.');
        redirect('/dashboard.php');
    }
}
