<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
$user=require_role(['owner','staff']);$pdo=db();set_app_user($pdo,(int)$user['user_id']);
$stmt=$pdo->query('CALL sp_low_stock_report()');$rows=$stmt->fetchAll();
require __DIR__ . '/../../includes/header.php';
?>
<h4>Low stock report</h4>
<p>Uses <code>fn_is_low_stock()</code> through <code>sp_low_stock_report()</code>.</p>
<div class="table-responsive"><table class="table table-striped bg-white"><thead><tr><th>SKU</th><th>Product</th><th>Size</th><th>Stock</th><th>Reorder</th><th>Suggested Reorder</th><th>Cost</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?= escape($r['sku']) ?></td><td><?= escape($r['product_name']) ?></td><td><?= escape(number_format((float)$r['size_kg'],2)) ?> kg</td><td><?= (int)$r['stock_qty'] ?></td><td><?= (int)$r['reorder_level'] ?></td><td><?= (int)$r['suggested_reorder_qty'] ?></td><td><?= money($r['cost_price']) ?></td></tr><?php endforeach;?></tbody></table></div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
