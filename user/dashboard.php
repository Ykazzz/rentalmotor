<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/auth.php';

require_role('employee');

header('Location: /pegi/user/rentals.php');
exit;
__halt_compiler();

$start = trim((string)($_GET['start'] ?? ''));
$end = trim((string)($_GET['end'] ?? ''));

$startDate = null;
$endDate = null;
if ($start !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) {
    $startDate = $start;
}
if ($end !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) {
    $endDate = $end;
}

$where = '1=1';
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

$sqlSummary = "SELECT COUNT(*) AS tx_count, COALESCE(SUM(t.total_amount), 0) AS total_income FROM transactions t WHERE $where";
$stmt = db()->prepare($sqlSummary);
stmt_bind($stmt, $types, $params);
$stmt->execute();
$summary = $stmt->get_result()->fetch_assoc() ?: ['tx_count' => 0, 'total_income' => 0];

$sqlRecent = "SELECT t.transaction_date, t.customer_name, t.rent_days, t.total_amount,
                     m.plate_number, m.model
              FROM transactions t
              JOIN motors m ON m.id = t.motor_id
              WHERE $where
              ORDER BY t.transaction_date DESC, t.id DESC
              LIMIT 20";
$stmt2 = db()->prepare($sqlRecent);
stmt_bind($stmt2, $types, $params);
$stmt2->execute();
$rows = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/../layout/header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-3">
    <h1 class="h4 mb-0">Dashboard Karyawan</h1>
</div>

<div class="d-flex gap-2 mb-3">
    <a class="btn btn-outline-primary" href="/pegi/user/transactions.php">Transaksi</a>
    <a class="btn btn-outline-dark" href="/pegi/user/rentals.php">Monitoring Masa Sewa</a>
    <a class="btn btn-outline-primary" href="/pegi/user/motors.php">Lihat Data Motor</a>
</div>

<div class="bg-white border rounded-3 p-3 mb-3">
    <form class="row g-2 align-items-end" method="get">
        <div class="col-md-4">
            <label class="form-label">Dari</label>
            <input class="form-control" type="date" name="start" value="<?= htmlspecialchars((string)$startDate) ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label">Sampai</label>
            <input class="form-control" type="date" name="end" value="<?= htmlspecialchars((string)$endDate) ?>">
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button class="btn btn-outline-dark w-100" type="submit">Filter</button>
            <a class="btn btn-outline-secondary w-100" href="/pegi/user/dashboard.php">Reset</a>
        </div>
    </form>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <div class="bg-white border rounded-3 p-3">
            <div class="text-muted">Jumlah Transaksi</div>
            <div class="h3 mb-0"><?= number_format((int)($summary['tx_count'] ?? 0)) ?></div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="bg-white border rounded-3 p-3">
            <div class="text-muted">Total Pemasukan</div>
            <div class="h3 mb-0">Rp <?= number_format((float)($summary['total_income'] ?? 0), 0, ',', '.') ?></div>
        </div>
    </div>
</div>

<div class="bg-white border rounded-3 p-3">
    <h2 class="h6 mb-3">Transaksi Terbaru</h2>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Motor</th>
                    <th>Pelanggan</th>
                    <th>Hari</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="5" class="text-muted">Belum ada transaksi.</td></tr>
            <?php else: ?>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><?= htmlspecialchars(fmt_date_dmy((string)($r['transaction_date'] ?? ''))) ?></td>
                        <td><?= htmlspecialchars($r['plate_number'] . ' - ' . $r['model']) ?></td>
                        <td><?= htmlspecialchars($r['customer_name']) ?></td>
                        <td><?= number_format((int)$r['rent_days']) ?></td>
                        <td>Rp <?= number_format((float)$r['total_amount'], 0, ',', '.') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
