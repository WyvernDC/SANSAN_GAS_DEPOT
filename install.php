<?php
/**
 * One-time installer. It locks itself once config/config.php exists, so it can't be
 * re-run to overwrite settings. To reinstall, delete config/config.php first.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/ui.php';

session_start();
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');

$configFile = __DIR__ . '/config/config.php';
$locked = is_file($configFile);
$error = '';
$complete = false;
$values = [
    'db_host' => '127.0.0.1',
    'db_name' => 'sansan_gas_depot',
    'db_user' => 'root',
    'business_name' => 'SAN-SAN GAS DEPOT',
    'currency_symbol' => '₱',
];
if (empty($_SESSION['install_csrf'])) {
    $_SESSION['install_csrf'] = bin2hex(random_bytes(32));
}

/** Run a .sql file statement by statement, skipping DROP/CREATE DATABASE and USE lines. */
function install_run_sql(PDO $pdo, string $file): void {
    $sql = (string)file_get_contents($file);
    $sql = preg_replace('/^\xEF\xBB\xBF/', '', $sql); // byte-order mark
    // Read line by line, honouring DELIMITER changes so routine bodies with ; stay whole.
    $delimiter = ';';
    $buffer = '';
    foreach (preg_split('/\r?\n/', $sql) as $line) {
        $trimmed = trim($line);
        if (preg_match('/^DELIMITER\s+(\S+)$/i', $trimmed, $m)) {
            $delimiter = $m[1];
            continue;
        }
        if ($buffer === '' && ($trimmed === '' || str_starts_with($trimmed, '--'))) {
            continue; // blank and comment lines between statements
        }
        $buffer .= $line . "\n";
        if (!str_ends_with(rtrim($line), $delimiter)) {
            continue;
        }
        $statement = trim(substr(rtrim($buffer), 0, -strlen($delimiter)));
        $buffer = '';
        // The installer picks the database itself, so skip the files' own DROP/CREATE DATABASE and USE.
        if ($statement === '' || preg_match('/^(DROP\s+DATABASE|CREATE\s+DATABASE|USE)\b/i', $statement)) {
            continue;
        }
        $pdo->exec($statement);
    }
}

