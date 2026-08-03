<?php
require_once __DIR__ . '/../includes/init.php';

if (current_owner()) {
    redirect('admin/index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $pass = (string) ($_POST['password'] ?? '');
    $stmt = db()->prepare('SELECT * FROM owners WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $owner = $stmt->fetch();
    if ($owner && password_verify($pass, $owner['password'])) {
        $_SESSION['owner_id'] = (int) $owner['id'];
        redirect('admin/index.php');
    }
    $error = 'Invalid email or password.';
}

$installed = isset($_GET['installed']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Owner Login | AgencyWA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5" style="max-width:420px">
    <h1 class="h4 mb-3">Agency Owner Login</h1>
    <?php if ($installed): ?><div class="alert alert-success">Installed. Login below.</div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="post" class="card card-body shadow-sm">
        <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required value="owner@agencywa.local"></div>
        <div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required value="owner123"></div>
        <button class="btn btn-success w-100">Login</button>
    </form>
    <div class="text-muted small mt-3"><a href="<?= htmlspecialchars('../') ?>">← Public site</a></div>
</div>
</body>
</html>
