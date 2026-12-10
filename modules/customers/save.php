<?php
declare(strict_types=1);
require_once __DIR__.'/../../includes/db.php';require_once __DIR__.'/../../includes/auth.php';require_once __DIR__.'/../../includes/helpers.php';
$user=require_role(['owner']);if($_SERVER['REQUEST_METHOD']!=='POST'){header('Location:index.php');exit;}
try{csrf_check();$pdo=db();set_app_user($pdo,(int)$user['user_id']);$name=trim($_POST['full_name']??'');$phone=trim($_POST['phone']??'');$address=trim($_POST['address']??'');$type=$_POST['customer_type']??'walk_in';$id=(int)($_POST['id']??0);if($name===''||!in_array($type,['walk_in','regular','reseller'],true))throw new RuntimeException('Invalid customer.');
if($id){$stmt=$pdo->prepare('UPDATE customers SET full_name=?,phone=?,address=?,customer_type=? WHERE customer_id=?');$stmt->execute([$name,$phone?:null,$address?:null,$type,$id]);}else{$stmt=$pdo->prepare('INSERT INTO customers(full_name,phone,address,customer_type) VALUES(?,?,?,?)');$stmt->execute([$name,$phone?:null,$address?:null,$type]);}flash('success','Customer saved successfully.');
}catch(Throwable $e){flash('danger','Unable to save the customer.');}header('Location:index.php');exit;
