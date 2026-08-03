<?php
/**
 * AgencyWA installer — own DB, links to CenterWA
 */

declare(strict_types=1);

define('AGENCYWA', true);

$lockFile = __DIR__ . '/config/install.lock';
$configDb = __DIR__ . '/config/database.php';

if (is_file($lockFile) && is_file($configDb)) {
    header('Location: admin/login.php');
    exit;
}

$error = '';
$defaults = [
    'db_host' => '127.0.0.1',
    'db_port' => '3306',
    'db_name' => 'agencywa',
    'db_user' => 'root',
    'db_pass' => '',
    'app_url' => 'http://localhost/agencywa',
    'owner_name' => 'Agency Owner',
    'owner_email' => 'owner@agencywa.local',
    'owner_password' => 'owner123',
    'centerwa_url' => 'http://localhost/centerwa',
    'centerwa_api_key' => '977493c8afd462cc46f127f4d1826eab',
    'centerwa_api_secret' => '568bb61241d40da5a59b68448a314dd7a2857cb925e659bc',
    'agency_name' => 'Test Agency',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($defaults as $k => $v) {
        $defaults[$k] = trim((string) ($_POST[$k] ?? $v));
    }

    if ($defaults['db_name'] === '' || strlen($defaults['owner_password']) < 6) {
        $error = 'Fill required fields (password min 6 chars).';
    } else {
        try {
            $pdo = new PDO(
                sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $defaults['db_host'], (int) $defaults['db_port']),
                $defaults['db_user'],
                $defaults['db_pass'],
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );
            $safeDb = str_replace('`', '``', $defaults['db_name']);
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$safeDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `{$safeDb}`");

            $statements = require __DIR__ . '/includes/schema.php';
            foreach ($statements as $sql) {
                $pdo->exec($sql);
            }

            $hash = password_hash($defaults['owner_password'], PASSWORD_DEFAULT);
            $pdo->prepare('INSERT INTO owners (name, email, password, created_at) VALUES (?, ?, ?, NOW())')
                ->execute([$defaults['owner_name'], $defaults['owner_email'], $hash]);

            $settings = [
                'agency_name' => $defaults['agency_name'],
                'centerwa_url' => rtrim($defaults['centerwa_url'], '/'),
                'centerwa_api_key' => $defaults['centerwa_api_key'],
                'centerwa_api_secret' => $defaults['centerwa_api_secret'],
            ];
            $ins = $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)');
            foreach ($settings as $k => $v) {
                $ins->execute([$k, $v]);
            }

            if (!is_dir(__DIR__ . '/config')) {
                mkdir(__DIR__ . '/config', 0777, true);
            }

            $dbPhp = "<?php\nreturn " . var_export([
                'host' => $defaults['db_host'],
                'port' => (int) $defaults['db_port'],
                'database' => $defaults['db_name'],
                'username' => $defaults['db_user'],
                'password' => $defaults['db_pass'],
            ], true) . ";\n";
            file_put_contents($configDb, $dbPhp);

            $cfgPhp = "<?php\nreturn " . var_export([
                'app_name' => $defaults['agency_name'],
                'app_url' => rtrim($defaults['app_url'], '/'),
                'centerwa_url' => rtrim($defaults['centerwa_url'], '/'),
            ], true) . ";\n";
            file_put_contents(__DIR__ . '/config/config.php', $cfgPhp);
            file_put_contents($lockFile, date('c'));

            // Try set CenterWA agency callback to this webhook
            try {
                $cwInit = '/Applications/XAMPP/xamppfiles/htdocs/centerwa/includes/init.php';
                if (is_file($cwInit)) {
                    require_once $cwInit;
                    $cb = rtrim($defaults['app_url'], '/') . '/webhook.php';
                    db()->prepare('UPDATE agencies SET callback_url = ?, updated_at = NOW() WHERE api_key = ? LIMIT 1')
                        ->execute([$cb, $defaults['centerwa_api_key']]);
                }
            } catch (Throwable $e) {
                // optional — owner can set Callback URL manually in CenterWA
            }

            header('Location: admin/login.php?installed=1');
            exit;
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Install AgencyWA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5" style="max-width:720px">
    <h1 class="h3 mb-3">Install AgencyWA</h1>
    <p class="text-muted">Separate agency site — own DB. Connects to CenterWA by API + webhooks.</p>
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="post" class="card card-body shadow-sm">
        <h2 class="h6 text-uppercase text-muted">Database</h2>
        <div class="row g-2 mb-3">
            <div class="col-md-8"><label class="form-label">Host</label><input name="db_host" class="form-control" value="<?= htmlspecialchars($defaults['db_host']) ?>"></div>
            <div class="col-md-4"><label class="form-label">Port</label><input name="db_port" class="form-control" value="<?= htmlspecialchars($defaults['db_port']) ?>"></div>
            <div class="col-md-6"><label class="form-label">DB Name</label><input name="db_name" class="form-control" value="<?= htmlspecialchars($defaults['db_name']) ?>"></div>
            <div class="col-md-3"><label class="form-label">User</label><input name="db_user" class="form-control" value="<?= htmlspecialchars($defaults['db_user']) ?>"></div>
            <div class="col-md-3"><label class="form-label">Pass</label><input name="db_pass" type="password" class="form-control" value="<?= htmlspecialchars($defaults['db_pass']) ?>"></div>
        </div>
        <h2 class="h6 text-uppercase text-muted">App</h2>
        <div class="mb-3">
            <label class="form-label">Agency Name</label>
            <input name="agency_name" class="form-control" value="<?= htmlspecialchars($defaults['agency_name']) ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">App URL</label>
            <input name="app_url" class="form-control" value="<?= htmlspecialchars($defaults['app_url']) ?>">
            <div class="form-text">Webhook will be: <?= htmlspecialchars($defaults['app_url']) ?>/webhook.php</div>
        </div>
        <h2 class="h6 text-uppercase text-muted">Owner login</h2>
        <div class="row g-2 mb-3">
            <div class="col-md-6"><label class="form-label">Name</label><input name="owner_name" class="form-control" value="<?= htmlspecialchars($defaults['owner_name']) ?>"></div>
            <div class="col-md-6"><label class="form-label">Email</label><input name="owner_email" class="form-control" value="<?= htmlspecialchars($defaults['owner_email']) ?>"></div>
            <div class="col-12"><label class="form-label">Password</label><input name="owner_password" class="form-control" value="<?= htmlspecialchars($defaults['owner_password']) ?>"></div>
        </div>
        <h2 class="h6 text-uppercase text-muted">CenterWA connection</h2>
        <div class="mb-2"><label class="form-label">CenterWA URL</label><input name="centerwa_url" class="form-control" value="<?= htmlspecialchars($defaults['centerwa_url']) ?>"></div>
        <div class="mb-2"><label class="form-label">API Key</label><input name="centerwa_api_key" class="form-control" value="<?= htmlspecialchars($defaults['centerwa_api_key']) ?>"></div>
        <div class="mb-3"><label class="form-label">API Secret</label><input name="centerwa_api_secret" class="form-control" value="<?= htmlspecialchars($defaults['centerwa_api_secret']) ?>"></div>
        <button class="btn btn-success">Install</button>
    </form>
</div>
</body>
</html>
