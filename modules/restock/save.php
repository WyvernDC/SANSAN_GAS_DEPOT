<?php
declare(strict_types=1);
require_once __DIR__.'/../../includes/db.php';require_once __DIR__.'/../../includes/auth.php';require_once __DIR__.'/../../includes/helpers.php';
$user=require_role(['owner']);if($_SERVER['REQUEST_METHOD']!=='POST'){header('Location:index.php');exit;}try{csrf_check();$pdo=db();set_app_user($pdo,(int)$user['user_id']);$supplier=(int)($_POST['supplier_id']??0);$product=(int)($_POST['product_id']??0);$qty=(int)($_POST['qty']??0);$cost=(float)($_POST['unit_cost']??-1);if($supplier<=0||$product<=0||$qty<=0||$cost<0)throw new RuntimeException('Invalid restock.');
$stmt=$pdo->prepare('CALL txn_restock_product(?,?,?,?,?,@restock_id,@message)');
$stmt->execute([$supplier,$product,$qty,$cost,(int)$user['user_id']]);$stmt->closeCursor();$out=$pdo->query('SELECT @restock_id AS restock_id,@message AS message')->fetch();if(empty($out['restock_id']))throw new RuntimeException((string)$out['message']);log_activity('restock','Restock #'.(int)$out['restock_id'].', product #'.$product.', qty '.$qty,(int)$user['user_id']);flash('success',(string)$out['message']);
}catch(Throwable $e){flash('danger','Restock failed and stock was not changed.');}header('Location:index.php');exit;
