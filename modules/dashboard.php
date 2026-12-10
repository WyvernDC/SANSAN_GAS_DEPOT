<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
$user = require_login();
$pdo = db();
set_app_user($pdo, (int)$user['user_id']);

$todaySales = $pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM sales WHERE DATE(sale_date)=CURDATE() AND status='completed'")->fetchColumn();
$todayCount = $pdo->query("SELECT COUNT(*) FROM sales WHERE DATE(sale_date)=CURDATE() AND status='completed'")->fetchColumn();
$lowCount = $pdo->query("SELECT COUNT(*) FROM products WHERE is_active=1 AND fn_is_low_stock(product_id)=1")->fetchColumn();
$inventoryValue = $pdo->query("SELECT COALESCE(SUM(stock_qty*unit_price),0) FROM products WHERE is_active=1")->fetchColumn();
$labels = [];
$totals = [];
for ($i = 29; $i >= 0; $i--) {
    $date = (new DateTimeImmutable('today'))->modify("-{$i} days")->format('Y-m-d');
    $stmt = $pdo->prepare('SELECT fn_get_daily_total(?)');
    $stmt->execute([$date]);
    $labels[] = date('M d', strtotime($date));
    $totals[] = (float)$stmt->fetchColumn();
}
require __DIR__ . '/../includes/header.php';
?>
<h4 class="mb-3">Dashboard</h4>
<div class="row g-3 mb-3">
  <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-secondary">Today's Sales</div><h4><?= money($todaySales) ?></h4></div></div></div>
  <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-secondary">Today's Transactions</div><h4><?= (int)$todayCount ?></h4></div></div></div>
  <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-secondary">Low Stock</div><h4><?= (int)$lowCount ?></h4></div></div></div>
  <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-secondary">Inventory Value</div><h4><?= money($inventoryValue) ?></h4></div></div></div>
</div>
<div class="card"><div class="card-body"><h5>Last 30 Days of Sales</h5><canvas id="dashboardChart" height="90"></canvas></div></div>
<script>
new Chart(document.getElementById('dashboardChart'), {
  type:'line',
  data:{labels:<?= json_encode($labels) ?>,datasets:[{label:'Sales',data:<?= json_encode($totals) ?>,borderColor:'#0d6efd',tension:.25,fill:false}]},
  options:{responsive:true,scales:{y:{beginAtZero:true}}}
});
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
