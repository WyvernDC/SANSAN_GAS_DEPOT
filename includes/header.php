<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/ui.php';
$user = current_user();
$config = app_config();
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

$navRole = $user['role'] ?? '';
// Low-stock notifications for admins and staff: active products at or below their reorder level.
$lowStock = [];
if (in_array($navRole, ['owner', 'staff'], true)) {
    try {
        $lowStock = db()->query('SELECT product_id, product_name, stock_qty, reorder_level FROM products
            WHERE is_active = 1 AND stock_qty <= reorder_level ORDER BY stock_qty ASC, product_name')->fetchAll();
    } catch (Throwable $e) {
        app_log('error', 'Low stock notification query failed', ['type' => get_class($e)]);
    }
}
$current = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
$navItem = function (string $path, string $icon, string $label, int $count = 0) use ($current): string {
    $href = url($path);
    $isCurrent = $current === $href || (str_contains($path, '/') && $path !== 'modules/dashboard.php' && str_ends_with($path, '/index.php') && str_starts_with($current, dirname($href) . '/'));
    return '<a class="side-link' . ($isCurrent ? ' is-current' : '') . '" href="' . escape($href) . '"' . ($isCurrent ? ' aria-current="page"' : '') . '>'
        . '<i class="bi ' . $icon . '" aria-hidden="true"></i><span>' . escape($label) . '</span>'
        . ($count > 0 ? '<span class="side-count">' . $count . '<span class="visually-hidden"> need restocking</span></span>' : '') . '</a>';
};
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= escape(isset($pageTitle) && $pageTitle !== '' ? $pageTitle . ' | San-San Gas Depot' : 'San-San Gas Depot') ?></title>
  <?= font_links() ?>
  <link href="<?= url('assets/vendor/bootstrap/bootstrap.min.css') ?>" rel="stylesheet">
  <link href="<?= url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>" rel="stylesheet">
  <link href="<?= asset('assets/css/tokens.css') ?>" rel="stylesheet">
  <link href="<?= asset('assets/css/app.css') ?>" rel="stylesheet">
  <script src="<?= url('assets/vendor/chartjs/chart.umd.min.js') ?>"></script>
</head>
<body class="app">
<a class="skip-link" href="#content">Skip to content</a>
<div class="app-shell">
  <aside class="sidebar" id="sidebar" aria-label="Main menu">
    <a class="logo" href="<?= url($user ? 'modules/dashboard.php' : 'index.php') ?>">
      <?= flame_mark() ?>
      <span class="wordmark">San-San<br>Gas Depot</span>
    </a>
    <nav class="side-nav">
      <?php if ($user): ?>
        <?= $navItem('modules/dashboard.php', 'bi-grid', 'Dashboard') ?>
        <?php if ($navRole === 'viewer'): ?>
          <?= $navItem('modules/sales/pos.php', 'bi-bag-plus', 'Record an order') ?>
          <?= $navItem('modules/inventory/index.php', 'bi-tag', 'Prices and stock') ?>
          <?= $navItem('modules/ledger.php', 'bi-receipt', 'My orders') ?>
          <?= $navItem('modules/activity/index.php', 'bi-clock-history', 'My activity') ?>
        <?php else: ?>
          <?php if ($navRole === 'owner'): ?>
            <?= $navItem('modules/sales/pos.php', 'bi-bag-plus', 'Point of sale') ?>
          <?php endif; ?>
          <div class="side-group" role="group" aria-labelledby="navSales">
            <p class="side-heading" id="navSales">Sales and reports</p>
            <?= $navItem('modules/ledger.php', 'bi-receipt', 'Sales ledger') ?>
            <?= $navItem('modules/reports/graph.php', 'bi-graph-up', 'Sales graph') ?>
            <?php if ($navRole === 'owner'): ?>
              <?= $navItem('modules/reports/daily.php', 'bi-calendar-day', 'Daily report') ?>
            <?php endif; ?>
            <?= $navItem('modules/reports/low_stock.php', 'bi-exclamation-circle', 'Low stock', count($lowStock)) ?>
          </div>
          <?php if ($navRole === 'owner'): ?>
            <div class="side-group" role="group" aria-labelledby="navAdmin">
              <p class="side-heading" id="navAdmin">Admin</p>
              <?= $navItem('modules/users/index.php', 'bi-people', 'Members') ?>
              <?= $navItem('modules/inventory/index.php', 'bi-tag', 'Products and stock') ?>
              <?= $navItem('modules/customers/index.php', 'bi-person-vcard', 'Customers') ?>
              <?= $navItem('modules/suppliers/index.php', 'bi-truck', 'Suppliers') ?>
              <?= $navItem('modules/restock/index.php', 'bi-box-arrow-in-down', 'Receive restock') ?>
              <?= $navItem('modules/activity/index.php', 'bi-clock-history', 'Activity log') ?>
              <?= $navItem('modules/audit/index.php', 'bi-shield-check', 'Audit log') ?>
            </div>
          <?php else: ?>
            <div class="side-group" role="group" aria-labelledby="navAccount">
              <p class="side-heading" id="navAccount">Depot</p>
              <?= $navItem('modules/inventory/index.php', 'bi-tag', 'Products and stock') ?>
              <?= $navItem('modules/activity/index.php', 'bi-clock-history', 'My activity') ?>
            </div>
          <?php endif; ?>
        <?php endif; ?>
      <?php else: ?>
        <?= $navItem('index.php', 'bi-house', 'Home') ?>
        <?= $navItem('login.php', 'bi-box-arrow-in-right', 'Sign in') ?>
        <?= $navItem('register.php', 'bi-person-plus', 'Sign up') ?>
      <?php endif; ?>
    </nav>
  </aside>
  <div class="sidebar-scrim" id="sidebarScrim" hidden></div>
  <div class="main-area">
    <header class="topbar">
      <button class="menu-btn" id="menuToggle" type="button" aria-controls="sidebar" aria-expanded="false"><i class="bi bi-list" aria-hidden="true"></i><span class="visually-hidden">Open menu</span></button>
      <?php if ($user && in_array($navRole, ['owner', 'staff'], true)): $lowCount = count($lowStock); ?>
        <details class="notify<?= $lowCount ? ' has-alerts' : '' ?>">
          <summary aria-label="<?= $lowCount ? escape($lowCount . ' ' . ($lowCount === 1 ? 'product is' : 'products are') . ' low on stock') : 'No stock alerts' ?>">
            <i class="bi bi-bell" aria-hidden="true"></i><?php if ($lowCount): ?><span class="notify-count" aria-hidden="true"><?= $lowCount ?></span><?php endif; ?>
          </summary>
          <div class="notify-panel">
            <p class="notify-title"><?= $lowCount ? 'Running low' : 'No stock alerts' ?></p>
            <?php if (!$lowCount): ?>
              <p class="notify-empty">Every product is above its reorder level.</p>
            <?php else: ?>
              <ul>
                <?php foreach ($lowStock as $item): ?>
                  <li><span><?= escape($item['product_name']) ?></span><span class="chip chip-low"><?= (int)$item['stock_qty'] <= 0 ? 'Out of stock' : (int)$item['stock_qty'] . ' left' ?></span></li>
                <?php endforeach; ?>
              </ul>
              <div class="notify-actions">
                <?php if ($navRole === 'owner'): ?><a class="btn btn-sm btn-primary" href="<?= url('modules/restock/index.php') ?>">Receive restock</a><?php endif; ?>
                <a class="btn btn-sm btn-outline-secondary" href="<?= url('modules/reports/low_stock.php') ?>">Low stock report</a>
              </div>
            <?php endif; ?>
          </div>
        </details>
      <?php endif; ?>
      <?php if ($user): ?>
        <div class="who">
          <span class="who-name"><?= escape($user['full_name']) ?></span>
          <span class="role-chip role-<?= escape($navRole) ?>"><?= escape(role_label($navRole)) ?></span>
        </div>
        <form method="post" action="<?= url('logout.php') ?>">
          <input type="hidden" name="csrf" value="<?= escape(csrf_token()) ?>">
          <button class="btn-x line logout-btn" type="submit">Log out</button>
        </form>
      <?php endif; ?>
    </header>
    <main class="content" id="content" tabindex="-1">
      <?php foreach ($_SESSION['flash'] ?? [] as $item): ?>
        <div class="alert alert-<?= escape($item['type']) ?>" role="status"><?= escape($item['message']) ?></div>
      <?php endforeach; unset($_SESSION['flash']); ?>
