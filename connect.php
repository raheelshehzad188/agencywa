<?php
require_once __DIR__ . '/includes/init.php';

$token = trim((string) ($_GET['t'] ?? ''));
$appName = (string) setting('agency_name', 'AgencyWA');

$stmt = db()->prepare('SELECT * FROM sessions WHERE public_token = ? LIMIT 1');
$stmt->execute([$token]);
$session = $stmt->fetch();

if (!$session) {
    http_response_code(404);
    echo 'Session link not found.';
    exit;
}

$qr = (string) ($session['qr_code'] ?? '');
$connected = $session['status'] === 'connected';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connect WhatsApp | <?= htmlspecialchars($appName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= htmlspecialchars(base_url('assets/css/public.css')) ?>" rel="stylesheet">
    <?php if (!$connected): ?><meta http-equiv="refresh" content="4"><?php endif; ?>
</head>
<body>
<header class="site-header">
    <div class="container py-3"><a href="<?= htmlspecialchars(base_url()) ?>" class="brand text-decoration-none"><?= htmlspecialchars($appName) ?></a></div>
</header>
<main class="container py-5" style="max-width:520px">
    <div class="card border-0 shadow-sm p-4 text-center">
        <h1 class="h4 mb-1">Connect WhatsApp</h1>
        <div class="text-muted small mb-3"><code><?= htmlspecialchars($session['session_name']) ?></code></div>

        <?php if ($connected): ?>
            <div class="alert alert-success mb-0">
                Connected<?= $session['phone'] ? ' as ' . htmlspecialchars($session['phone']) : '' ?>
            </div>
        <?php elseif ($qr !== '' && str_starts_with($qr, 'data:image')): ?>
            <img src="<?= htmlspecialchars($qr) ?>" alt="QR" class="img-fluid mx-auto" style="max-width:280px">
            <p class="small text-muted mt-3 mb-0">Open WhatsApp → Linked devices → Scan this QR</p>
        <?php else: ?>
            <div class="py-5 text-muted">
                Waiting for QR from CenterWA…<br>
                <span class="small">Status: <?= htmlspecialchars($session['status']) ?></span>
            </div>
        <?php endif; ?>
    </div>
</main>
<?php
// Toast for other sessions; skip spam if this page already shows the QR
require __DIR__ . '/includes/user-toast.php';
?>
</body>
</html>
