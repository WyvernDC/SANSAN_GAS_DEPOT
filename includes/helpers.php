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

/**
 * Web path of the project folder, e.g. "/SANSAN_GAS_DEPOT".
 * Uses config 'base_url' when set; otherwise works it out from where the
 * project sits under the web root, so renaming the folder doesn't break links.
 */
function base_path(): string {
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $configured = app_config()['base_url'] ?? null;
    if (is_string($configured) && $configured !== '') {
        return $base = rtrim($configured, '/');
    }
    $root = str_replace('\\', '/', (string)realpath(dirname(__DIR__)));
    $docRoot = str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    if ($docRoot !== '' && stripos($root, $docRoot) === 0) {
        $base = substr($root, strlen($docRoot));
    } else {
        $base = '/' . basename($root);
    }
    return $base = '/' . trim($base, '/');
}

function url(string $path = ''): string {
    $base = base_path();
    $path = ltrim($path, '/');
    return ($base === '/' ? '' : $base) . '/' . $path;
}

function redirect(string $path): never {
    header('Location: ' . url($path));
    exit;
}

function img_or_placeholder(?string $path): string {
    $path = trim((string)$path);
    if ($path === '' || !is_file(dirname(__DIR__) . '/' . ltrim($path, '/'))) {
        return url('assets/img/placeholder.png');
    }
    return url($path);
}

function is_admin(?array $user): bool {
    return ($user['role'] ?? '') === 'owner';
}

function role_label(string $role): string {
    return ['owner' => 'Admin', 'staff' => 'Staff', 'viewer' => 'Member'][$role] ?? ucfirst($role);
}

/** Human labels for activity_logs.action values. */
function activity_label(string $action): string {
    $labels = [
        'login' => 'Logged in',
        'login_failed' => 'Failed log in',
        'logout' => 'Logged out',
        'register' => 'Created an account',
        'sale' => 'Recorded a sale',
        'sale_void' => 'Voided a sale',
        'restock' => 'Received a restock',
        'product_save' => 'Saved a product',
        'product_remove' => 'Removed a product',
        'member_create' => 'Added a member',
        'member_update' => 'Edited a member',
        'member_activate' => 'Activated a member',
        'member_deactivate' => 'Deactivated a member',
    ];
    return $labels[$action] ?? ucfirst(str_replace('_', ' ', $action));
}

/**
 * Record an activity for the activity log page. Never breaks the request:
 * if the database write fails, it still lands in logs/app.log.
 */
function log_activity(string $action, string $details = '', ?int $userId = null): void {
    if ($userId === null) {
        $userId = isset($_SESSION['user']['user_id']) ? (int)$_SESSION['user']['user_id'] : null;
    }
    $details = mb_substr(preg_replace('/[\r\n]+/', ' ', $details) ?? '', 0, 255);
    try {
        if (function_exists('db')) {
            $stmt = db()->prepare('INSERT INTO activity_logs (user_id, action, details, ip) VALUES (?, ?, ?, ?)');
            $stmt->execute([$userId ?: null, $action, $details, $_SERVER['REMOTE_ADDR'] ?? null]);
        }
    } catch (Throwable $e) {
        app_log('error', 'Activity log write failed', ['action' => $action]);
    }
    app_log('info', 'Activity: ' . $action, ['user_id' => $userId, 'details' => $details]);
}

/**
 * The customer record linked to a member account, created on first use.
 * Sales the admin records for this customer at the POS are the member's orders.
 */
function member_customer_id(PDO $pdo, int $userId, string $fullName): int {
    $stmt = $pdo->prepare('SELECT customer_id FROM customers WHERE user_id = ?');
    $stmt->execute([$userId]);
    $id = $stmt->fetchColumn();
    if ($id !== false) {
        return (int)$id;
    }
    $insert = $pdo->prepare("INSERT INTO customers (full_name, customer_type, user_id) VALUES (?, 'regular', ?)");
    $insert->execute([mb_substr($fullName, 0, 100), $userId]);
    return (int)$pdo->lastInsertId();
}

/** Editable public content for the landing page. Override any key in config.php under 'landing'. */
function landing_content(): array {
    $defaults = [
        'tagline' => 'Refill, swap or buy a new tank.',
        'intro' => 'LPG refills and new tanks for homes, carinderias and bakeshops in Davao City. Bring your empty cylinder for a refill, or take home a new tank.',
        'hours' => 'Open daily, 7:00 am to 7:00 pm',
        'hotline' => '0961 071 2310',
        'address' => 'Langub, Davao City, Davao del Sur',
        'email' => '', // set a real address in config.php to show it
    ];
    $custom = app_config()['landing'] ?? [];
    return array_merge($defaults, is_array($custom) ? $custom : []);
}

function product_type_label(string $type): string {
    return ['refill' => 'Refill', 'new_tank' => 'New tank', 'accessory' => 'Accessory'][$type] ?? $type;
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
