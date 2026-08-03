<?php
declare(strict_types=1);

define('AGENCYWA', true);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$lock = __DIR__ . '/../config/install.lock';
$dbFile = __DIR__ . '/../config/database.php';

// Allow install.php without config
$script = basename($_SERVER['SCRIPT_NAME'] ?? '');
if ($script !== 'install.php' && (!is_file($lock) || !is_file($dbFile))) {
    header('Location: ' . (str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/admin/') ? '../install.php' : 'install.php'));
    exit;
}

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
