<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
$user = require_role(['owner','viewer']);
$pdo=db(); set_app_user($pdo,(int)$user['user_id']);
$products=$pdo->query("SELECT product_id,sku,product_name,unit_price,stock_qty FROM products WHERE is_active=1 ORDER BY product_name")->fetchAll();
$customers=$pdo->query("SELECT customer_id,full_name FROM customers ORDER BY full_name")->fetchAll();
require __DIR__ . '/../../includes/header.php';
?>
<h4 class="mb-3">Point of Sale</h4>
<form method="post" action="save.php" class="needs-validation card card-body" novalidate>
<input type="hidden" name="csrf" value="<?= escape(csrf_token()) ?>">
<div class="row g-3">
<div class="col-md-6"><label class="form-label">Product</label><select class="form-select" name="product_id" id="productId" required><option value="">Select product</option><?php foreach($products as $p): ?><option value="<?= (int)$p['product_id'] ?>" data-price="<?= escape((string)$p['unit_price']) ?>" data-stock="<?= (int)$p['stock_qty'] ?>" <?= $p['stock_qty']<=0?'disabled':'' ?>><?= escape($p['product_name'].' ('.money($p['unit_price']).') - Stock '.$p['stock_qty']) ?></option><?php endforeach; ?></select></div>
<div class="col-md-3"><label class="form-label">Quantity</label><input class="form-control" type="number" name="qty" id="qty" min="1" value="1" required></div>
<div class="col-md-3"><label class="form-label">Customer</label><div class="input-group"><select class="form-select" name="customer_id"><option value="">Walk-in</option><?php foreach($customers as $c): ?><option value="<?= (int)$c['customer_id'] ?>"><?= escape($c['full_name']) ?></option><?php endforeach; ?></select><?php if($user['role']==='owner'): ?><a class="btn btn-outline-secondary" href="/sansan-gas-depot/modules/customers/form.php">Quick Add</a><?php endif; ?></div></div>
<div class="col-md-3"><label class="form-label">Subtotal</label><input class="form-control" id="subtotal" readonly value="0.00"></div>
<div class="col-md-3"><label class="form-label">Discount</label><input class="form-control" type="number" name="discount" id="discount" step=".01" min="0" value="0" required></div>
<div class="col-md-3"><label class="form-label">Total</label><input class="form-control" id="total" readonly value="0.00"></div>
<div class="col-md-3"><label class="form-label">Payment Method</label><select class="form-select" name="payment_method" id="paymentMethod"><option value="cash">Cash</option><option value="gcash">GCash</option><option value="utang">Utang</option></select></div>
<div class="col-md-3"><label class="form-label">Amount Tendered</label><input class="form-control" type="number" name="amount_tendered" id="tendered" step=".01" min="0" value="0" required></div>
<div class="col-md-3"><label class="form-label">Change</label><input class="form-control" id="change" readonly value="0.00"></div>
</div>
<div class="mt-3 d-flex gap-2"><button class="btn btn-primary">Save Sale</button><a class="btn btn-secondary" href="/sansan-gas-depot/modules/inventory/index.php">Back</a></div>
</form>
<script>
function calculate(){
 const opt=document.getElementById('productId').selectedOptions[0];
 const price=opt?parseFloat(opt.dataset.price||0):0,qty=parseInt(document.getElementById('qty').value||0),discount=parseFloat(document.getElementById('discount').value||0);
 const subtotal=price*qty,total=Math.max(0,subtotal-discount),tendered=parseFloat(document.getElementById('tendered').value||0);
 document.getElementById('subtotal').value=subtotal.toFixed(2);document.getElementById('total').value=total.toFixed(2);document.getElementById('change').value=(tendered>=total?tendered-total:0).toFixed(2);
}
document.querySelectorAll('#productId,#qty,#discount,#tendered').forEach(el=>el.addEventListener('input',calculate));
document.getElementById('paymentMethod').addEventListener('change',function(){if(this.value==='utang'){document.getElementById('tendered').value=document.getElementById('total').value;}calculate();});
</script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
