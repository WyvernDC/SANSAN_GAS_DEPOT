<?php
declare(strict_types=1);
require_once __DIR__.'/../../includes/db.php';require_once __DIR__.'/../../includes/auth.php';require_once __DIR__.'/../../includes/helpers.php';
$user=require_role(['owner']);$pdo=db();set_app_user($pdo,(int)$user['user_id']);
$row=['customer_id'=>0,'full_name'=>'','phone'=>'','address'=>'','customer_type'=>'walk_in'];$id=(int)($_GET['id']??0);
if($id){$stmt=$pdo->prepare('SELECT * FROM customers WHERE customer_id=?');$stmt->execute([$id]);$row=$stmt->fetch()?:$row;}
require __DIR__.'/../../includes/header.php';
?>
<h4><?= $id?'Edit':'Add' ?> customer</h4><form method="post" action="save.php" class="needs-validation card card-body" novalidate><input type="hidden" name="csrf" value="<?=escape(csrf_token())?>"><input type="hidden" name="id" value="<?=$id?>">
<div class="row g-3"><div class="col-md-6"><label class="form-label">Name</label><input class="form-control" name="full_name" value="<?=escape($row['full_name'])?>" required></div><div class="col-md-6"><label class="form-label">Phone</label><input class="form-control" name="phone" value="<?=escape((string)$row['phone'])?>"></div><div class="col-md-8"><label class="form-label">Address</label><input class="form-control" name="address" value="<?=escape((string)$row['address'])?>"></div><div class="col-md-4"><label class="form-label">Type</label><select class="form-select" name="customer_type" id="customerType"><option value="walk_in">Walk-in</option><option value="regular">Regular</option><option value="reseller">Reseller</option></select></div></div><div class="mt-3"><button class="btn btn-primary">Save</button><a class="btn btn-secondary" href="index.php">Cancel</a></div></form><script>document.getElementById('customerType').value='<?=escape($row['customer_type'])?>';</script>
<?php require __DIR__.'/../../includes/footer.php'; ?>
