<?php
require_once __DIR__ . '/../includes/init.php';
$owner = require_owner();
$pageTitle = 'Sessions';
$activePage = 'sessions';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        flash('danger', 'Invalid CSRF.');
        redirect('admin/sessions.php');
    }
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $userId = (int) ($_POST['user_id'] ?? 0) ?: null;
        $displayName = trim((string) ($_POST['display_name'] ?? ''));
        $sessionName = trim((string) ($_POST['session_name'] ?? ''));
        if ($sessionName === '') {
            $sessionName = 'sess_' . date('YmdHis') . '_' . substr(bin2hex(random_bytes(3)), 0, 6);
        }

        $exists = $pdo->prepare('SELECT id FROM sessions WHERE session_name = ? LIMIT 1');
        $exists->execute([$sessionName]);
        if ($exists->fetch()) {
            flash('danger', 'Session name already exists locally.');
            redirect('admin/sessions.php');
        }

        $local = create_local_session($userId, $sessionName, $displayName !== '' ? $displayName : null);

        $remote = centerwa_request('POST', 'api/create-session.php', [
            'session_name' => $sessionName,
            'display_name' => $displayName,
        ]);

        if (empty($remote['success'])) {
            $pdo->prepare("UPDATE sessions SET status='deleted', updated_at=NOW() WHERE id=?")->execute([(int) $local['id']]);
            flash('danger', 'CenterWA create failed: ' . ($remote['message'] ?? 'error'));
            redirect('admin/sessions.php');
        }

        flash('success', 'Session created on CenterWA. Waiting for session.qr webhook…');
        redirect('admin/sessions.php');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $row = $pdo->prepare('SELECT * FROM sessions WHERE id = ?');
        $row->execute([$id]);
        $session = $row->fetch();
        if ($session) {
            centerwa_request('POST', 'api/delete-session.php', [
                'session_name' => $session['session_name'],
            ]);
            $pdo->prepare('DELETE FROM sessions WHERE id = ?')->execute([$id]);
            flash('success', 'Session deleted.');
        }
        redirect('admin/sessions.php');
    }
}

$users = $pdo->query("SELECT id, name, email FROM users WHERE status='active' ORDER BY name")->fetchAll();
$sessions = $pdo->query(
    'SELECT s.*, u.name AS user_name FROM sessions s
     LEFT JOIN users u ON u.id = s.user_id
     ORDER BY s.id DESC LIMIT 200'
)->fetchAll();

require __DIR__ . '/../includes/admin-header.php';
?>
<div class="d-flex justify-content-between mb-3">
    <div class="text-muted small">Local mirror + CenterWA API</div>
    <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#createModal">
        <i class="bi bi-plus"></i> Create Session
    </button>
</div>

<div class="card">
<div class="table-responsive">
<table class="table mb-0">
<thead>
<tr>
    <th>ID</th><th>Session</th><th>User</th><th>Status</th><th>Phone</th><th>Updated</th><th></th>
</tr>
</thead>
<tbody>
<?php if (!$sessions): ?>
<tr><td colspan="7" class="text-center text-muted py-4">No sessions.</td></tr>
<?php else: foreach ($sessions as $s): ?>
<tr>
    <td><?= (int) $s['id'] ?></td>
    <td><code><?= e($s['session_name']) ?></code></td>
    <td><?= e($s['user_name'] ?? '—') ?></td>
    <td><span class="badge badge-<?= e($s['status']) ?>"><?= e($s['status']) ?></span></td>
    <td><?= e($s['phone'] ?? '-') ?></td>
    <td><?= e($s['updated_at']) ?></td>
    <td class="text-end text-nowrap">
        <?php if ($s['status'] === 'qr' || !empty($s['qr_code'])): ?>
            <a class="btn btn-sm btn-success" href="<?= e(base_url('admin/session-qr.php?id=' . (int) $s['id'])) ?>">Get QR</a>
        <?php endif; ?>
        <a class="btn btn-sm btn-outline-secondary" href="<?= e(base_url('connect.php?t=' . urlencode($s['public_token']))) ?>" target="_blank">Public</a>
        <form method="post" class="d-inline" onsubmit="return confirm('Delete?');">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
            <button class="btn btn-sm btn-outline-danger">Delete</button>
        </form>
    </td>
</tr>
<?php endforeach; endif; ?>
</tbody>
</table>
</div>
</div>

<div class="modal fade" id="createModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" class="modal-content">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">
      <div class="modal-header"><h5 class="modal-title">Create Session</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="mb-3">
            <label class="form-label">Assign End User (optional)</label>
            <select name="user_id" class="form-select">
                <option value="">— None —</option>
                <?php foreach ($users as $u): ?>
                    <option value="<?= (int) $u['id'] ?>"><?= e($u['name']) ?> (<?= e($u['email']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3"><label class="form-label">Display name</label><input name="display_name" class="form-control"></div>
        <div class="mb-3"><label class="form-label">Session name (optional)</label><input name="session_name" class="form-control" placeholder="auto if empty"></div>
      </div>
      <div class="modal-footer"><button class="btn btn-success">Create via CenterWA</button></div>
    </form>
  </div>
</div>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
