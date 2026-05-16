<?php
declare(strict_types=1);

$basePath = $basePath ?? dirname(__DIR__, 3);
$errors = $errors ?? [];
$success = $success ?? null;

$currentMonth = $currentMonth ?? date('Y-m');
$selectedMonth = $selectedMonth ?? (string)($_GET['month'] ?? $currentMonth);
$isRecap = $isRecap ?? ((string)($_GET['view'] ?? '') === 'rekap');
$recapMonths = $recapMonths ?? [];
$recapDetailRows = $recapDetailRows ?? [];
$recapSelectedTotal = $recapSelectedTotal ?? 0.0;
$recapSelectedCount = $recapSelectedCount ?? 0;
$allMotors = $allMotors ?? [];
$serviceDataSelectedMonth = $serviceDataSelectedMonth ?? [];
$daysSinceServiceMap = $daysSinceServiceMap ?? [];
$lastServiceMap = $lastServiceMap ?? [];

$selectedMonthLabel = '-';
if (preg_match('/^\d{4}-\d{2}$/', (string)$selectedMonth)) {
    $selectedMonthLabel = date('F Y', strtotime((string)$selectedMonth . '-01'));
}

if (!function_exists('csrf_token')) {
    require_once $basePath . '/lib/csrf.php';
}

if (!function_exists('str_starts_with')) {
    function str_starts_with($haystack, $needle): bool
    {
        $haystack = (string)$haystack;
        $needle = (string)$needle;
        if ($needle === '') {
            return true;
        }
        return strncmp($haystack, $needle, strlen($needle)) === 0;
    }
}

if (!function_exists('infer_color_from_model')) {
    function infer_color_from_model(?string $model): string
    {
        $m = trim((string)$model);
        if ($m === '') {
            return '';
        }
        $tokens = preg_split('/\s+/', $m);
        if (!is_array($tokens) || !$tokens) {
            return '';
        }
        $last = strtolower((string)end($tokens));
        $known = [
            'hitam', 'putih', 'merah', 'biru', 'hijau', 'kuning', 'abu', 'abu-abu',
            'silver', 'abuabu', 'coklat', 'orange', 'ungu', 'gold', 'emas',
        ];
        return in_array($last, $known, true) ? $last : '';
    }
}

require_once $basePath . '/layout/header.php';

$prevMonth = date('Y-m', strtotime('-1 month'));
$allowInput = ($selectedMonth === $currentMonth || $selectedMonth === $prevMonth);
$isViewingCurrentMonth = ($selectedMonth === $currentMonth);
$defaultExpenseIso = date('Y-m-d');
if ($selectedMonth !== '' && preg_match('/^\d{4}-\d{2}$/', $selectedMonth)) {
    $todayDay = (int)date('d');
    $daysInSelected = (int)date('t', strtotime($selectedMonth . '-01'));
    $day = max(1, min($todayDay, $daysInSelected));
    $defaultExpenseIso = $selectedMonth . '-' . str_pad((string)$day, 2, '0', STR_PAD_LEFT);
}

$returnTo = trim((string)($_GET['return'] ?? ''));
$backHref = '/pegi/admin/dashboard.php?view=pengeluaran';
if ($returnTo !== '' && str_starts_with($returnTo, '/pegi/')) {
    $backHref = $returnTo;
}
?>

<div class="d-flex flex-wrap align-items-start align-items-sm-center gap-2 mb-3 pm-page-topbar">
    <div class="me-auto">
        <h1 class="pm-page-title mb-0"><?= $isRecap ? 'Rekapan Pengeluaran Servis Motor' : 'Pengeluaran Servis Motor' ?></h1>
        <?php if ($isRecap): ?>
            <div class="text-muted small pm-print-only">Bulan: <?= htmlspecialchars($selectedMonthLabel) ?></div>
        <?php endif; ?>
    </div>
    <div class="d-flex flex-wrap align-items-center justify-content-end gap-2 pm-maintenance-actions">
        <form method="get" class="d-flex flex-wrap align-items-center gap-2 d-print-none">
            <?php if ($isRecap): ?>
                <input type="hidden" name="view" value="rekap">
            <?php endif; ?>
            <?php if ($returnTo !== '' && str_starts_with($returnTo, '/pegi/')): ?>
                <input type="hidden" name="return" value="<?= htmlspecialchars($returnTo) ?>">
            <?php endif; ?>
            <label class="form-label small fw-bold mb-0 pm-field-label d-none d-sm-inline">Bulan:</label>
            <select name="month" class="form-select pm-filter-select" style="width: auto;" onchange="this.form.submit()">
                <?php
                    for ($i = 0; $i < 12; $i++) {
                        $monthTs = strtotime("-$i month");
                        $monthValue = date('Y-m', $monthTs);
                        $monthLabel = date('F Y', $monthTs);
                        $selected = $monthValue === $selectedMonth ? 'selected' : '';
                        echo "<option value=\"" . htmlspecialchars($monthValue) . "\" $selected>" . htmlspecialchars($monthLabel) . "</option>";
                    }
                ?>
            </select>
        </form>
        <div class="d-flex flex-wrap align-items-center justify-content-end gap-2">
            <?php if (!$isRecap): ?>
                <a class="btn btn-outline-primary pm-filter-btn" href="/pegi/admin/maintenance_expenses.php?view=rekap&month=<?= htmlspecialchars($selectedMonth) ?><?= $returnTo !== '' && str_starts_with($returnTo, '/pegi/') ? ('&return=' . urlencode($returnTo)) : '' ?>">Rekapan</a>
                <a class="btn btn-outline-secondary pm-filter-btn js-back" href="<?= htmlspecialchars($backHref) ?>">Kembali</a>
            <?php else: ?>
                <button type="button" class="btn btn-primary pm-filter-btn d-print-none" onclick="window.print()">Cetak / PDF</button>
                <a class="btn btn-outline-secondary pm-filter-btn js-back" href="/pegi/admin/maintenance_expenses.php?month=<?= htmlspecialchars($selectedMonth) ?><?= $returnTo !== '' && str_starts_with($returnTo, '/pegi/') ? ('&return=' . urlencode($returnTo)) : '' ?>">Kembali</a>
            <?php endif; ?>
        </div>
    </div>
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

