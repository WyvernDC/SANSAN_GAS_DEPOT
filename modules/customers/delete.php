<?php
declare(strict_types=1);
require_once __DIR__.'/../../includes/db.php';require_once __DIR__.'/../../includes/auth.php';require_once __DIR__.'/../../includes/helpers.php';
$user=require_role(['owner']);
if($_SERVER['REQUEST_METHOD']!=='POST'){header('Location:index.php');exit;}
try{
    csrf_check();$pdo=db();set_app_user($pdo,(int)$user['user_id']);
    $id=(int)($_POST['id']??0);
    $stmt=$pdo->prepare('SELECT full_name,user_id FROM customers WHERE customer_id=? AND is_active=1');$stmt->execute([$id]);$row=$stmt->fetch();
    if(!$row) throw new RuntimeException('That customer was already removed.');
    if($row['user_id']!==null) throw new RuntimeException($row['full_name'].' has a member account. Deactivate the account in Members instead.');
    // Hide instead of delete: past sales and receipts keep the customer's name.
    $pdo->prepare('UPDATE customers SET is_active=0 WHERE customer_id=?')->execute([$id]);
    log_activity('customer_remove','Removed customer '.$row['full_name'].' (#'.$id.')',(int)$user['user_id']);
    flash('success',$row['full_name'].' was removed. Their past sales are kept.');
}catch(Throwable $e){flash('danger',$e instanceof RuntimeException && !$e instanceof PDOException ? $e->getMessage() : 'Unable to remove the customer.');}
header('Location:index.php');exit;
