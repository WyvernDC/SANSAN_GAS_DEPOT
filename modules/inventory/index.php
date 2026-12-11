<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
$user = current_user();
if (!$user) { redirect('index.php#prices'); }
$user = require_login();
$pdo = db(); set_app_user($pdo, (int)$user['user_id']);
$search = trim($_GET['q'] ?? '');
$products = [];
if ($search !== '') {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE is_active=1 AND (sku LIKE ? OR product_name LIKE ?) ORDER BY product_name");
    $stmt->execute(['%' . $search . '%', '%' . $search . '%']);
    $products = $stmt->fetchAll();
} else {
    $stmt = $pdo->query("SELECT * FROM products WHERE is_active=1 ORDER BY product_name");
    $products = $stmt->fetchAll();
}
$pageTitle = 'Prices and stock';
require __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex align-items-center mb-3">
  <h4 class="mb-0">Prices and stock</h4>
  <?php if (($user['role'] ?? '') === 'owner'): ?><a class="btn btn-primary ms-auto" href="form.php">Add product</a><?php endif; ?>
</div>
<form class="row g-2 mb-3"><div class="col-sm-6"><input class="form-control" name="q" value="<?= escape($search) ?>" placeholder="Search SKU or name"></div><div class="col-auto"><button class="btn btn-outline-primary">Search</button></div></form>
<div class="table-responsive"><table class="table table-striped table-hover bg-white">
<thead><tr><th>Image</th><th>SKU</th><th>Name</th><th>Size</th><th>Price</th><th>Stock</th><th>Reorder</th><th>Status</th><?php if ($user['role'] === 'owner'): ?><th>Actions</th><?php endif; ?></tr></thead>
<tbody>
<?php foreach ($products as $p): ?>
<tr><td><?php $photo = product_photo($p['image_path']); ?><span class="thumb"><?php if ($photo): ?><img src="<?= escape($photo) ?>" alt="" width="44" height="44"><?php else: ?><i class="bi bi-box-seam" aria-hidden="true"></i><?php endif; ?></span></td>
<td><?= escape($p['sku']) ?></td><td><?= escape($p['product_name']) ?></td><td><?= escape(number_format((float)$p['size_kg'],2)) ?> kg</td><td><?= money($p['unit_price']) ?></td><td><?= (int)$p['stock_qty'] ?></td><td><?= (int)$p['reorder_level'] ?></td>
<td><span class="badge <?= $p['stock_qty'] <= $p['reorder_level'] ? 'low-stock' : 'stock-ok' ?>"><?= $p['stock_qty'] <= $p['reorder_level'] ? 'LOW STOCK' : 'OK' ?></span></td>
<?php if (($user['role'] ?? '') === 'owner'): ?><td><a class="btn btn-sm btn-outline-primary" href="form.php?id=<?= (int)$p['product_id'] ?>">Edit</a>
<button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#delete<?= (int)$p['product_id'] ?>">Delete</button></td><?php endif; ?>
</tr>
<?php if (($user['role'] ?? '') === 'owner'): ?>
<div class="modal fade" id="delete<?= (int)$p['product_id'] ?>" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><div class="modal-header"><h5 class="modal-title">Delete Product</h5></div><div class="modal-body">Deactivate <?= escape($p['product_name']) ?>?</div><div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><form method="post" action="delete.php"><input type="hidden" name="csrf" value="<?= escape(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$p['product_id'] ?>"><button class="btn btn-danger">Delete</button></form></div></div></div></div>
<?php endif; ?>
<?php endforeach; ?>
</tbody></table></div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
