<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$user = current_user();
redirect(role_home($user['role']));
