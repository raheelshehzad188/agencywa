<?php
declare(strict_types=1);
if (!defined('AGENCYWA')) {
    exit;
}
$appName = (string) setting('agency_name', config('app_name', 'AgencyWA'));
$pageTitle = $pageTitle ?? 'Dashboard';
$activePage = $activePage ?? 'dashboard';
$owner = current_owner();
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | <?= e($appName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(base_url('assets/css/admin.css')) ?>" rel="stylesheet">
</head>
<body>
<div class="d-flex" id="wrapper">
<aside class="sidebar text-white p-3">
    <div class="mb-4">
        <div class="fw-bold fs-5"><?= e($appName) ?></div>
        <div class="small text-white-50">Agency Owner</div>
    </div>
    <nav class="nav flex-column gap-1">
        <a class="nav-link text-white <?= $activePage === 'dashboard' ? 'active' : '' ?>" href="<?= e(base_url('admin/index.php')) ?>"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a>
        <a class="nav-link text-white <?= $activePage === 'sessions' ? 'active' : '' ?>" href="<?= e(base_url('admin/sessions.php')) ?>"><i class="bi bi-phone me-2"></i>Sessions</a>
        <a class="nav-link text-white <?= $activePage === 'users' ? 'active' : '' ?>" href="<?= e(base_url('admin/users.php')) ?>"><i class="bi bi-people me-2"></i>End Users</a>
        <a class="nav-link text-white <?= $activePage === 'messages' ? 'active' : '' ?>" href="<?= e(base_url('admin/messages.php')) ?>"><i class="bi bi-chat-dots me-2"></i>Messages</a>
        <a class="nav-link text-white <?= $activePage === 'webhooks' ? 'active' : '' ?>" href="<?= e(base_url('admin/webhooks.php')) ?>"><i class="bi bi-broadcast me-2"></i>Webhooks</a>
        <a class="nav-link text-white <?= $activePage === 'settings' ? 'active' : '' ?>" href="<?= e(base_url('admin/settings.php')) ?>"><i class="bi bi-gear me-2"></i>Settings</a>
        <a class="nav-link text-white-50 mt-3" href="<?= e(base_url()) ?>" target="_blank"><i class="bi bi-box-arrow-up-right me-2"></i>Public site</a>
        <a class="nav-link text-white-50" href="<?= e(base_url('admin/logout.php')) ?>"><i class="bi bi-box-arrow-left me-2"></i>Logout</a>
    </nav>
</aside>
<div class="flex-grow-1">
<main class="container-fluid p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0"><?= e($pageTitle) ?></h1>
        <div class="text-muted small"><?= e($owner['email'] ?? '') ?></div>
    </div>
    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show">
            <?= e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
