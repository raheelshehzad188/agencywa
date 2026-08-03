<?php
require_once __DIR__ . '/includes/init.php';
if (current_user()) {
    redirect('dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $pass = (string) ($_POST['password'] ?? '');
    if ($name === '' || $email === '' || strlen($pass) < 6) {
        $error = 'Name, email and password (min 6) required.';
    } else {
        try {
            db()->prepare(
                'INSERT INTO users (name, email, phone, password, status, created_at, updated_at)
                 VALUES (?, ?, ?, ?, \'active\', NOW(), NOW())'
            )->execute([$name, $email, $phone !== '' ? $phone : null, password_hash($pass, PASSWORD_DEFAULT)]);
            $_SESSION['user_id'] = (int) db()->lastInsertId();
            flash('success', 'Welcome! Ask your agency to create a WhatsApp session for you.');
            redirect('dashboard.php');
        } catch (Throwable $e) {
            $error = 'Email already registered.';
        }
    }
}
$appName = (string) setting('agency_name', 'AgencyWA');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign up | <?= htmlspecialchars($appName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= htmlspecialchars(base_url('assets/css/public.css')) ?>" rel="stylesheet">
</head>
<body>
<div class="auth-card">
    <h1 class="h4 mb-3">Create account</h1>
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="post">
        <div class="mb-2"><label class="form-label">Name</label><input name="name" class="form-control" required></div>
        <div class="mb-2"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required></div>
        <div class="mb-2"><label class="form-label">Phone</label><input name="phone" class="form-control"></div>
        <div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required></div>
        <button class="btn btn-success w-100" style="background:#0f766e;border:0">Sign up</button>
    </form>
    <div class="small mt-3"><a href="<?= htmlspecialchars(base_url('login.php')) ?>">Already have an account?</a></div>
</div>
</body>
</html>
