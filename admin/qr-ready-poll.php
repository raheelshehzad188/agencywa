<?php
/**
 * Owner poll — sessions with active QR
 */

require_once __DIR__ . '/../includes/init.php';
require_owner();

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

$rows = db()->query(
    "SELECT id, session_name, public_token, updated_at, qr_code
     FROM sessions
     WHERE status = 'qr'
       AND qr_code IS NOT NULL
       AND qr_code <> ''
     ORDER BY updated_at DESC
     LIMIT 20"
)->fetchAll() ?: [];

$out = [];
foreach ($rows as $row) {
    $out[] = [
        'id' => (int) $row['id'],
        'session_name' => (string) $row['session_name'],
        'updated_at' => (string) ($row['updated_at'] ?? ''),
        'qr_hash' => md5((string) $row['qr_code']),
        'url' => base_url('admin/session-qr.php?id=' . (int) $row['id']),
    ];
}

echo json_encode(['success' => true, 'sessions' => $out], JSON_UNESCAPED_UNICODE);
