<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/auth.php';

require_login();
$user = current_user();
$role = (string)($user['role'] ?? '');
if (!in_array($role, ['admin', 'employee'], true)) {
    http_response_code(403);
    echo '403 Forbidden';
    exit;
}

$txId = (int)($_GET['tx_id'] ?? 0);
if ($txId <= 0) {
    http_response_code(400);
    echo 'Bad Request';
    exit;
}

$stmt = db()->prepare('SELECT ktp_photo_path, employee_id FROM transactions WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $txId);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

$rel = is_array($row) ? (string)($row['ktp_photo_path'] ?? '') : '';
if ($role === 'employee') {
    $ownerId = (int)($row['employee_id'] ?? 0);
    $userId = (int)($user['id'] ?? 0);
    if ($userId <= 0 || $ownerId !== $userId) {
        http_response_code(403);
        echo '403 Forbidden';
        exit;
    }
}
if ($rel === '') {
    http_response_code(404);
    echo 'Not Found';
    exit;
}

$rel = str_replace('\\', '/', $rel);
if (substr($rel, 0, 8) !== 'storage/') {
    http_response_code(400);
    echo 'Bad Request';
    exit;
}

$storageReal = realpath(STORAGE_BASE);
if (!is_string($storageReal) || $storageReal === '') {
    http_response_code(500);
    echo 'Storage not configured';
    exit;
}

$abs = realpath(__DIR__ . '/../' . $rel);
if (!is_string($abs) || $abs === '' || !file_exists($abs)) {
    http_response_code(404);
    echo 'Not Found';
    exit;
}

if (strpos($abs, $storageReal) !== 0) {
    http_response_code(403);
    echo 'Forbidden';
    exit;
}

$finfo = function_exists('finfo_open') ? finfo_open(FILEINFO_MIME_TYPE) : false;
$mime = 'application/octet-stream';
if ($finfo) {
    $detected = finfo_file($finfo, $abs);
    if (is_string($detected) && $detected !== '') {
        $mime = $detected;
    }
    finfo_close($finfo);
}

header('Content-Type: ' . $mime);
header('Content-Disposition: inline; filename="ktp_tx_' . $txId . '"');
header('X-Content-Type-Options: nosniff');
readfile($abs);
exit;
