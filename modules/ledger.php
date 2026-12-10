<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
$user=require_login();$pdo=db();set_app_user($pdo,(int)$user['user_id']);
$from=$_GET['from']??date('Y-m-01');$to=$_GET['to']??date('Y-m-d');$q=trim($_GET['q']??'');
if ($q === '') {
    $stmt=$pdo->prepare("SELECT * FROM vw_sales_ledger WHERE sold_at>=? AND sold_at<=? ORDER BY sold_at DESC");
    $stmt->execute([$from.' 00:00:00',$to.' 23:59:59']);
} else {
    $like='%'.$q.'%';
    $stmt=$pdo->prepare("SELECT * FROM vw_sales_ledger WHERE sold_at>=? AND sold_at<=? AND (invoice_no LIKE ? OR customer_name LIKE ? OR cashier LIKE ? OR product_name LIKE ?) ORDER BY sold_at DESC");
    $stmt->execute([$from.' 00:00:00',$to.' 23:59:59',$like,$like,$like,$like]);
}
$rows=$stmt->fetchAll();
$running=0.0;
require __DIR__ . '/../includes/header.php';
?>
<h4>Sales Ledger</h4>
<form class="row g-2 mb-3"><div class="col-md-3"><input class="form-control" type="date" name="from" value="<?= escape($from) ?>"></div><div class="col-md-3"><input class="form-control" type="date" name="to" value="<?= escape($to) ?>"></div><div class="col-md-4"><input class="form-control" name="q" value="<?= escape($q) ?>" placeholder="Search invoice, customer, cashier, product"></div><div class="col-auto"><button class="btn btn-primary">Filter</button><a class="btn btn-outline-secondary" href="reports/csv.php?from=<?= urlencode($from) ?>&to=<?= urlencode($to) ?>&q=<?= urlencode($q) ?>">CSV</a></div></form>
<div class="table-responsive"><table class="table table-bordered table-striped bg-white"><thead><tr><th>Date</th><th>Invoice</th><th>Customer</th><th>Cashier</th><th>Product</th><th>Qty</th><th>Unit Price</th><th>Line Total</th><th>Payment</th><th>Status</th><th>Running Total</th><?php if($user['role']==='owner'): ?><th>Action</th><?php endif;?></tr></thead><tbody>
<?php foreach($rows as $r): $running+=($r['status']==='completed'?(float)$r['line_total']:0); ?>
<tr><td><?= escape(date('Y-m-d',strtotime($r['sold_at']))) ?></td><td><?= escape($r['invoice_no']) ?></td><td><?= escape($r['customer_name']) ?></td><td><?= escape($r['cashier']) ?></td><td><?= escape($r['product_name']) ?></td><td><?= (int)$r['qty'] ?></td><td><?= money($r['unit_price']) ?></td><td><?= money($r['line_total']) ?></td><td><?= escape($r['payment_method']) ?></td><td><span class="badge <?= $r['status']==='completed'?'text-bg-success':'text-bg-secondary' ?>"><?= escape($r['status']) ?></span></td><td><?= money($running) ?></td><?php if($user['role']==='owner'): ?><td><?php if($r['status']==='completed'): ?><button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#void<?= (int)$r['sale_id'] ?>">Void</button><?php endif;?></td><?php endif;?></tr>
<?php endforeach;?>
</tbody><tfoot><tr><th colspan="<?= $user['role']==='owner'?10:9 ?>">Running Total</th><th><?= money($running) ?></th><?php if($user['role']==='owner'):?><th></th><?php endif;?></tr></tfoot></table></div>
<?php foreach($rows as $r): if($r['status']==='completed'&&$user['role']==='owner'): ?>
<div class="modal fade" id="void<?= (int)$r['sale_id'] ?>" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><div class="modal-header"><h5>Void Sale</h5></div><div class="modal-body">Void <?= escape($r['invoice_no']) ?> and restore stock?</div><div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><form method="post" action="sales/void.php"><input type="hidden" name="csrf" value="<?= escape(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$r['sale_id'] ?>"><button class="btn btn-danger">Void</button></form></div></div></div></div>
<?php endif;endforeach;?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
