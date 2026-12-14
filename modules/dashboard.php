<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
$user = require_login();
$pdo = db();
set_app_user($pdo, (int)$user['user_id']);
$uid = (int)$user['user_id'];
$isMember = $user['role'] === 'viewer';
$cid = $isMember ? member_customer_id($pdo, $uid, $user['full_name']) : 0;

// 30-day series. Depot totals use fn_get_daily_total(); members see only their own sales.
$days = [];
for ($i = 29; $i >= 0; $i--) {
    $days[] = (new DateTimeImmutable('today'))->modify("-{$i} days")->format('Y-m-d');
}
$from = $days[0] . ' 00:00:00';
$labels = array_map(fn($d) => date('M j', strtotime($d)), $days);
$totals = array_fill_keys($days, 0.0);
$counts = array_fill_keys($days, 0);

if ($isMember) {
    $stmt = $pdo->prepare("SELECT DATE(sale_date) d, SUM(total_amount) t, COUNT(*) c FROM sales
        WHERE customer_id = ? AND status = 'completed' AND sale_date >= ? GROUP BY DATE(sale_date)");
    $stmt->execute([$cid, $from]);
    foreach ($stmt->fetchAll() as $r) {
        $totals[$r['d']] = (float)$r['t'];
        $counts[$r['d']] = (int)$r['c'];
    }
    $month = $pdo->prepare("SELECT COALESCE(SUM(total_amount),0) t, COUNT(*) c FROM sales
        WHERE customer_id = ? AND status = 'completed' AND sale_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')");
    $month->execute([$cid]);
    $monthRow = $month->fetch();
    $last = $pdo->prepare("SELECT MAX(sale_date) FROM sales WHERE customer_id = ? AND status = 'completed'");
    $last->execute([$cid]);
    $lastOrder = $last->fetchColumn();
    $recent = $pdo->prepare("SELECT s.sale_id, s.invoice_no, s.sale_date, s.total_amount, s.status,
        (SELECT GROUP_CONCAT(p.product_name SEPARATOR ', ') FROM sale_items si JOIN products p ON p.product_id = si.product_id WHERE si.sale_id = s.sale_id) AS items
        FROM sales s WHERE s.customer_id = ? ORDER BY s.sale_date DESC LIMIT 6");
    $recent->execute([$cid]);
    $recentSales = $recent->fetchAll();
    $prices = $pdo->query("SELECT product_name, unit_price, stock_qty, reorder_level FROM products
        WHERE is_active = 1 ORDER BY FIELD(product_type,'refill','new_tank','accessory'), size_kg LIMIT 6")->fetchAll();
} else {
    $daily = $pdo->prepare('SELECT fn_get_daily_total(?)');
    foreach ($days as $d) {
        $daily->execute([$d]);
        $totals[$d] = (float)$daily->fetchColumn();
    }
    $stmt = $pdo->prepare("SELECT DATE(sale_date) d, COUNT(*) c FROM sales WHERE status = 'completed' AND sale_date >= ? GROUP BY DATE(sale_date)");
    $stmt->execute([$from]);
    foreach ($stmt->fetchAll() as $r) {
        $counts[$r['d']] = (int)$r['c'];
    }
    $todaySales = $totals[date('Y-m-d')] ?? 0;
    $todayCount = $counts[date('Y-m-d')] ?? 0;
    $lowItems = $pdo->query("SELECT product_id, product_name, stock_qty, reorder_level FROM products
        WHERE is_active = 1 AND fn_is_low_stock(product_id) = 1 ORDER BY stock_qty ASC")->fetchAll();
    $inventoryValue = $pdo->query("SELECT COALESCE(SUM(stock_qty * unit_price), 0) FROM products WHERE is_active = 1")->fetchColumn();
    $activity = $pdo->query("SELECT a.action, a.details, a.created_at, u.full_name FROM activity_logs a
        LEFT JOIN users u ON u.user_id = a.user_id ORDER BY a.created_at DESC, a.log_id DESC LIMIT 7")->fetchAll();
    $recentSales = $pdo->query("SELECT s.sale_id, s.invoice_no, s.sale_date, s.total_amount, s.status, u.full_name AS cashier
        FROM sales s JOIN users u ON u.user_id = s.user_id ORDER BY s.sale_date DESC LIMIT 6")->fetchAll();
}
$sum30 = array_sum($totals);
$count30 = array_sum($counts);
$firstName = explode(' ', trim($user['full_name']))[0] ?: $user['full_name'];

$feedIcon = function (string $action): array {
    return match (true) {
        str_starts_with($action, 'sale') => ['bi-receipt', 'is-flame'],
        $action === 'login_failed', $action === 'member_deactivate' => ['bi-exclamation-circle', 'is-alert'],
        str_starts_with($action, 'login'), $action === 'logout' => ['bi-person', ''],
        str_starts_with($action, 'member'), $action === 'register' => ['bi-people', ''],
        default => ['bi-box-seam', ''],
    };
};

$pageTitle = 'Dashboard';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div>
    <h1><?= $isMember ? 'Hi, ' . escape($firstName) : 'Depot today' ?></h1>
    <p><?= $isMember ? 'Your orders and spending at San-San Gas Depot.' : escape(date('l, F j, Y')) ?></p>
  </div>
  <div class="actions">
    <?php if ($user['role'] === 'owner'): ?>
      <a class="btn btn-primary" href="<?= url('modules/sales/pos.php') ?>"><i class="bi bi-cart-plus" aria-hidden="true"></i> New sale</a>
    <?php endif; ?>
    <?php if ($user['role'] === 'owner'): ?>
      <a class="btn btn-outline-primary" href="<?= url('modules/reports/daily.php') ?>">Daily report</a>
    <?php endif; ?>
  </div>
</div>

<?php if ($isMember): ?>
  <dl class="figures">
    <div class="figure is-flame"><dt>Spent this month</dt><dd><?= money($monthRow['t']) ?></dd></div>
    <div class="figure"><dt>Orders this month</dt><dd><?= (int)$monthRow['c'] ?></dd></div>
    <div class="figure"><dt>Last order</dt><dd><?= $lastOrder ? escape(date('M j', strtotime((string)$lastOrder))) : 'None yet' ?></dd></div>
  </dl>
<?php else: ?>
  <dl class="figures">
    <div class="figure is-flame"><dt>Sales today</dt><dd><?= money($todaySales) ?></dd></div>
    <div class="figure"><dt>Transactions today</dt><dd><?= (int)$todayCount ?></dd></div>
    <div class="figure<?= count($lowItems) ? ' is-alert' : '' ?>"><dt>Products running low</dt><dd><?= count($lowItems) ?></dd></div>
    <div class="figure"><dt>Stock value at selling price</dt><dd><?= money($inventoryValue) ?></dd></div>
  </dl>
<?php endif; ?>

<div class="dash-grid">
  <section class="panel" aria-labelledby="chartTitle">
    <div class="panel-head">
      <h2 id="chartTitle"><?= $isMember ? 'Your spending, last 30 days' : 'Sales, last 30 days' ?></h2>
      <a href="<?= url('modules/reports/graph.php') ?>">Open sales graph</a>
    </div>
    <p class="text-secondary mb-3"><?= money($sum30) ?> from <?= (int)$count30 ?> <?= $count30 === 1 ? 'sale' : 'sales' ?>.</p>
    <div class="chart-box"><canvas id="dashboardChart" role="img" aria-label="<?= escape(($isMember ? 'Your daily spending' : 'Daily sales') . ' for the last 30 days, ' . money($sum30) . ' in total') ?>"></canvas></div>
  </section>

  <?php if ($isMember): ?>
    <section class="panel" aria-labelledby="pricesTitle">
      <div class="panel-head"><h2 id="pricesTitle">Today's prices</h2><a href="<?= url('modules/inventory/index.php') ?>">All products</a></div>
      <ul class="list-plain">
        <?php foreach ($prices as $p): [$cls, $txt] = stock_phrase((int)$p['stock_qty'], (int)$p['reorder_level']); ?>
          <li><span><?= escape($p['product_name']) ?><br><span class="muted"><?= escape($txt) ?></span></span><strong><?= money($p['unit_price']) ?></strong></li>
        <?php endforeach; ?>
      </ul>
    </section>
  <?php else: ?>
    <section class="panel" aria-labelledby="lowTitle">
      <div class="panel-head"><h2 id="lowTitle">Running low</h2><a href="<?= url('modules/reports/low_stock.php') ?>">Low stock report</a></div>
      <?php if (!$lowItems): ?>
        <p class="empty">Every product is above its reorder level.</p>
      <?php else: ?>
        <ul class="list-plain">
          <?php foreach ($lowItems as $p): ?>
            <li><span><?= escape($p['product_name']) ?><br><span class="muted">Reorder at <?= (int)$p['reorder_level'] ?></span></span><span class="chip chip-low"><?= (int)$p['stock_qty'] ?> left</span></li>
          <?php endforeach; ?>
        </ul>
        <?php if ($user['role'] === 'owner'): ?><a class="btn btn-sm btn-outline-primary mt-3" href="<?= url('modules/restock/index.php') ?>">Receive a restock</a><?php endif; ?>
      <?php endif; ?>
    </section>
  <?php endif; ?>

  <section class="panel" aria-labelledby="salesTitle">
    <div class="panel-head">
      <h2 id="salesTitle"><?= $isMember ? 'Your recent orders' : 'Recent sales' ?></h2>
      <a href="<?= url('modules/ledger.php') ?>"><?= $isMember ? 'All my orders' : 'Sales ledger' ?></a>
    </div>
    <?php if (!$recentSales): ?>
      <p class="empty"><?php if ($isMember): ?>No orders on your account yet.<?php else: ?>No sales recorded yet.<?php if ($user['role'] === 'owner'): ?> <a href="<?= url('modules/sales/pos.php') ?>">Record a sale</a><?php endif; ?><?php endif; ?></p>
    <?php else: ?>
      <ul class="list-plain">
        <?php foreach ($recentSales as $s): ?>
          <li>
            <span><a href="<?= url('modules/sales/receipt.php?id=' . (int)$s['sale_id']) ?>"><?= escape($s['invoice_no']) ?></a>
              <br><span class="muted"><?= escape(date('M j, g:i a', strtotime($s['sale_date']))) ?><?= $isMember ? ', ' . escape((string)$s['items']) : ', by ' . escape($s['cashier']) ?></span></span>
            <span class="text-end"><strong><?= money($s['total_amount']) ?></strong><?php if ($s['status'] === 'voided'): ?><br><span class="chip chip-off">Voided</span><?php endif; ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <?php if (!$isMember): ?>
    <section class="panel" aria-labelledby="activityTitle">
      <div class="panel-head"><h2 id="activityTitle">Recent activity</h2><?php if ($user['role'] === 'owner'): ?><a href="<?= url('modules/activity/index.php') ?>">Activity log</a><?php endif; ?></div>
      <?php if (!$activity): ?>
        <p class="empty">Nothing has happened yet today.</p>
      <?php else: ?>
        <ul class="feed">
          <?php foreach ($activity as $a): [$ico, $tone] = $feedIcon($a['action']); ?>
            <li>
              <span class="ico <?= $tone ?>"><i class="bi <?= $ico ?>" aria-hidden="true"></i></span>
              <span class="what"><?= escape(($a['full_name'] ?? 'Someone') . ': ' . strtolower(activity_label($a['action']))) ?></span>
              <span class="when"><?= escape(date('M j, g:i a', strtotime($a['created_at']))) ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>
  <?php endif; ?>
</div>
<?php
$pageScripts = '<script>
depotChartDefaults();
new Chart(document.getElementById("dashboardChart"), {
  data: {
    labels: ' . json_encode($labels) . ',
    datasets: [
      { type: "line", label: "' . ($isMember ? 'Spent' : 'Sales') . '", data: ' . json_encode(array_values($totals)) . ', borderColor: "#F26A1B", backgroundColor: "rgba(242,106,27,.08)", fill: true, tension: .3, pointRadius: 0, pointHoverRadius: 5, borderWidth: 2.5, yAxisID: "y" },
      { type: "bar", label: "Number of sales", data: ' . json_encode(array_values($counts)) . ', backgroundColor: "#FCE3D2", borderRadius: 3, yAxisID: "y1", maxBarThickness: 14 }
    ]
  },
  options: {
    maintainAspectRatio: false, interaction: { mode: "index", intersect: false },
    plugins: { tooltip: { callbacks: { label: function (c) { return c.dataset.yAxisID === "y" ? c.dataset.label + ": " + depotMoney(c.parsed.y) : c.dataset.label + ": " + c.parsed.y; } } } },
    scales: {
      x: { grid: { display: false }, ticks: { maxTicksLimit: 8 } },
      y: { beginAtZero: true, suggestedMax: ' . ($sum30 > 0 ? 'undefined' : '1000') . ', ticks: { callback: function (v) { return depotMoney(v).replace(".00", ""); } } },
      y1: { beginAtZero: true, position: "right", grid: { display: false }, ticks: { precision: 0 } }
    }
  }
});
</script>';
require __DIR__ . '/../includes/footer.php';
