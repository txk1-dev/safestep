<?php
declare(strict_types=1);

// Run inside the web container. It never prints secrets.
//   docker compose exec web php /var/www/private/check_login.php
//   docker compose exec web php /var/www/private/check_login.php --verify

$c = require __DIR__ . '/config.php';

$hash = (string)$c['password_hash'];
$info = password_get_info($hash);

echo 'username length  : ' . strlen((string)$c['username']) . PHP_EOL;
echo 'hash length      : ' . strlen($hash) . ' (bcrypt: 60)' . PHP_EOL;
echo 'hash prefix      : ' . substr($hash, 0, 7) . PHP_EOL;
echo 'hash algorithm   : ' . ($info['algoName'] ?? 'unknown') . PHP_EOL;
echo 'api key length   : ' . strlen((string)$c['api_key']) . PHP_EOL;
echo 'db password set  : ' . ($c['db_pass'] !== '' ? 'yes' : 'NO') . PHP_EOL;

try {
    $dsn = "mysql:host={$c['db_host']};dbname={$c['db_name']};charset=utf8mb4";
    new PDO($dsn, $c['db_user'], $c['db_pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    echo 'db connection    : OK' . PHP_EOL;
} catch (PDOException $e) {
    echo 'db connection    : FAILED (code ' . $e->getCode() . ')' . PHP_EOL;
}

if (in_array('--verify', $argv, true)) {
    echo 'Type the login password to test (it is shown on your screen): ';
    $pw = rtrim((string)fgets(STDIN), "\r\n");
    echo 'password_verify  : ' . (password_verify($pw, $hash) ? 'OK' : 'FAILED') . PHP_EOL;
}
