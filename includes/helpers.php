<?php
declare(strict_types=1);

function app_config(): array {
    static $config = null;
    if ($config === null) {
        $file = dirname(__DIR__) . '/config/config.php';
        $config = is_file($file) ? require $file : require dirname(__DIR__) . '/config/config.sample.php';
    }
    return $config;
}

function money(float|int|string $amount): string {
    $symbol = app_config()['currency_symbol'] ?? '₱';
    return $symbol . number_format((float)$amount, 2, '.', ',');
}

function img_or_placeholder(?string $path): string {
    $path = trim((string)$path);
    if ($path === '' || !is_file(dirname(__DIR__) . '/' . ltrim($path, '/'))) {
        return '/sansan-gas-depot/assets/img/placeholder.png';
    }
    return '/sansan-gas-depot/' . ltrim($path, '/');
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        throw new RuntimeException('Invalid or expired form.');
    }
}

function flash(string $type, string $message): void {
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function escape(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function app_log(string $level, string $message, array $context = []): void {
    $logDir = dirname(__DIR__) . '/logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0750, true);
    }
    $safeMessage = preg_replace('/[\r\n]+/', ' ', $message) ?? 'Log message';
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $record = [
        'time' => date('Y-m-d H:i:s'),
        'level' => strtoupper($level),
        'ip' => $ip,
        'message' => $safeMessage,
    ];
    if ($context) {
        $record['context'] = $context;
    }
    @file_put_contents(
        $logDir . '/' . (strtolower($level) === 'auth' ? 'auth.log' : 'app.log'),
        json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL,
        FILE_APPEND | LOCK_EX
    );
}
