<?php
declare(strict_types=1);
require_once __DIR__.'/../../includes/db.php';require_once __DIR__.'/../../includes/auth.php';require_once __DIR__.'/../../includes/helpers.php';
$user=require_role(['owner']);$pdo=db();set_app_user($pdo,(int)$user['user_id']);
$rows=$pdo->query("SELECT * FROM customers WHERE is_active=1 ORDER BY full_name")->fetchAll();require __DIR__.'/../../includes/header.php';
?>
<div class="d-flex mb-3"><h4>Customers</h4><a class="btn btn-primary ms-auto" href="form.php">Add customer</a></div>
<div class="table-responsive"><table class="table table-striped bg-white"><thead><tr><th>Name</th><th>Phone</th><th>Address</th><th>Type</th><th>Actions</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=escape($r['full_name'])?><?= $r['user_id'] ? ' <span class="chip chip-low">Member</span>' : '' ?></td><td><?=escape((string)$r['phone'])?></td><td><?=escape((string)$r['address'])?></td><td><?=escape($r['customer_type'])?></td><td><a class="btn btn-sm btn-outline-primary" href="form.php?id=<?=(int)$r['customer_id']?>">Edit</a><form class="d-inline" method="post" action="delete.php" onsubmit="return confirm('Remove this customer? Their past sales are kept.')"><input type="hidden" name="csrf" value="<?=escape(csrf_token())?>"><input type="hidden" name="id" value="<?=(int)$r['customer_id']?>"><button class="btn btn-sm btn-outline-danger">Remove</button></form></td></tr><?php endforeach;?></tbody></table></div>
<?php require __DIR__.'/../../includes/footer.php'; ?>
