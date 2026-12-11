<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

if (current_user()) {
    redirect('modules/dashboard.php');
}

$error = '';
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        csrf_check();
        $username = trim($_POST['username'] ?? '');
        $password = (string)($_POST['password'] ?? '');
        $blockedUntil = (int)($_SESSION['login_blocked_until'] ?? 0);
        if ($blockedUntil > time()) {
            app_log('auth', 'Login blocked by rate limit', ['username' => $username]);
            $error = 'Too many failed attempts. Wait 15 minutes, then try again.';
        } else {
            if ($blockedUntil !== 0) {
                unset($_SESSION['login_blocked_until'], $_SESSION['login_attempts']);
            }
            if ($username === '' || $password === '') {
                $error = 'Enter your username and password.';
            } else {
                $attempts = (int)($_SESSION['login_attempts'] ?? 0);
                $stmt = db()->prepare('SELECT user_id, username, password_hash, full_name, role, is_active FROM users WHERE username = ?');
                $stmt->execute([$username]);
                $found = $stmt->fetch();
                $validPassword = $found && password_verify($password, $found['password_hash']);
                if (!$validPassword) {
                    $_SESSION['login_attempts'] = $attempts + 1;
                    if ($attempts + 1 >= 5) {
                        $_SESSION['login_blocked_until'] = time() + 900;
                    }
                    app_log('auth', 'Login failed', ['username' => $username, 'reason' => $found ? 'invalid_password' : 'unknown_user']);
                    log_activity('login_failed', 'Wrong username or password for "' . mb_substr($username, 0, 50) . '"', $found ? (int)$found['user_id'] : null);
                    $error = 'That username and password don\'t match. Check them and try again.';
                } elseif ((int)$found['is_active'] !== 1) {
                    app_log('auth', 'Login failed', ['username' => $username, 'reason' => 'inactive']);
                    log_activity('login_failed', 'Account is deactivated', (int)$found['user_id']);
                    $error = 'This account is deactivated. Contact the depot to turn it back on.';
                } else {
                    unset($_SESSION['login_attempts']);
                    session_regenerate_id(true);
                    $_SESSION['user'] = [
                        'user_id' => (int)$found['user_id'],
                        'username' => $found['username'],
                        'full_name' => $found['full_name'],
                        'role' => $found['role'],
                    ];
                    app_log('auth', 'Login succeeded', ['user_id' => (int)$found['user_id'], 'username' => $username, 'role' => $found['role']]);
                    log_activity('login', 'Signed in', (int)$found['user_id']);
                    redirect('modules/dashboard.php');
                }
            }
        }
    } catch (Throwable $e) {
        app_log('error', 'Login exception', ['type' => get_class($e)]);
        $error = 'Sign in isn\'t working right now. Try again in a minute.';
    }
}

$flashes = $_SESSION['flash'] ?? [];
unset($_SESSION['flash']);
$pageTitle = 'Sign in';
$pageKind = 'auth';
require __DIR__ . '/includes/public_header.php';
?>
<div class="auth-main">
  <div class="auth-panel">
    <h1>Sign in</h1>
    <p class="sub">Welcome back. Use your San-San username and password.</p>

    <?php foreach ($flashes as $item): ?>
      <div class="<?= $item['type'] === 'success' ? 'form-success' : 'form-error' ?>" role="status"><?= escape($item['message']) ?></div>
    <?php endforeach; ?>
    <?php if ($error): ?><div class="form-error" role="alert" id="formError"><?= escape($error) ?></div><?php endif; ?>

    <form method="post" novalidate<?= $error ? ' aria-describedby="formError"' : '' ?>>
      <input type="hidden" name="csrf" value="<?= escape(csrf_token()) ?>">
      <div class="field">
        <label for="username">Username</label>
        <input id="username" name="username" value="<?= escape($username) ?>" required autocomplete="username" autocapitalize="none" spellcheck="false" <?= $username === '' ? 'autofocus' : '' ?><?= $error ? ' aria-invalid="true"' : '' ?>>
      </div>
      <div class="field">
        <label for="password">Password</label>
        <div class="pw-wrap">
          <input id="password" type="password" name="password" required autocomplete="current-password" <?= $username !== '' ? 'autofocus' : '' ?><?= $error ? ' aria-invalid="true"' : '' ?>>
          <button type="button" class="pw-toggle" aria-controls="password" aria-pressed="false">Show</button>
        </div>
      </div>
      <button class="btn-x flame" type="submit">Sign in</button>
    </form>
    <p class="auth-switch">New here? <a href="<?= url('register.php') ?>">Sign up</a></p>
  </div>
</div>
<?php require __DIR__ . '/includes/public_footer.php'; ?>