<?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars((string)$success) ?></div>
<?php endif; ?>

<style>
.pm-print-only {
    display: none;
}

@media print {
    @page {
        size: A4 portrait;
        margin: 12mm 10mm 16mm;
    }

    html,
    body {
        width: 100% !important;
        max-width: 100% !important;
        overflow: visible !important;
    }

    body {
        background: #fff !important;
        font-family: Arial, Helvetica, sans-serif !important;
        margin: 0 !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    .sidebar,
    .topbar,
    nav,
    .no-print,
    .d-print-none {
        display: none !important;
    }
    .premium-mobility .app-shell {
        display: block !important;
    }
    .app-shell {
        min-height: 0 !important;
    }
    main {
        padding: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
        padding-bottom: 0 !important;
    }
    main.container,
    main.container-fluid,
    .container,
    .container-fluid {
        width: 100% !important;
        max-width: 100% !important;
    }
    .pm-print-only {
        display: block !important;
    }

    .pm-page-topbar {
        display: none !important;
    }

    .pm-recap-screen {
        display: none !important;
    }

    .pm-pdf-recap {
        color: #0f172a !important;
    }

    .pm-pdf-top {
        display: flex;
        justify-content: flex-end;
    }

    .pm-pdf-top .right {
        text-align: right;
    }

    .pm-pdf-title {
        font-weight: 900;
        font-size: 18px;
        letter-spacing: 0.02em;
        text-transform: uppercase;
        line-height: 1.15;
    }

    .pm-pdf-badge {
        display: inline-block;
        margin-top: 8px;
        padding: 7px 14px;
        border-radius: 6px;
        background: #0b214a;
        color: #fff !important;
        font-size: 12px;
        font-weight: 900;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }

    .pm-pdf-divider {
        border-top: 2px solid #0f172a;
        margin: 14px 0 12px;
    }

    .pm-pdf-grid {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 28px;
        margin-bottom: 14px;
    }

    .pm-pdf-info {
        flex: 1 1 auto;
        min-width: 0;
    }

    .pm-pdf-h {
        font-size: 12px;
        font-weight: 900;
        margin-bottom: 10px;
        color: #0f172a !important;
    }

    .pm-pdf-kv {
        display: grid;
        grid-template-columns: 140px 1fr;
        gap: 6px 10px;
        font-size: 11px;
        color: #0f172a !important;
    }

    .pm-pdf-kv .k {
        font-weight: 800;
    }

    .pm-pdf-total {
        flex: 0 0 78mm;
        background: #eef2ff;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        padding: 14px;
        text-align: center;
    }

    .pm-pdf-total .k {
        font-size: 11px;
        font-weight: 900;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: #0f172a !important;
    }

    .pm-pdf-total .v {
        margin-top: 6px;
        font-size: 20px;
        font-weight: 900;
        color: #0f172a !important;
    }

    .pm-pdf-section-title {
        margin-top: 16px;
        margin-bottom: 8px;
        font-size: 12px;
        font-weight: 900;
        text-transform: uppercase;
        color: #0f172a !important;
    }

    .pm-pdf-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 11px;
    }

    .pm-pdf-table thead th {
        background: #e8f1ff !important;
        border: 1px solid #cbd5e1 !important;
        padding: 7px 10px !important;
        font-size: 10px !important;
        font-weight: 900 !important;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: #0f172a !important;
    }

    .pm-pdf-table tbody td {
        border: 1px solid #cbd5e1 !important;
        padding: 12px 10px !important;
        vertical-align: middle;
        color: #0f172a !important;
    }

    .pm-pdf-table td.num,
    .pm-pdf-table th.num {
        text-align: right;
        white-space: nowrap;
    }

    .pm-pdf-table td.empty {
        text-align: center;
        color: #64748b !important;
        padding: 16px 10px !important;
    }

    .pm-pdf-table tr {
        page-break-inside: avoid;
    }

    .pm-pdf-motor {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .pm-pdf-dot {
        width: 10px;
        height: 10px;
        border-radius: 999px;
        flex: 0 0 10px;
    }

    .pm-pdf-motor .plate {
        font-weight: 900;
    }

    .pm-pdf-motor .model {
        margin-top: 1px;
        font-size: 10px;
        font-weight: 700;
        color: #475569 !important;
    }

    .pm-pdf-footer {
        position: fixed;
        left: auto;
        right: 10mm;
        bottom: 6mm;
        padding-top: 0;
        border-top: 0;
        font-size: 10px;
        color: #64748b !important;
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        background: transparent;
    }
    .pm-pdf-footer > :first-child {
        display: none !important;
    }

    .pm-pdf-page::after {
        content: "Halaman " counter(page);
    }

    .pm-recap-summary-col {
        display: none !important;
    }
    .pm-recap-detail-col {
        flex: 0 0 100% !important;
        max-width: 100% !important;
        width: 100% !important;
    }

    .pm-table-card {
        border: 0 !important;
        box-shadow: none !important;
        padding: 0 !important;
    }

    .table-responsive {
        overflow: visible !important;
    }

    .pm-service-expenses-table,
    .pm-recap-table,
    .pm-recap-detail-table {
        min-width: 0 !important;
        width: 100% !important;
    }

    .pm-service-expenses-table th,
    .pm-service-expenses-table td,
    .pm-recap-table th,
    .pm-recap-table td,
    .pm-recap-detail-table th,
    .pm-recap-detail-table td {
        font-size: 11px !important;
        padding: 6px 8px !important;
        white-space: normal !important;
    }
}

.pm-service-card {
    overflow: hidden;
}

.pm-maintenance-actions .pm-filter-btn {
    flex: 0 0 auto;
}

@media (max-width: 575.98px) {
    .pm-maintenance-actions .pm-filter-select {
        width: 160px !important;
    }

    .pm-maintenance-actions .pm-filter-btn {
        padding-left: 12px;
        padding-right: 12px;
    }
}

.pm-service-card .pm-label {
    font-size: 12px;
    color: #64748B;
    font-weight: 700;
}

.pm-service-card .pm-row {
    display: flex;
    justify-content: space-between;
    gap: 12px;
}

.pm-service-card .pm-row > * {
    min-width: 0;
}

.pm-service-alert--danger {
    color: #dc3545;
    font-weight: 800;
    font-size: 12px;
    line-height: 1.1;
    display: inline-block;
    white-space: nowrap;
}

.pm-service-alert--warn {
    color: #b45309;
    font-weight: 800;
    font-size: 12px;
    line-height: 1.1;
    display: inline-block;
    white-space: nowrap;
}

@media (max-width: 767.98px) {
    .pm-service-card .pm-row {
        flex-direction: column;
        align-items: stretch;
    }

    .pm-service-expenses-table {
        min-width: 1020px;
    }

    .pm-service-expenses-table th,
    .pm-service-expenses-table td {
        white-space: nowrap;
    }

    .pm-service-expenses-table .pm-desc-cell {
        min-width: 320px;
        white-space: nowrap;
    }

    .pm-service-expenses-table .pm-date-cell {
        min-width: 160px;
    }
}

@media (min-width: 768px) and (max-width: 991.98px) {
    .pm-service-expenses-table {
        min-width: 1020px;
    }

    .pm-service-expenses-table th,
    .pm-service-expenses-table td {
        white-space: nowrap;
    }

    .pm-service-expenses-table .pm-desc-cell {
        min-width: 320px;
        white-space: nowrap;
    }

    .pm-service-expenses-table .pm-date-cell {
        min-width: 160px;
    }
}

@media (min-width: 992px) and (max-width: 1199.98px) and (orientation: landscape) {
    .pm-service-expenses-table {
        min-width: 1200px;
    }

    .pm-service-expenses-table th,
    .pm-service-expenses-table td {
        white-space: nowrap;
    }

    .pm-service-expenses-table .pm-date-cell {
        min-width: 180px;
        text-align: center;
    }

    .pm-service-expenses-table .pm-desc-cell {
        min-width: 420px;
        text-align: center;
    }
}

@media (max-width: 991.98px) and (orientation: landscape) {
    html,
    body {
        max-width: 100%;
        overflow-x: hidden;
        overscroll-behavior-x: none;
    }

    .pm-maintenance-actions {
        flex-wrap: wrap;
    }

    .pm-service-table-only {
        display: none !important;
    }

    .pm-service-mobile-only {
        display: block !important;
    }
}

.pm-service-expenses-table th.pm-date-cell,
.pm-service-expenses-table td.pm-date-cell,
.pm-service-expenses-table th.pm-desc-cell,
.pm-service-expenses-table td.pm-desc-cell {
    text-align: center;
}

.pm-service-expenses-table td.pm-date-cell span,
.pm-service-expenses-table td.pm-date-cell input {
    text-align: center;
}

.pm-recap-table th,
.pm-recap-table td,
.pm-recap-detail-table th,
.pm-recap-detail-table td {
    white-space: nowrap;
}

.pm-recap-detail-table th:nth-child(3),
.pm-recap-detail-table td:nth-child(3) {
    white-space: normal;
    min-width: 320px;
}
</style>

<?php if ($isRecap): ?>
    <?php
        $periodStart = '-';
        $periodEnd = '-';
        if (preg_match('/^\d{4}-\d{2}$/', (string)$selectedMonth)) {
            $startIso = (string)$selectedMonth . '-01';
            $endIso = date('Y-m-t', strtotime($startIso));
            $periodStart = date('d F Y', strtotime($startIso));
            $periodEnd = date('d F Y', strtotime($endIso));
        }
        $printedBy = 'Admin';
        if (function_exists('current_user')) {
            $cu = current_user();
            $nm = trim((string)($cu['name'] ?? ''));
            $em = trim((string)($cu['email'] ?? ''));
            $printedBy = $nm !== '' ? $nm : ($em !== '' ? $em : $printedBy);
        }
        $monthBadge = 'BULAN ' . strtoupper((string)$selectedMonthLabel);
    ?>

    <div class="pm-print-only pm-pdf-recap" style="padding: 4mm;">
        <div class="pm-pdf-top">
            <div class="right">
                <div class="pm-pdf-title">REKAPAN PENGELUARAN<br>SERVIS MOTOR</div>
                <div class="pm-pdf-badge"><?= htmlspecialchars($monthBadge) ?></div>
            </div>
        </div>

        <div class="pm-pdf-divider"></div>

        <div class="pm-pdf-grid">
            <div class="pm-pdf-info">
                <div class="pm-pdf-h">Informasi Rekap</div>
                <div class="pm-pdf-kv">
                    <div class="k">Periode</div>
                    <div class="v">: <?= htmlspecialchars($periodStart . ' - ' . $periodEnd) ?></div>
                    <div class="k">Tanggal Cetak</div>
                    <div class="v">: <?= htmlspecialchars(date('d F Y H:i:s')) ?></div>
                    <div class="k">Dicetak Oleh</div>
                    <div class="v">: <?= htmlspecialchars($printedBy) ?></div>
                </div>
            </div>

            <div class="pm-pdf-total">
                <div class="k">TOTAL PENGELUARAN</div>
                <div class="v">Rp <?= number_format((float)$recapSelectedTotal, 0, ',', '.') ?></div>
            </div>
        </div>

        <div class="pm-pdf-section-title">DETAIL BULAN (<?= htmlspecialchars(strtoupper((string)$selectedMonthLabel)) ?>)</div>

        <table class="pm-pdf-table">
            <thead>
                <tr>
                    <th style="width: 120px;">TANGGAL</th>
                    <th style="width: 260px;">MOTOR</th>
                    <th>KETERANGAN</th>
                    <th style="width: 140px;" class="num">NOMINAL</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$recapDetailRows): ?>
                <tr>
                    <td colspan="4" class="empty">Belum ada detail pada bulan ini.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($recapDetailRows as $dr): ?>
                    <?php
                        $dateRaw = (string)($dr['expense_date'] ?? '');
                        $dateLabel = $dateRaw !== '' ? date('d/m/Y', strtotime($dateRaw)) : '-';
                        $plate = trim((string)($dr['plate_number'] ?? ''));
                        $model = trim((string)($dr['model'] ?? ''));
                        $motorColor = trim((string)($dr['color'] ?? ''));
                        $effectiveColor = $motorColor !== '' ? $motorColor : infer_color_from_model($model);
                        $motorKey = strtolower(trim((string)$effectiveColor));
                        $motorKey = str_replace([' ', '_'], '-', $motorKey);
                        $motorDotColor = match ($motorKey) {
                            'hitam' => '#1F2937',
                            'merah' => '#DC2626',
                            'biru' => '#3B82F6',
                            'hijau' => '#16A34A',
                            'orange' => '#F59E0B',
                            'ungu' => '#7C3AED',
                            'putih' => '#CBD5E1',
                            'abu', 'abu-abu', 'abuabu', 'silver' => '#94A3B8',
                            'kuning' => '#F59E0B',
                            default => '#94A3B8',
                        };
                        $rawDesc = (string)($dr['description'] ?? '');
                        $cleanDesc = str_starts_with($rawDesc, '[SERVIS] ') ? substr($rawDesc, 9) : $rawDesc;
                        $amount = (float)($dr['amount'] ?? 0);
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($dateLabel) ?></td>
                        <td>
                            <div class="pm-pdf-motor">
                                <span class="pm-pdf-dot" style="background: <?= htmlspecialchars($motorDotColor) ?>;"></span>
                                <div>
                                    <div class="plate"><?= htmlspecialchars($plate !== '' ? $plate : '-') ?></div>
                                    <div class="model"><?= htmlspecialchars($model !== '' ? $model : '-') ?></div>
                                </div>
                            </div>
                        </td>
                        <td><?= htmlspecialchars(trim($cleanDesc)) ?></td>
                        <td class="num">Rp <?= number_format($amount, 0, ',', '.') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>

        <div class="pm-pdf-footer">
            <div>Generated: <?= htmlspecialchars(date('Y-m-d H:i:s')) ?></div>
            <div class="pm-pdf-page"></div>
        </div>
    </div>

    <div class="pm-recap-screen bg-white border rounded-3 p-3 pm-table-card mb-3">
        <div class="row g-3">
            <div class="col-lg-5 pm-recap-summary-col">
                <div class="fw-semibold mb-2">Ringkasan Bulanan</div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0 pm-rental-table pm-recap-table">
                        <thead>
                            <tr>
                                <th>Bulan</th>
                                <th>Total</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!$recapMonths): ?>
                            <tr><td colspan="3" class="text-muted p-3">Belum ada data pengeluaran servis.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recapMonths as $rm): ?>
                                <?php
                                    $ym = (string)($rm['ym'] ?? '');
                                    $cnt = (int)($rm['cnt'] ?? 0);
                                    $total = (float)($rm['total_amount'] ?? 0);
                                    $label = $ym !== '' ? date('F Y', strtotime($ym . '-01')) : '-';
                                    $href = '/pegi/admin/maintenance_expenses.php?view=rekap&month=' . urlencode($ym);
                                ?>
                                <tr class="<?= $ym === $selectedMonth ? 'table-primary' : '' ?>">
                                    <td class="fw-semibold"><?= htmlspecialchars($label) ?></td>
                                    <td class="fw-semibold">Rp <?= number_format($total, 0, ',', '.') ?></td>
                                    <td>
                                        <a class="btn btn-sm btn-outline-primary" href="<?= htmlspecialchars($href) ?>">
                                            Detail (<?= number_format($cnt) ?>)
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="col-lg-7 pm-recap-detail-col">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <div class="fw-semibold">Detail Bulan (<?= htmlspecialchars($selectedMonthLabel) ?>)</div>
                    <div class="text-muted small">Total: Rp <?= number_format((float)$recapSelectedTotal, 0, ',', '.') ?></div>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0 pm-rental-table pm-recap-detail-table">
                        <thead>
                            <tr>
                                <th style="min-width: 120px;">Tanggal</th>
                                <th style="min-width: 220px;">Motor</th>
                                <th>Keterangan</th>
                                <th style="min-width: 140px;">Nominal</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!$recapDetailRows): ?>
                            <tr><td colspan="4" class="text-muted p-3">Belum ada detail pada bulan ini.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recapDetailRows as $dr): ?>
                                <?php
                                    $dateRaw = (string)($dr['expense_date'] ?? '');
                                    $dateLabel = $dateRaw !== '' ? date('d/m/Y', strtotime($dateRaw)) : '-';
                                    $plate = trim((string)($dr['plate_number'] ?? ''));
                                    $model = trim((string)($dr['model'] ?? ''));
                                    $motorColor = trim((string)($dr['color'] ?? ''));
                                    $effectiveColor = $motorColor !== '' ? $motorColor : infer_color_from_model($model);
                                    $motorKey = strtolower(trim((string)$effectiveColor));
                                    $motorKey = str_replace([' ', '_'], '-', $motorKey);
                                    $motorDotColor = match ($motorKey) {
                                        'hitam' => '#1F2937',
                                        'merah' => '#DC2626',
                                        'biru' => '#3B82F6',
                                        'hijau' => '#16A34A',
                                        'orange' => '#F59E0B',
                                        'ungu' => '#7C3AED',
                                        'putih' => '#CBD5E1',
                                        'abu', 'abu-abu', 'abuabu', 'silver' => '#94A3B8',
                                        'kuning' => '#F59E0B',
                                        default => '#94A3B8',
                                    };
                                    $rawDesc = (string)($dr['description'] ?? '');
                                    $cleanDesc = str_starts_with($rawDesc, '[SERVIS] ') ? substr($rawDesc, 9) : $rawDesc;
                                    $amount = (float)($dr['amount'] ?? 0);
                                ?>
                                <tr>
                                    <td><span class="text-nowrap"><?= htmlspecialchars($dateLabel) ?></span></td>
                                    <td>
                                        <div class="pm-motor-box pm-motor-box--center">
                                            <div class="pm-motor-btn">
                                                <span class="pm-motor-dot" style="background: <?= htmlspecialchars($motorDotColor) ?>;"></span>
                                                <span class="pm-motor-lines">
                                                    <span class="pm-motor-plate"><?= htmlspecialchars($plate !== '' ? $plate : '-') ?></span>
                                                    <span class="pm-motor-model"><?= htmlspecialchars($model !== '' ? $model : '-') ?></span>
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars(trim($cleanDesc)) ?></td>
                                    <td><span class="text-nowrap fw-semibold">Rp <?= number_format($amount, 0, ',', '.') ?></span></td>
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
    require_once $basePath . '/layout/footer.php';
    exit;
    ?>
