<?php
declare(strict_types=1);

require_once __DIR__ . '/lib/auth.php';

$user = current_user();
if ($user && ($user['role'] ?? '') === 'admin') {
    header('Location: /pegi/admin/dashboard.php');
    exit;
}
if ($user && ($user['role'] ?? '') === 'employee') {
    header('Location: /pegi/user/rentals.php');
    exit;
}

header('Location: /pegi/login.php');
exit;
?>
