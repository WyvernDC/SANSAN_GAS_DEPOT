<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function require_login(): array {
    $user = current_user();
    if (!$user) {
        redirect('login.php');
    }
    // A deactivated account is signed out on its next page load.
    if (function_exists('db')) {
        try {
            $stmt = db()->prepare('SELECT is_active, role, full_name FROM users WHERE user_id = ?');
            $stmt->execute([(int)$user['user_id']]);
            $row = $stmt->fetch();
            if (!$row || (int)$row['is_active'] !== 1) {
                $_SESSION = [];
                session_regenerate_id(true);
                flash('danger', 'Your account was deactivated. Contact the depot to turn it back on.');
                redirect('login.php');
            }
            $_SESSION['user']['role'] = $row['role'];
            $_SESSION['user']['full_name'] = $row['full_name'];
            $user = $_SESSION['user'];
        } catch (PDOException $e) {
            // Database down: let the page itself report the problem.
        }
    }
    return $user;
}

function require_role(array $roles): array {
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        $pageTitle = 'Not allowed';
        require dirname(__DIR__) . '/includes/header.php';
        echo '<div class="notice notice-danger">Your account can\'t open this page. Ask an admin if you need access.</div>';
        require dirname(__DIR__) . '/includes/footer.php';
        exit;
    }
    return $user;
}

function require_admin(): array {
    return require_role(['owner']);
}

function require_customer_or_owner(): array {
    return require_role(['owner', 'viewer']);
}

function set_app_user(PDO $pdo, int $userId): void {
    $stmt = $pdo->prepare('SET @app_user_id = ?');
    $stmt->execute([$userId]);
}
