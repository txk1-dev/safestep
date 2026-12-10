<?php
declare(strict_types=1);

// POST /api/admin/device_settings.php  (login + CSRF required)
// Body: {"device_name": "pi-01", "announce_enabled": true|false}
// Changes the desired setting of ONE device. The device applies it on its next
// heartbeat. Detection and event recording are not affected by this setting.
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
$announce = $data['announce_enabled'] ?? null;
if (!is_bool($announce)) {
    json_out(400, ['ok' => false, 'error' => 'invalid announce_enabled']);
}

try {
    $pdo = db_connect($config);
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT 1 FROM devices WHERE device_name = :n');
    $stmt->execute([':n' => $device]);
    if ($stmt->fetchColumn() === false) {
        $pdo->rollBack();
        json_out(404, ['ok' => false, 'error' => 'unknown device']);
    }

    $pdo->prepare('INSERT IGNORE INTO device_settings (device_name) VALUES (:n)')
        ->execute([':n' => $device]);

    // Bump the version only when the value really changes (idempotent clicks).
    $pdo->prepare(
        'UPDATE device_settings
            SET announce_enabled = :a, version = version + 1, updated_by = :u
          WHERE device_name = :n AND announce_enabled <> :a2'
    )->execute([
        ':a' => $announce ? 1 : 0,
        ':a2' => $announce ? 1 : 0,
        ':u' => substr((string)$config['username'], 0, 64),
        ':n' => $device,
    ]);

    $stmt = $pdo->prepare(
        'SELECT announce_enabled, version FROM device_settings WHERE device_name = :n'
    );
    $stmt->execute([':n' => $device]);
    $s = $stmt->fetch();
    $pdo->commit();
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('safestep admin settings failed: ' . $e->getMessage());
    json_out(500, ['ok' => false, 'error' => 'server error']);
}

json_out(200, [
    'ok' => true,
    'device_name' => $device,
    'announce_enabled' => (int)$s['announce_enabled'] === 1,
    'settings_version' => (int)$s['version'],
]);
