<?php
require_once __DIR__ . '/../includes/init.php';
require_owner();
$pageTitle = 'End Users';
$activePage = 'users';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        flash('danger', 'Invalid CSRF.');
        redirect('admin/users.php');
    }
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $pass = (string) ($_POST['password'] ?? 'user123');
        if ($name === '' || $email === '') {
            flash('danger', 'Name and email required.');
            redirect('admin/users.php');
        }
        try {
            $pdo->prepare(
                'INSERT INTO users (name, email, phone, password, status, created_at, updated_at)
                 VALUES (?, ?, ?, ?, \'active\', NOW(), NOW())'
            )->execute([$name, $email, $phone !== '' ? $phone : null, password_hash($pass, PASSWORD_DEFAULT)]);
            flash('success', 'User created. They can login on the public site.');
        } catch (Throwable $e) {
            flash('danger', 'Could not create user (email may exist).');
        }
        redirect('admin/users.php');
    }
    if ($action === 'toggle') {
        $id = (int) ($_POST['id'] ?? 0);
        $pdo->prepare("UPDATE users SET status = IF(status='active','disabled','active'), updated_at=NOW() WHERE id=?")->execute([$id]);
        flash('success', 'User status updated.');
        redirect('admin/users.php');
    }
}

$users = $pdo->query('SELECT * FROM users ORDER BY id DESC')->fetchAll();
require __DIR__ . '/../includes/admin-header.php';
?>
<div class="d-flex justify-content-end mb-3">
    <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#createUser">Add End User</button>
</div>
<div class="card">
<table class="table mb-0">
<thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Status</th><th></th></tr></thead>
<tbody>
<?php foreach ($users as $u): ?>
<tr>
    <td><?= (int) $u['id'] ?></td>
    <td><?= e($u['name']) ?></td>
    <td><?= e($u['email']) ?></td>
    <td><?= e($u['phone'] ?? '-') ?></td>
    <td><?= e($u['status']) ?></td>
    <td class="text-end">
        <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
        <button class="btn btn-sm btn-outline-secondary">Toggle</button></form>
    </td>
</tr>
<?php endforeach; ?>
<?php if (!$users): ?><tr><td colspan="6" class="text-center text-muted py-4">No end users.</td></tr><?php endif; ?>
</tbody>
</table>
</div>

<div class="modal fade" id="createUser" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" class="modal-content">
      <?= csrf_field() ?><input type="hidden" name="action" value="create">
      <div class="modal-header"><h5 class="modal-title">Add End User</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="mb-2"><label class="form-label">Name</label><input name="name" class="form-control" required></div>
        <div class="mb-2"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required></div>
        <div class="mb-2"><label class="form-label">Phone</label><input name="phone" class="form-control"></div>
        <div class="mb-2"><label class="form-label">Password</label><input name="password" class="form-control" value="user123"></div>
      </div>
      <div class="modal-footer"><button class="btn btn-success">Create</button></div>
    </form>
  </div>
</div>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
