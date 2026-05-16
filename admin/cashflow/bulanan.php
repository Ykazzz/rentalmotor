<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/auth.php';

require_role('admin');
db_ensure_cashflow_schema();

$isPrint = (string)($_GET['print'] ?? '') === '1';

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

$q = ['tab' => 'bulanan'];
if ($startDate) $q['start'] = $startDate;
if ($endDate) $q['end'] = $endDate;
if ($isPrint) $q['print'] = '1';
header('Location: /pegi/admin/cashflow/harian.php?' . http_build_query($q));
exit;
__halt_compiler();

$where = '1=1';
$types = '';
$params = [];
if ($startDate) {
    $where .= ' AND flow_date >= ?';
    $types .= 's';
    $params[] = $startDate;
}
if ($endDate) {
    $where .= ' AND flow_date <= ?';
    $types .= 's';
    $params[] = $endDate;
}

$sqlSummary = "SELECT
                    COALESCE(SUM(CASE WHEN flow_type = 'income' THEN amount ELSE 0 END), 0) AS total_income,
                    COALESCE(SUM(CASE WHEN flow_type = 'expense' THEN amount ELSE 0 END), 0) AS total_expense
              FROM cashflow
              WHERE $where";
$stmt = db()->prepare($sqlSummary);
stmt_bind($stmt, $types, $params);
$stmt->execute();
$summary = $stmt->get_result()->fetch_assoc() ?: ['total_income' => 0, 'total_expense' => 0];

$sqlRows = "SELECT
                YEAR(flow_date) AS y,
                MONTH(flow_date) AS m,
                COALESCE(SUM(CASE WHEN flow_type = 'income' THEN amount ELSE 0 END), 0) AS total_income,
                COALESCE(SUM(CASE WHEN flow_type = 'expense' THEN amount ELSE 0 END), 0) AS total_expense
            FROM cashflow
            WHERE $where
            GROUP BY YEAR(flow_date), MONTH(flow_date)
            ORDER BY y DESC, m DESC
            LIMIT 240";
$stmt2 = db()->prepare($sqlRows);
stmt_bind($stmt2, $types, $params);
$stmt2->execute();
$rows = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);

$net = (float)($summary['total_income'] ?? 0) - (float)($summary['total_expense'] ?? 0);
$incomeTotal = (float)($summary['total_income'] ?? 0);
$expenseTotal = (float)($summary['total_expense'] ?? 0);

require_once __DIR__ . '/../../layout/header.php';
?>

<style>
@media print {
    nav,
    .no-print {
        display: none !important;
    }
    body {
        background: #fff !important;
    }
    main {
        padding: 0 !important;
    }
}
</style>

<div class="d-flex align-items-center justify-content-between mb-3">
    <h1 class="pm-page-title mb-0">Cashflow Bulanan</h1>
    <div class="d-flex gap-2">
        <button class="btn btn-outline-primary btn-sm no-print" type="button" onclick="window.print()">Cetak / PDF</button>
        <a class="btn btn-outline-dark btn-sm no-print" href="/pegi/admin/cashflow/harian.php">Harian</a>
        <a class="btn btn-outline-dark btn-sm no-print" href="/pegi/admin/cashflow/tahunan.php">Tahunan</a>
    </div>
</div>

<div class="mb-3">
    <div class="text-muted">Periode: <?= htmlspecialchars($startDate ?? '-') ?> s/d <?= htmlspecialchars($endDate ?? '-') ?></div>
</div>

