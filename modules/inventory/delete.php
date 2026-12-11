<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
$user=require_role(['owner']);
if ($_SERVER['REQUEST_METHOD']!== 'POST') { header('Location:index.php'); exit; }
try { csrf_check(); $pdo=db(); set_app_user($pdo,(int)$user['user_id']); $stmt=$pdo->prepare('UPDATE products SET is_active=0 WHERE product_id=?'); $stmt->execute([(int)($_POST['id']??0)]); log_activity('product_remove','Product #'.(int)($_POST['id']??0).' deactivated',(int)$user['user_id']); flash('success','Product removed from the catalog. Its sales history is kept.'); }
catch (Throwable $e) { flash('danger','Unable to delete the product.'); }
header('Location:index.php'); exit;
