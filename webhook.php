<?php
/**
 * Receive webhooks from CenterWA
 * CenterWA → AgencyWA (this file)
 */

require_once __DIR__ . '/includes/init.php';

header('Content-Type: application/json; charset=UTF-8');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$raw = file_get_contents('php://input') ?: '';
$payload = json_decode($raw, true);
if (!is_array($payload)) {
    $payload = [];
}
$headers = [];
foreach ($_SERVER as $k => $v) {
    if (str_starts_with($k, 'HTTP_')) {
        $headers[$k] = $v;
    }
}

$event = (string) ($payload['normalized_event'] ?? $payload['event'] ?? 'unknown');
$sessionMeta = is_array($payload['session'] ?? null) ? $payload['session'] : [];
$sessionName = (string) ($sessionMeta['session_name'] ?? $payload['session_name'] ?? '');
$inner = is_array($payload['payload'] ?? null) ? $payload['payload'] : $payload;

// Optional signature check (CenterWA sends X-CenterWA-Signature)
$secret = (string) setting('centerwa_api_secret', '');
$sigHeader = (string) ($_SERVER['HTTP_X_CENTERWA_SIGNATURE'] ?? '');
if ($secret !== '' && $sigHeader !== '') {
    $expected = 'sha256=' . hash_hmac('sha256', $raw, $secret);
    if (!hash_equals($expected, $sigHeader)) {
        write_log('webhook', 'Invalid signature', ['event' => $event]);
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid signature']);
        exit;
    }
}

$result = ['event' => $event, 'session_name' => $sessionName, 'handled' => true];

try {
    $session = null;
    if ($sessionName !== '') {
        $stmt = db()->prepare('SELECT * FROM sessions WHERE session_name = ? LIMIT 1');
        $stmt->execute([$sessionName]);
        $session = $stmt->fetch() ?: null;
    }

    switch ($event) {
        case 'session.qr':
            $qr = $inner['qr'] ?? $inner['qrcode'] ?? $inner['qr_code']
                ?? ($inner['payload']['qrcode'] ?? $inner['payload']['qr'] ?? null);
            if ($session && is_string($qr) && $qr !== '') {
                db()->prepare(
                    "UPDATE sessions SET status='qr', qr_code=?, last_activity=NOW(), updated_at=NOW() WHERE id=?"
                )->execute([$qr, (int) $session['id']]);
                $result['qr_saved'] = true;
            } elseif ($session) {
                db()->prepare("UPDATE sessions SET status='qr', last_activity=NOW(), updated_at=NOW() WHERE id=?")
                    ->execute([(int) $session['id']]);
            }
            break;

        case 'session.connected':
            if ($session) {
                $phone = $sessionMeta['phone'] ?? $inner['phone'] ?? null;
                db()->prepare(
                    "UPDATE sessions SET status='connected', phone=COALESCE(?, phone), qr_code=NULL,
                     connected_at=NOW(), disconnected_at=NULL, last_activity=NOW(), updated_at=NOW() WHERE id=?"
                )->execute([$phone, (int) $session['id']]);
            }
            break;

        case 'session.disconnected':
            if ($session) {
                db()->prepare(
                    "UPDATE sessions SET status='disconnected', disconnected_at=NOW(), last_activity=NOW(), updated_at=NOW() WHERE id=?"
                )->execute([(int) $session['id']]);
            }
            break;

        case 'session.deleted':
            if ($session) {
                db()->prepare(
                    "UPDATE sessions SET status='deleted', disconnected_at=NOW(), updated_at=NOW() WHERE id=?"
                )->execute([(int) $session['id']]);
            }
            break;

        case 'session.created':
            if ($session) {
                db()->prepare("UPDATE sessions SET status='pending', last_activity=NOW(), updated_at=NOW() WHERE id=?")
                    ->execute([(int) $session['id']]);
            }
            break;

        case 'message.received':
        case 'message.sent':
            if ($session) {
                $direction = $event === 'message.received' ? 'inbound' : 'outbound';
                $msgId = (string) ($inner['message_id'] ?? $inner['id'] ?? uniqid('msg_', true));
                db()->prepare(
                    'INSERT INTO messages (session_id, message_id, direction, from_number, to_number, message_type, text, status, raw_payload, created_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
                )->execute([
                    (int) $session['id'],
                    $msgId,
                    $direction,
                    (string) ($inner['from'] ?? $inner['from_number'] ?? ''),
                    (string) ($inner['to'] ?? $inner['to_number'] ?? ''),
                    (string) ($inner['type'] ?? $inner['message_type'] ?? 'text'),
                    $inner['text'] ?? $inner['body'] ?? null,
                    $direction === 'outbound' ? 'sent' : 'delivered',
                    json_encode($payload, JSON_UNESCAPED_UNICODE),
                ]);
                db()->prepare('UPDATE sessions SET last_activity=NOW(), updated_at=NOW() WHERE id=?')
                    ->execute([(int) $session['id']]);
            }
            break;

        default:
            $result['handled'] = false;
            break;
    }

    db()->prepare(
        'INSERT INTO webhook_logs (event, session_name, payload, headers, response, ip, created_at)
         VALUES (?, ?, ?, ?, ?, ?, NOW())'
    )->execute([
        $event,
        $sessionName !== '' ? $sessionName : null,
        json_encode($payload, JSON_UNESCAPED_UNICODE),
        json_encode($headers, JSON_UNESCAPED_UNICODE),
        json_encode($result, JSON_UNESCAPED_UNICODE),
        client_ip(),
    ]);

    echo json_encode(['success' => true, 'message' => 'OK', 'data' => $result]);
} catch (Throwable $e) {
    write_log('webhook', 'Error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
