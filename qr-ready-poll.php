<?php
/**
 * End-user poll — only their sessions with active QR
 */

require_once __DIR__ . '/includes/init.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

$user = current_user();
if (!$user) {
    echo json_encode(['success' => true, 'sessions' => []]);
    exit;
}

$stmt = db()->prepare(
    "SELECT id, session_name, public_token, updated_at, qr_code
     FROM sessions
     WHERE user_id = ?
       AND status = 'qr'
       AND qr_code IS NOT NULL
       AND qr_code <> ''
     ORDER BY updated_at DESC
     LIMIT 20"
);
$stmt->execute([(int) $user['id']]);
$rows = $stmt->fetchAll() ?: [];

$out = [];
foreach ($rows as $row) {
    $out[] = [
        'id' => (int) $row['id'],
        'session_name' => (string) $row['session_name'],
        'updated_at' => (string) ($row['updated_at'] ?? ''),
        'qr_hash' => md5((string) $row['qr_code']),
        'url' => base_url('connect.php?t=' . urlencode((string) $row['public_token'])),
    ];
}

echo json_encode(['success' => true, 'sessions' => $out], JSON_UNESCAPED_UNICODE);
