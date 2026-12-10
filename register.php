<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        csrf_check();
        $fullName = trim($_POST['full_name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        if ($fullName === '' || $username === '' || $password === '') {
            throw new RuntimeException('Complete all required fields.');
        }
        if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
            throw new RuntimeException('Username must be 3-50 characters using letters, numbers, dots, underscores, or hyphens.');
        }
        if (strlen($password) < 8) {
            throw new RuntimeException('Password must be at least 8 characters.');
        }
        if (!hash_equals($password, $confirm)) {
            throw new RuntimeException('Passwords do not match.');
        }

        $pdo = db();
        $check = $pdo->prepare('SELECT user_id FROM users WHERE username = ?');
        $check->execute([$username]);
        if ($check->fetch()) {
            app_log('auth', 'Customer registration rejected: duplicate username', ['username' => $username]);
            throw new RuntimeException('That username is already in use.');
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $insert = $pdo->prepare('INSERT INTO users (username, password_hash, full_name, role, is_active) VALUES (?, ?, ?, ?, 1)');
        $insert->execute([$username, $hash, $fullName, 'viewer']);
        $userId = (int)$pdo->lastInsertId();
        app_log('auth', 'Customer account registered', ['user_id' => $userId, 'username' => $username]);
        flash('success', 'Account created. You can now log in.');
        header('Location: login.php');
        exit;
    } catch (Throwable $e) {
        app_log('error', 'Customer registration exception', ['type' => get_class($e)]);
        $error = $e instanceof RuntimeException
            ? $e->getMessage()
            : 'Unable to create the account. Please try again.';
    }
}

$config = app_config();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Create Account - <?= escape($config['business_name']) ?></title>
  <link href="/sansan-gas-depot/assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
  <link href="/sansan-gas-depot/assets/css/app.css" rel="stylesheet">
</head>
<body class="login-page">
  <div class="login-card card shadow">
    <div class="card-body p-4">
      <h4 class="text-center mb-3">Create Customer Account</h4>
      <?php if ($error): ?><div class="alert alert-danger"><?= escape($error) ?></div><?php endif; ?>
      <form method="post" class="needs-validation" novalidate>
        <input type="hidden" name="csrf" value="<?= escape(csrf_token()) ?>">
        <label class="form-label">Full Name</label>
        <input class="form-control mb-3" name="full_name" maxlength="100" required>
        <label class="form-label">Username</label>
        <input class="form-control mb-3" name="username" maxlength="50" pattern="[A-Za-z0-9_.-]{3,50}" required autocomplete="username">
        <label class="form-label">Password</label>
        <input class="form-control mb-3" type="password" name="password" minlength="8" required autocomplete="new-password">
        <label class="form-label">Confirm Password</label>
        <input class="form-control mb-3" type="password" name="confirm_password" minlength="8" required autocomplete="new-password">
        <button class="btn btn-primary w-100">Create Account</button>
        <a class="btn btn-link w-100 mt-2" href="login.php">Back to Login</a>
        <a class="btn btn-link w-100" href="modules/inventory/index.php">View Products Without an Account</a>
      </form>
    </div>
  </div>
  <script src="/sansan-gas-depot/assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
  <script src="/sansan-gas-depot/assets/js/app.js"></script>
</body>
</html>
