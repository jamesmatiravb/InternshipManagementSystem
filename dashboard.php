<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
$user = require_login();
$destinations = [
    'intern' => 'intern/dashboard.php',
    'supervisor' => 'supervisor/dashboard.php',
    'administrator' => 'admin/dashboard.php',
];
header('Location: ' . ($destinations[$user['role']] ?? 'login.php'));
exit;