<?php endif; ?>

<div class="bg-white border rounded-3 p-3 pm-table-card">
    <div class="d-md-none pm-service-mobile-only">
        <?php foreach ($allMotors as $motor): ?>
            <?php
                $motorId = (int)$motor['id'];
                $hasServiceSelectedMonth = isset($serviceDataSelectedMonth[$motorId]);
                $serviceData = $hasServiceSelectedMonth ? $serviceDataSelectedMonth[$motorId] : null;
                $daysSinceLastService = $daysSinceServiceMap[$motorId] ?? null;
                $lastServiceDate = $lastServiceMap[$motorId] ?? '';

                $cardBorderClass = '';
                $statusAlert = '';
                $showServiceDue = ($isViewingCurrentMonth && !$hasServiceSelectedMonth);
                if ($showServiceDue && $daysSinceLastService !== null && $lastServiceDate !== '') {
                    if ($daysSinceLastService >= 30) {
                        $cardBorderClass = '';
                        $statusAlert = '<span class="pm-service-alert--danger">Segera Servis!</span>';
                    } elseif ($daysSinceLastService >= 23) {
                        $cardBorderClass = '';
                        $statusAlert = '<span class="pm-service-alert--warn">Perlu Servis</span>';
                    }
                }

                $motorPlate = trim((string)$motor['plate_number']);
                $motorModel = trim((string)$motor['model']);
                $motorColor = trim((string)$motor['color']);
                $effectiveColor = $motorColor !== '' ? $motorColor : infer_color_from_model($motorModel);
                $motorKey = strtolower(trim((string)$effectiveColor));
                $motorKey = str_replace([' ', '_'], '-', $motorKey);
                $motorDotColor = match ($motorKey) {
                    'hitam' => '#1F2937',
                    'merah' => '#DC2626',
                    'biru' => '#3B82F6',
                    'hijau' => '#16A34A',
                    'orange' => '#F59E0B',
                    'ungu' => '#7C3AED',
                    'putih' => '#CBD5E1',
                    'abu', 'abu-abu', 'abuabu', 'silver' => '#94A3B8',
                    'kuning' => '#F59E0B',
                    default => '#94A3B8',
                };

                $expenseIso = $hasServiceSelectedMonth
                    ? (string)($serviceData['expense_date'] ?? '')
                    : date('Y-m-d');
                $expenseText = $expenseIso !== '' ? date('d/m/Y', strtotime($expenseIso)) : '';

                $descText = '';
                if ($hasServiceSelectedMonth) {
                    $rawDesc = (string)($serviceData['description'] ?? '');
                    $descText = str_starts_with($rawDesc, '[SERVIS] ') ? substr($rawDesc, 9) : $rawDesc;
                }
            ?>
            <div class="border rounded-3 p-3 mb-3 pm-service-card <?= htmlspecialchars($cardBorderClass) ?>">
                <div class="pm-row">
                    <div>
                        <div class="pm-label mb-1">Motor</div>
                        <div class="pm-motor-box pm-motor-box--center">
                            <div class="pm-motor-btn">
                                <span class="pm-motor-dot" style="background: <?= htmlspecialchars($motorDotColor) ?>;"></span>
                                <span class="pm-motor-lines">
                                    <span class="pm-motor-plate"><?= htmlspecialchars($motorPlate !== '' ? $motorPlate : '-') ?></span>
                                    <span class="pm-motor-model"><?= htmlspecialchars($motorModel !== '' ? $motorModel : '-') ?></span>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div>
                        <div class="pm-label mb-1">Status</div>
                        <div class="d-flex flex-column gap-1 align-items-start">
                            <?php if ($hasServiceSelectedMonth): ?>
                                <span class="badge bg-success text-white">OK</span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark">Belum</span>
                            <?php endif; ?>
                            <?php if ($statusAlert): ?>
                                <?= $statusAlert ?>
                            <?php endif; ?>
                            <?php if ($showServiceDue && $daysSinceLastService !== null && $daysSinceLastService >= 23): ?>
                                <small class="text-muted">(<?= number_format((int)$daysSinceLastService) ?> hari)</small>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="mt-3">
                    <?php if ($allowInput): ?>
                        <?php if ($hasServiceSelectedMonth): ?>
                            <div class="pm-row">
                                <div>
                                    <div class="pm-label mb-1">Tanggal</div>
                                    <div class="fw-semibold"><?= htmlspecialchars($expenseIso !== '' ? date('d/m/Y', strtotime($expenseIso)) : '-') ?></div>
                                </div>
                                <div>
                                    <div class="pm-label mb-1">Nominal</div>
                                    <div class="fw-semibold">Rp <?= number_format((float)($serviceData['amount'] ?? 0), 0, ',', '.') ?></div>
                                </div>
                            </div>
                            <div class="mt-2">
                                <div class="pm-label mb-1">Keterangan</div>
                                <div><?= htmlspecialchars(trim($descText)) ?></div>
                            </div>
                        <?php else: ?>
                            <form method="post" class="vstack gap-2">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                <input type="hidden" name="action" value="save_service">
                                <input type="hidden" name="motor_id" value="<?= (int)$motorId ?>">
                                <input type="hidden" name="selected_month" value="<?= htmlspecialchars($selectedMonth) ?>">
                                <?php if ($returnTo !== '' && str_starts_with($returnTo, '/pegi/')): ?>
                                    <input type="hidden" name="return" value="<?= htmlspecialchars($returnTo) ?>">
                                <?php endif; ?>
                                <?php $expenseIso = $defaultExpenseIso; ?>
                                <?php $expenseText = $expenseIso !== '' ? date('d/m/Y', strtotime($expenseIso)) : ''; ?>
                                <input type="hidden" name="expense_date" class="js-expense-date-iso" value="<?= htmlspecialchars($expenseIso) ?>">
                                <input type="date" class="js-expense-date-native" value="<?= htmlspecialchars($expenseIso) ?>" style="position:absolute;opacity:0;width:1px;height:1px;pointer-events:none;">

                                <div>
                                    <div class="pm-label mb-1">Tanggal</div>
                                    <input type="text" class="form-control form-control-sm js-expense-date-text" value="<?= htmlspecialchars($expenseText) ?>" placeholder="dd/mm/yyyy" inputmode="numeric" autocomplete="off">
                                </div>
                                <div>
                                    <div class="pm-label mb-1">Keterangan</div>
                                    <input type="text" name="description" class="form-control form-control-sm" placeholder="Keterangan...">
                                </div>
                                <div>
                                    <div class="pm-label mb-1">Nominal</div>
                                    <input type="text" name="amount" class="form-control form-control-sm js-rupiah" placeholder="Nominal">
                                </div>
                                <button type="submit" class="btn btn-primary btn-sm w-100">Simpan</button>
                            </form>
                        <?php endif; ?>
                    <?php else: ?>
                        <?php if ($hasServiceSelectedMonth): ?>
                            <div class="pm-row">
                                <div>
                                    <div class="pm-label mb-1">Tanggal</div>
                                    <div class="fw-semibold"><?= htmlspecialchars($expenseIso !== '' ? date('d/m/Y', strtotime($expenseIso)) : '-') ?></div>
                                </div>
                                <div>
                                    <div class="pm-label mb-1">Nominal</div>
                                    <div class="fw-semibold">Rp <?= number_format((float)($serviceData['amount'] ?? 0), 0, ',', '.') ?></div>
                                </div>
                            </div>
                            <div class="mt-2">
                                <div class="pm-label mb-1">Keterangan</div>
                                <div><?= htmlspecialchars(trim($descText)) ?></div>
                            </div>
                        <?php else: ?>
                            <div class="text-muted">Belum ada data pada bulan ini.</div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="d-none d-md-block pm-service-table-only">
        <div class="table-responsive">
        <table class="table table-sm align-middle mb-0 pm-rental-table pm-service-expenses-table">
            <thead>
                <tr>
                    <th style="min-width: 200px;">Motor</th>
                    <th style="min-width: 120px;">Status</th>
                    <th class="pm-date-cell" style="min-width: 130px;">Tanggal</th>
                    <th class="pm-desc-cell">Keterangan</th>
                    <th style="min-width: 140px;">Nominal</th>
                    <th style="width: 100px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($allMotors as $motor): ?>
                <?php
                    $motorId = (int)$motor['id'];
                    $hasServiceSelectedMonth = isset($serviceDataSelectedMonth[$motorId]);
                    $serviceData = $hasServiceSelectedMonth ? $serviceDataSelectedMonth[$motorId] : null;
                    $daysSinceLastService = $daysSinceServiceMap[$motorId] ?? null;
                    $lastServiceDate = $lastServiceMap[$motorId] ?? '';

                    $rowClass = '';
                    $statusAlert = '';
                    $showServiceDue = ($isViewingCurrentMonth && !$hasServiceSelectedMonth);
                    if ($showServiceDue && $daysSinceLastService !== null && $lastServiceDate !== '') {
                        if ($daysSinceLastService >= 30) {
                            $rowClass = '';
                            $statusAlert = '<span class="pm-service-alert--danger">Segera Servis!</span>';
                        } elseif ($daysSinceLastService >= 23) {
                            $rowClass = '';
                            $statusAlert = '<span class="pm-service-alert--warn">Perlu Servis</span>';
                        }
                    }

                    $motorPlate = trim((string)$motor['plate_number']);
                    $motorModel = trim((string)$motor['model']);
                    $motorColor = trim((string)$motor['color']);
                    $effectiveColor = $motorColor !== '' ? $motorColor : infer_color_from_model($motorModel);
                    $motorKey = strtolower(trim((string)$effectiveColor));
                    $motorKey = str_replace([' ', '_'], '-', $motorKey);
                    $motorDotColor = match ($motorKey) {
                        'hitam' => '#1F2937',
                        'merah' => '#DC2626',
                        'biru' => '#3B82F6',
                        'hijau' => '#16A34A',
                        'orange' => '#F59E0B',
                        'ungu' => '#7C3AED',
                        'putih' => '#CBD5E1',
                        'abu', 'abu-abu', 'abuabu', 'silver' => '#94A3B8',
                        'kuning' => '#F59E0B',
                        default => '#94A3B8',
                    };
                ?>
                <tr class="<?= htmlspecialchars($rowClass) ?>">
                    <td>
                        <div class="pm-motor-box pm-motor-box--center">
                            <div class="pm-motor-btn">
                                <span class="pm-motor-dot" style="background: <?= htmlspecialchars($motorDotColor) ?>;"></span>
                                <span class="pm-motor-lines">
                                    <span class="pm-motor-plate"><?= htmlspecialchars($motorPlate !== '' ? $motorPlate : '-') ?></span>
                                    <span class="pm-motor-model"><?= htmlspecialchars($motorModel !== '' ? $motorModel : '-') ?></span>
                                </span>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="d-flex flex-column gap-1">
                            <?php if ($hasServiceSelectedMonth): ?>
                                <span class="badge bg-success text-white">OK</span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark">Belum</span>
                            <?php endif; ?>
                            <?php if ($statusAlert): ?>
                                <?= $statusAlert ?>
                            <?php endif; ?>
                            <?php if ($showServiceDue && $daysSinceLastService !== null && $daysSinceLastService >= 23): ?>
                                <small class="text-muted">(<?= number_format((int)$daysSinceLastService) ?> hari)</small>
                            <?php endif; ?>
                        </div>
                    </td>
                    <?php if ($allowInput): ?>
                        <td>
                            <?php if ($hasServiceSelectedMonth): ?>
                                <?php $expenseIso = (string)($serviceData['expense_date'] ?? ''); ?>
                                <span class="text-nowrap">
                                    <?= htmlspecialchars($expenseIso !== '' ? date('d/m/Y', strtotime($expenseIso)) : '-') ?>
                                </span>
                            <?php else: ?>
                                <?php $expenseIso = $defaultExpenseIso; ?>
                                <?php $expenseText = $expenseIso !== '' ? date('d/m/Y', strtotime($expenseIso)) : ''; ?>
                                <?php $formId = 'js-service-form-' . $motorId; ?>
                                <input type="text"
                                       class="form-control form-control-sm js-expense-date-text"
                                       value="<?= htmlspecialchars($expenseText) ?>"
                                       placeholder="dd/mm/yyyy"
                                       inputmode="numeric"
                                       autocomplete="off"
                                       form="<?= htmlspecialchars($formId) ?>">
                            <?php endif; ?>
                        </td>
                        <td class="pm-desc-cell">
                            <?php if ($hasServiceSelectedMonth): ?>
                                <?php
                                    $rawDesc = (string)($serviceData['description'] ?? '');
                                    $cleanDesc = $rawDesc;
                                    if (str_starts_with($rawDesc, '[SERVIS] ')) {
                                        $cleanDesc = substr($rawDesc, 9);
                                    }
                                ?>
                                <span><?= htmlspecialchars(trim($cleanDesc)) ?></span>
                            <?php else: ?>
                                <input type="text" name="description"
                                       class="form-control form-control-sm"
                                       placeholder="Keterangan..."
                                       form="<?= htmlspecialchars($formId) ?>">
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($hasServiceSelectedMonth): ?>
                                <span class="fw-semibold">Rp <?= number_format((float)($serviceData['amount'] ?? 0), 0, ',', '.') ?></span>
                            <?php else: ?>
                                <input type="text" name="amount"
                                       class="form-control form-control-sm js-rupiah"
                                       placeholder="Nominal"
                                       form="<?= htmlspecialchars($formId) ?>">
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!$hasServiceSelectedMonth): ?>
                                <form method="post" id="<?= htmlspecialchars($formId) ?>" class="m-0">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="save_service">
                                    <input type="hidden" name="motor_id" value="<?= (int)$motorId ?>">
                                    <input type="hidden" name="selected_month" value="<?= htmlspecialchars($selectedMonth) ?>">
                                    <?php if ($returnTo !== '' && str_starts_with($returnTo, '/pegi/')): ?>
                                        <input type="hidden" name="return" value="<?= htmlspecialchars($returnTo) ?>">
                                    <?php endif; ?>
                                    <input type="hidden" name="expense_date" class="js-expense-date-iso" value="<?= htmlspecialchars($expenseIso) ?>">
                                    <input type="date" class="js-expense-date-native" value="<?= htmlspecialchars($expenseIso) ?>" style="position:absolute;opacity:0;width:1px;height:1px;pointer-events:none;">
                                    <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    <?php else: ?>
                        <td>
                            <?php if ($hasServiceSelectedMonth): ?>
                                <span class="text-nowrap"><?= htmlspecialchars(date('d/m/Y', strtotime((string)($serviceData['expense_date'] ?? '')))) ?></span>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($hasServiceSelectedMonth): ?>
                                <?php
                                    $rawDesc = (string)($serviceData['description'] ?? '');
                                    $cleanDesc = $rawDesc;
                                    if (str_starts_with($rawDesc, '[SERVIS] ')) {
                                        $cleanDesc = substr($rawDesc, 9);
                                    }
                                ?>
                                <span><?= htmlspecialchars(trim($cleanDesc)) ?></span>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($hasServiceSelectedMonth): ?>
                                <span class="fw-semibold">Rp <?= number_format((float)($serviceData['amount'] ?? 0), 0, ',', '.') ?></span>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="text-muted">-</span>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<script>