if ($locked) {
    http_response_code(403);
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $key => $default) {
        $values[$key] = trim((string)($_POST[$key] ?? $default));
    }
    $pass = (string)($_POST['db_pass'] ?? '');
    if (!hash_equals($_SESSION['install_csrf'], (string)($_POST['csrf'] ?? ''))) {
        $error = 'The form expired. Reload the page and try again.';
    } elseif (!preg_match('/^[A-Za-z0-9_]+$/', $values['db_name'])) {
        $error = 'The database name can only use letters, numbers and underscores.';
    } elseif ($values['db_host'] === '' || $values['db_user'] === '' || $values['business_name'] === '' || $values['currency_symbol'] === '') {
        $error = 'Fill in every field except the database password.';
    } else {
        try {
            $server = new PDO('mysql:host=' . $values['db_host'] . ';charset=utf8mb4', $values['db_user'], $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            $db = $values['db_name'];
            $server->exec('CREATE DATABASE IF NOT EXISTS `' . $db . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci');
            $server->exec('USE `' . $db . '`');
            $hasUsers = (int)$server->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = " . $server->quote($db) . " AND table_name = 'users'")->fetchColumn();
            if ($hasUsers === 0) {
                // New database: tables, routines, then the starter data (its accounts use the README's default password).
                install_run_sql($server, __DIR__ . '/database/schema.sql');
                install_run_sql($server, __DIR__ . '/database/seed.sql');
            }
            // Existing databases keep their data and passwords; only missing tables are added.
            install_run_sql($server, __DIR__ . '/database/activity_logs.sql');
            install_run_sql($server, __DIR__ . '/database/upgrade.sql');

            $config = "<?php\ndeclare(strict_types=1);\n\nreturn [\n"
                . "    'db_host' => " . var_export($values['db_host'], true) . ",\n"
                . "    'db_name' => " . var_export($db, true) . ",\n"
                . "    'db_user' => " . var_export($values['db_user'], true) . ",\n"
                . "    'db_pass' => " . var_export($pass, true) . ",\n"
                . "    'business_name' => " . var_export($values['business_name'], true) . ",\n"
                . "    'timezone' => 'Asia/Manila',\n"
                . "    'currency_symbol' => " . var_export($values['currency_symbol'], true) . ",\n"
                . "    'open_hour' => 7,\n"
                . "    'close_hour' => 19,\n"
                . "];\n";
            if (!is_dir(__DIR__ . '/config') && !mkdir(__DIR__ . '/config', 0775, true)) {
                throw new RuntimeException('config folder');
            }
            // 'x' mode fails if the file appeared meanwhile, so two installs can't race.
            $handle = @fopen($configFile, 'x');
            if ($handle === false) {
                throw new RuntimeException('config write');
            }
            fwrite($handle, $config);
            fclose($handle);
            unset($_SESSION['install_csrf']);
            $complete = true;
            $locked = true;
        } catch (PDOException $e) {
            $error = 'The database refused the connection or a setup step. Check the host, user and password, and that MySQL is running in XAMPP.';
        } catch (Throwable $e) {
            $error = 'Settings couldn\'t be saved to config/config.php. Check that the config folder can be written to.';
        }
    }
}

$pageTitle = $complete ? 'Installed' : ($locked ? 'Already installed' : 'Install');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title><?= escape($pageTitle) ?> | San-San Gas Depot</title>
  <?= font_links() ?>
  <link href="<?= asset('assets/css/tokens.css') ?>" rel="stylesheet">
  <link href="<?= asset('assets/css/site.css') ?>" rel="stylesheet">
</head>
<body class="site site-auth">
<header class="site-header">
  <div class="bar">
    <a class="logo" href="<?= url('index.php') ?>"><?= flame_mark() ?><span class="wordmark">San-San<br>Gas Depot</span></a>
  </div>
</header>
<main class="auth-main">
  <div class="auth-panel" style="width:min(480px,100%)">
    <?php if ($complete): ?>
      <h1>Installed</h1>
      <p class="sub">Settings are saved and the database is ready. This installer is now locked.</p>
      <p class="sub">The starter accounts and their default password are listed in the README. Change those passwords after you sign in.</p>
      <a class="btn-x flame" href="<?= url('login.php') ?>">Go to sign in</a>
    <?php elseif ($locked): ?>
      <h1>Already installed</h1>
      <p class="sub">This depot is already set up, so the installer is locked to protect your settings and data.</p>
      <p class="sub">To reinstall, delete <code>config/config.php</code> first, then open this page again.</p>
      <a class="btn-x flame" href="<?= url('login.php') ?>">Go to sign in</a>
    <?php else: ?>
      <h1>Install</h1>
      <p class="sub">Connect to MySQL and name the depot. An existing database keeps its data.</p>
      <?php if ($error): ?><div class="form-error" role="alert"><?= escape($error) ?></div><?php endif; ?>
      <form method="post" novalidate>
        <input type="hidden" name="csrf" value="<?= escape($_SESSION['install_csrf']) ?>">
        <div class="field"><label for="db_host">Database host</label><input id="db_host" name="db_host" value="<?= escape($values['db_host']) ?>" required></div>
        <div class="field"><label for="db_name">Database name</label><input id="db_name" name="db_name" value="<?= escape($values['db_name']) ?>" pattern="[A-Za-z0-9_]+" required><span class="hint">Letters, numbers and underscores.</span></div>
        <div class="field"><label for="db_user">Database user</label><input id="db_user" name="db_user" value="<?= escape($values['db_user']) ?>" autocomplete="off" required></div>
        <div class="field"><label for="db_pass">Database password</label><input id="db_pass" type="password" name="db_pass" autocomplete="off"><span class="hint">XAMPP's default root user has no password.</span></div>
        <div class="field"><label for="business_name">Business name</label><input id="business_name" name="business_name" value="<?= escape($values['business_name']) ?>" required></div>
        <div class="field"><label for="currency_symbol">Currency symbol</label><input id="currency_symbol" name="currency_symbol" value="<?= escape($values['currency_symbol']) ?>" maxlength="5" required></div>
        <button class="btn-x flame" type="submit">Install</button>
      </form>
    <?php endif; ?>
  </div>
</main>
</body>
</html>
