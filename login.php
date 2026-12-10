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
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        csrf_check();
        $username = trim($_POST['username'] ?? '');
        $password = (string)($_POST['password'] ?? '');
        $blockedUntil = (int)($_SESSION['login_blocked_until'] ?? 0);
        if ($blockedUntil > time()) {
            app_log('auth', 'Login blocked by rate limit', ['username' => $username]);
            $error = 'Too many failed attempts. Please try again later.';
        } elseif ($blockedUntil !== 0) {
            unset($_SESSION['login_blocked_until'], $_SESSION['login_attempts']);
            $blockedUntil = 0;
        }
        if ($blockedUntil <= time()) {
        if ($username === '' || $password === '') {
            app_log('auth', 'Login rejected: missing credentials', ['username' => $username]);
            throw new RuntimeException('Enter your username and password.');
        }
        $attempts = (int)($_SESSION['login_attempts'] ?? 0);
        $stmt = db()->prepare('SELECT user_id, username, password_hash, full_name, role, is_active FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        if (!$user || (int)$user['is_active'] !== 1) {
            $_SESSION['login_attempts'] = $attempts + 1;
            if ($attempts + 1 >= 5) $_SESSION['login_blocked_until'] = time() + 900;
            app_log('auth', 'Login failed', ['username' => $username, 'reason' => 'unknown_or_inactive']);
            $error = 'Inactive account or invalid login.';
        } elseif (!password_verify($password, $user['password_hash'])) {
            $_SESSION['login_attempts'] = $attempts + 1;
            if ($attempts + 1 >= 5) $_SESSION['login_blocked_until'] = time() + 900;
            app_log('auth', 'Login failed', ['username' => $username, 'reason' => 'invalid_password']);
            $error = 'Invalid username or password.';
        } else {
            unset($_SESSION['login_attempts']);
            app_log('auth', 'Login succeeded', ['user_id' => (int)$user['user_id'], 'username' => $username, 'role' => $user['role']]);
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'user_id' => (int)$user['user_id'],
                'username' => $user['username'],
                'full_name' => $user['full_name'],
                'role' => $user['role'],
            ];
            header('Location: /sansan-gas-depot/index.php');
            exit;
        }
        }
    } catch (Throwable $e) {
        app_log('error', 'Login exception', ['type' => get_class($e)]);
        $error = 'Unable to log in. Please check your details and try again.';
    }
}
$config = app_config();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login - <?= escape($config['business_name']) ?></title>
  <link href="/sansan-gas-depot/assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
  <link href="/sansan-gas-depot/assets/css/app.css" rel="stylesheet">
</head>
<body class="login-page">
  <div class="login-card card shadow">
    <div class="card-body p-4">
      <h4 class="text-center mb-3"><?= escape($config['business_name']) ?></h4>
      <?php if ($error): ?><div class="alert alert-danger"><?= escape($error) ?></div><?php endif; ?>
      <form method="post" class="needs-validation" novalidate>
        <input type="hidden" name="csrf" value="<?= escape(csrf_token()) ?>">
        <label class="form-label">Username</label>
        <input class="form-control mb-3" name="username" required autocomplete="username">
        <label class="form-label">Password</label>
        <input class="form-control mb-3" type="password" name="password" required autocomplete="current-password">
        <button class="btn btn-primary w-100">Login</button>
        <a class="btn btn-link w-100 mt-2" href="register.php">Create Customer Account</a>
        <a class="btn btn-link w-100" href="modules/inventory/index.php">View Products Without an Account</a>
      </form>
    </div>
  </div>
  <script src="/sansan-gas-depot/assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
  <script src="/sansan-gas-depot/assets/js/app.js"></script>
</body>
</html>
