<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');
$user=require_login();$pdo=db();set_app_user($pdo,(int)$user['user_id']);
$from=$_GET['from']??date('Y-m-d',strtotime('-29 days'));$to=$_GET['to']??date('Y-m-d');
$stmt=$pdo->prepare("SELECT DATE(sale_date) AS date,COALESCE(SUM(total_amount),0) AS total,COUNT(*) AS transactions FROM sales WHERE sale_date>=? AND sale_date<? AND status='completed' GROUP BY DATE(sale_date) ORDER BY date");
$stmt->execute([$from.' 00:00:00',$to.' 23:59:59']);
echo json_encode($stmt->fetchAll());
