<?php
require_once __DIR__ . '/../includes/init.php';
require_owner();
$pageTitle = 'Messages';
$activePage = 'messages';

$messages = db()->query(
    'SELECT m.*, s.session_name FROM messages m
     LEFT JOIN sessions s ON s.id = m.session_id
     ORDER BY m.id DESC LIMIT 200'
)->fetchAll();

require __DIR__ . '/../includes/admin-header.php';
?>
<div class="card">
<table class="table mb-0">
<thead><tr><th>ID</th><th>Session</th><th>Dir</th><th>From</th><th>To</th><th>Text</th><th>When</th></tr></thead>
<tbody>
<?php if (!$messages): ?>
<tr><td colspan="7" class="text-center text-muted py-4">No messages yet (arrive via CenterWA webhooks).</td></tr>
<?php else: foreach ($messages as $m): ?>
<tr>
    <td><?= (int) $m['id'] ?></td>
    <td><code><?= e($m['session_name'] ?? '-') ?></code></td>
    <td><?= e($m['direction']) ?></td>
    <td><?= e($m['from_number'] ?? '-') ?></td>
    <td><?= e($m['to_number'] ?? '-') ?></td>
    <td><?= e(mb_strimwidth((string) ($m['text'] ?? ''), 0, 80, '…')) ?></td>
    <td><?= e($m['created_at']) ?></td>
</tr>
<?php endforeach; endif; ?>
</tbody>
</table>
</div>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
