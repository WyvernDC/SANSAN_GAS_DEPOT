<?php
declare(strict_types=1);
session_start();
$message = '';
$error = '';
$complete = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $host = trim($_POST['db_host'] ?? '127.0.0.1');
    $name = trim($_POST['db_name'] ?? 'sansan_gas_depot');
    $user = trim($_POST['db_user'] ?? 'root');
    $pass = (string)($_POST['db_pass'] ?? '');
    $business = trim($_POST['business_name'] ?? 'SANSAN GAS DEPOT');
    $currency = trim($_POST['currency_symbol'] ?? '₱');
    if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) {
        $error = 'Database name may contain only letters, numbers, and underscores.';
    } else {
        try {
            $server = new PDO('mysql:host=' . $host . ';charset=utf8mb4', $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            $server->exec('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '', $name) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci');
            $server->exec('USE `' . str_replace('`', '', $name) . '`');
            $table = $server->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = " . $server->quote($name) . " AND table_name = 'users'")->fetchColumn();
            if ((int)$table === 0) {
                $sql = file_get_contents(__DIR__ . '/database/schema.sql');
                $sql = preg_replace('/^\s*DROP DATABASE IF EXISTS\s+[^;]+;\s*/mi', '', $sql);
                $sql = preg_replace('/^CREATE DATABASE[^;]+;\s*/mi', '', $sql);
                $sql = preg_replace('/^USE\s+[^;]+;\s*/mi', '', $sql);
                $sql = str_replace("DELIMITER $$", '', $sql);
                $sql = str_replace("DELIMITER ;", '', $sql);
                $parts = explode('$$', $sql);
                foreach (array_filter(array_map('trim', explode(';', $parts[0]))) as $statement) {
                    if ($statement !== '') $server->exec($statement);
                }
                for ($i = 1; $i < count($parts); $i++) {
                    $chunk = trim($parts[$i]);
                    if ($chunk !== '') $server->exec($chunk);
                }
                $seed = file_get_contents(__DIR__ . '/database/seed.sql');
                $seed = preg_replace('/^USE\s+[^;]+;\s*/mi', '', $seed);
                foreach (array_filter(array_map('trim', explode(';', $seed))) as $statement) {
                    if ($statement !== '') $server->exec($statement);
                }
            }
            $pdo = new PDO('mysql:host=' . $host . ';dbname=' . $name . ';charset=utf8mb4', $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);
            $hashOwner = password_hash('Sansan@123', PASSWORD_DEFAULT);
            $hashCustomer = password_hash('Sansan@123', PASSWORD_DEFAULT);
            $update = $pdo->prepare('UPDATE users SET password_hash = ? WHERE username = ?');
            $update->execute([$hashOwner, 'owner']);
            $update->execute([$hashCustomer, 'customer']);

            $config = "<?php\ndeclare(strict_types=1);\n\nreturn [\n"
                . "    'db_host' => " . var_export($host, true) . ",\n"
                . "    'db_name' => " . var_export($name, true) . ",\n"
                . "    'db_user' => " . var_export($user, true) . ",\n"
                . "    'db_pass' => " . var_export($pass, true) . ",\n"
                . "    'business_name' => " . var_export($business, true) . ",\n"
                . "    'timezone' => 'Asia/Manila',\n"
                . "    'currency_symbol' => " . var_export($currency, true) . ",\n"
                . "];\n";
            if (!is_dir(__DIR__ . '/config')) mkdir(__DIR__ . '/config', 0775, true);
            file_put_contents(__DIR__ . '/config/config.php', $config);
            $complete = true;
            $message = 'Installation complete. Log in with owner or customer / Sansan@123.';
        } catch (Throwable $e) {
            $error = 'Installation could not be completed. Check database credentials and permissions.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Install SANSAN GAS DEPOT</title>
<link href="assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet"></head>
<body class="bg-light">
<div class="container py-5" style="max-width:620px">
  <div class="card shadow"><div class="card-body p-4">
    <h3>Install SANSAN GAS DEPOT</h3>
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($complete): ?>
      <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
      <p>Delete <code>install.php</code> before normal use.</p>
      <a class="btn btn-primary" href="login.php">Go to Login</a>
    <?php else: ?>
      <form method="post" class="row g-3">
        <div class="col-md-6"><label class="form-label">Database Host</label><input class="form-control" name="db_host" value="127.0.0.1" required></div>
        <div class="col-md-6"><label class="form-label">Database Name</label><input class="form-control" name="db_name" value="sansan_gas_depot" pattern="[A-Za-z0-9_]+" required></div>
        <div class="col-md-6"><label class="form-label">Database User</label><input class="form-control" name="db_user" value="root" required></div>
        <div class="col-md-6"><label class="form-label">Database Password</label><input class="form-control" type="password" name="db_pass"></div>
        <div class="col-md-8"><label class="form-label">Business Name</label><input class="form-control" name="business_name" value="SANSAN GAS DEPOT" required></div>
        <div class="col-md-4"><label class="form-label">Currency</label><input class="form-control" name="currency_symbol" value="₱" required></div>
        <div class="col-12"><button class="btn btn-primary">Install</button></div>
      </form>
    <?php endif; ?>
  </div></div>
</div>
</body></html>
