<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/auth.php';

header('Location: /pegi/user/transactions.php');
exit;
__halt_compiler();

require_login();
$user = current_user();
$role = (string)($user['role'] ?? '');
if (!in_array($role, ['employee', 'admin'], true)) {
    http_response_code(403);
    echo '403 Forbidden';
    exit;
}

$start = trim((string)($_GET['start'] ?? ''));
$end = trim((string)($_GET['end'] ?? ''));
$q = trim((string)($_GET['q'] ?? ''));

$startDate = null;
$endDate = null;
if ($start !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) {
    $startDate = $start;
}
if ($end !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) {
    $endDate = $end;
}

$where = 't.ktp_photo_path IS NOT NULL AND t.ktp_photo_path <> \'\'';
$types = '';
$params = [];

if ($startDate) {
    $where .= ' AND t.transaction_date >= ?';
    $types .= 's';
    $params[] = $startDate;
}
if ($endDate) {
    $where .= ' AND t.transaction_date <= ?';
    $types .= 's';
    $params[] = $endDate;
}
if ($q !== '') {
    $where .= ' AND (t.customer_name LIKE ? OR m.plate_number LIKE ? OR m.model LIKE ? OR t.customer_nik LIKE ?)';
    $types .= 'ssss';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql = "SELECT t.id, t.transaction_date, t.customer_name, t.customer_phone, t.customer_nik, t.ktp_photo_path, t.source,
               m.plate_number, m.model,
               u.name AS employee_name
        FROM transactions t
        JOIN motors m ON m.id = t.motor_id
        LEFT JOIN users u ON u.id = t.employee_id
        WHERE $where
        ORDER BY t.transaction_date DESC, t.id DESC
        LIMIT 200";
$stmt = db()->prepare($sql);
stmt_bind($stmt, $types, $params);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/../layout/header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-3">
    <h1 class="h4 mb-0">Foto KTP Pelanggan</h1>
    <a class="btn btn-outline-secondary btn-sm" href="/pegi/user/transactions.php">Ke Transaksi</a>
</div>

<div class="bg-white border rounded-3 p-3 mb-3">
    <form class="row g-2 align-items-end" method="get">
        <div class="col-md-3">
            <label class="form-label">Dari</label>
            <input class="form-control" type="date" name="start" value="<?= htmlspecialchars((string)$startDate) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label">Sampai</label>
            <input class="form-control" type="date" name="end" value="<?= htmlspecialchars((string)$endDate) ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label">Cari (Nama/Plat/Model/NIK)</label>
            <input class="form-control" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="contoh: Andi / B 1234 / Vario / 317...">
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button class="btn btn-outline-dark w-100" type="submit">Filter</button>
            <a class="btn btn-outline-secondary w-100" href="/pegi/user/ktp_photos.php">Reset</a>
        </div>
    </form>
</div>

<div class="bg-white border rounded-3 p-3">
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead>
                <tr>
                    <th>Foto</th>
                    <th>Tanggal</th>
                    <th>Pelanggan</th>
                    <th>NIK</th>
                    <th>Motor</th>
                    <th>Sumber</th>
                    <th>Petugas</th>
                    <th style="width: 110px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="8" class="text-muted">Belum ada foto KTP.</td></tr>
            <?php else: ?>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td style="width: 140px;">
                            <a href="/pegi/user/ktp_photo.php?tx_id=<?= (int)$r['id'] ?>" target="_blank" rel="noreferrer">
                                <img src="/pegi/user/ktp_photo.php?tx_id=<?= (int)$r['id'] ?>" alt="KTP" style="max-width: 120px; height: auto;" class="border rounded">
                            </a>
                        </td>
                        <td><?= htmlspecialchars(fmt_date_dmy((string)($r['transaction_date'] ?? ''))) ?></td>
                        <td>
                            <div><?= htmlspecialchars((string)$r['customer_name']) ?></div>
                            <div class="text-muted small"><?= htmlspecialchars((string)($r['customer_phone'] ?? '')) ?></div>
                        </td>
                        <td><?= htmlspecialchars((string)($r['customer_nik'] ?? '')) ?></td>
                        <td><?= htmlspecialchars((string)$r['plate_number'] . ' - ' . (string)$r['model']) ?></td>
                        <td><?= htmlspecialchars((string)($r['source'] ?? 'web')) ?></td>
                        <td><?= htmlspecialchars((string)($r['employee_name'] ?? '-')) ?></td>
                        <td>
                            <a class="btn btn-sm btn-outline-dark" href="/pegi/user/transaction_detail.php?id=<?= (int)$r['id'] ?>">Detail</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
