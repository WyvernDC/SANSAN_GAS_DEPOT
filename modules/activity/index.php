<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
$user = require_login();
$pdo = db();
set_app_user($pdo, (int)$user['user_id']);
$admin = is_admin($user);

$perPage = 50;
$page = max(1, (int)($_GET['page'] ?? 1));
$memberId = $admin ? (int)($_GET['member'] ?? 0) : (int)$user['user_id'];
$action = (string)($_GET['action'] ?? '');
$from = (string)($_GET['from'] ?? '');
$to = (string)($_GET['to'] ?? '');
$validDate = fn(string $d): bool => (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $d);

$where = [];
$args = [];
if ($memberId > 0) { $where[] = 'a.user_id = ?'; $args[] = $memberId; }
if ($action !== '') { $where[] = 'a.action = ?'; $args[] = $action; }
if ($validDate($from)) { $where[] = 'a.created_at >= ?'; $args[] = $from . ' 00:00:00'; }
if ($validDate($to)) { $where[] = 'a.created_at <= ?'; $args[] = $to . ' 23:59:59'; }
$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM activity_logs a $sqlWhere");
$countStmt->execute($args);
$total = (int)$countStmt->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare("SELECT a.*, u.full_name, u.username, u.role FROM activity_logs a
    LEFT JOIN users u ON u.user_id = a.user_id $sqlWhere
    ORDER BY a.created_at DESC, a.log_id DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($args);
$rows = $stmt->fetchAll();

$members = $admin ? $pdo->query('SELECT user_id, full_name, username FROM users ORDER BY full_name')->fetchAll() : [];
$actions = $pdo->query('SELECT DISTINCT action FROM activity_logs ORDER BY action')->fetchAll(PDO::FETCH_COLUMN);

$query = fn(array $extra): string => http_build_query(array_filter(array_merge([
    'member' => $admin && $memberId ? $memberId : null, 'action' => $action ?: null, 'from' => $from ?: null, 'to' => $to ?: null,
], $extra), fn($v) => $v !== null && $v !== ''));

$pageTitle = $admin ? 'Activity log' : 'My activity';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
  <div>
    <h1><?= $admin ? 'Activity log' : 'My activity' ?></h1>
    <p><?= $admin ? 'Logins, sales, restocks and member changes across the depot.' : 'Everything done with your account: logins, orders and changes.' ?></p>
  </div>
</div>

<form class="filter-bar" method="get">
  <?php if ($admin): ?>
    <div class="grow">
      <label class="form-label" for="fMember">Member</label>
      <select class="form-select" id="fMember" name="member">
        <option value="">Everyone</option>
        <?php foreach ($members as $m): ?>
          <option value="<?= (int)$m['user_id'] ?>" <?= $memberId === (int)$m['user_id'] ? 'selected' : '' ?>><?= escape($m['full_name'] . ' (' . $m['username'] . ')') ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  <?php endif; ?>
  <div>
    <label class="form-label" for="fAction">Activity</label>
    <select class="form-select" id="fAction" name="action">
      <option value="">All activity</option>
      <?php foreach ($actions as $a): ?>
        <option value="<?= escape($a) ?>" <?= $action === $a ? 'selected' : '' ?>><?= escape(activity_label($a)) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div><label class="form-label" for="fFrom">From</label><input class="form-control" type="date" id="fFrom" name="from" value="<?= escape($from) ?>"></div>
  <div><label class="form-label" for="fTo">To</label><input class="form-control" type="date" id="fTo" name="to" value="<?= escape($to) ?>"></div>
  <div class="d-flex gap-2" style="min-width:auto">
    <button class="btn btn-dark" type="submit">Show activity</button>
    <?php if ($where && ($admin || count($where) > 1)): ?><a class="btn btn-secondary" href="index.php">Clear</a><?php endif; ?>
  </div>
</form>

<?php if (!$rows): ?>
  <div class="notice"><?= $where && ($admin || count($where) > 1) ? 'No activity matches these filters. Widen the dates or pick "All activity".' : 'No activity recorded yet.' ?></div>
<?php else: ?>
  <div class="table-responsive">
    <table class="table table-hover">
      <thead><tr><th>When</th><?php if ($admin): ?><th>Member</th><?php endif; ?><th>Activity</th><th>Details</th><?php if ($admin): ?><th>IP address</th><?php endif; ?></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td class="text-nowrap"><?= escape(date('M j, Y g:i a', strtotime($r['created_at']))) ?></td>
            <?php if ($admin): ?>
              <td><?php if ($r['full_name']): ?><a href="?<?= escape($query(['member' => (int)$r['user_id'], 'page' => null])) ?>"><?= escape($r['full_name']) ?></a><br><span class="text-secondary small"><?= escape(role_label((string)$r['role'])) ?></span><?php else: ?><span class="text-secondary">Unknown user</span><?php endif; ?></td>
            <?php endif; ?>
            <td><span class="chip <?= in_array($r['action'], ['login_failed', 'member_deactivate', 'sale_void'], true) ? 'chip-low' : (in_array($r['action'], ['sale', 'restock'], true) ? 'chip-flame' : 'chip-off') ?>"><?= escape(activity_label($r['action'])) ?></span></td>
            <td><?= escape($r['details']) ?></td>
            <?php if ($admin): ?><td class="text-secondary small"><?= escape((string)$r['ip']) ?></td><?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <nav class="pager" aria-label="Pages">
    <span>Showing <?= $offset + 1 ?> to <?= $offset + count($rows) ?> of <?= $total ?></span>
    <span class="d-flex gap-2">
      <?php if ($page > 1): ?><a class="btn btn-sm btn-secondary" href="?<?= escape($query(['page' => $page - 1])) ?>">Newer</a><?php endif; ?>
      <?php if ($page < $pages): ?><a class="btn btn-sm btn-secondary" href="?<?= escape($query(['page' => $page + 1])) ?>">Older</a><?php endif; ?>
    </span>
  </nav>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
