<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
$user=require_login();$pdo=db();set_app_user($pdo,(int)$user['user_id']);
$id=(int)($_GET['id']??0);
$stmt=$pdo->prepare("SELECT s.*,c.full_name AS customer,u.full_name AS cashier FROM sales s LEFT JOIN customers c ON c.customer_id=s.customer_id JOIN users u ON u.user_id=s.user_id WHERE s.sale_id=?");
$stmt->execute([$id]);$sale=$stmt->fetch();
// Members can only open receipts for their own orders.
if(!$sale||($user['role']==='viewer'&&(int)$sale['customer_id']!==member_customer_id($pdo,(int)$user['user_id'],$user['full_name']))){redirect('modules/ledger.php');}
$stmt=$pdo->prepare("SELECT si.*,p.product_name FROM sale_items si JOIN products p ON p.product_id=si.product_id WHERE si.sale_id=?");
$stmt->execute([$id]);$items=$stmt->fetchAll();
require __DIR__ . '/../../includes/header.php';
?>
<div class="card" id="printArea"><div class="card-body">
<h4 class="text-center"><?= escape(app_config()['business_name']) ?></h4>
<p class="text-center mb-1"><?= escape($sale['invoice_no']) ?> | <?= escape(date('Y-m-d h:i A',strtotime($sale['sale_date']))) ?></p>
<p>Customer: <?= escape($sale['customer']??'Walk-in') ?><br>Cashier: <?= escape($sale['cashier']) ?></p>
<table class="table"><thead><tr><th>Item</th><th>Qty</th><th>Price</th><th>Total</th></tr></thead><tbody><?php foreach($items as $i): ?><tr><td><?= escape($i['product_name']) ?></td><td><?= (int)$i['qty'] ?></td><td><?= money($i['unit_price']) ?></td><td><?= money($i['line_total']) ?></td></tr><?php endforeach;?></tbody></table>
<div class="text-end"><div>Subtotal: <?= money($sale['subtotal']) ?></div><div>Discount: <?= money($sale['discount']) ?></div><strong>Total: <?= money($sale['total_amount']) ?></strong><div>Payment: <?= escape($sale['payment_method']) ?></div><div>Tendered: <?= money($sale['amount_tendered']) ?></div><div>Change: <?= money($sale['change_due']) ?></div></div>
</div></div><button class="btn btn-primary mt-3" onclick="window.print()">Print Receipt</button>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
