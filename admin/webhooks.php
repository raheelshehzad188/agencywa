<?php
require_once __DIR__ . '/../includes/init.php';
require_owner();
$pageTitle = 'Webhooks';
$activePage = 'webhooks';

$logs = db()->query('SELECT * FROM webhook_logs ORDER BY id DESC LIMIT 150')->fetchAll();
require __DIR__ . '/../includes/admin-header.php';
?>
<div class="alert alert-light border">
    Endpoint: <code><?= e(base_url('webhook.php')) ?></code>
    — set this as Callback URL on CenterWA → Agencies.
</div>
<div class="card">
<table class="table mb-0">
<thead><tr><th>ID</th><th>Event</th><th>Session</th><th>IP</th><th>Created</th></tr></thead>
<tbody>
<?php foreach ($logs as $l): ?>
<tr>
    <td><?= (int) $l['id'] ?></td>
    <td><code><?= e($l['event']) ?></code></td>
    <td><?= e($l['session_name'] ?? '-') ?></td>
    <td><?= e($l['ip'] ?? '-') ?></td>
    <td><?= e($l['created_at']) ?></td>
</tr>
<?php endforeach; ?>
<?php if (!$logs): ?><tr><td colspan="5" class="text-center text-muted py-4">No webhooks yet.</td></tr><?php endif; ?>
</tbody>
</table>
</div>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
