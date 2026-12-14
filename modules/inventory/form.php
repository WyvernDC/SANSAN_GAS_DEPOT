<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
$user = require_role(['owner']);
$pdo = db(); set_app_user($pdo, (int)$user['user_id']);
$product = ['sku'=>'','product_name'=>'','size_kg'=>'','product_type'=>'refill','unit_price'=>'','cost_price'=>'','stock_qty'=>'','reorder_level'=>'','image_path'=>'assets/img/placeholder.png'];
$id = (int)($_GET['id'] ?? 0);
if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE product_id=?');
    $stmt->execute([$id]); $found = $stmt->fetch();
    if (!$found) { flash('danger','Product not found.'); header('Location:index.php'); exit; }
    $product = $found;
}
require __DIR__ . '/../../includes/header.php';
?>
<h4><?= $id ? 'Edit' : 'Add' ?> product</h4>
<form method="post" action="save.php" enctype="multipart/form-data" class="needs-validation card card-body" novalidate>
<input type="hidden" name="csrf" value="<?= escape(csrf_token()) ?>"><input type="hidden" name="id" value="<?= $id ?>">
<div class="row g-3">
<div class="col-md-4"><label class="form-label">SKU</label><input class="form-control" name="sku" value="<?= escape($product['sku']) ?>" required></div>
<div class="col-md-8"><label class="form-label">Name</label><input class="form-control" name="product_name" value="<?= escape($product['product_name']) ?>" required></div>
<div class="col-md-3"><label class="form-label">Size kg</label><input class="form-control" name="size_kg" type="number" step=".01" min="0" value="<?= escape((string)$product['size_kg']) ?>" required></div>
<div class="col-md-3"><label class="form-label">Type</label><select class="form-select" name="product_type"><option value="refill">Refill</option><option value="new_tank">New tank</option></select></div>
<div class="col-md-3"><label class="form-label">Unit Price</label><input class="form-control" name="unit_price" type="number" step=".01" min=".01" value="<?= escape((string)$product['unit_price']) ?>" required></div>
<div class="col-md-3"><label class="form-label">Cost Price</label><input class="form-control" name="cost_price" type="number" step=".01" min="0" value="<?= escape((string)$product['cost_price']) ?>" required></div>
<div class="col-md-3"><label class="form-label" for="stockQty"><?= $id ? 'Stock' : 'Opening stock' ?></label><input class="form-control" id="stockQty" name="stock_qty" type="number" min="0" value="<?= escape((string)$product['stock_qty']) ?>" required<?= $id ? ' readonly aria-describedby="stockHint"' : '' ?>><?php if ($id): ?><div class="form-text" id="stockHint">Changes only through Receive restock, sales and voids, so every change is recorded.</div><?php endif; ?></div>
<div class="col-md-3"><label class="form-label">Reorder Level</label><input class="form-control" name="reorder_level" type="number" min="0" value="<?= escape((string)$product['reorder_level']) ?>" required></div>
<div class="col-md-6"><label class="form-label">Image</label><input class="form-control" type="file" name="image" accept="image/png,image/jpeg,image/webp"></div>
</div><div class="mt-3"><button class="btn btn-primary">Save</button><a class="btn btn-secondary" href="index.php">Cancel</a></div></form>
<script>document.querySelector('[name=product_type]').value='<?= escape($product['product_type']) ?>';</script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
