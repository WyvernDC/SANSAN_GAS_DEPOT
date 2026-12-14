<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
$user = require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('modules/users/index.php');
}
$id = (int)($_POST['id'] ?? 0);
try {
    csrf_check();
    $pdo = db();
    set_app_user($pdo, (int)$user['user_id']);
    $full = trim((string)($_POST['full_name'] ?? ''));
    $username = trim((string)($_POST['username'] ?? ''));
    $role = (string)($_POST['role'] ?? 'viewer');
    $active = (int)($_POST['is_active'] ?? 0);
    $password = (string)($_POST['password'] ?? '');

    if ($full === '') throw new RuntimeException('Enter the member\'s full name.');
    if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) throw new RuntimeException('Usernames are 3 to 50 letters, numbers, dots, dashes or underscores.');
    if (!in_array($role, ['owner', 'staff', 'viewer'], true) || !in_array($active, [0, 1], true)) throw new RuntimeException('Pick a role and status.');
    if ($password !== '' && strlen($password) < 8) throw new RuntimeException('Use a password with at least 8 characters.');

    $dupe = $pdo->prepare('SELECT user_id FROM users WHERE username = ? AND user_id <> ?');
    $dupe->execute([$username, $id]);
    if ($dupe->fetch()) throw new RuntimeException('The username "' . $username . '" is taken. Choose another.');

    if ($id) {
        $cur = $pdo->prepare('SELECT role, is_active FROM users WHERE user_id = ?');
        $cur->execute([$id]);
        $before = $cur->fetch();
        if (!$before) throw new RuntimeException('That member no longer exists.');
        if ($id === (int)$user['user_id']) {
            $role = $before['role'];
            $active = 1;
        }
        $losingAdmin = $before['role'] === 'owner' && (int)$before['is_active'] === 1 && ($role !== 'owner' || $active === 0);
        if ($losingAdmin && (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'owner' AND is_active = 1")->fetchColumn() <= 1) {
            throw new RuntimeException('Keep at least one active admin.');
        }
        if ($password !== '') {
            $stmt = $pdo->prepare('UPDATE users SET username = ?, password_hash = ?, full_name = ?, role = ?, is_active = ? WHERE user_id = ?');
            $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT), $full, $role, $active, $id]);
        } else {
            $stmt = $pdo->prepare('UPDATE users SET username = ?, full_name = ?, role = ?, is_active = ? WHERE user_id = ?');
            $stmt->execute([$username, $full, $role, $active, $id]);
        }
        if ($role === 'viewer') {
            member_customer_id($pdo, $id, $full);
            $pdo->prepare('UPDATE customers SET full_name = ? WHERE user_id = ?')->execute([$full, $id]);
        }
        $changes = [];
        if ($before['role'] !== $role) $changes[] = 'role ' . role_label($before['role']) . ' to ' . role_label($role);
        if ((int)$before['is_active'] !== $active) $changes[] = $active ? 'activated' : 'deactivated';
        if ($password !== '') $changes[] = 'password reset';
        log_activity('member_update', $full . ($changes ? ': ' . implode(', ', $changes) : ': details updated'), (int)$user['user_id']);
        if ($id === (int)$user['user_id']) {
            $_SESSION['user']['full_name'] = $full;
            $_SESSION['user']['username'] = $username;
        }
        flash('success', 'Saved changes to ' . $full . '.');
    } else {
        if ($password === '') throw new RuntimeException('Set a password for the new member.');
        $stmt = $pdo->prepare('INSERT INTO users (username, password_hash, full_name, role, is_active) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT), $full, $role, $active]);
        if ($role === 'viewer') member_customer_id($pdo, (int)$pdo->lastInsertId(), $full);
        log_activity('member_create', $full . ' added as ' . role_label($role), (int)$user['user_id']);
        flash('success', $full . ' was added as ' . strtolower(role_label($role)) . '.');
    }
    redirect('modules/users/index.php');
} catch (Throwable $e) {
    flash('danger', $e instanceof RuntimeException && !$e instanceof PDOException ? $e->getMessage() : 'The member couldn\'t be saved. Nothing was changed.');
    redirect('modules/users/form.php' . ($id ? '?id=' . $id : ''));
}
