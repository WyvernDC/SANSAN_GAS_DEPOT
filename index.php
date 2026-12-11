<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/ui.php';

if (current_user()) {
    redirect('modules/dashboard.php');
}

$products = [];
$loadError = false;
try {
    $products = db()->query("SELECT product_id, sku, product_name, size_kg, product_type, unit_price, stock_qty, reorder_level, image_path
        FROM products WHERE is_active = 1 AND product_type IN ('refill', 'new_tank')
        ORDER BY FIELD(product_type, 'refill', 'new_tank'), size_kg DESC, product_name")->fetchAll();
} catch (Throwable $e) {
    app_log('error', 'Landing product load failed', ['type' => get_class($e)]);
    $loadError = true;
}

$counts = ['refill' => 0, 'new_tank' => 0];
$sizes = [];
foreach ($products as $p) {
    $counts[$p['product_type']]++;
    $sizes[(string)(float)$p['size_kg']] = (float)$p['size_kg'];
}
ksort($sizes, SORT_NUMERIC);
$sizeList = implode(', ', array_map(fn($kg) => size_label($kg), $sizes));
$tel = preg_replace('/\D+/', '', landing_content()['hotline']);
$cylIcon = '<svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round" aria-hidden="true"><path d="M9 2h6v3H9zM7 7a5 5 0 0 1 10 0v12a2 2 0 0 1-2 2H9a2 2 0 0 1-2-2Z"/><path d="M7 13h10"/></svg>';

$pageTitle = '';
$pageKind = 'landing';
require __DIR__ . '/includes/public_header.php';
?>

<section class="hero" aria-labelledby="heroTitle">
  <div class="hero-copy">
    <p class="dateline">Prices for <?= escape(date('l, F j')) ?></p>
    <h1 id="heroTitle">LPG for every kitchen in Davao City.</h1>
    <p class="lede"><?= escape($landing['intro']) ?></p>
    <div class="hero-actions">
      <a class="btn-x ink" href="#prices">See today's prices</a>
      <a class="btn-x line" href="tel:<?= escape($tel) ?>">Call <?= escape($landing['hotline']) ?></a>
    </div>
  </div>

  <aside class="now-card <?= $status['open'] ? 'is-open' : 'is-closed' ?>" aria-labelledby="nowState" data-open-hour="<?= (int)$status['open_hour'] ?>" data-close-hour="<?= (int)$status['close_hour'] ?>">
    <p class="now-label">Right now at the depot</p>
    <p class="now-state" id="nowState"><span class="dot" aria-hidden="true"></span><span data-now-state><?= $status['open'] ? 'Open now' : 'Closed now' ?></span></p>
    <p class="now-sub" data-now-sub><?= escape($status['sub']) ?></p>
    <div class="now-clock">
      <span class="now-time" data-clock><?= escape(date('g:i a')) ?></span>
      <span class="now-date"><span data-clock-date><?= escape(date('l, F j')) ?></span>, Philippine time</span>
    </div>
    <dl class="now-facts">
      <div><dt>Hours</dt><dd><?= escape($landing['hours']) ?></dd></div>
      <div><dt>Address</dt><dd><?= escape($landing['address']) ?></dd></div>
    </dl>
  </aside>
</section>

<section id="prices" class="section" aria-labelledby="pricesTitle">
  <div class="section-head">
    <h2 id="pricesTitle">Today's prices</h2>
    <?php if ($products && $counts['refill'] && $counts['new_tank']): ?>
      <div class="tabs" role="group" aria-label="Show products">
        <button type="button" class="tab is-active" data-filter="all" aria-pressed="true">All <span><?= count($products) ?></span></button>
        <button type="button" class="tab" data-filter="refill" aria-pressed="false">Refills <span><?= $counts['refill'] ?></span></button>
        <button type="button" class="tab" data-filter="new_tank" aria-pressed="false">New tanks <span><?= $counts['new_tank'] ?></span></button>
      </div>
    <?php endif; ?>
  </div>

  <?php if ($loadError): ?>
    <p class="notice">Prices can't be loaded right now. Call <a href="tel:<?= escape($tel) ?>"><?= escape($landing['hotline']) ?></a> for today's prices.</p>
  <?php elseif (!$products): ?>
    <p class="notice">No products are listed yet. Call <a href="tel:<?= escape($tel) ?>"><?= escape($landing['hotline']) ?></a> to ask what's in stock.</p>
  <?php else: ?>
    <ul class="product-grid" aria-live="polite">
      <?php foreach ($products as $p):
          $photo = product_photo($p['image_path']);
          [$stockClass, $stockText] = stock_phrase((int)$p['stock_qty'], (int)$p['reorder_level']); ?>
        <li class="product" id="product-<?= (int)$p['product_id'] ?>" data-type="<?= escape($p['product_type']) ?>">
          <div class="product-photo"><?= $photo ? '<img src="' . escape($photo) . '" alt="" loading="lazy" decoding="async">' : $cylIcon ?></div>
          <h3><?= escape($p['product_name']) ?></h3>
          <p class="product-meta"><?= escape(product_type_label($p['product_type'])) ?>, <?= escape(size_label((float)$p['size_kg'])) ?></p>
          <p class="product-price"><?= money($p['unit_price']) ?></p>
          <p class="product-stock stock-<?= $stockClass ?>"><?= escape($stockText) ?></p>
        </li>
      <?php endforeach; ?>
    </ul>
    <div class="order-note">
      <p>Want to order ahead? Members can record orders, keep receipts and see what they've spent.</p>
      <a class="btn-x line" href="<?= url('register.php') ?>">Create a member account</a>
    </div>
  <?php endif; ?>
</section>

<section id="about" class="section section-tint" aria-labelledby="aboutTitle">
  <div class="two-col">
    <h2 id="aboutTitle">About San-San</h2>
    <div class="prose">
      <p class="lead-line">An LPG depot in Langub that keeps Davao households, carinderias and bakeshops cooking.</p>
      <p>We sell LPG only: refills and new tanks, posted at today's price every morning. Every refill is weighed, and every tank is checked before it leaves the counter.</p>
    </div>
  </div>
</section>

<section id="depot" class="section" aria-labelledby="depotTitle">
  <div class="two-col">
    <div>
      <h2 id="depotTitle">The depot</h2>
      <p class="status <?= $status['open'] ? 'is-open' : 'is-closed' ?> depot-status" data-status><span class="dot" aria-hidden="true"></span><span class="status-text"><?= escape($status['label']) ?></span></p>
      <p class="address"><?= escape($landing['address']) ?></p>
    </div>
    <div class="depot-grid">
      <table class="hours">
        <caption class="visually-hidden">Opening hours</caption>
        <tbody>
          <?php foreach ($status['week'] as $d): ?>
            <tr<?= $d['today'] ? ' class="is-today"' : '' ?>><th scope="row"><?= escape($d['day']) ?><?= $d['today'] ? ' <span>today</span>' : '' ?></th><td><?= escape($d['hours']) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <dl class="services">
        <div><dt>Refill</dt><dd>Bring your empty cylinder<?= $sizeList !== '' ? ': ' . escape($sizeList) : '' ?>.</dd></div>
        <div><dt>New tanks</dt><dd>Filled and sealed. The 2.7 kg sets come with a burner.</dd></div>
        <div><dt>Reseller accounts</dt><dd>For carinderias, bakeshops and sari-sari stores. Ask at the counter.</dd></div>
      </dl>
    </div>
  </div>
</section>

<section id="safety" class="section section-ink" aria-labelledby="safetyTitle">
  <h2 id="safetyTitle">If you smell gas</h2>
  <ol class="steps">
    <li><strong>Turn off the regulator.</strong> Close the valve on top of the tank.</li>
    <li><strong>Open doors and windows.</strong> Don't switch anything on or off, and keep flames away.</li>
    <li><strong>Find the leak.</strong> Brush soapy water on the hose and valve. Bubbles show where gas escapes.</li>
    <li><strong>Call us.</strong> Ring <a href="tel:<?= escape($tel) ?>"><?= escape($landing['hotline']) ?></a> and don't use the tank until it's checked.</li>
  </ol>
</section>

<section id="questions" class="section" aria-labelledby="questionsTitle">
  <div class="two-col">
    <h2 id="questionsTitle">Questions</h2>
    <div class="faq">
      <details>
        <summary>Which tank size do I need?</summary>
        <p>An 11 kg tank lasts a family of four about a month of daily cooking. The 7 kg tank suits smaller households, and the 2.7 kg tank with burner is good for one-burner cooking or small stalls.</p>
      </details>
      <details>
        <summary>How can I pay?</summary>
        <p>Cash or GCash at the counter. Regular customers can arrange to pay later. Ask at the counter to set it up.</p>
      </details>
      <details>
        <summary>How do I know a tank is safe?</summary>
        <p>Check that the valve seal is intact, the body has no deep dents or rust, and the collar isn't cracked. If anything looks wrong, bring it back and we'll replace it.</p>
      </details>
      <details>
        <summary>What does a member account do?</summary>
        <p>You can see your orders and receipts, your spending, and the activity on your account.</p>
      </details>
    </div>
  </div>
</section>

<section id="contact" class="section section-tint" aria-labelledby="contactTitle">
  <h2 id="contactTitle">Contact support</h2>
  <div class="contact-grid">
    <div><h3>Call or text</h3><p><a href="tel:<?= escape($tel) ?>"><?= escape($landing['hotline']) ?></a></p></div>
    <?php if ($landing['email'] !== ''): ?>
      <div><h3>Email</h3><p><a href="mailto:<?= escape($landing['email']) ?>"><?= escape($landing['email']) ?></a></p></div>
    <?php endif; ?>
    <div><h3>Visit</h3><p><?= escape($landing['address']) ?><br><?= escape($landing['hours']) ?></p></div>
  </div>
  <footer class="site-footer">
    <span>&copy; <?= date('Y') ?> San-San Gas Depot, Davao City</span>
    <span><a href="<?= url('login.php') ?>">Sign in</a> <a href="<?= url('register.php') ?>">Sign up</a></span>
  </footer>
</section>

<?php require __DIR__ . '/includes/public_footer.php'; ?>
