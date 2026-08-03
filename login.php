<?php
require_once __DIR__ . '/includes/init.php';
if (current_user()) {
    redirect('dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $pass = (string) ($_POST['password'] ?? '');
    $stmt = db()->prepare("SELECT * FROM users WHERE email = ? AND status='active' LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if ($user && password_verify($pass, $user['password'])) {
        $_SESSION['user_id'] = (int) $user['id'];
        redirect('dashboard.php');
    }
    $error = 'Invalid login.';
}
$appName = (string) setting('agency_name', 'AgencyWA');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | <?= htmlspecialchars($appName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= htmlspecialchars(base_url('assets/css/public.css')) ?>" rel="stylesheet">
</head>
<body>
<div class="auth-card">
    <h1 class="h4 mb-3">End user login</h1>
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="post" id="loginForm">
        <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" id="email" class="form-control" required></div>
        <div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" id="password" class="form-control" required></div>
        <button class="btn btn-success w-100" style="background:#0f766e;border:0">Login</button>
    </form>
    <div class="small mt-3"><a href="<?= htmlspecialchars(base_url('register.php')) ?>">Create account</a> · <a href="<?= htmlspecialchars(base_url()) ?>">Home</a></div>

    <div class="demo-box mt-4 pt-3 border-top">
        <div class="text-muted small mb-2">Demo credentials — click to fill</div>
        <button type="button" class="btn btn-outline-secondary btn-sm w-100 text-start demo-fill"
                data-email="demo@agencywa.local" data-password="demo123">
            <div class="fw-semibold">Demo User</div>
            <div class="small"><code>demo@agencywa.local</code> / <code>demo123</code></div>
        </button>
    </div>
</div>
<script>
document.querySelectorAll('.demo-fill').forEach(function (btn) {
    btn.addEventListener('click', function () {
        document.getElementById('email').value = btn.getAttribute('data-email') || '';
        document.getElementById('password').value = btn.getAttribute('data-password') || '';
        document.getElementById('email').focus();
    });
});
</script>
</body>
</html>