(() => {
    const rupiahInputs = document.querySelectorAll('.js-rupiah');
    rupiahInputs.forEach((input) => {
        input.addEventListener('input', function() {
            let value = this.value.replace(/\D/g, '');
            if (value) {
                this.value = new Intl.NumberFormat('id-ID').format(parseInt(value));
            }
        });
    });

    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        const el = form.elements.namedItem('amount');
        const amountInput = el instanceof HTMLInputElement ? el : null;
        if (!amountInput) return;
        const rawValue = amountInput.value.replace(/\./g, '');
        const hiddenInput = document.createElement('input');
        hiddenInput.type = 'hidden';
        hiddenInput.name = 'amount';
        hiddenInput.value = rawValue;
        amountInput.name = '';
        form.appendChild(hiddenInput);
    }, true);
})();
</script>

<script>
(() => {
    const pad2 = (n) => String(n).padStart(2, '0');
    const parseDmy = (v) => {
        const raw = String(v || '').trim();
        const m = raw.match(/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/);
        if (!m) return null;
        const d = Number(m[1]);
        const mo = Number(m[2]);
        const y = Number(m[3]);
        if (!Number.isFinite(d) || !Number.isFinite(mo) || !Number.isFinite(y)) return null;
        if (y < 1900 || y > 2100) return null;
        if (mo < 1 || mo > 12) return null;
        if (d < 1 || d > 31) return null;
        const dt = new Date(y, mo - 1, d);
        if (dt.getFullYear() !== y || (dt.getMonth() + 1) !== mo || dt.getDate() !== d) return null;
        return { y, mo, d };
    };

    document.querySelectorAll('.js-expense-date-text').forEach((text) => {
        if (!(text instanceof HTMLInputElement)) return;
        const form = text.form;
        if (!(form instanceof HTMLFormElement)) return;
        const iso = form.querySelector('.js-expense-date-iso');
        const native = form.querySelector('.js-expense-date-native');
        if (!(iso instanceof HTMLInputElement) || !(native instanceof HTMLInputElement)) return;

        const syncFromIso = () => {
            const v = String(iso.value || '').trim();
            if (!v) return;
            const m = v.match(/^(\d{4})-(\d{2})-(\d{2})$/);
            if (!m) return;
            const y = Number(m[1]);
            const mo = Number(m[2]);
            const d = Number(m[3]);
            if (!Number.isFinite(y) || !Number.isFinite(mo) || !Number.isFinite(d)) return;
            text.value = `${pad2(d)}/${pad2(mo)}/${y}`;
            native.value = v;
        };

        const syncFromText = () => {
            const parsed = parseDmy(text.value);
            if (!parsed) return false;
            const nextIso = `${parsed.y}-${pad2(parsed.mo)}-${pad2(parsed.d)}`;
            iso.value = nextIso;
            native.value = nextIso;
            text.classList.remove('is-invalid');
            return true;
        };

        text.addEventListener('focus', () => {
            try {
                if (typeof native.showPicker === 'function') native.showPicker();
            } catch (_) {}
        });

        text.addEventListener('input', () => {
            const ok = syncFromText();
            if (!ok && text.value.trim() !== '') {
                text.classList.add('is-invalid');
            }
        });

        native.addEventListener('change', () => {
            if (native.value) {
                iso.value = native.value;
                syncFromIso();
            }
        });

        form.addEventListener('submit', (e) => {
            if (!syncFromText()) {
                if (text.value.trim() === '') return;
                e.preventDefault();
                text.classList.add('is-invalid');
                text.focus();
            }
        });

        syncFromIso();
    });
})();
</script>

<?php require_once $basePath . '/layout/footer.php'; ?>
