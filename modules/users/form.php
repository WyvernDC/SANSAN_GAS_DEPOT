<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
$user = require_admin();
$pdo = db();
set_app_user($pdo, (int)$user['user_id']);
$row = ['user_id' => 0, 'username' => '', 'full_name' => '', 'role' => 'viewer', 'is_active' => 1];
$id = (int)($_GET['id'] ?? 0);
if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE user_id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch() ?: $row;
    if (!(int)$row['user_id']) {
        flash('danger', 'That member no longer exists.');
        redirect('modules/users/index.php');
    }
}
$self = $id === (int)$user['user_id'];
$pageTitle = $id ? 'Edit member' : 'Add member';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
  <div>
    <h1><?= $id ? 'Edit ' . escape($row['full_name']) : 'Add a member' ?></h1>
    <p><?= $id ? 'Change their details, role or password.' : 'Members can sign in to see their own orders, receipts and history. Admins manage everything.' ?></p>
  </div>
</div>
<form method="post" action="save.php" class="needs-validation card card-body" novalidate style="max-width: 760px">
  <input type="hidden" name="csrf" value="<?= escape(csrf_token()) ?>">
  <input type="hidden" name="id" value="<?= $id ?>">
  <div class="row g-3">
    <div class="col-md-6">
      <label class="form-label" for="full_name">Full name</label>
      <input class="form-control" id="full_name" name="full_name" value="<?= escape($row['full_name']) ?>" maxlength="100" required>
      <div class="invalid-feedback">Enter their full name.</div>
    </div>
    <div class="col-md-6">
      <label class="form-label" for="username">Username</label>
      <input class="form-control" id="username" name="username" value="<?= escape($row['username']) ?>" maxlength="50" pattern="[A-Za-z0-9_.\-]{3,50}" required autocapitalize="none" spellcheck="false">
      <div class="invalid-feedback">3 to 50 letters, numbers, dots, dashes or underscores.</div>
    </div>
    <div class="col-md-6">
      <label class="form-label" for="password"><?= $id ? 'New password' : 'Password' ?></label>
      <input class="form-control" type="password" id="password" name="password" minlength="8" autocomplete="new-password" <?= $id ? '' : 'required' ?> aria-describedby="pwHint">
      <div class="form-text" id="pwHint"><?= $id ? 'Leave blank to keep the current password.' : 'At least 8 characters.' ?></div>
      <div class="invalid-feedback">Use at least 8 characters.</div>
    </div>
    <div class="col-md-3">
      <label class="form-label" for="role">Role</label>
      <select class="form-select" name="role" id="role" <?= $self ? 'disabled' : '' ?>>
        <?php foreach (['viewer', 'staff', 'owner'] as $r): ?><option value="<?= $r ?>" <?= $row['role'] === $r ? 'selected' : '' ?>><?= escape(role_label($r)) ?></option><?php endforeach; ?>
      </select>
      <?php if ($self): ?><input type="hidden" name="role" value="<?= escape($row['role']) ?>"><div class="form-text">You can't change your own role.</div><?php endif; ?>
    </div>
    <div class="col-md-3">
      <label class="form-label" for="active">Status</label>
      <select class="form-select" name="is_active" id="active" <?= $self ? 'disabled' : '' ?>>
        <option value="1" <?= (int)$row['is_active'] === 1 ? 'selected' : '' ?>>Active</option>
        <option value="0" <?= (int)$row['is_active'] === 0 ? 'selected' : '' ?>>Deactivated</option>
      </select>
      <?php if ($self): ?><input type="hidden" name="is_active" value="1"><?php endif; ?>
    </div>
  </div>
  <div class="mt-4 d-flex gap-2">
    <button class="btn btn-primary" type="submit"><?= $id ? 'Save changes' : 'Add member' ?></button>
    <a class="btn btn-secondary" href="index.php">Cancel</a>
  </div>
</form>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
