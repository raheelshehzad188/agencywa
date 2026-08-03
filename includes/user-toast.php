<?php
declare(strict_types=1);
if (!defined('AGENCYWA')) {
    exit;
}
// Only when end-user is logged in
if (!current_user()) {
    return;
}
?>
<div class="toast-container position-fixed top-0 end-0 p-3" id="qrToastContainer" style="z-index:1100"></div>
<script>
window.AGENCYWA = {
    qrPollUrl: <?= json_encode(base_url('qr-ready-poll.php')) ?>,
    storageKey: 'agencywa_user_qr_toast'
};
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(base_url('assets/js/qr-toast.js')) ?>"></script>
