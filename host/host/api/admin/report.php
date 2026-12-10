<?php
declare(strict_types=1);

// GET /api/admin/report.php?from=...&to=...&bucket=10m|30m|1h   (login required)
//
// Aggregates the `events` table for the period [from, to)  (from inclusive, to exclusive).
// from/to: "YYYY-MM-DD HH:MM:SS", "YYYY-MM-DD HH:MM", or the same with "T" (datetime-local).
// Times are compared as stored: `occurred_at` is the device local time.
//
// Definitions
//   total   : number of line-crossing events (same basis as the dashboard's reverse rate)
//   up/down : events with direction UP / DOWN
//   reverse : events with is_reverse = 1;  normal = total - reverse
//   reverse_rate : reverse / total * 100, or null when total = 0 (no division by zero)
//   estimated_people (reference only): distinct (date, device_name, track_id). track_id
//     is reset on restart, so this is only an estimate.
require __DIR__ . '/../../auth.php';
require __DIR__ . '/../../lib/bootstrap.php';

require_login_api();
session_write_close();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    json_out(405, ['ok' => false, 'error' => 'method not allowed']);
}

const MAX_RANGE_DAYS = 366;
const BUCKETS = ['10m' => 10, '30m' => 30, '1h' => 60];

function parse_dt($v): ?DateTime
{
    if (!is_string($v)) {
        return null;
    }
    foreach (['Y-m-d H:i:s', 'Y-m-d\TH:i:s', 'Y-m-d H:i', 'Y-m-d\TH:i'] as $fmt) {
        $dt = DateTime::createFromFormat($fmt, $v);
        if ($dt !== false && $dt->format($fmt) === $v) {
            return $dt;
        }
    }
    return null;
}

function rate(int $reverse, int $total): ?float
{
    return $total > 0 ? round($reverse / $total * 100, 1) : null;
}

function bad(string $msg): never
{
    json_out(400, ['ok' => false, 'error' => $msg]);
}

$from = parse_dt($_GET['from'] ?? null);
$to = parse_dt($_GET['to'] ?? null);
if ($from === null) {
    bad('invalid from');
}
if ($to === null) {
    bad('invalid to');
}
if ($from >= $to) {
    bad('from must be earlier than to');
}
if ($to->getTimestamp() - $from->getTimestamp() > MAX_RANGE_DAYS * 86400) {
    bad('period too long (max ' . MAX_RANGE_DAYS . ' days)');
}
$bucket_key = $_GET['bucket'] ?? '30m';
if (!is_string($bucket_key) || !isset(BUCKETS[$bucket_key])) {
    bad('invalid bucket');
}
$b = BUCKETS[$bucket_key]; // whitelisted integer, safe to inline in SQL

$params = [':from' => $from->format('Y-m-d H:i:s'), ':to' => $to->format('Y-m-d H:i:s')];
$where = 'occurred_at >= :from AND occurred_at < :to';

$config = load_config();
try {
    $pdo = db_connect($config);

    $run = function (string $sql) use ($pdo, $params): array {
        $st = $pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    };

    $sum = $run(
        "SELECT COUNT(*) AS total,
                COALESCE(SUM(direction = 'UP'), 0) AS up_count,
                COALESCE(SUM(direction = 'DOWN'), 0) AS down_count,
                COALESCE(SUM(is_reverse), 0) AS reverse_count,
                COUNT(DISTINCT CONCAT(DATE(occurred_at), '|', device_name, '|', track_id)) AS people
         FROM events WHERE $where"
    )[0];

    $dev_rows = $run(
        "SELECT device_name,
                COUNT(*) AS total,
                SUM(direction = 'UP') AS up_count,
                SUM(direction = 'DOWN') AS down_count,
                SUM(is_reverse) AS reverse_count,
                COUNT(DISTINCT CONCAT(DATE(occurred_at), '|', track_id)) AS people
         FROM events WHERE $where GROUP BY device_name"
    );

    $slot_rows = $run(
        "SELECT FLOOR((HOUR(occurred_at) * 60 + MINUTE(occurred_at)) / $b) * $b AS slot,
                device_name,
                COUNT(*) AS total,
                SUM(direction = 'UP') AS up_count,
                SUM(direction = 'DOWN') AS down_count,
                SUM(is_reverse) AS reverse_count
         FROM events WHERE $where GROUP BY slot, device_name"
    );

    $day_rows = $run(
        "SELECT DATE(occurred_at) AS day,
                COUNT(*) AS total,
                SUM(is_reverse) AS reverse_count
         FROM events WHERE $where GROUP BY DATE(occurred_at)"
    );

    $registered = $pdo->query('SELECT device_name FROM devices ORDER BY device_name')
        ->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    error_log('safestep report failed: ' . $e->getMessage());
    json_out(500, ['ok' => false, 'error' => 'server error']);
}

