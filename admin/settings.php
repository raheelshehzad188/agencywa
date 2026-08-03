<?php
require_once __DIR__ . '/../includes/init.php';
require_owner();
$pageTitle = 'Settings';
$activePage = 'settings';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        flash('danger', 'Invalid CSRF.');
        redirect('admin/settings.php');
    }
    set_setting('agency_name', trim((string) ($_POST['agency_name'] ?? '')));
    set_setting('centerwa_url', rtrim(trim((string) ($_POST['centerwa_url'] ?? '')), '/'));
    set_setting('centerwa_api_key', trim((string) ($_POST['centerwa_api_key'] ?? '')));
    set_setting('centerwa_api_secret', trim((string) ($_POST['centerwa_api_secret'] ?? '')));
    flash('success', 'Settings saved.');
    redirect('admin/settings.php');
}

require __DIR__ . '/../includes/admin-header.php';
?>
<form method="post" class="card card-body" style="max-width:640px">
    <?= csrf_field() ?>
    <div class="mb-3">
        <label class="form-label">Agency Name</label>
        <input name="agency_name" class="form-control" value="<?= e(setting('agency_name', '')) ?>">
    </div>
    <div class="mb-3">
        <label class="form-label">CenterWA URL</label>
        <input name="centerwa_url" class="form-control" value="<?= e(setting('centerwa_url', '')) ?>">
    </div>
    <div class="mb-3">
        <label class="form-label">CenterWA API Key</label>
        <input name="centerwa_api_key" class="form-control" value="<?= e(setting('centerwa_api_key', '')) ?>">
    </div>
    <div class="mb-3">
        <label class="form-label">CenterWA API Secret</label>
        <input name="centerwa_api_secret" class="form-control" value="<?= e(setting('centerwa_api_secret', '')) ?>">
    </div>
    <div class="mb-3">
        <label class="form-label">Webhook URL (give to CenterWA)</label>
        <input class="form-control" readonly value="<?= e(base_url('webhook.php')) ?>">
    </div>
    <button class="btn btn-success">Save</button>
</form>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
