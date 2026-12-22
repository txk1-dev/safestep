<?php
declare(strict_types=1);

// GET /api/admin/devices.php  (login required)
// Current state and settings of every registered device. Polled by admin.php.
require __DIR__ . '/../../auth.php';
require __DIR__ . '/../../lib/bootstrap.php';

require_login_api();
session_write_close(); // do not hold the session lock while polling

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    json_out(405, ['ok' => false, 'error' => 'method not allowed']);
}

$config = load_config();
$limit = offline_after_sec($config);
$clock_limit = clock_warn_sec($config);

try {
    $pdo = db_connect($config);
    $select = 'SELECT d.device_name,
                s.announce_enabled, s.version, s.updated_at,
                st.last_seen_at,
                TIMESTAMPDIFF(SECOND, st.last_seen_at, NOW()) AS seconds_since,
                st.detection_running, st.player_running,
                st.applied_announce, st.applied_version, st.agent_version,
                %s,
                (SELECT MAX(e.occurred_at) FROM events e
                  WHERE e.device_name = d.device_name) AS last_event_at
         FROM devices d
         LEFT JOIN device_settings s ON s.device_name = d.device_name
         LEFT JOIN device_status st ON st.device_name = d.device_name
         ORDER BY d.device_name';
    try {
        $rows = $pdo->query(sprintf($select, 'st.device_time, st.clock_offset_sec'))->fetchAll();
    } catch (PDOException $e) {
        // 1054 = unknown column: 003-device-clock-skew.sql has not been applied yet.
        if (($e->errorInfo[1] ?? 0) !== 1054) {
            throw $e;
        }
        $rows = $pdo->query(sprintf($select, 'NULL AS device_time, NULL AS clock_offset_sec'))->fetchAll();
    }
    $server_time = $pdo->query('SELECT NOW()')->fetchColumn();
} catch (PDOException $e) {
    error_log('safestep admin devices failed: ' . $e->getMessage());
    json_out(500, ['ok' => false, 'error' => 'server error']);
}

$devices = [];
foreach ($rows as $r) {
    // Online/offline is decided here, at read time, from the DB clock.
    if ($r['last_seen_at'] === null) {
        $state = 'never';
    } else {
        $state = ((int)$r['seconds_since'] <= $limit) ? 'online' : 'offline';
    }
    $desired = $r['announce_enabled'] === null ? true : (int)$r['announce_enabled'] === 1;
    $desired_version = $r['version'] === null ? 1 : (int)$r['version'];
    $reported = $r['last_seen_at'] !== null;
    $offset = $r['clock_offset_sec'] === null ? null : (int)$r['clock_offset_sec'];

    $devices[] = [
        'device_name' => $r['device_name'],
        'state' => $state,                                   // online | offline | never
        'last_seen_at' => $r['last_seen_at'],
        'seconds_since' => $reported ? (int)$r['seconds_since'] : null,
        'last_event_at' => $r['last_event_at'],
        'detection_running' => $reported ? (int)$r['detection_running'] === 1 : null,
        'player_running' => $reported ? (int)$r['player_running'] === 1 : null,
        'agent_version' => $r['agent_version'],
        'device_time' => $r['device_time'],                  // the device's clock at its last heartbeat
        'clock_offset_sec' => $offset,                       // device minus server, seconds (null = unknown)
        // Only an online device can be warned about: an offline value is old news.
        'clock_warn' => $state === 'online' && $offset !== null && abs($offset) > $clock_limit,
        'announce_enabled' => $desired,                      // what the administrator set
        'settings_version' => $desired_version,
        'applied_announce' => $reported ? (int)$r['applied_announce'] === 1 : null,
        'applied_version' => $reported ? (int)$r['applied_version'] : null,
        // synced = the device reports the same value and version as the server
        'synced' => $reported
            && (int)$r['applied_version'] === $desired_version
            && ((int)$r['applied_announce'] === 1) === $desired,
    ];
}

json_out(200, [
    'ok' => true,
    'server_time' => $server_time,
    'offline_after_sec' => $limit,
    'clock_warn_sec' => $clock_limit,
    'devices' => $devices,
]);
