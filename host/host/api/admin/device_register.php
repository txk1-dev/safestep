<?php
declare(strict_types=1);

// POST /api/admin/device_register.php  (login + CSRF required)
// Body: {"device_name": "pi-01", "action": "register" | "reissue"}
// Creates a device or issues a new token. The token is returned ONCE; only its
// SHA-256 hash is stored. Re-issuing invalidates the old token immediately.
require __DIR__ . '/../../auth.php';
require __DIR__ . '/../../lib/bootstrap.php';

require_login_api();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    json_out(405, ['ok' => false, 'error' => 'method not allowed']);
}
require_csrf();

$config = load_config();
$data = read_json_body();

$device = $data['device_name'] ?? '';
if (!valid_device_name($device)) {
    json_out(400, ['ok' => false, 'error' => 'invalid device_name']);
}
$action = $data['action'] ?? '';
if ($action !== 'register' && $action !== 'reissue') {
    json_out(400, ['ok' => false, 'error' => 'invalid action']);
}

$token = bin2hex(random_bytes(32));
$hash = hash_token($token);

try {
    $pdo = db_connect($config);
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT 1 FROM devices WHERE device_name = :n FOR UPDATE');
    $stmt->execute([':n' => $device]);
    $exists = $stmt->fetchColumn() !== false;

    if ($action === 'register') {
        if ($exists) {
            $pdo->rollBack();
            json_out(409, ['ok' => false, 'error' => 'device already registered']);
        }
        $pdo->prepare('INSERT INTO devices (device_name, token_hash) VALUES (:n, :h)')
            ->execute([':n' => $device, ':h' => $hash]);
        $pdo->prepare('INSERT IGNORE INTO device_settings (device_name) VALUES (:n)')
            ->execute([':n' => $device]);
    } else {
        if (!$exists) {
            $pdo->rollBack();
            json_out(404, ['ok' => false, 'error' => 'unknown device']);
        }
        $pdo->prepare('UPDATE devices SET token_hash = :h WHERE device_name = :n')
            ->execute([':n' => $device, ':h' => $hash]);
    }
    $pdo->commit();
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('safestep admin register failed: ' . $e->getMessage());
    json_out(500, ['ok' => false, 'error' => 'server error']);
}

json_out(200, ['ok' => true, 'device_name' => $device, 'action' => $action, 'token' => $token]);
