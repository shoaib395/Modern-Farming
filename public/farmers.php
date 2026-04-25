<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['farmer']);
redirect('/farmer.php');
