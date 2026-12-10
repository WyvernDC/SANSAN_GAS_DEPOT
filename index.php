<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
$user = current_user();
if (!$user) {
    header('Location: /sansan-gas-depot/modules/inventory/index.php');
} else {
    header('Location: /sansan-gas-depot/modules/dashboard.php');
}
exit;
