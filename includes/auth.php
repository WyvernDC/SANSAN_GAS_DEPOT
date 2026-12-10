<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
ini_set('session.use_strict_mode', '1');

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function require_login(): array {
    $user = current_user();
    if (!$user) {
        header('Location: /sansan-gas-depot/login.php');
        exit;
    }

    function require_customer_or_owner(): array {
        $user = current_user();
        if (!$user) {
            header('Location: /sansan-gas-depot/login.php');
            exit;
        }
        return require_role(['owner', 'viewer']);
    }
    return $user;
}

function require_role(array $roles): array {
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        require dirname(__DIR__) . '/includes/header.php';
        echo '<div class="alert alert-danger">You are not allowed to access this page.</div>';
        require dirname(__DIR__) . '/includes/footer.php';
        exit;
    }
    return $user;
}

function set_app_user(PDO $pdo, int $userId): void {
    $stmt = $pdo->prepare('SET @app_user_id = ?');
    $stmt->execute([$userId]);
}
