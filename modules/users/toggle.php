<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
$user = require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('modules/users/index.php');
}
try {
    csrf_check();
    $pdo = db();
    set_app_user($pdo, (int)$user['user_id']);
    $id = (int)($_POST['id'] ?? 0);
    $active = (int)($_POST['active'] ?? -1);
    if (!in_array($active, [0, 1], true) || $id <= 0) {
        throw new RuntimeException('Pick a member and an action.');
    }
    if ($id === (int)$user['user_id']) {
        throw new RuntimeException('You can\'t deactivate your own account.');
    }
    $stmt = $pdo->prepare('SELECT user_id, full_name, role, is_active FROM users WHERE user_id = ?');
    $stmt->execute([$id]);
    $target = $stmt->fetch();
    if (!$target) {
        throw new RuntimeException('That member no longer exists.');
    }
    if ($active === 0 && $target['role'] === 'owner') {
        $owners = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'owner' AND is_active = 1")->fetchColumn();
        if ($owners <= 1) {
            throw new RuntimeException('Keep at least one active admin.');
        }
    }
    $pdo->prepare('UPDATE users SET is_active = ? WHERE user_id = ?')->execute([$active, $id]);
    log_activity($active ? 'member_activate' : 'member_deactivate', $target['full_name'] . ($active ? ' can log in again' : ' can no longer log in'), (int)$user['user_id']);
    flash('success', $target['full_name'] . ($active ? ' is active again.' : ' is deactivated and can\'t log in.'));
} catch (Throwable $e) {
    flash('danger', $e instanceof RuntimeException ? $e->getMessage() : 'The member couldn\'t be updated. Nothing was changed.');
}
redirect('modules/users/index.php');
