<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/helpers.php';
$user = current_user();
$config = app_config();
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= escape($config['business_name']) ?></title>
  <link href="/sansan-gas-depot/assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
  <link href="/sansan-gas-depot/assets/vendor/bootstrap-icons/bootstrap-icons.min.css" rel="stylesheet">
  <link href="/sansan-gas-depot/assets/css/app.css" rel="stylesheet">
</head>
<body>
<div class="app-shell">
  <aside class="sidebar">
    <a class="brand" href="/sansan-gas-depot/index.php"><?= escape($config['business_name']) ?></a>
    <nav class="nav flex-column">
      <?php if ($user): ?>
        <a class="nav-link" href="/sansan-gas-depot/modules/dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
        <a class="nav-link" href="/sansan-gas-depot/modules/inventory/index.php"><i class="bi bi-box-seam"></i> Inventory</a>
        <?php if ($user['role'] === 'owner' || $user['role'] === 'viewer'): ?>
          <a class="nav-link" href="/sansan-gas-depot/modules/sales/pos.php"><i class="bi bi-cart-plus"></i> Point of Sale</a>
        <?php endif; ?>
        <a class="nav-link" href="/sansan-gas-depot/modules/ledger.php"><i class="bi bi-journal-text"></i> Sales Ledger</a>
        <a class="nav-link" href="/sansan-gas-depot/modules/reports/graph.php"><i class="bi bi-bar-chart"></i> Sales Graph</a>
        <a class="nav-link" href="/sansan-gas-depot/modules/reports/daily.php"><i class="bi bi-calendar-day"></i> Daily Report</a>
        <a class="nav-link" href="/sansan-gas-depot/modules/reports/low_stock.php"><i class="bi bi-exclamation-triangle"></i> Low Stock Report</a>
        <?php if ($user['role'] === 'owner'): ?>
          <a class="nav-link" href="/sansan-gas-depot/modules/customers/index.php"><i class="bi bi-people"></i> Customers</a>
          <a class="nav-link" href="/sansan-gas-depot/modules/suppliers/index.php"><i class="bi bi-truck"></i> Suppliers</a>
          <a class="nav-link" href="/sansan-gas-depot/modules/restock/index.php"><i class="bi bi-arrow-down-square"></i> Restock</a>
          <a class="nav-link" href="/sansan-gas-depot/modules/users/index.php"><i class="bi bi-person-badge"></i> Users</a>
          <a class="nav-link" href="/sansan-gas-depot/modules/audit/index.php"><i class="bi bi-shield-check"></i> Audit Log</a>
        <?php endif; ?>
      <?php else: ?>
        <a class="nav-link" href="/sansan-gas-depot/modules/inventory/index.php"><i class="bi bi-box-seam"></i> View Products</a>
        <a class="nav-link" href="/sansan-gas-depot/login.php"><i class="bi bi-box-arrow-in-right"></i> Login</a>
        <a class="nav-link" href="/sansan-gas-depot/register.php"><i class="bi bi-person-plus"></i> Create Account</a>
      <?php endif; ?>
    </nav>
  </aside>
  <main class="main-area">
    <header class="topbar">
      <button class="btn btn-light d-lg-none" id="menuToggle"><i class="bi bi-list"></i></button>
      <?php if ($user): ?>
        <div class="ms-auto d-flex align-items-center gap-2">
          <strong><?= escape($user['full_name']) ?></strong>
          <span class="badge text-bg-primary"><?= escape($user['role']) ?></span>
          <form method="post" action="/sansan-gas-depot/logout.php" class="d-inline">
            <input type="hidden" name="csrf" value="<?= escape(csrf_token()) ?>">
            <button class="btn btn-outline-danger btn-sm">Logout</button>
          </form>
        </div>
      <?php endif; ?>
    </header>
    <div class="content">
      <?php foreach ($_SESSION['flash'] ?? [] as $item): ?>
        <div class="alert alert-<?= escape($item['type']) ?>"><?= escape($item['message']) ?></div>
      <?php endforeach; unset($_SESSION['flash']); ?>
