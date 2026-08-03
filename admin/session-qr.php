<?php
require_once __DIR__ . '/../includes/init.php';
require_owner();

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM sessions WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$session = $stmt->fetch();
if (!$session) {
    flash('danger', 'Session not found.');
    redirect('admin/sessions.php');
}

$pageTitle = 'QR — ' . $session['session_name'];
$activePage = 'sessions';
$qr = $session['qr_code'] ?? '';
$isConnected = $session['status'] === 'connected';

require __DIR__ . '/../includes/admin-header.php';
?>
<div class="row g-4">
    <div class="col-lg-5">
        <div class="card p-4 text-center">
            <?php if ($isConnected): ?>
                <div class="alert alert-success mb-0">Connected<?= $session['phone'] ? ': ' . e($session['phone']) : '' ?></div>
            <?php elseif ($qr && str_starts_with($qr, 'data:image')): ?>
                <img src="<?= e($qr) ?>" alt="QR" class="img-fluid mx-auto" style="max-width:280px">
                <div class="small text-muted mt-2">Scan with WhatsApp</div>
            <?php else: ?>
                <div class="text-muted py-5">Waiting for <code>session.qr</code> webhook from CenterWA…</div>
            <?php endif; ?>
        </div>
        <div class="mt-3">
            <a class="btn btn-outline-secondary btn-sm" href="<?= e(base_url('admin/sessions.php')) ?>">← Back</a>
            <a class="btn btn-outline-teal btn-sm" style="border-color:#0f766e;color:#0f766e" href="<?= e(base_url('connect.php?t=' . urlencode($session['public_token']))) ?>" target="_blank">Public connect page</a>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card p-3">
            <div><strong>Session:</strong> <code><?= e($session['session_name']) ?></code></div>
            <div><strong>Status:</strong> <span class="badge badge-<?= e($session['status']) ?>"><?= e($session['status']) ?></span></div>
            <div class="small text-muted mt-2">Page auto-refreshes every 4s while waiting for QR / connect.</div>
        </div>
    </div>
</div>
<?php if (!$isConnected): ?>
<script>
setTimeout(function () { location.reload(); }, 4000);
</script>
<?php endif; ?>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
