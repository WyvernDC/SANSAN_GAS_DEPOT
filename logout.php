<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}
try {
    csrf_check();
} catch (Throwable $e) {
    app_log('auth', 'Logout rejected: invalid CSRF token');
    http_response_code(400);
    exit;
}
$user = current_user();
if ($user) {
    app_log('auth', 'Logout', ['user_id' => (int)$user['user_id'], 'username' => $user['username']]);
}
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();
header('Location: /sansan-gas-depot/login.php');
exit;
