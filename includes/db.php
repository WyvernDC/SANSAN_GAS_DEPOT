<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';
ini_set('display_errors', '0');

set_exception_handler(function (Throwable $e): void {
    app_log('error', 'Unhandled application exception', ['type' => get_class($e)]);
    http_response_code(500);
    echo 'An unexpected error occurred. Please try again.';
});

function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $configFile = dirname(__DIR__) . '/config/config.php';
    if (!is_file($configFile)) {
        throw new RuntimeException('Configuration file is missing.');
    }
    $config = require $configFile;
    date_default_timezone_set($config['timezone'] ?? 'Asia/Manila');
    $dsn = 'mysql:host=' . $config['db_host'] . ';dbname=' . $config['db_name'] . ';charset=utf8mb4';
    $pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET @app_user_id = 0");
    return $pdo;
}
