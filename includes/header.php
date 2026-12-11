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
$current = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
$navItem = function (string $path, string $icon, string $label) use ($current): string {
    $href = url($path);
    $isCurrent = $current === $href || (str_contains($path, '/') && $path !== 'modules/dashboard.php' && str_ends_with($path, '/index.php') && str_starts_with($current, dirname($href) . '/'));
    return '<a class="side-link' . ($isCurrent ? ' is-current' : '') . '" href="' . escape($href) . '"' . ($isCurrent ? ' aria-current="page"' : '') . '>'
        . '<i class="bi ' . $icon . '" aria-hidden="true"></i><span>' . escape($label) . '</span></a>';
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
            <?= $navItem('modules/reports/low_stock.php', 'bi-exclamation-circle', 'Low stock') ?>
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