$total = (int)$sum['total'];
$reverse = (int)$sum['reverse_count'];

// Per device: registered devices always appear (even with 0), plus any device seen in events.
$devices = [];
foreach ($registered as $name) {
    $devices[$name] = ['device_name' => $name, 'total' => 0, 'up' => 0, 'down' => 0,
                       'reverse' => 0, 'normal' => 0, 'reverse_rate' => null, 'estimated_people' => 0];
}
foreach ($dev_rows as $r) {
    $n = (int)$r['total'];
    $rv = (int)$r['reverse_count'];
    $devices[$r['device_name']] = [
        'device_name' => $r['device_name'], 'total' => $n,
        'up' => (int)$r['up_count'], 'down' => (int)$r['down_count'],
        'reverse' => $rv, 'normal' => $n - $rv, 'reverse_rate' => rate($rv, $n),
        'estimated_people' => (int)$r['people'],
    ];
}
ksort($devices);
$device_names = array_keys($devices);

// Time-of-day buckets (all days in the period are merged), gaps filled between first and last.
$slots = [];
foreach ($slot_rows as $r) {
    $m = (int)$r['slot'];
    $slots[$m]['devices'][$r['device_name']] = [
        'total' => (int)$r['total'], 'reverse' => (int)$r['reverse_count'],
    ];
    $slots[$m]['up'] = ($slots[$m]['up'] ?? 0) + (int)$r['up_count'];
    $slots[$m]['down'] = ($slots[$m]['down'] ?? 0) + (int)$r['down_count'];
}
$by_time = [];
if ($slots) {
    $keys = array_keys($slots);
    for ($m = min($keys); $m <= max($keys); $m += $b) {
        $per = [];
        $t = 0;
        $rv = 0;
        foreach ($device_names as $name) {
            $d = $slots[$m]['devices'][$name] ?? ['total' => 0, 'reverse' => 0];
            $per[$name] = $d;
            $t += $d['total'];
            $rv += $d['reverse'];
        }
        $by_time[] = [
            'slot' => sprintf('%02d:%02d', intdiv($m, 60), $m % 60),
            'total' => $t, 'up' => $slots[$m]['up'] ?? 0, 'down' => $slots[$m]['down'] ?? 0,
            'reverse' => $rv, 'normal' => $t - $rv, 'reverse_rate' => rate($rv, $t),
            'devices' => $per,
        ];
    }
}

// Daily trend, every date in the period (zero-filled).
$days = [];
foreach ($day_rows as $r) {
    $days[$r['day']] = [(int)$r['total'], (int)$r['reverse_count']];
}
$by_day = [];
$cursor = new DateTime($from->format('Y-m-d'));
$last = new DateTime($to->modify('-1 second')->format('Y-m-d'));
while ($cursor <= $last) {
    $k = $cursor->format('Y-m-d');
    [$t, $rv] = $days[$k] ?? [0, 0];
    $by_day[] = ['date' => $k, 'total' => $t, 'reverse' => $rv,
                 'normal' => $t - $rv, 'reverse_rate' => rate($rv, $t)];
    $cursor->modify('+1 day');
}

json_out(200, [
    'ok' => true,
    'period' => ['from' => $params[':from'], 'to' => $params[':to']],
    'bucket' => $bucket_key,
    'summary' => [
        'total' => $total,
        'up' => (int)$sum['up_count'],
        'down' => (int)$sum['down_count'],
        'reverse' => $reverse,
        'normal' => $total - $reverse,
        'reverse_rate' => rate($reverse, $total),
        'estimated_people' => (int)$sum['people'],
    ],
    'by_device' => array_values($devices),
    'by_time' => $by_time,
    'by_day' => $by_day,
]);
