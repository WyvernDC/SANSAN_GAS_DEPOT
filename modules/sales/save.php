<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
$user=require_admin(); // only admins record sales
if ($_SERVER['REQUEST_METHOD']!== 'POST') { header('Location:pos.php'); exit; }
try {
 csrf_check(); $pdo=db(); set_app_user($pdo,(int)$user['user_id']);
 $productId=(int)($_POST['product_id']??0);$qty=(int)($_POST['qty']??0);$customerId=(int)($_POST['customer_id']??0);
 $discount=(float)($_POST['discount']??0);$method=(string)($_POST['payment_method']??'');$tendered=(float)($_POST['amount_tendered']??0);
 if ($productId<=0||$qty<=0||$discount<0||!in_array($method,['cash','gcash'],true)) throw new RuntimeException('Pick a product, a quantity of at least 1, and Cash or GCash. The discount cannot be negative.');
 $stmt=$pdo->prepare('CALL sp_process_sale(?,?,?,?,?,?,?,@sale_id,@message)');
 $stmt->execute([(int)$user['user_id'],$customerId>0?$customerId:null,$productId,$qty,$discount,$method,$tendered]);
 $stmt->closeCursor();
 $out=$pdo->query('SELECT @sale_id AS sale_id,@message AS message')->fetch();
 if (empty($out['sale_id'])) throw new RuntimeException((string)$out['message']);
 log_activity('sale','Sale #'.(int)$out['sale_id'].', qty '.$qty.', '.$method,(int)$user['user_id']);
 flash('success',(string)$out['message']);
 header('Location:receipt.php?id='.(int)$out['sale_id']); exit;
} catch (Throwable $e) {
 // Show the reason (from the checks above or the stored procedure); database errors stay generic.
 $message=$e instanceof PDOException ? 'Insufficient stock or invalid sale. Nothing was saved.' : ($e->getMessage() ?: 'Unable to complete the sale.');
 flash('danger',$message); header('Location:pos.php'); exit;
}
