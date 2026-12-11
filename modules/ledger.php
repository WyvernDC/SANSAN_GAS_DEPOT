<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
$user = require_login();
$pdo = db();
set_app_user($pdo, (int)$user['user_id']);
$isMember = $user['role'] === 'viewer';
$isOwner = $user['role'] === 'owner';

$validDate = fn(string $d): bool => (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
$from = (string)($_GET['from'] ?? date('Y-m-01'));
$to = (string)($_GET['to'] ?? date('Y-m-d'));
if (!$validDate($from)) { $from = date('Y-m-01'); }
if (!$validDate($to)) { $to = date('Y-m-d'); }
$q = trim((string)($_GET['q'] ?? ''));

// Members only ever see their own orders.
$where = 'sold_at >= ? AND sold_at <= ?';
$params = [$from . ' 00:00:00', $to . ' 23:59:59'];
if ($isMember) {
    $where .= ' AND sale_id IN (SELECT sale_id FROM sales WHERE user_id = ?)';
    $params[] = (int)$user['user_id'];
}
if ($q !== '') {
    $like = '%' . $q . '%';
    $where .= ' AND (invoice_no LIKE ? OR customer_name LIKE ? OR cashier LIKE ? OR product_name LIKE ?)';
    array_push($params, $like, $like, $like, $like);
}
$stmt = $pdo->prepare("SELECT * FROM vw_sales_ledger WHERE $where ORDER BY sold_at DESC");
$stmt->execute($params);
$rows = $stmt->fetchAll();
$running = 0.0;
$csv = url('modules/reports/csv.php') . '?' . http_build_query(['from' => $from, 'to' => $to, 'q' => $q]);

$pageTitle = $isMember ? 'My orders' : 'Sales ledger';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div>
    <h1><?= escape($pageTitle) ?></h1>
    <p><?= $isMember ? 'Every order recorded on your account, with receipts.' : 'Every item sold, with a running total of completed sales.' ?></p>
  </div>
  <div class="actions">
    <?php if ($isMember): ?><a class="btn btn-primary" href="<?= url('modules/sales/pos.php') ?>">Record an order</a><?php endif; ?>
    <a class="btn btn-outline-secondary" href="<?= escape($csv) ?>">Download CSV</a>
  </div>
</div>

<form class="filter-bar" method="get">
  <div><label class="form-label" for="from">From</label><input class="form-control" type="date" id="from" name="from" value="<?= escape($from) ?>"></div>
  <div><label class="form-label" for="to">To</label><input class="form-control" type="date" id="to" name="to" value="<?= escape($to) ?>"></div>
  <div class="grow"><label class="form-label" for="q">Search</label><input class="form-control" id="q" name="q" value="<?= escape($q) ?>" placeholder="Invoice, customer, product<?= $isMember ? '' : ' or cashier' ?>"></div>
  <div style="min-width:0"><button class="btn btn-dark" type="submit">Show</button></div>
</form>

<?php if (!$rows): ?>
  <p class="notice"><?= $isMember ? 'No orders in these dates.' : 'No sales in these dates.' ?> Try a wider date range<?= $isMember ? ', or <a href="' . url('modules/sales/pos.php') . '">record an order</a>' : '' ?>.</p>
<?php else: ?>
<div class="table-responsive"><table class="table table-bordered table-hover">
  <thead><tr><th>Date</th><th>Invoice</th><th>Customer</th><?php if (!$isMember): ?><th>Cashier</th><?php endif; ?><th>Product</th><th class="num">Qty</th><th class="num">Unit price</th><th class="num">Line total</th><th>Payment</th><th>Status</th><th class="num">Running total</th><?php if ($isOwner): ?><th><span class="visually-hidden">Actions</span></th><?php endif; ?></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): $running += ($r['status'] === 'completed' ? (float)$r['line_total'] : 0); ?>
    <tr>
      <td><?= escape(date('M j, Y', strtotime($r['sold_at']))) ?></td>
      <td><a href="<?= url('modules/sales/receipt.php?id=' . (int)$r['sale_id']) ?>"><?= escape($r['invoice_no']) ?></a></td>
      <td><?= escape($r['customer_name']) ?></td>
      <?php if (!$isMember): ?><td><?= escape($r['cashier']) ?></td><?php endif; ?>
      <td><?= escape($r['product_name']) ?></td>
      <td class="num"><?= (int)$r['qty'] ?></td>
      <td class="num"><?= money($r['unit_price']) ?></td>
      <td class="num"><?= money($r['line_total']) ?></td>
      <td><?= escape(ucfirst((string)$r['payment_method'])) ?></td>
      <td><span class="chip <?= $r['status'] === 'completed' ? 'chip-low' : 'chip-off' ?>"><?= escape(ucfirst((string)$r['status'])) ?></span></td>
      <td class="num"><?= money($running) ?></td>
      <?php if ($isOwner): ?><td><?php if ($r['status'] === 'completed'): ?><button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#void<?= (int)$r['sale_id'] ?>">Void</button><?php endif; ?></td><?php endif; ?>
    </tr>
  <?php endforeach; ?>
  </tbody>
  <tfoot><tr><th colspan="<?= $isMember ? 9 : 10 ?>">Total of completed sales</th><th class="num"><?= money($running) ?></th><?php if ($isOwner): ?><th></th><?php endif; ?></tr></tfoot>
</table></div>
<?php endif; ?>

<?php if ($isOwner): $shown = []; foreach ($rows as $r): if ($r['status'] !== 'completed' || isset($shown[$r['sale_id']])) { continue; } $shown[$r['sale_id']] = true; ?>
<div class="modal fade" id="void<?= (int)$r['sale_id'] ?>" tabindex="-1" aria-labelledby="voidTitle<?= (int)$r['sale_id'] ?>" aria-hidden="true"><div class="modal-dialog"><div class="modal-content">
  <div class="modal-header"><h5 class="modal-title" id="voidTitle<?= (int)$r['sale_id'] ?>">Void <?= escape($r['invoice_no']) ?>?</h5></div>
  <div class="modal-body">The sale is marked void and its items go back into stock. This can't be undone.</div>
  <div class="modal-footer"><button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Keep the sale</button>
    <form method="post" action="<?= url('modules/sales/void.php') ?>"><input type="hidden" name="csrf" value="<?= escape(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$r['sale_id'] ?>"><button class="btn btn-danger" type="submit">Void sale</button></form></div>
</div></div></div>
<?php endforeach; endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
