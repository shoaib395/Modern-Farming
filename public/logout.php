<?php
require_once __DIR__ . '/../config/init.php';
session_unset();
session_destroy();
session_start();
set_flash('success', 'Logged out successfully.');
redirect('/login.php');
