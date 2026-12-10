<?php
declare(strict_types=1);
require_once __DIR__.'/../../includes/db.php';require_once __DIR__.'/../../includes/auth.php';require_once __DIR__.'/../../includes/helpers.php';
$user=require_role(['owner']);$pdo=db();set_app_user($pdo,(int)$user['user_id']);$rows=$pdo->query("SELECT * FROM users ORDER BY full_name")->fetchAll();require __DIR__.'/../../includes/header.php';
?>
<div class="d-flex mb-3"><h4>Users</h4><a class="btn btn-primary ms-auto" href="form.php">Add User</a></div><div class="table-responsive"><table class="table table-striped bg-white"><thead><tr><th>Name</th><th>Username</th><th>Role</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php foreach($rows as$r):?><tr><td><?=escape($r['full_name'])?></td><td><?=escape($r['username'])?></td><td><?=escape($r['role'])?></td><td><?= (int)$r['is_active']?'Active':'Inactive' ?></td><td><a class="btn btn-sm btn-outline-primary" href="form.php?id=<?=(int)$r['user_id']?>">Edit</a></td></tr><?php endforeach;?></tbody></table></div>
<?php require __DIR__.'/../../includes/footer.php'; ?>
