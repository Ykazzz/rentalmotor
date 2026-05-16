<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/csrf.php';

require_role('admin');

header('Location: /pegi/user/transactions.php');
exit;
__halt_compiler();

$user = current_user();
$errors = [];

$filterStart = trim((string)($_GET['start'] ?? ''));
$filterEnd = trim((string)($_GET['end'] ?? ''));

$startDate = null;
$endDate = null;
if ($filterStart !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filterStart)) {
    $startDate = $filterStart;
}
if ($filterEnd !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filterEnd)) {
    $endDate = $filterEnd;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Permintaan tidak valid.';
    } else {
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'create') {
            $transactionDate = trim((string)($_POST['transaction_date'] ?? ''));
            $motorId = (int)($_POST['motor_id'] ?? 0);
            $customerName = trim((string)($_POST['customer_name'] ?? ''));
            $customerPhone = trim((string)($_POST['customer_phone'] ?? ''));
            $rentDays = (int)($_POST['rent_days'] ?? 1);
            $dailyRate = (float)($_POST['daily_rate'] ?? 0);
            $notes = trim((string)($_POST['notes'] ?? ''));

            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $transactionDate)) {
                $errors[] = 'Tanggal transaksi tidak valid.';
            }
            if ($motorId <= 0) {
                $errors[] = 'Motor wajib dipilih.';
            }
            if ($customerName === '') {
                $errors[] = 'Nama pelanggan wajib diisi.';
            }
            if ($rentDays <= 0) {
                $errors[] = 'Durasi sewa harus lebih dari 0.';
            }
            if ($dailyRate < 0) {
                $errors[] = 'Tarif harian tidak valid.';
            }

            if (!$errors) {
                $totalAmount = $dailyRate * $rentDays;
                db()->begin_transaction();
                try {
                    $employeeId = (int)($user['id'] ?? 0);
                    $stmt = db()->prepare('INSERT INTO transactions (transaction_date, motor_id, employee_id, customer_name, customer_phone, rent_days, daily_rate, total_amount, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
                    $stmt->bind_param('siissidds', $transactionDate, $motorId, $employeeId, $customerName, $customerPhone, $rentDays, $dailyRate, $totalAmount, $notes);
                    $stmt->execute();

                    $stmt2 = db()->prepare("UPDATE motors SET status = 'rented' WHERE id = ?");
                    $stmt2->bind_param('i', $motorId);
                    $stmt2->execute();

                    db()->commit();
                    header('Location: /pegi/admin/transactions.php');
                    exit;
                } catch (Throwable $e) {
                    db()->rollback();
                    $errors[] = 'Gagal menyimpan transaksi.';
                }
            }
        }
    }
}

$motors = db()->query('SELECT id, plate_number, model, daily_rate, status FROM motors ORDER BY plate_number ASC')->fetch_all(MYSQLI_ASSOC);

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

$sqlList = "SELECT t.id, t.transaction_date, t.customer_name, t.customer_phone, t.rent_days, t.daily_rate, t.total_amount, t.notes,
                   m.plate_number, m.model,
                   u.name AS employee_name
            FROM transactions t
            JOIN motors m ON m.id = t.motor_id
            LEFT JOIN users u ON u.id = t.employee_id
            WHERE $where
            ORDER BY t.transaction_date DESC, t.id DESC
            LIMIT 200";
$stmt = db()->prepare($sqlList);
stmt_bind($stmt, $types, $params);
$stmt->execute();
$transactions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$sqlTotal = "SELECT COALESCE(SUM(t.total_amount), 0) AS total_income FROM transactions t WHERE $where";
$stmt2 = db()->prepare($sqlTotal);
stmt_bind($stmt2, $types, $params);
$stmt2->execute();
$total = $stmt2->get_result()->fetch_assoc() ?: ['total_income' => 0];

require_once __DIR__ . '/../layout/header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-3">
    <h1 class="h4 mb-0">Transaksi</h1>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $err): ?>
                <li><?= htmlspecialchars($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="bg-white border rounded-3 p-3">
            <h2 class="h6 mb-3">Input Transaksi Sewa Motor</h2>
            <form method="post" class="vstack gap-2">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                <input type="hidden" name="action" value="create">

                <div>
                    <label class="form-label">Tanggal</label>
                    <input class="form-control" type="date" name="transaction_date" value="<?= htmlspecialchars(date('Y-m-d')) ?>" required>
                </div>

                <div>
                    <label class="form-label">Motor</label>
                    <select class="form-select" name="motor_id" required>
                        <option value="">Pilih motor...</option>
                        <?php foreach ($motors as $m): ?>
                            <option value="<?= (int)$m['id'] ?>">
                                <?php
                                    $statusRaw = (string)($m['status'] ?? '');
                                    $statusLabel = $statusRaw === 'available' ? 'Tersedia' : ($statusRaw === 'rented' ? 'Tersewa' : $statusRaw);
                                ?>
                                <?= htmlspecialchars($m['plate_number'] . ' - ' . $m['model'] . ' (' . $statusLabel . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label">Nama Pelanggan</label>
                        <input class="form-control" name="customer_name" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">No. HP</label>
                        <input class="form-control" name="customer_phone">
                    </div>
                </div>

                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label">Durasi (hari)</label>
                        <input class="form-control" type="number" min="1" name="rent_days" value="1" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Tarif / Hari</label>
                        <input class="form-control" type="number" step="0.01" min="0" name="daily_rate" value="0" required>
                    </div>
                </div>

                <div>
                    <label class="form-label">Catatan (opsional)</label>
                    <input class="form-control" name="notes">
                </div>

                <button class="btn btn-primary" type="submit">Simpan</button>
                <div class="form-text">Total otomatis dihitung: durasi × tarif.</div>
            </form>
        </div>
    </div>

    <div class="col-lg-7">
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
                    <a class="btn btn-outline-secondary w-100" href="/pegi/admin/transactions.php">Reset</a>
                </div>
            </form>
            <div class="mt-3">
                <div class="text-muted">Total Pemasukan (filter)</div>
                <div class="h4 mb-0">Rp <?= number_format((float)($total['total_income'] ?? 0), 0, ',', '.') ?></div>
            </div>
        </div>

        <div class="bg-white border rounded-3 p-3">
            <h2 class="h6 mb-3">Daftar Transaksi</h2>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Motor</th>
                            <th>Pelanggan</th>
                            <th>Hari</th>
                            <th>Total</th>
                            <th>Karyawan</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$transactions): ?>
                        <tr><td colspan="6" class="text-muted">Belum ada transaksi.</td></tr>
                    <?php else: ?>
                        <?php foreach ($transactions as $t): ?>
                            <tr>
                                <td><?= htmlspecialchars(fmt_date_dmy((string)($t['transaction_date'] ?? ''))) ?></td>
                                <td><?= htmlspecialchars($t['plate_number'] . ' - ' . $t['model']) ?></td>
                                <td>
                                    <div><?= htmlspecialchars($t['customer_name']) ?></div>
                                    <div class="text-muted small"><?= htmlspecialchars((string)($t['customer_phone'] ?? '')) ?></div>
                                </td>
                                <td><?= number_format((int)$t['rent_days']) ?></td>
                                <td>Rp <?= number_format((float)$t['total_amount'], 0, ',', '.') ?></td>
                                <td><?= htmlspecialchars($t['employee_name'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
