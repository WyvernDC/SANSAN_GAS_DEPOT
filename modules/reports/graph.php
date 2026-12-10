<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
$user=require_login();$pdo=db();set_app_user($pdo,(int)$user['user_id']);
$from=$_GET['from']??date('Y-m-d',strtotime('-29 days'));$to=$_GET['to']??date('Y-m-d');
$sql="SELECT DATE(sale_date) AS sale_date,COALESCE(SUM(total_amount),0) AS total,COUNT(*) AS transactions FROM sales WHERE sale_date>=? AND sale_date<? AND status='completed' GROUP BY DATE(sale_date) ORDER BY sale_date";
$stmt=$pdo->prepare($sql);$stmt->execute([$from.' 00:00:00',$to.' 23:59:59']);$rows=$stmt->fetchAll();
$labels=[];$totals=[];$count=0;$sales=0.0;
foreach($rows as $r){$labels[]=$r['sale_date'];$totals[]=(float)$r['total'];$count+=(int)$r['transactions'];$sales+=(float)$r['total'];}
require __DIR__ . '/../../includes/header.php';
?>
<h4>Sales Graph</h4>
<form class="row g-2 mb-3"><div class="col-md-3"><input class="form-control" type="date" name="from" value="<?= escape($from) ?>"></div><div class="col-md-3"><input class="form-control" type="date" name="to" value="<?= escape($to) ?>"></div><div class="col-auto"><button class="btn btn-primary">Filter</button></div></form>
<div class="row g-3 mb-3"><div class="col-md-6"><div class="card"><div class="card-body">Total Sales<h4><?= money($sales) ?></h4></div></div></div><div class="col-md-6"><div class="card"><div class="card-body">Transactions<h4><?= $count ?></h4></div></div></div></div>
<div class="card"><div class="card-body"><canvas id="salesChart" height="100"></canvas></div></div>
<script>new Chart(document.getElementById('salesChart'),{type:'bar',data:{labels:<?=json_encode($labels)?>,datasets:[{label:'Daily Sales',data:<?=json_encode($totals)?>,backgroundColor:'#0d6efd'}]},options:{responsive:true,scales:{y:{beginAtZero:true}}}});</script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
