<?php
/**
 * Public layout (landing, sign in, sign up): white header with logo, section links,
 * open status and Sign in / Sign up on the right.
 * Set before including: $pageTitle (string), $pageKind ('landing' | 'auth').
 */
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/ui.php';
$config = app_config();
$landing = landing_content();
$status = open_status();
$pageKind = $pageKind ?? 'landing';
$anchor = fn(string $id): string => $pageKind === 'landing' ? '#' . $id : url('index.php') . '#' . $id;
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
  <title><?= escape(($pageTitle ?? '') !== '' ? $pageTitle . ' | San-San Gas Depot' : 'San-San Gas Depot') ?></title>
  <meta name="description" content="LPG refills and new tanks at San-San Gas Depot, Langub, Davao City. See today's prices and opening hours.">
  <?= font_links() ?>
  <link href="<?= asset('assets/css/tokens.css') ?>" rel="stylesheet">
  <link href="<?= asset('assets/css/site.css') ?>" rel="stylesheet">
</head>
<body class="site site-<?= escape($pageKind) ?>">
<a class="skip-link" href="#main">Skip to content</a>
<header class="site-header">
  <div class="bar">
    <a class="logo" href="<?= url('index.php') ?>" aria-label="San-San Gas Depot home">
      <?= flame_mark() ?>
      <span class="wordmark">San-San<br>Gas Depot</span>
    </a>

    <nav class="site-nav" id="siteNav" aria-label="Sections">
      <a href="<?= escape($anchor('prices')) ?>">Today's prices</a>
      <a href="<?= escape($anchor('about')) ?>">About</a>
      <a href="<?= escape($anchor('depot')) ?>">Depot</a>
      <a href="<?= escape($anchor('safety')) ?>">Gas safety</a>
      <a href="<?= escape($anchor('questions')) ?>">Questions</a>
      <a href="<?= escape($anchor('contact')) ?>">Contact support</a>
    </nav>

    <div class="bar-right">
      <a class="status <?= $status['open'] ? 'is-open' : 'is-closed' ?>" data-status data-open-hour="<?= (int)$status['open_hour'] ?>" data-close-hour="<?= (int)$status['close_hour'] ?>" href="<?= escape($anchor('depot')) ?>" title="<?= escape($landing['hours']) ?>">
        <span class="dot" aria-hidden="true"></span><span class="status-text"><?= escape($status['label']) ?></span>
      </a>
      <?php if (current_user()): ?>
        <a class="btn-x flame" href="<?= url('modules/dashboard.php') ?>">Open dashboard</a>
      <?php else: ?>
        <a class="btn-x text" href="<?= url('login.php') ?>"<?= ($pageTitle ?? '') === 'Sign in' ? ' aria-current="page"' : '' ?>>Sign in</a>
        <a class="btn-x flame" href="<?= url('register.php') ?>"<?= ($pageTitle ?? '') === 'Sign up' ? ' aria-current="page"' : '' ?>>Sign up</a>
      <?php endif; ?>
      <button class="nav-toggle" type="button" aria-controls="siteNav" aria-expanded="false">
        <svg width="20" height="20" viewBox="0 0 20 20" aria-hidden="true"><path d="M3 6h14M3 10h14M3 14h14" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
        <span class="visually-hidden">Sections</span>
      </button>
    </div>
  </div>
</header>
<main id="main" class="site-main" tabindex="-1">
