<?php
require_once __DIR__ . '/includes/init.php';

$appName = (string) setting('agency_name', config('app_name', 'AgencyWA'));
$user = current_user();
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($appName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(base_url('assets/css/public.css')) ?>" rel="stylesheet">
</head>
<body>
<header class="site-header">
    <div class="container d-flex justify-content-between align-items-center py-3">
        <a href="<?= e(base_url()) ?>" class="brand text-decoration-none"><?= e($appName) ?></a>
        <nav class="d-flex gap-3 align-items-center">
            <?php if ($user): ?>
                <a href="<?= e(base_url('dashboard.php')) ?>">My WhatsApp</a>
                <a href="<?= e(base_url('logout.php')) ?>">Logout</a>
            <?php else: ?>
                <a href="<?= e(base_url('login.php')) ?>">Login</a>
                <a class="btn btn-sm btn-light" href="<?= e(base_url('register.php')) ?>">Sign up</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<section class="hero">
    <div class="container hero-inner">
        <h1><?= e($appName) ?></h1>
        <p>Connect WhatsApp for your business. Scan QR, go live, chat.</p>
        <div class="d-flex gap-2 flex-wrap">
            <?php if ($user): ?>
                <a class="btn btn-light btn-lg" href="<?= e(base_url('dashboard.php')) ?>">Open dashboard</a>
            <?php else: ?>
                <a class="btn btn-light btn-lg" href="<?= e(base_url('register.php')) ?>">Get started</a>
                <a class="btn btn-outline-light btn-lg" href="<?= e(base_url('login.php')) ?>">Login</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="container py-5">
    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
    <?php endif; ?>
    <div class="row g-4">
        <div class="col-md-4"><div class="feature"><i class="bi bi-qr-code"></i><h2>Scan QR</h2><p>Link your WhatsApp in seconds via secure QR.</p></div></div>
        <div class="col-md-4"><div class="feature"><i class="bi bi-broadcast"></i><h2>Live status</h2><p>Connected / disconnected updates via CenterWA webhooks.</p></div></div>
        <div class="col-md-4"><div class="feature"><i class="bi bi-shield-check"></i><h2>Agency powered</h2><p>Runs on your domain — separate from the master CenterWA hub.</p></div></div>
    </div>
</section>

<footer class="border-top py-4">
    <div class="container small text-muted d-flex justify-content-between">
        <span>&copy; <?= date('Y') ?> <?= e($appName) ?></span>
        <a href="<?= e(base_url('admin/login.php')) ?>">Owner login</a>
    </div>
</footer>
<?php require __DIR__ . '/includes/user-toast.php'; ?>
</body>
</html>
