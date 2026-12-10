<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
$user=require_role(['owner','viewer']);$pdo=db();set_app_user($pdo,(int)$user['user_id']);
$date=$_GET['date']??date('Y-m-d');
$stmt=$pdo->prepare('CALL sp_generate_daily_sales_report(?)');$stmt->execute([$date]);
$rows=$stmt->fetchAll();$stmt->nextRowset();$summary=$stmt->fetch();
require __DIR__ . '/../../includes/header.php';
?>
<h4>Daily Sales Report</h4>
<form class="row g-2 mb-3"><div class="col-md-3"><input class="form-control" type="date" name="date" value="<?= escape($date) ?>"></div><div class="col-auto"><button class="btn btn-primary">Report</button></div></form>
<div class="alert alert-info">Grand Total: <?= money($summary['grand_total']??0) ?> | Transactions: <?= (int)($summary['transaction_count']??0) ?></div>
<div class="table-responsive"><table class="table table-striped bg-white"><thead><tr><th>Invoice</th><th>Time</th><th>Customer</th><th>Cashier</th><th>Subtotal</th><th>Discount</th><th>Total</th><th>Status</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?= escape($r['invoice_no']) ?></td><td><?= escape(date('h:i A',strtotime($r['sale_date']))) ?></td><td><?= escape($r['customer']) ?></td><td><?= escape($r['cashier']) ?></td><td><?= money($r['subtotal']) ?></td><td><?= money($r['discount']) ?></td><td><?= money($r['total_amount']) ?></td><td><?= escape($r['status']) ?></td></tr><?php endforeach;?></tbody></table></div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
