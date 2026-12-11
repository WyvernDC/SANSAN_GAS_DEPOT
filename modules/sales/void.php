<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
$user=require_role(['owner']);
if($_SERVER['REQUEST_METHOD']!=='POST'){redirect('modules/ledger.php');exit;}
try{
 csrf_check();$pdo=db();set_app_user($pdo,(int)$user['user_id']);
 $stmt=$pdo->prepare('CALL txn_void_sale(?, ?, @message)');
 $stmt->execute([(int)($_POST['id']??0),(int)$user['user_id']]);
 $stmt->closeCursor();
 $out=$pdo->query('SELECT @message AS message')->fetchColumn();
 $ok=stripos((string)$out,'voided and stock')!==false;
 if($ok) log_activity('sale_void','Sale #'.(int)($_POST['id']??0).' voided, stock restored',(int)$user['user_id']);
 flash($ok?'success':'danger',(string)$out);
}catch(Throwable $e){flash('danger','Unable to void the sale. Nothing was changed.');}
redirect('modules/ledger.php');exit;
