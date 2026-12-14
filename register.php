<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

if (current_user()) {
    redirect('modules/dashboard.php');
}

$error = '';
$errorField = '';
$fullName = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        csrf_check();
        $fullName = trim($_POST['full_name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        if ($fullName === '') {
            $errorField = 'full_name';
            throw new RuntimeException('Enter your full name.');
        }
        if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
            $errorField = 'username';
            throw new RuntimeException('Choose a username of 3 to 50 letters, numbers, dots, dashes or underscores.');
        }
        if (strlen($password) < 8) {
            $errorField = 'password';
            throw new RuntimeException('Use a password with at least 8 characters.');
        }
        if (!hash_equals($password, $confirm)) {
            $errorField = 'confirm_password';
            throw new RuntimeException('The two passwords don\'t match. Type them again.');
        }

        $pdo = db();
        $check = $pdo->prepare('SELECT user_id FROM users WHERE username = ?');
        $check->execute([$username]);
        if ($check->fetch()) {
            $errorField = 'username';
            app_log('auth', 'Customer registration rejected: duplicate username', ['username' => $username]);
            throw new RuntimeException('That username is taken. Try another one.');
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $insert = $pdo->prepare('INSERT INTO users (username, password_hash, full_name, role, is_active) VALUES (?, ?, ?, ?, 1)');
        $insert->execute([$username, $hash, mb_substr($fullName, 0, 100), 'viewer']);
        $userId = (int)$pdo->lastInsertId();
        app_log('auth', 'Customer account registered', ['user_id' => $userId, 'username' => $username]);
        member_customer_id($pdo, $userId, $fullName); // so the admin can sell to this member at the POS
        log_activity('register', 'Created a member account', $userId);
        flash('success', 'Account created. Sign in with your new username and password.');
        redirect('login.php');
    } catch (Throwable $e) {
        if (!$e instanceof RuntimeException) {
            app_log('error', 'Customer registration exception', ['type' => get_class($e)]);
        }
        $error = $e instanceof RuntimeException && !$e instanceof PDOException
            ? $e->getMessage()
            : 'Your account couldn\'t be created right now. Try again in a minute.';
    }
}

$invalid = fn(string $field): string => $errorField === $field ? ' aria-invalid="true" aria-describedby="formError"' : '';
$pageTitle = 'Sign up';
$pageKind = 'auth';
require __DIR__ . '/includes/public_header.php';
?>
<div class="auth-main">
  <div class="auth-panel">
    <h1>Sign up</h1>
    <p class="sub">A member account lets you see your orders, print receipts and track your purchase history.</p>

    <?php if ($error): ?><div class="form-error" role="alert" id="formError"><?= escape($error) ?></div><?php endif; ?>

    <form method="post" novalidate>
      <input type="hidden" name="csrf" value="<?= escape(csrf_token()) ?>">
      <div class="field">
        <label for="full_name">Full name</label>
        <input id="full_name" name="full_name" value="<?= escape($fullName) ?>" maxlength="100" required autocomplete="name"<?= $invalid('full_name') ?> <?= $error === '' ? 'autofocus' : '' ?>>
      </div>
      <div class="field">
        <label for="username">Username</label>
        <input id="username" name="username" value="<?= escape($username) ?>" maxlength="50" pattern="[A-Za-z0-9_.\-]{3,50}" required autocomplete="username" autocapitalize="none" spellcheck="false" aria-describedby="usernameHint"<?= $invalid('username') ?>>
        <span class="hint" id="usernameHint">3 to 50 letters, numbers, dots, dashes or underscores.</span>
      </div>
      <div class="field">
        <label for="password">Password</label>
        <div class="pw-wrap">
          <input id="password" type="password" name="password" minlength="8" required autocomplete="new-password"<?= $invalid('password') ?>>
          <button type="button" class="pw-toggle" aria-controls="password" aria-pressed="false">Show</button>
        </div>
        <span class="hint">At least 8 characters.</span>
      </div>
      <div class="field">
        <label for="confirm_password">Type the password again</label>
        <input id="confirm_password" type="password" name="confirm_password" minlength="8" required autocomplete="new-password"<?= $invalid('confirm_password') ?>>
      </div>
      <button class="btn-x flame" type="submit">Create account</button>
    </form>
    <p class="auth-switch">Already have an account? <a href="<?= url('login.php') ?>">Sign in</a></p>
  </div>
</div>
<?php require __DIR__ . '/includes/public_footer.php'; ?>
