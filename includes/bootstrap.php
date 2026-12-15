<?php
/**
 * Floora – application bootstrap.
 * Include this at the top of every page and action.
 */
declare(strict_types=1);

$config = require __DIR__ . '/../config/config.php';

date_default_timezone_set($config['app']['timezone']);
mb_internal_encoding('UTF-8');
error_reporting(E_ALL);
ini_set('display_errors', $config['app']['debug'] ? '1' : '0');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('floora_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/cycle.php';
require_once __DIR__ . '/data.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');

$pdo = null;

try {
    $pdo = db_connect($config['db']);
} catch (PDOException $exception) {
    http_response_code(500);
    require __DIR__ . '/db_error.php';
    exit;
}
