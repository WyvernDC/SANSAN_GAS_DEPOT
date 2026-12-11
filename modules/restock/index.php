<?php
declare(strict_types=1);
require_once __DIR__.'/../../includes/db.php';require_once __DIR__.'/../../includes/auth.php';require_once __DIR__.'/../../includes/helpers.php';
$user=require_role(['owner']);$pdo=db();set_app_user($pdo,(int)$user['user_id']);
$suppliers=$pdo->query("SELECT supplier_id,supplier_name FROM suppliers WHERE is_active=1 ORDER BY supplier_name")->fetchAll();
$products=$pdo->query("SELECT product_id,sku,product_name,stock_qty FROM products WHERE is_active=1 ORDER BY product_name")->fetchAll();
require __DIR__.'/../../includes/header.php';
?>
<h4>Receive a restock</h4><form method="post" action="save.php" class="needs-validation card card-body" novalidate><input type="hidden" name="csrf" value="<?=escape(csrf_token())?>">
<div class="row g-3"><div class="col-md-4"><label class="form-label">Supplier</label><select class="form-select" name="supplier_id" required><option value="">Select supplier</option><?php foreach($suppliers as$s):?><option value="<?=(int)$s['supplier_id']?>"><?=escape($s['supplier_name'])?></option><?php endforeach;?></select></div><div class="col-md-5"><label class="form-label">Product</label><select class="form-select" name="product_id" required><option value="">Select product</option><?php foreach($products as$p):?><option value="<?=(int)$p['product_id']?>"><?=escape($p['product_name'].' (Stock '.$p['stock_qty'].')')?></option><?php endforeach;?></select></div><div class="col-md-3"><label class="form-label">Quantity</label><input class="form-control" type="number" name="qty" min="1" required></div><div class="col-md-3"><label class="form-label">Unit Cost</label><input class="form-control" type="number" name="unit_cost" step=".01" min="0" required></div></div><div class="mt-3"><button class="btn btn-primary">Save Restock</button></div></form>
<?php require __DIR__.'/../../includes/footer.php'; ?>
