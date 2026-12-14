<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
$user = require_login();
$pdo = db();
set_app_user($pdo, (int)$user['user_id']);
$isMember = $user['role'] === 'viewer';
$valid = fn(string $d): bool => (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
$from = (string)($_GET['from'] ?? '');
$to = (string)($_GET['to'] ?? '');
if (!$valid($from)) $from = date('Y-m-d', strtotime('-29 days'));
if (!$valid($to)) $to = date('Y-m-d');
if ($from > $to) [$from, $to] = [$to, $from];
$scope = $isMember ? 'mine' : (($_GET['scope'] ?? '') === 'mine' ? 'mine' : 'all');

$sql = "SELECT DATE(sale_date) AS sale_date, COALESCE(SUM(total_amount),0) AS total, COUNT(*) AS transactions
    FROM sales WHERE sale_date >= ? AND sale_date <= ? AND status = 'completed'" . ($scope === 'mine' ? ($isMember ? ' AND customer_id = ?' : ' AND user_id = ?') : '') . '
    GROUP BY DATE(sale_date) ORDER BY sale_date';
$args = [$from . ' 00:00:00', $to . ' 23:59:59'];
if ($scope === 'mine') $args[] = $isMember ? member_customer_id($pdo, (int)$user['user_id'], $user['full_name']) : (int)$user['user_id'];
$stmt = $pdo->prepare($sql);
$stmt->execute($args);
$byDay = [];
foreach ($stmt->fetchAll() as $r) {
    $byDay[$r['sale_date']] = $r;
}
// Fill every day so gaps show as zero instead of disappearing.
$labels = $totals = $counts = [];
$cursor = new DateTimeImmutable($from);
$end = new DateTimeImmutable($to);
$sales = 0.0;
$count = 0;
$best = null;
while ($cursor <= $end && count($labels) < 400) {
    $d = $cursor->format('Y-m-d');
    $t = (float)($byDay[$d]['total'] ?? 0);
    $c = (int)($byDay[$d]['transactions'] ?? 0);
    $labels[] = $cursor->format('M j');
    $totals[] = $t;
    $counts[] = $c;
    $sales += $t;
    $count += $c;
    if ($t > 0 && ($best === null || $t > $best[1])) $best = [$cursor->format('M j'), $t];
    $cursor = $cursor->modify('+1 day');
}
$pageTitle = 'Sales graph';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
  <div>
    <h1><?= $isMember ? 'Your spending' : ($scope === 'mine' ? 'Your sales graph' : 'Sales graph') ?></h1>
    <p>Completed sales per day. Voided sales are left out.</p>
  </div>
</div>
<form class="filter-bar" method="get">
  <div><label class="form-label" for="from">From</label><input class="form-control" type="date" id="from" name="from" value="<?= escape($from) ?>"></div>
  <div><label class="form-label" for="to">To</label><input class="form-control" type="date" id="to" name="to" value="<?= escape($to) ?>"></div>
  <?php if (!$isMember): ?>
    <div>
      <label class="form-label" for="scope">Show</label>
      <select class="form-select" id="scope" name="scope">
        <option value="all" <?= $scope === 'all' ? 'selected' : '' ?>>Whole depot</option>
        <option value="mine" <?= $scope === 'mine' ? 'selected' : '' ?>>Only my sales</option>
      </select>
    </div>
  <?php endif; ?>
  <div style="min-width:auto"><button class="btn btn-dark" type="submit">Update graph</button></div>
</form>
<dl class="figures">
  <div class="figure is-flame"><dt>Total sales</dt><dd><?= money($sales) ?></dd></div>
  <div class="figure"><dt>Transactions</dt><dd><?= $count ?></dd></div>
  <div class="figure"><dt>Average per sale</dt><dd><?= money($count ? $sales / $count : 0) ?></dd></div>
  <div class="figure"><dt>Best day</dt><dd><?= $best ? escape($best[0]) : 'None' ?><?php if ($best): ?><span class="note"><?= money($best[1]) ?></span><?php endif; ?></dd></div>
</dl>
<section class="panel" aria-label="Sales per day">
  <div class="chart-box" style="height: 360px"><canvas id="salesChart" role="img" aria-label="<?= escape('Daily sales from ' . $from . ' to ' . $to . ', ' . money($sales) . ' in total') ?>"></canvas></div>
</section>
<?php
$pageScripts = '<script>
depotChartDefaults();
new Chart(document.getElementById("salesChart"), {
  data: {
    labels: ' . json_encode($labels) . ',
    datasets: [
      { type: "bar", label: "Sales", data: ' . json_encode($totals) . ', backgroundColor: "#F26A1B", hoverBackgroundColor: "#C9520D", borderRadius: 4, maxBarThickness: 26, yAxisID: "y" },
      { type: "line", label: "Number of sales", data: ' . json_encode($counts) . ', borderColor: "#2B1709", backgroundColor: "#2B1709", tension: .3, pointRadius: 2, borderWidth: 2, yAxisID: "y1" }
    ]
  },
  options: {
    maintainAspectRatio: false, interaction: { mode: "index", intersect: false },
    plugins: { tooltip: { callbacks: { label: function (c) { return c.dataset.yAxisID === "y" ? "Sales: " + depotMoney(c.parsed.y) : "Number of sales: " + c.parsed.y; } } } },
    scales: {
      x: { grid: { display: false }, ticks: { maxTicksLimit: 12 } },
      y: { beginAtZero: true, ticks: { callback: function (v) { return depotMoney(v).replace(".00", ""); } } },
      y1: { beginAtZero: true, position: "right", grid: { display: false }, ticks: { precision: 0 } }
    }
  }
});
</script>';
require __DIR__ . '/../../includes/footer.php';
