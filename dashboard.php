<?php
require_once __DIR__ . '/includes/init.php';
$user = require_user();
$appName = (string) setting('agency_name', 'AgencyWA');
$flash = get_flash();

$sessions = db()->prepare('SELECT * FROM sessions WHERE user_id = ? ORDER BY id DESC');
$sessions->execute([(int) $user['id']]);
$rows = $sessions->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | <?= htmlspecialchars($appName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= htmlspecialchars(base_url('assets/css/public.css')) ?>" rel="stylesheet">
</head>
<body>
<header class="site-header">
    <div class="container d-flex justify-content-between align-items-center py-3">
        <a href="<?= htmlspecialchars(base_url()) ?>" class="brand text-decoration-none"><?= htmlspecialchars($appName) ?></a>
        <div class="text-white-50 small"><?= htmlspecialchars($user['name']) ?> · <a class="text-white" href="<?= htmlspecialchars(base_url('logout.php')) ?>">Logout</a></div>
    </div>
</header>
<main class="container py-4">
    <?php if ($flash): ?><div class="alert alert-<?= htmlspecialchars($flash['type']) ?>"><?= htmlspecialchars($flash['message']) ?></div><?php endif; ?>
    <h1 class="h4 mb-3">My WhatsApp</h1>
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead><tr><th>Session</th><th>Status</th><th>Phone</th><th></th></tr></thead>
                <tbody>
                <?php if (!$rows): ?>
                    <tr><td colspan="4" class="text-muted text-center py-4">No session assigned yet. Contact your agency owner.</td></tr>
                <?php else: foreach ($rows as $s): ?>
                    <tr>
                        <td><?= htmlspecialchars($s['display_name'] ?: $s['session_name']) ?></td>
                        <td><span class="badge text-bg-secondary"><?= htmlspecialchars($s['status']) ?></span></td>
                        <td><?= htmlspecialchars($s['phone'] ?? '-') ?></td>
                        <td class="text-end">
                            <a class="btn btn-sm btn-success" style="background:#0f766e;border:0" href="<?= htmlspecialchars(base_url('connect.php?t=' . urlencode($s['public_token']))) ?>">Connect / QR</a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
<?php require __DIR__ . '/includes/user-toast.php'; ?>
</body>
</html>
