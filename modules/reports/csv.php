<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
$user=require_login();$pdo=db();set_app_user($pdo,(int)$user['user_id']);
$from=$_GET['from']??date('Y-m-01');$to=$_GET['to']??date('Y-m-d');$q=trim($_GET['q']??'');
$where="sold_at>=? AND sold_at<=?";$params=[$from.' 00:00:00',$to.' 23:59:59'];
// Members only export their own orders.
if($user['role']==='viewer'){$where.=" AND sale_id IN (SELECT sale_id FROM sales WHERE customer_id=?)";$params[]=member_customer_id($pdo,(int)$user['user_id'],$user['full_name']);}
if($q!==''){$like='%'.$q.'%';$where.=" AND (invoice_no LIKE ? OR customer_name LIKE ? OR cashier LIKE ? OR product_name LIKE ?)";array_push($params,$like,$like,$like,$like);}
$stmt=$pdo->prepare("SELECT * FROM vw_sales_ledger WHERE $where ORDER BY sold_at DESC");
$stmt->execute($params);
$rows=$stmt->fetchAll();
header('Content-Type:text/csv');header('Content-Disposition:attachment;filename="sales-ledger.csv"');
$out=fopen('php://output','w');
fputcsv($out,['Date','Invoice','Customer','Cashier','Product','Qty','Unit Price','Line Total','Payment','Status'],',','"','');
foreach($rows as $r)fputcsv($out,[date('Y-m-d',strtotime($r['sold_at'])),$r['invoice_no'],$r['customer_name'],$r['cashier'],$r['product_name'],$r['qty'],$r['unit_price'],$r['line_total'],$r['payment_method'],$r['status']],',','"','');
fclose($out);
