<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
$user = require_admin();
$pdo = db();
set_app_user($pdo, (int)$user['user_id']);

$q = trim((string)($_GET['q'] ?? ''));
$role = (string)($_GET['role'] ?? '');
$status = (string)($_GET['status'] ?? '');
$where = [];
$args = [];
if ($q !== '') { $where[] = '(u.full_name LIKE ? OR u.username LIKE ?)'; $args[] = "%$q%"; $args[] = "%$q%"; }
if (in_array($role, ['owner', 'staff', 'viewer'], true)) { $where[] = 'u.role = ?'; $args[] = $role; }
if ($status === 'active' || $status === 'inactive') { $where[] = 'u.is_active = ?'; $args[] = $status === 'active' ? 1 : 0; }
$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare("SELECT u.*,
    (SELECT MAX(created_at) FROM activity_logs a WHERE a.user_id = u.user_id AND a.action = 'login') AS last_login,
    (SELECT COUNT(*) FROM sales s WHERE s.user_id = u.user_id AND s.status = 'completed') AS sales_count
    FROM users u $sqlWhere ORDER BY u.is_active DESC, FIELD(u.role, 'owner', 'staff', 'viewer'), u.full_name");
$stmt->execute($args);
$rows = $stmt->fetchAll();

$stats = $pdo->query("SELECT COUNT(*) total, SUM(is_active = 1) active, SUM(role = 'owner' AND is_active = 1) admins,
    SUM(created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')) new_month FROM users")->fetch();

$pageTitle = 'Members';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Members</h1>
    <p>Everyone with an account. Deactivate an account to stop it logging in; its history is kept.</p>
  </div>
  <div class="actions"><a class="btn btn-primary" href="form.php"><i class="bi bi-person-plus" aria-hidden="true"></i> Add member</a></div>
</div>

<dl class="figures">
  <div class="figure"><dt>All accounts</dt><dd><?= (int)$stats['total'] ?></dd></div>
  <div class="figure"><dt>Active</dt><dd><?= (int)$stats['active'] ?></dd></div>
  <div class="figure"><dt>Admins</dt><dd><?= (int)$stats['admins'] ?></dd></div>
  <div class="figure is-flame"><dt>Joined this month</dt><dd><?= (int)$stats['new_month'] ?></dd></div>
</dl>

<form class="filter-bar" method="get" role="search">
  <div class="grow"><label class="form-label" for="q">Search</label><input class="form-control" id="q" name="q" value="<?= escape($q) ?>" placeholder="Name or username"></div>
  <div>
    <label class="form-label" for="role">Role</label>
    <select class="form-select" id="role" name="role">
      <option value="">All roles</option>
      <?php foreach (['owner', 'staff', 'viewer'] as $r): ?><option value="<?= $r ?>" <?= $role === $r ? 'selected' : '' ?>><?= escape(role_label($r)) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div>
    <label class="form-label" for="status">Status</label>
    <select class="form-select" id="status" name="status">
      <option value="">Any status</option>
      <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
      <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Deactivated</option>
    </select>
  </div>
  <div class="d-flex gap-2" style="min-width:auto">
    <button class="btn btn-dark" type="submit">Find members</button>
    <?php if ($where): ?><a class="btn btn-secondary" href="index.php">Clear</a><?php endif; ?>
  </div>
</form>

<?php if (!$rows): ?>
  <div class="notice">No members match. Clear the filters or try a different name.</div>
<?php else: ?>
<div class="table-responsive">
  <table class="table table-hover members-table">
    <thead><tr><th>Member</th><th>Role</th><th>Status</th><th>Last log in</th><th class="num">Sales</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
    <tbody>
      <?php foreach ($rows as $r): $self = (int)$r['user_id'] === (int)$user['user_id']; ?>
        <tr>
          <td><strong><?= escape($r['full_name']) ?></strong><?= $self ? ' <span class="text-secondary small">(you)</span>' : '' ?><br><span class="text-secondary small"><?= escape($r['username']) ?>, joined <?= escape(date('M j, Y', strtotime($r['created_at']))) ?></span></td>
          <td><span class="role-chip role-<?= escape($r['role']) ?>"><?= escape(role_label($r['role'])) ?></span></td>
          <td><?= (int)$r['is_active'] ? '<span class="chip chip-ok">Active</span>' : '<span class="chip chip-off">Deactivated</span>' ?></td>
          <td class="text-nowrap"><?= $r['last_login'] ? escape(date('M j, g:i a', strtotime($r['last_login']))) : '<span class="text-secondary">Never</span>' ?></td>
          <td class="num"><?= (int)$r['sales_count'] ?></td>
          <td class="text-end text-nowrap">
            <a class="btn btn-sm btn-outline-primary" href="form.php?id=<?= (int)$r['user_id'] ?>">Edit</a>
            <a class="btn btn-sm btn-outline-secondary" href="<?= url('modules/activity/index.php?member=' . (int)$r['user_id']) ?>">Activity</a>
            <?php if (!$self): ?>
              <form class="d-inline" method="post" action="toggle.php">
                <input type="hidden" name="csrf" value="<?= escape(csrf_token()) ?>">
                <input type="hidden" name="id" value="<?= (int)$r['user_id'] ?>">
                <?php if ((int)$r['is_active']): ?>
                  <button class="btn btn-sm btn-outline-danger" type="submit" name="active" value="0" aria-label="Deactivate <?= escape($r['full_name']) ?>">Deactivate</button>
                <?php else: ?>
                  <button class="btn btn-sm btn-outline-primary" type="submit" name="active" value="1" aria-label="Activate <?= escape($r['full_name']) ?>">Activate</button>
                <?php endif; ?>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
