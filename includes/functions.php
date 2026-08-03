<?php
declare(strict_types=1);

if (!defined('AGENCYWA')) {
    exit;
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function base_url(string $path = ''): string
{
    $base = rtrim((string) config('app_url', ''), '/');
    $path = ltrim($path, '/');
    return $path === '' ? $base . '/' : $base . '/' . $path;
}

function config(string $key, mixed $default = null): mixed
{
    static $cfg = null;
    if ($cfg === null) {
        $file = __DIR__ . '/../config/config.php';
        $cfg = is_file($file) ? require $file : [];
    }
    return $cfg[$key] ?? $default;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $db = require __DIR__ . '/../config/database.php';
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $db['host'],
        (int) $db['port'],
        $db['database']
    );
    $pdo = new PDO($dsn, $db['username'], $db['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    return $pdo;
}

function redirect(string $path): never
{
    if (!preg_match('#^https?://#i', $path)) {
        $path = base_url($path);
    }
    header('Location: ' . $path);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    $token = (string) ($_POST['_csrf'] ?? '');
    return $token !== '' && hash_equals((string) ($_SESSION['csrf'] ?? ''), $token);
}

function random_token(int $bytes = 16): string
{
    return bin2hex(random_bytes($bytes));
}

function setting(string $key, ?string $default = null): ?string
{
    static $cache = [];
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }
    $stmt = db()->prepare('SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1');
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    $cache[$key] = $row ? (string) $row['setting_value'] : $default;
    return $cache[$key];
}

function set_setting(string $key, ?string $value): void
{
    db()->prepare(
        'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    )->execute([$key, $value]);
}

function json_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function client_ip(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

function write_log(string $channel, string $message, array $context = []): void
{
    $dir = __DIR__ . '/../logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
    $line = '[' . date('Y-m-d H:i:s') . '] ' . strtoupper($channel) . ': ' . $message;
    if ($context) {
        $line .= ' ' . json_encode($context, JSON_UNESCAPED_UNICODE);
    }
    @file_put_contents($dir . '/' . $channel . '-' . date('Y-m-d') . '.log', $line . PHP_EOL, FILE_APPEND);
}

/**
 * Call CenterWA agency API.
 */
function centerwa_request(string $method, string $path, array $payload = [], ?string $bearer = null): array
{
    $base = rtrim((string) setting('centerwa_url', config('centerwa_url', '')), '/');
    $apiKey = (string) setting('centerwa_api_key', '');
    $secret = (string) setting('centerwa_api_secret', '');

    if ($base === '' || $apiKey === '' || $secret === '') {
        return [
            'success' => false,
            'message' => 'CenterWA API settings missing. Configure them in Admin → Settings.',
            'data' => [],
            'http_status' => 0,
        ];
    }

    $url = $base . '/' . ltrim($path, '/');
    $headers = [
        'Content-Type: application/json',
        'Accept: application/json',
        'X-API-Key: ' . $apiKey,
        'X-API-Secret: ' . $secret,
    ];
    if ($bearer) {
        $headers[] = 'Authorization: Bearer ' . $bearer;
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_CONNECTTIMEOUT => 10,
    ]);
    if (in_array(strtoupper($method), ['POST', 'PUT', 'PATCH'], true)) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_UNICODE));
    }

    $body = curl_exec($ch);
    $errno = curl_errno($ch);
    $error = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    unset($ch);

    write_log('centerwa', strtoupper($method) . ' ' . $path, [
        'http_status' => $status,
        'errno' => $errno,
        'error' => $error ?: null,
        'body' => is_string($body) ? substr($body, 0, 1500) : null,
    ]);

    if ($errno) {
        return [
            'success' => false,
            'message' => 'CenterWA unreachable: ' . $error,
            'data' => [],
            'http_status' => 0,
        ];
    }

    $decoded = json_decode((string) $body, true);
    if (!is_array($decoded)) {
        return [
            'success' => false,
            'message' => 'Invalid CenterWA response',
            'data' => ['raw' => $body],
            'http_status' => $status,
        ];
    }

    return [
        'success' => !empty($decoded['success']) && $status >= 200 && $status < 300,
        'message' => (string) ($decoded['message'] ?? 'OK'),
        'data' => $decoded['data'] ?? [],
        'http_status' => $status,
        'raw' => $decoded,
    ];
}

function create_local_session(?int $userId, string $sessionName, ?string $displayName = null): array
{
    $token = random_token(16);
    db()->prepare(
        'INSERT INTO sessions (user_id, session_name, display_name, public_token, status, last_activity, created_at, updated_at)
         VALUES (?, ?, ?, ?, \'pending\', NOW(), NOW(), NOW())'
    )->execute([$userId, $sessionName, $displayName, $token]);

    $id = (int) db()->lastInsertId();
    $stmt = db()->prepare('SELECT * FROM sessions WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: [];
}