<div class="bg-white border rounded-3 p-3 mb-3">
    <form class="row g-2 align-items-end no-print" method="get">
        <div class="col-md-4">
            <label class="form-label">Dari</label>
            <input class="form-control" type="date" name="start" value="<?= htmlspecialchars((string)$startDate) ?>" onclick="this.showPicker && this.showPicker()">
        </div>
        <div class="col-md-4">
            <label class="form-label">Sampai</label>
            <input class="form-control" type="date" name="end" value="<?= htmlspecialchars((string)$endDate) ?>" onclick="this.showPicker && this.showPicker()">
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button class="btn btn-outline-dark w-100" type="submit">Filter</button>
            <a class="btn btn-outline-secondary w-100" href="/pegi/admin/cashflow/bulanan.php">Reset</a>
        </div>
    </form>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="bg-success text-black border rounded-3 p-3">
            <div class="text-black" style="opacity: 0.75;">Total Pemasukan</div>
            <div class="h4 mb-0">Rp <?= number_format((float)($summary['total_income'] ?? 0), 0, ',', '.') ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="bg-danger text-black border rounded-3 p-3">
            <div class="text-black" style="opacity: 0.75;">Total Pengeluaran</div>
            <div class="h4 mb-0">Rp <?= number_format((float)($summary['total_expense'] ?? 0), 0, ',', '.') ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="bg-success text-black border rounded-3 p-3">
            <div class="text-black" style="opacity: 0.75;">Laba</div>
            <div class="h4 mb-0">Rp <?= number_format($net, 0, ',', '.') ?></div>
        </div>
    </div>
</div>

<div class="bg-white border rounded-3 p-3 mb-3 no-print">
    <canvas id="js-cashflow-chart" style="max-height: 300px;"></canvas>
</div>

<div class="row g-3">
    <div class="col-12">
        <div class="bg-white border rounded-3 p-3">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <div class="fw-semibold">Laporan Pemasukan</div>
                <div class="text-muted small">Total: Rp <?= number_format($incomeTotal, 0, ',', '.') ?></div>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Bulan</th>
                            <th>Pemasukan</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$rows): ?>
                        <tr><td colspan="2" class="text-muted">Belum ada data pemasukan.</td></tr>
                    <?php else: ?>
                        <?php foreach ($rows as $r): ?>
                            <?php
                                $income = (float)($r['total_income'] ?? 0);
                                $y = (int)($r['y'] ?? 0);
                                $m = (int)($r['m'] ?? 0);
                                $label = ($y > 0 && $m > 0) ? sprintf('%04d-%02d', $y, $m) : '-';
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($label) ?></td>
                                <td>Rp <?= number_format($income, 0, ',', '.') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="bg-white border rounded-3 p-3">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <div class="fw-semibold">Laporan Pengeluaran</div>
                <div class="text-muted small">Total: Rp <?= number_format($expenseTotal, 0, ',', '.') ?></div>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Bulan</th>
                            <th>Pengeluaran</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$rows): ?>
                        <tr><td colspan="2" class="text-muted">Belum ada data pengeluaran.</td></tr>
                    <?php else: ?>
                        <?php foreach ($rows as $r): ?>
                            <?php
                                $expense = (float)($r['total_expense'] ?? 0);
                                $y = (int)($r['y'] ?? 0);
                                $m = (int)($r['m'] ?? 0);
                                $label = ($y > 0 && $m > 0) ? sprintf('%04d-%02d', $y, $m) : '-';
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($label) ?></td>
                                <td>Rp <?= number_format($expense, 0, ',', '.') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
$chartLabels = [];
$chartIncome = [];
$chartExpense = [];
$chartData = array_reverse($rows);
foreach ($chartData as $r) {
    $y = (int)($r['y'] ?? 0);
    $m = (int)($r['m'] ?? 0);
    $chartLabels[] = ($y > 0 && $m > 0) ? sprintf('%04d-%02d', $y, $m) : '-';
    $chartIncome[] = (float)($r['total_income'] ?? 0);
    $chartExpense[] = (float)($r['total_expense'] ?? 0);
}
?>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

<script>
(() => {
    const ctx = document.getElementById('js-cashflow-chart');
    if (!ctx) return;
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($chartLabels) ?>,
            datasets: [
                {
                    label: 'Pemasukan',
                    data: <?= json_encode($chartIncome) ?>,
                    backgroundColor: '#198754'
                },
                {
                    label: 'Pengeluaran',
                    data: <?= json_encode($chartExpense) ?>,
                    backgroundColor: '#dc3545'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true }
            },
            plugins: {
                legend: { position: 'bottom' }
            }
        }
    });
})();
</script>
