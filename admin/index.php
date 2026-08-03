<?php
require_once __DIR__ . '/../includes/init.php';
require_owner();

$pageTitle = 'Dashboard';
$activePage = 'dashboard';
$pdo = db();

$stats = [
    'sessions' => (int) $pdo->query('SELECT COUNT(*) FROM sessions')->fetchColumn(),
    'connected' => (int) $pdo->query("SELECT COUNT(*) FROM sessions WHERE status='connected'")->fetchColumn(),
    'users' => (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'messages' => (int) $pdo->query('SELECT COUNT(*) FROM messages')->fetchColumn(),
];
$recent = $pdo->query('SELECT * FROM sessions ORDER BY id DESC LIMIT 8')->fetchAll();

require __DIR__ . '/../includes/admin-header.php';
?>
<div class="row g-3 mb-4">
    <?php foreach ([
        ['Sessions', $stats['sessions'], 'bi-phone'],
        ['Connected', $stats['connected'], 'bi-check-circle'],
        ['End Users', $stats['users'], 'bi-people'],
        ['Messages', $stats['messages'], 'bi-chat'],
    ] as [$label, $val, $icon]): ?>
    <div class="col-md-3">
        <div class="card p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small"><?= e($label) ?></div>
                    <div class="fs-3 fw-semibold"><?= (int) $val ?></div>
                </div>
                <i class="bi <?= e($icon) ?> fs-3 text-teal" style="color:#0f766e"></i>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="card">
    <div class="card-header bg-white fw-semibold">Recent sessions</div>
    <div class="table-responsive">
        <table class="table mb-0">
            <thead><tr><th>Session</th><th>Status</th><th>Phone</th><th>Updated</th><th></th></tr></thead>
            <tbody>
            <?php if (!$recent): ?>
                <tr><td colspan="5" class="text-muted text-center py-4">No sessions yet.</td></tr>
            <?php else: foreach ($recent as $s): ?>
                <tr>
                    <td><code><?= e($s['session_name']) ?></code></td>
                    <td><span class="badge badge-<?= e($s['status']) ?>"><?= e($s['status']) ?></span></td>
                    <td><?= e($s['phone'] ?? '-') ?></td>
                    <td><?= e($s['updated_at']) ?></td>
                    <td class="text-end">
                        <?php if ($s['status'] === 'qr' || !empty($s['qr_code'])): ?>
                            <a class="btn btn-sm btn-success" href="<?= e(base_url('admin/session-qr.php?id=' . (int) $s['id'])) ?>">QR</a>
                        <?php endif; ?>
                        <a class="btn btn-sm btn-outline-secondary" href="<?= e(base_url('connect.php?t=' . urlencode($s['public_token']))) ?>" target="_blank">Public link</a>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
