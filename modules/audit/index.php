<?php
declare(strict_types=1);
require_once __DIR__.'/../../includes/db.php';require_once __DIR__.'/../../includes/auth.php';require_once __DIR__.'/../../includes/helpers.php';
$user=require_role(['owner']);$pdo=db();set_app_user($pdo,(int)$user['user_id']);$rows=$pdo->query("SELECT a.*,u.full_name AS changed_by_name FROM audit_logs a LEFT JOIN users u ON u.user_id=a.changed_by ORDER BY a.changed_at DESC LIMIT 500")->fetchAll();require __DIR__.'/../../includes/header.php';
?>
<h4>Audit Log</h4><div class="table-responsive"><table class="table table-striped bg-white"><thead><tr><th>Date</th><th>Table</th><th>Record</th><th>Action</th><th>Field</th><th>Old</th><th>New</th><th>Changed By</th></tr></thead><tbody><?php foreach($rows as$r):?><tr><td><?=escape($r['changed_at'])?></td><td><?=escape($r['table_name'])?></td><td><?= (int)$r['record_id'] ?></td><td><?=escape($r['action'])?></td><td><?=escape((string)$r['field_name'])?></td><td><?=escape((string)$r['old_value'])?></td><td><?=escape((string)$r['new_value'])?></td><td><?=escape((string)$r['changed_by_name'])?></td></tr><?php endforeach;?></tbody></table></div>
<?php require __DIR__.'/../../includes/footer.php'; ?>
