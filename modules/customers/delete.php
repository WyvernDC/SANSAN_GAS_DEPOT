<?php
declare(strict_types=1);
require_once __DIR__.'/../../includes/db.php';require_once __DIR__.'/../../includes/auth.php';require_once __DIR__.'/../../includes/helpers.php';
$user=require_role(['owner']);if($_SERVER['REQUEST_METHOD']!=='POST'){header('Location:index.php');exit;}try{csrf_check();$pdo=db();set_app_user($pdo,(int)$user['user_id']);$stmt=$pdo->prepare('DELETE FROM customers WHERE customer_id=?');$stmt->execute([(int)($_POST['id']??0)]);flash('success','Customer deleted successfully.');}catch(Throwable $e){flash('danger','Unable to delete the customer.');}header('Location:index.php');exit;
