<?php
declare(strict_types=1);

$basePath = $basePath ?? dirname(__DIR__, 4);
$isPrint = $isPrint ?? ((string)($_GET['print'] ?? '') === '1');
$tab = $tab ?? (trim((string)($_GET['tab'] ?? '')) ?: 'harian');
$selectedDate = $selectedDate ?? date('Y-m-d');

$detailMode = $detailMode ?? false;
$monthDetail = $monthDetail ?? trim((string)($_GET['month'] ?? ''));
$detailType = $detailType ?? trim((string)($_GET['type'] ?? ''));
$monthFirst = $monthFirst ?? '';
$monthLast = $monthLast ?? '';
$detailTotal = $detailTotal ?? 0.0;
$detailRows = $detailRows ?? [];
$detailExpenseGroups = $detailExpenseGroups ?? [];
$detailExpenseGroupTotals = $detailExpenseGroupTotals ?? [];
$detailExpenseGroupKeys = $detailExpenseGroupKeys ?? [];
$backHref = $backHref ?? '';

$summaryDaily = $summaryDaily ?? ['total_income' => 0, 'total_income_cash' => 0, 'total_income_transfer' => 0, 'total_expense' => 0];
$incomeRows = $incomeRows ?? [];
$expenseRows = $expenseRows ?? [];
$incomeTotal = $incomeTotal ?? (float)($summaryDaily['total_income'] ?? 0);
$expenseTotal = $expenseTotal ?? (float)($summaryDaily['total_expense'] ?? 0);
$incomeCashTotal = (float)($summaryDaily['total_income_cash'] ?? 0);
$incomeTransferTotal = (float)($summaryDaily['total_income_transfer'] ?? 0);
$netDaily = $netDaily ?? ($incomeTotal - $expenseTotal);

$startDate = $startDate ?? null;
$endDate = $endDate ?? null;
$summaryMonthly = $summaryMonthly ?? ['total_income' => 0, 'total_expense' => 0];
$rowsMonthly = $rowsMonthly ?? [];
$netMonthly = $netMonthly ?? ((float)($summaryMonthly['total_income'] ?? 0) - (float)($summaryMonthly['total_expense'] ?? 0));
$incomeTotalMonthly = $incomeTotalMonthly ?? (float)($summaryMonthly['total_income'] ?? 0);
$expenseTotalMonthly = $expenseTotalMonthly ?? (float)($summaryMonthly['total_expense'] ?? 0);

$startY = $startY ?? null;
$endY = $endY ?? null;
$summaryYearly = $summaryYearly ?? ['total_income' => 0, 'total_expense' => 0];
$rowsYearly = $rowsYearly ?? [];
$netYearly = $netYearly ?? ((float)($summaryYearly['total_income'] ?? 0) - (float)($summaryYearly['total_expense'] ?? 0));
$incomeTotalYearly = $incomeTotalYearly ?? (float)($summaryYearly['total_income'] ?? 0);
$expenseTotalYearly = $expenseTotalYearly ?? (float)($summaryYearly['total_expense'] ?? 0);

require_once $basePath . '/layout/header.php';

if (!function_exists('pm_clean_expense_desc')) {
    function pm_clean_expense_desc(string $desc): string
    {
        $d = trim($desc);
        $d = preg_replace('/^\[(OPERASIONAL|CUCI)\]\s*/i', '', $d) ?? $d;
        return trim($d);
    }
}
?>

<?php if ($detailMode): ?>
    <style>
    @media print {
        .sidebar,
        .topbar,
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

    <?php
        $printedBy = 'Admin';
        if (function_exists('current_user')) {
            $cu = current_user();
            $nm = trim((string)($cu['name'] ?? ''));
            $em = trim((string)($cu['email'] ?? ''));
            $printedBy = $nm !== '' ? $nm : ($em !== '' ? $em : $printedBy);
        }
        $detailBadge = 'BULAN ' . strtoupper((string)$monthDetail);
        $detailTitle = $detailType === 'income' ? 'DETAIL PEMASUKAN' : 'DETAIL PENGELUARAN';
    ?>

    <div class="pm-print-only pm-pdf-recap" style="padding: 4mm;">
        <div class="pm-pdf-top">
            <div class="right">
                <div class="pm-pdf-title"><?= htmlspecialchars($detailTitle) ?></div>
                <div class="pm-pdf-badge"><?= htmlspecialchars($detailBadge) ?></div>
            </div>
        </div>
        <div class="pm-pdf-divider"></div>
        <div class="pm-pdf-grid">
            <div class="pm-pdf-info">
                <div class="pm-pdf-h">Informasi Rekap</div>
                <div class="pm-pdf-kv">
                    <div class="k">Periode</div>
                    <div class="v">: <?= htmlspecialchars(fmt_date_dmy($monthFirst) . ' - ' . fmt_date_dmy($monthLast)) ?></div>
                    <div class="k">Tanggal Cetak</div>
                    <div class="v">: <?= htmlspecialchars(date('d F Y H:i:s')) ?></div>
                    <div class="k">Dicetak Oleh</div>
                    <div class="v">: <?= htmlspecialchars($printedBy) ?></div>
                </div>
            </div>
            <div class="pm-pdf-total">
                <div class="k">TOTAL</div>
                <div class="v">Rp <?= number_format($detailTotal, 0, ',', '.') ?></div>
            </div>
        </div>

        <div class="pm-pdf-section-title"><?= htmlspecialchars($detailTitle) ?></div>
        <table class="pm-pdf-table">
            <thead>
                <tr>
                    <th style="width: 150px;">WAKTU</th>
                    <th style="width: 240px;"><?= $detailType === 'income' ? 'PELANGGAN (NIK)' : 'KATEGORI' ?></th>
                    <th class="num" style="width: 170px;">NOMINAL</th>
                    <th>KETERANGAN</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$detailRows): ?>
                <tr><td colspan="4" class="empty">Belum ada data.</td></tr>
            <?php else: ?>
                <?php if ($detailType === 'expense' && $detailExpenseGroupKeys): ?>
                    <?php foreach ($detailExpenseGroupKeys as $catKey): ?>
                        <?php
                            $catLabel = $catKey !== '' ? $catKey : 'lainnya';
                            $catTotal = (float)($detailExpenseGroupTotals[$catKey] ?? 0);
                        ?>
                        <tr class="pm-pdf-subrow">
                            <td colspan="4"><?= htmlspecialchars(ucwords($catLabel)) ?> — Rp <?= number_format($catTotal, 0, ',', '.') ?></td>
                        </tr>
                        <?php foreach (($detailExpenseGroups[$catKey] ?? []) as $dr): ?>
                            <?php
                                $desc = pm_clean_expense_desc((string)($dr['description'] ?? ''));
                                $catRaw = strtolower(trim((string)($dr['category'] ?? '')));
                                $isMotorOnly = in_array($catRaw, ['cuci', 'servis'], true);
                                $mPlate = trim((string)($dr['motor_plate'] ?? ''));
                                $mModel = trim((string)($dr['motor_model'] ?? ''));
                                $motorLabel = '-';
                                if ($mPlate !== '' || $mModel !== '') {
                                    $motorLabel = trim($mPlate . ($mPlate !== '' && $mModel !== '' ? ' - ' : '') . $mModel);
                                }
                                $waktuText = fmt_datetime_dmy_hi((string)($dr['created_at'] ?? ''));
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($waktuText !== '' ? $waktuText : '-') ?></td>
                                <td><?= htmlspecialchars((string)($dr['category'] ?? '')) ?></td>
                                <td class="num">Rp <?= number_format((float)($dr['amount'] ?? 0), 0, ',', '.') ?></td>
                                <td><?= htmlspecialchars($isMotorOnly ? $motorLabel : ($desc !== '' ? $desc : '-')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                <?php else: ?>
                    <?php foreach ($detailRows as $dr): ?>
                        <?php
                            $desc = $detailType === 'expense'
                                ? pm_clean_expense_desc((string)($dr['description'] ?? ''))
                                : (string)($dr['description'] ?? '');
                            $custName = trim((string)($dr['customer_name'] ?? ''));
                            $custNik = preg_replace('/\D+/', '', (string)($dr['customer_nik'] ?? '')) ?? '';
                            $catRaw = strtolower(trim((string)($dr['category'] ?? '')));
                            $isMotorOnly = $detailType === 'expense' && in_array($catRaw, ['cuci', 'servis'], true);
                            $mPlate = trim((string)($dr['motor_plate'] ?? ''));
                            $mModel = trim((string)($dr['motor_model'] ?? ''));
                            $motorLabel = '-';
                            if ($mPlate !== '' || $mModel !== '') {
                                $motorLabel = trim($mPlate . ($mPlate !== '' && $mModel !== '' ? ' - ' : '') . $mModel);
                            }
                            $waktuText = fmt_datetime_dmy_hi((string)($dr['created_at'] ?? ''));
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($waktuText !== '' ? $waktuText : '-') ?></td>
                            <td>
                                <?php if ($detailType === 'income'): ?>
                                    <div style="font-weight:900;"><?= htmlspecialchars($custName !== '' ? $custName : '-') ?></div>
                                    <?php if ($custNik !== ''): ?>
                                        <div style="font-size:10px; color:#475569;"><?= htmlspecialchars($custNik) ?></div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <?= htmlspecialchars((string)($dr['category'] ?? '')) ?>
                                <?php endif; ?>
                            </td>
                            <td class="num">Rp <?= number_format((float)($dr['amount'] ?? 0), 0, ',', '.') ?></td>
                            <td><?= htmlspecialchars($isMotorOnly ? $motorLabel : ($desc !== '' ? $desc : '-')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="pm-recap-screen">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h1 class="pm-page-title mb-0">Cashflow Bulanan</h1>
        <div class="d-flex gap-2 no-print">
            <button class="btn btn-primary btn-sm" type="button" onclick="window.print()">Cetak / PDF</button>
            <a class="btn btn-outline-dark btn-sm js-back" href="<?= htmlspecialchars($backHref) ?>">Kembali</a>
        </div>
    </div>

    <div class="bg-white border rounded-3 p-4 pm-table-card">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-3">
            <div>
                <div class="fw-bold ui-section-title">
                    Detail <?= $detailType === 'income' ? 'Pemasukan' : 'Pengeluaran' ?> (<?= htmlspecialchars($monthDetail) ?>)
                </div>
                <div class="text-muted small">Periode: <?= htmlspecialchars(fmt_date_dmy($monthFirst)) ?> s/d <?= htmlspecialchars(fmt_date_dmy($monthLast)) ?></div>
            </div>
            <div class="text-center bg-white border rounded-3 px-4 py-2">
                <div class="text-muted small mb-2">Total</div>
                <div class="h5 mb-0 mt-1">Rp&nbsp;<?= number_format($detailTotal, 0, ',', '.') ?></div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table pm-rental-table align-middle mb-0 pm-cashflow-activity-table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th><?= $detailType === 'income' ? 'Pelanggan (NIK)' : 'Kategori' ?></th>
                        <th>Nominal</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$detailRows): ?>
                    <tr><td colspan="4" class="text-muted">Belum ada data.</td></tr>
                <?php else: ?>
                    <?php if ($detailType === 'expense' && $detailExpenseGroupKeys): ?>
                        <?php foreach ($detailExpenseGroupKeys as $catKey): ?>
                            <?php
                                $catLabel = $catKey !== '' ? $catKey : 'lainnya';
                                $catTotal = (float)($detailExpenseGroupTotals[$catKey] ?? 0);
                            ?>
                            <tr class="table-light">
                                <td colspan="4" class="fw-semibold d-flex align-items-center justify-content-between">
                                    <span><?= htmlspecialchars(ucwords($catLabel)) ?></span>
                                    <span class="text-muted">Rp&nbsp;<?= number_format($catTotal, 0, ',', '.') ?></span>
                                </td>
                            </tr>
                            <?php foreach (($detailExpenseGroups[$catKey] ?? []) as $dr): ?>
                                <?php
                                    $desc = pm_clean_expense_desc((string)($dr['description'] ?? ''));
                                    $refTable = (string)($dr['ref_table'] ?? '');
                                    $refId = (int)($dr['ref_id'] ?? 0);
                                    $isTx = $refTable === 'transactions' && $refId > 0;
                                    $txHref = $isTx ? ('/pegi/admin/transaction_detail.php?id=' . $refId) : '';
                                    $catRaw = strtolower(trim((string)($dr['category'] ?? '')));
                                    $isMotorOnly = in_array($catRaw, ['cuci', 'servis'], true);
                                    $mPlate = trim((string)($dr['motor_plate'] ?? ''));
                                    $mModel = trim((string)($dr['motor_model'] ?? ''));
                                    $motorLabel = '-';
                                    if ($mPlate !== '' || $mModel !== '') {
                                        $motorLabel = trim($mPlate . ($mPlate !== '' && $mModel !== '' ? ' - ' : '') . $mModel);
                                    }
                                ?>
                                <tr>
                                <?php
                                    $waktuText = fmt_datetime_dmy_hi((string)($dr['created_at'] ?? ''));
                                    $waktuParts = $waktuText !== '' ? explode(' ', $waktuText, 2) : [];
                                    $waktuDate = $waktuParts[0] ?? $waktuText;
                                    $waktuTime = $waktuParts[1] ?? '';
                                ?>
                                <td>
                                    <div class="d-inline-block text-center" style="min-width: 110px;">
                                        <div><?= htmlspecialchars($waktuDate !== '' ? $waktuDate : '-') ?></div>
                                        <?php if ($waktuTime !== ''): ?>
                                            <div class="border-top my-1" style="opacity: .35;"></div>
                                            <div><?= htmlspecialchars($waktuTime) ?></div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                    <td><?= htmlspecialchars((string)($dr['category'] ?? '')) ?></td>
                                    <td>Rp&nbsp;<?= number_format((float)($dr['amount'] ?? 0), 0, ',', '.') ?></td>
                                    <td>
                                        <?php if ($isMotorOnly): ?>
                                            <?= htmlspecialchars($motorLabel) ?>
                                        <?php elseif ($isTx): ?>
                                            <a class="text-decoration-none" href="<?= htmlspecialchars($txHref) ?>"><?= htmlspecialchars((string)($dr['description'] ?? '')) ?></a>
                                        <?php else: ?>
                                            <?= htmlspecialchars($desc) ?>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <?php foreach ($detailRows as $dr): ?>
                            <?php
                                $desc = $detailType === 'expense'
                                    ? pm_clean_expense_desc((string)($dr['description'] ?? ''))
                                    : (string)($dr['description'] ?? '');
                                $refTable = (string)($dr['ref_table'] ?? '');
                                $refId = (int)($dr['ref_id'] ?? 0);
                                $isTx = $refTable === 'transactions' && $refId > 0;
                                $txHref = $isTx ? ('/pegi/admin/transaction_detail.php?id=' . $refId) : '';
                                $custName = trim((string)($dr['customer_name'] ?? ''));
                                $custNik = preg_replace('/\D+/', '', (string)($dr['customer_nik'] ?? '')) ?? '';
                                $catRaw = strtolower(trim((string)($dr['category'] ?? '')));
                                $isMotorOnly = $detailType === 'expense' && in_array($catRaw, ['cuci', 'servis'], true);
                                $mPlate = trim((string)($dr['motor_plate'] ?? ''));
                                $mModel = trim((string)($dr['motor_model'] ?? ''));
                                $motorLabel = '-';
                                if ($mPlate !== '' || $mModel !== '') {
                                    $motorLabel = trim($mPlate . ($mPlate !== '' && $mModel !== '' ? ' - ' : '') . $mModel);
                                }

                                $waktuText = fmt_datetime_dmy_hi((string)($dr['created_at'] ?? ''));
                                $waktuParts = $waktuText !== '' ? explode(' ', $waktuText, 2) : [];
                                $waktuDate = $waktuParts[0] ?? $waktuText;
                                $waktuTime = $waktuParts[1] ?? '';
                            ?>
                            <tr>
                                <td>
                                    <div class="d-inline-block text-center" style="min-width: 110px;">
                                        <div><?= htmlspecialchars($waktuDate !== '' ? $waktuDate : '-') ?></div>
                                        <?php if ($waktuTime !== ''): ?>
                                            <div class="border-top my-1" style="opacity: .35;"></div>
                                            <div><?= htmlspecialchars($waktuTime) ?></div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($detailType === 'income'): ?>
                                        <div class="fw-semibold"><?= htmlspecialchars($custName !== '' ? $custName : '-') ?></div>
                                        <?php if ($custNik !== ''): ?>
                                            <div class="text-muted small"><?= htmlspecialchars($custNik) ?></div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <?= htmlspecialchars((string)($dr['category'] ?? '')) ?>
                                    <?php endif; ?>
                                </td>
                                <td>Rp&nbsp;<?= number_format((float)($dr['amount'] ?? 0), 0, ',', '.') ?></td>
                                <td>
                                    <?php if ($isMotorOnly): ?>
                                        <?= htmlspecialchars($motorLabel) ?>
                                    <?php elseif ($isTx): ?>
                                        <a class="text-decoration-none" href="<?= htmlspecialchars($txHref) ?>"><?= htmlspecialchars((string)($dr['description'] ?? '')) ?></a>
                                    <?php else: ?>
                                        <?= htmlspecialchars($desc) ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    </div>

    <?php
    require_once $basePath . '/layout/footer.php';
    exit;
    ?>
<?php endif; ?>

<style>
@media print {
    html,
    body {
        width: 100% !important;
    }

    nav,
    .sidebar,
    .topbar,
    .offcanvas,
    .offcanvas-backdrop,
    .no-print {
        display: none !important;
    }
    body {
        background: #fff !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    main {
        padding: 0 !important;
        margin: 0 !important;
    }

    .container,
    .container-fluid {
        max-width: 100% !important;
        width: 100% !important;
    }

    .tab-content > .tab-pane {
        display: none !important;
    }
    .tab-content > .active {
        display: block !important;
    }

    .table-responsive {
        overflow: visible !important;
    }

    table {
        width: 100% !important;
    }

    .bg-white {
        box-shadow: none !important;
    }

    .pm-cashflow-activity-table {
        min-width: 0 !important;
        font-size: 11px;
    }

    .pm-cashflow-activity-table th,
    .pm-cashflow-activity-table td {
        white-space: normal !important;
    }

    .pm-cashflow-activity-table th:nth-child(4),
    .pm-cashflow-activity-table td:nth-child(4) {
        min-width: 0 !important;
    }

    .pm-cashflow-activity-table td div[style*="min-width"] {
        min-width: 0 !important;
    }
}

.activity-container-collapsed {
    max-height: 200px;
    overflow-y: auto;
    border: 1px solid #e9ecef;
    border-radius: 0.375rem;
}

.activity-container-expanded {
    max-height: none;
    overflow-y: visible;
    border: 1px solid #e9ecef;
    border-radius: 0.375rem;
}

.activity-container-collapsed::-webkit-scrollbar {
    width: 8px;
}

.activity-container-collapsed::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 4px;
}

.activity-container-collapsed::-webkit-scrollbar-thumb {
    background: #888;
    border-radius: 4px;
}

.activity-container-collapsed::-webkit-scrollbar-thumb:hover {
    background: #555;
}

.pm-cashflow-activity-table th:nth-child(4),
.pm-cashflow-activity-table td:nth-child(4) {
    white-space: nowrap;
    min-width: 360px;
}

.pm-pay-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 2px 10px;
    border-radius: 999px;
    font-weight: 700;
    font-size: 12px;
    line-height: 18px;
    border: 1px solid transparent;
    white-space: nowrap;
}

.pm-pay-badge--cash {
    background: #e7f7ef;
    border-color: #b7ebcd;
    color: #0a6a39;
}

.pm-pay-badge--transfer {
    background: #eef2ff;
    border-color: #c7d2fe;
    color: #3730a3;
}

.pm-income-summary {
    display: flex;
    flex-wrap: wrap;
    justify-content: flex-end;
    gap: 6px;
}

.pm-income-summary .pm-pay-badge {
    font-weight: 800;
}

#js-cashflow-tabs .nav-link {
    color: #8a6a00;
    border: 1px solid rgba(138, 106, 0, 0.35);
}

#js-cashflow-tabs .nav-link:hover,
#js-cashflow-tabs .nav-link:focus {
    color: #6f5400;
    border-color: rgba(138, 106, 0, 0.55);
}

#js-cashflow-tabs .nav-link.active {
    background-color: #b8860b;
    border-color: #b8860b;
    color: #111;
    font-weight: 800;
}

@media (min-width: 768px) and (max-width: 1199.98px) {
    .pm-cashflow-activity-table {
        min-width: 980px;
    }
    .pm-cashflow-activity-table th:nth-child(4),
    .pm-cashflow-activity-table td:nth-child(4) {
        min-width: 460px;
    }
}

@media (max-width: 767.98px) {
    .pm-cashflow-activity-table {
        min-width: 900px;
    }
    .pm-cashflow-activity-table th,
    .pm-cashflow-activity-table td {
        white-space: nowrap;
    }
    .pm-cashflow-activity-table th:nth-child(4),
    .pm-cashflow-activity-table td:nth-child(4) {
        min-width: 360px;
    }
}
</style>

<style>
@media print {
    .pm-cashflow-activity-table,
    .pm-cashflow-activity-table thead,
    .pm-cashflow-activity-table tbody {
        width: 100% !important;
    }

    .pm-cashflow-activity-table {
        border-collapse: collapse !important;
        font-size: 11px !important;
    }

    .pm-cashflow-activity-table thead th {
        background: #e8f1ff !important;
        border: 1px solid #cbd5e1 !important;
        padding: 7px 10px !important;
        font-size: 10px !important;
        font-weight: 900 !important;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: #0f172a !important;
    }

    .pm-cashflow-activity-table td {
        border: 1px solid #cbd5e1 !important;
        padding: 10px 10px !important;
        color: #0f172a !important;
        vertical-align: middle;
        white-space: normal !important;
    }

    .pm-cashflow-activity-table tr {
        page-break-inside: avoid;
    }
}
</style>

<?php
    $printedBy = 'Admin';
    if (function_exists('current_user')) {
        $cu = current_user();
        $nm = trim((string)($cu['name'] ?? ''));
        $em = trim((string)($cu['email'] ?? ''));
        $printedBy = $nm !== '' ? $nm : ($em !== '' ? $em : $printedBy);
    }
?>

<div class="pm-print-only pm-pdf-recap" data-pm-tab="harian" style="padding: 4mm;">
    <div class="pm-pdf-top">
        <div class="right">
            <div class="pm-pdf-title">LAPORAN CASHFLOW</div>
            <div class="pm-pdf-badge">CASHFLOW HARIAN</div>
        </div>
    </div>
    <div class="pm-pdf-divider"></div>
    <div class="pm-pdf-grid">
        <div class="pm-pdf-info">
            <div class="pm-pdf-h">Informasi Rekap</div>
            <div class="pm-pdf-kv">
                <div class="k">Periode</div>
                <div class="v">: <?= htmlspecialchars(fmt_date_dmy((string)$selectedDate)) ?></div>
                <div class="k">Tanggal Cetak</div>
                <div class="v">: <?= htmlspecialchars(date('d F Y H:i:s')) ?></div>
                <div class="k">Dicetak Oleh</div>
                <div class="v">: <?= htmlspecialchars($printedBy) ?></div>
                <div class="k">Total Pemasukan</div>
                <div class="v">: Rp <?= number_format((float)($summaryDaily['total_income'] ?? 0), 0, ',', '.') ?></div>
                <div class="k">Total Pengeluaran</div>
                <div class="v">: Rp <?= number_format($expenseTotal, 0, ',', '.') ?></div>
                <div class="k">Laba</div>
                <div class="v">: Rp <?= number_format($netDaily, 0, ',', '.') ?></div>
            </div>
        </div>
    </div>

    <div class="pm-pdf-section-title">LAPORAN PEMASUKAN</div>
    <table class="pm-pdf-table">
        <thead>
            <tr>
                <th style="width: 150px;">WAKTU</th>
                <th style="width: 150px;">KATEGORI</th>
                <th style="width: 110px;">METODE</th>
                <th class="num" style="width: 150px;">NOMINAL</th>
                <th>KETERANGAN</th>
            </tr>
        </thead>
        <tbody>
        <?php if (!$incomeRows): ?>
            <tr><td colspan="5" class="empty">Belum ada pemasukan pada tanggal ini.</td></tr>
        <?php else: ?>
            <?php
                $incomeGroupsPrint = ['cash' => [], 'transfer' => []];
                foreach ($incomeRows as $r) {
                    $pm = (string)($r['payment_method'] ?? 'cash');
                    $pm = $pm === 'transfer' ? 'transfer' : 'cash';
                    $incomeGroupsPrint[$pm][] = $r;
                }
                $incomeGroupTotalsPrint = [
                    'cash' => $incomeCashTotal,
                    'transfer' => $incomeTransferTotal,
                ];
            ?>
            <?php foreach (['cash', 'transfer'] as $pmKey): ?>
                <?php if (!empty($incomeGroupsPrint[$pmKey])): ?>
                    <?php $pmLabel = $pmKey === 'transfer' ? 'Transfer' : 'Cash'; ?>
                    <tr class="pm-pdf-subrow">
                        <td colspan="5"><?= htmlspecialchars($pmLabel) ?> — Rp <?= number_format((float)($incomeGroupTotalsPrint[$pmKey] ?? 0), 0, ',', '.') ?></td>
                    </tr>
                    <?php foreach ($incomeGroupsPrint[$pmKey] as $r): ?>
                        <tr>
                            <td><?= htmlspecialchars(fmt_datetime_dmy_hi((string)($r['created_at'] ?? ''))) ?></td>
                            <td><?= htmlspecialchars((string)($r['category'] ?? '')) ?></td>
                            <td><?= htmlspecialchars($pmLabel) ?></td>
                            <td class="num">Rp <?= number_format((float)($r['amount'] ?? 0), 0, ',', '.') ?></td>
                            <td><?= htmlspecialchars((string)($r['description'] ?? '')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>

    <div class="pm-pdf-section-title">LAPORAN PENGELUARAN</div>
    <table class="pm-pdf-table">
        <thead>
            <tr>
                <th style="width: 150px;">WAKTU</th>
                <th style="width: 170px;">KATEGORI</th>
                <th class="num" style="width: 170px;">NOMINAL</th>
                <th>KETERANGAN</th>
            </tr>
        </thead>
        <tbody>
        <?php if (!$expenseRows): ?>
            <tr><td colspan="4" class="empty">Belum ada pengeluaran pada tanggal ini.</td></tr>
        <?php else: ?>
            <?php
                $expenseGroupsPrint = [];
                foreach ($expenseRows as $r) {
                    $raw = strtolower(trim((string)($r['category'] ?? '')));
                    $key = $raw !== '' ? $raw : 'lainnya';
                    $label = $raw !== '' ? (string)($r['category'] ?? '') : 'Lainnya';
                    if (str_contains($raw, 'operasional') || str_contains($raw, 'operational')) {
                        $key = 'operasional';
                        $label = 'Operasional';
                    } elseif (str_contains($raw, 'cuci') || str_contains($raw, 'washing') || str_contains($raw, 'wash')) {
                        $key = 'cuci';
                        $label = 'Cuci';
                    } elseif (str_contains($raw, 'servis') || str_contains($raw, 'service') || str_contains($raw, 'maintenance')) {
                        $key = 'servis';
                        $label = 'Servis';
                    }

                    if (!isset($expenseGroupsPrint[$key])) {
                        $expenseGroupsPrint[$key] = ['label' => $label, 'rows' => [], 'total' => 0.0];
                    }
                    $expenseGroupsPrint[$key]['rows'][] = $r;
                    $expenseGroupsPrint[$key]['total'] += (float)($r['amount'] ?? 0);
                }
                $prio = ['operasional' => 10, 'cuci' => 20, 'servis' => 30, 'lainnya' => 999];
                uksort($expenseGroupsPrint, static function (string $a, string $b) use ($expenseGroupsPrint, $prio): int {
                    $pa = $prio[$a] ?? 200;
                    $pb = $prio[$b] ?? 200;
                    if ($pa !== $pb) {
                        return $pa <=> $pb;
                    }
                    return strcasecmp((string)($expenseGroupsPrint[$a]['label'] ?? $a), (string)($expenseGroupsPrint[$b]['label'] ?? $b));
                });
            ?>
            <?php foreach ($expenseGroupsPrint as $g): ?>
                <tr class="pm-pdf-subrow">
                    <td colspan="4"><?= htmlspecialchars((string)($g['label'] ?? '-')) ?> — Rp <?= number_format((float)($g['total'] ?? 0), 0, ',', '.') ?></td>
                </tr>
                <?php foreach (($g['rows'] ?? []) as $r): ?>
                    <?php $desc = pm_clean_expense_desc((string)($r['description'] ?? '')); ?>
                    <tr>
                        <td><?= htmlspecialchars(fmt_datetime_dmy_hi((string)($r['created_at'] ?? ''))) ?></td>
                        <td><?= htmlspecialchars((string)($r['category'] ?? '')) ?></td>
                        <td class="num">Rp <?= number_format((float)($r['amount'] ?? 0), 0, ',', '.') ?></td>
                        <td><?= htmlspecialchars($desc) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="pm-print-only pm-pdf-recap" data-pm-tab="bulanan" style="padding: 4mm;">
    <div class="pm-pdf-top">
        <div class="right">
            <div class="pm-pdf-title">LAPORAN CASHFLOW</div>
            <div class="pm-pdf-badge">CASHFLOW BULANAN</div>
        </div>
    </div>
    <div class="pm-pdf-divider"></div>
    <div class="pm-pdf-grid">
        <div class="pm-pdf-info">
            <div class="pm-pdf-h">Informasi Rekap</div>
            <div class="pm-pdf-kv">
                <div class="k">Periode</div>
                <div class="v">: <?= htmlspecialchars(($startDate ? fmt_date_dmy((string)$startDate) : '-') . ' - ' . ($endDate ? fmt_date_dmy((string)$endDate) : '-')) ?></div>
                <div class="k">Tanggal Cetak</div>
                <div class="v">: <?= htmlspecialchars(date('d F Y H:i:s')) ?></div>
                <div class="k">Dicetak Oleh</div>
                <div class="v">: <?= htmlspecialchars($printedBy) ?></div>
                <div class="k">Total Pemasukan</div>
                <div class="v">: Rp <?= number_format($incomeTotalMonthly, 0, ',', '.') ?></div>
                <div class="k">Total Pengeluaran</div>
                <div class="v">: Rp <?= number_format($expenseTotalMonthly, 0, ',', '.') ?></div>
                <div class="k">Laba</div>
                <div class="v">: Rp <?= number_format($netMonthly, 0, ',', '.') ?></div>
            </div>
        </div>
    </div>

    <div class="pm-pdf-section-title">RINGKASAN BULANAN</div>
    <table class="pm-pdf-table">
        <thead>
            <tr>
                <th style="width: 150px;">BULAN</th>
                <th class="num" style="width: 170px;">PEMASUKAN</th>
                <th class="num" style="width: 170px;">PENGELUARAN</th>
                <th class="num" style="width: 170px;">LABA</th>
            </tr>
        </thead>
        <tbody>
        <?php if (!$rowsMonthly): ?>
            <tr><td colspan="4" class="empty">Belum ada data cashflow bulanan.</td></tr>
        <?php else: ?>
            <?php foreach ($rowsMonthly as $r): ?>
                <?php
                    $income = (float)($r['total_income'] ?? 0);
                    $expense = (float)($r['total_expense'] ?? 0);
                    $y = (int)($r['y'] ?? 0);
                    $m = (int)($r['m'] ?? 0);
                    $label = ($y > 0 && $m > 0) ? sprintf('%04d-%02d', $y, $m) : '-';
                    $net = $income - $expense;
                ?>
                <tr>
                    <td><?= htmlspecialchars($label) ?></td>
                    <td class="num">Rp <?= number_format($income, 0, ',', '.') ?></td>
                    <td class="num">Rp <?= number_format($expense, 0, ',', '.') ?></td>
                    <td class="num">Rp <?= number_format($net, 0, ',', '.') ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>

    <div class="pm-pdf-section-title">LAPORAN PEMASUKAN</div>
    <table class="pm-pdf-table">
        <thead>
            <tr>
                <th style="width: 150px;">BULAN</th>
                <th class="num" style="width: 220px;">PEMASUKAN</th>
            </tr>
        </thead>
        <tbody>
        <?php if (!$rowsMonthly): ?>
            <tr><td colspan="2" class="empty">Belum ada data pemasukan.</td></tr>
        <?php else: ?>
            <?php foreach ($rowsMonthly as $r): ?>
                <?php
                    $income = (float)($r['total_income'] ?? 0);
                    $y = (int)($r['y'] ?? 0);
                    $m = (int)($r['m'] ?? 0);
                    $label = ($y > 0 && $m > 0) ? sprintf('%04d-%02d', $y, $m) : '-';
                ?>
                <tr>
                    <td><?= htmlspecialchars($label) ?></td>
                    <td class="num">Rp <?= number_format($income, 0, ',', '.') ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>

    <div class="pm-pdf-section-title">LAPORAN PENGELUARAN</div>
    <table class="pm-pdf-table">
        <thead>
            <tr>
                <th style="width: 150px;">BULAN</th>
                <th class="num" style="width: 220px;">PENGELUARAN</th>
            </tr>
        </thead>
        <tbody>
        <?php if (!$rowsMonthly): ?>
            <tr><td colspan="2" class="empty">Belum ada data pengeluaran.</td></tr>
        <?php else: ?>
            <?php foreach ($rowsMonthly as $r): ?>
                <?php
                    $expense = (float)($r['total_expense'] ?? 0);
                    $y = (int)($r['y'] ?? 0);
                    $m = (int)($r['m'] ?? 0);
                    $label = ($y > 0 && $m > 0) ? sprintf('%04d-%02d', $y, $m) : '-';
                ?>
                <tr>
                    <td><?= htmlspecialchars($label) ?></td>
                    <td class="num">Rp <?= number_format($expense, 0, ',', '.') ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="pm-print-only pm-pdf-recap" data-pm-tab="tahunan" style="padding: 4mm;">
    <div class="pm-pdf-top">
        <div class="right">
            <div class="pm-pdf-title">LAPORAN CASHFLOW</div>
            <div class="pm-pdf-badge">CASHFLOW TAHUNAN</div>
        </div>
    </div>
    <div class="pm-pdf-divider"></div>
    <div class="pm-pdf-grid">
        <div class="pm-pdf-info">
            <div class="pm-pdf-h">Informasi Rekap</div>
            <div class="pm-pdf-kv">
                <div class="k">Periode</div>
                <div class="v">: <?= htmlspecialchars(($startY !== null ? (string)$startY : '-') . ' - ' . ($endY !== null ? (string)$endY : '-')) ?></div>
                <div class="k">Tanggal Cetak</div>
                <div class="v">: <?= htmlspecialchars(date('d F Y H:i:s')) ?></div>
                <div class="k">Dicetak Oleh</div>
                <div class="v">: <?= htmlspecialchars($printedBy) ?></div>
                <div class="k">Total Pemasukan</div>
                <div class="v">: Rp <?= number_format($incomeTotalYearly, 0, ',', '.') ?></div>
                <div class="k">Total Pengeluaran</div>
                <div class="v">: Rp <?= number_format($expenseTotalYearly, 0, ',', '.') ?></div>
                <div class="k">Laba</div>
                <div class="v">: Rp <?= number_format($netYearly, 0, ',', '.') ?></div>
            </div>
        </div>
    </div>

    <div class="pm-pdf-section-title">LAPORAN PEMASUKAN</div>
    <table class="pm-pdf-table">
        <thead>
            <tr>
                <th style="width: 150px;">TAHUN</th>
                <th class="num" style="width: 220px;">PEMASUKAN</th>
            </tr>
        </thead>
        <tbody>
        <?php if (!$rowsYearly): ?>
            <tr><td colspan="2" class="empty">Belum ada data pemasukan.</td></tr>
        <?php else: ?>
            <?php foreach ($rowsYearly as $r): ?>
                <?php
                    $income = (float)($r['total_income'] ?? 0);
                    $y = (int)($r['y'] ?? 0);
                ?>
                <tr>
                    <td><?= htmlspecialchars($y > 0 ? (string)$y : '-') ?></td>
                    <td class="num">Rp <?= number_format($income, 0, ',', '.') ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>

    <div class="pm-pdf-section-title">LAPORAN PENGELUARAN</div>
    <table class="pm-pdf-table">
        <thead>
            <tr>
                <th style="width: 150px;">TAHUN</th>
                <th class="num" style="width: 220px;">PENGELUARAN</th>
            </tr>
        </thead>
        <tbody>
        <?php if (!$rowsYearly): ?>
            <tr><td colspan="2" class="empty">Belum ada data pengeluaran.</td></tr>
        <?php else: ?>
            <?php foreach ($rowsYearly as $r): ?>
                <?php
                    $expense = (float)($r['total_expense'] ?? 0);
                    $y = (int)($r['y'] ?? 0);
                ?>
                <tr>
                    <td><?= htmlspecialchars($y > 0 ? (string)$y : '-') ?></td>
                    <td class="num">Rp <?= number_format($expense, 0, ',', '.') ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="pm-recap-screen">
<div class="d-flex align-items-center justify-content-between mb-3 no-print">
    <h1 class="pm-page-title mb-0">Cashflow</h1>
    <div class="d-flex gap-2">
        <button class="btn btn-primary btn-sm no-print" type="button" onclick="window.print()">Cetak / PDF</button>
    </div>
</div>

<ul class="nav nav-pills gap-2 mb-3 no-print" id="js-cashflow-tabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link <?= $tab === 'harian' ? 'active' : '' ?>" id="tab-harian-btn" data-bs-toggle="tab" data-bs-target="#tab-harian" type="button" role="tab">Harian</button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link <?= $tab === 'bulanan' ? 'active' : '' ?>" id="tab-bulanan-btn" data-bs-toggle="tab" data-bs-target="#tab-bulanan" type="button" role="tab">Bulanan</button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link <?= $tab === 'tahunan' ? 'active' : '' ?>" id="tab-tahunan-btn" data-bs-toggle="tab" data-bs-target="#tab-tahunan" type="button" role="tab">Tahunan</button>
    </li>
</ul>

<div class="tab-content" id="js-cashflow-tab-content">
    <div class="tab-pane fade <?= $tab === 'harian' ? 'show active' : '' ?>" id="tab-harian" role="tabpanel" aria-labelledby="tab-harian-btn" tabindex="0">
        <div class="mb-3">
            <div class="text-muted">Tanggal: <?= htmlspecialchars(fmt_date_dmy((string)$selectedDate)) ?></div>
        </div>

        <div class="bg-white border rounded-3 p-3 mb-3">
            <form class="row g-2 align-items-end no-print" method="get">
                <input type="hidden" name="tab" value="harian">
                <div class="col-12">
                    <label class="form-label" for="js-cf-date">Tanggal</label>
                    <input class="form-control"
                           id="js-cf-date"
                           type="date"
                           name="date"
                           value="<?= htmlspecialchars((string)$selectedDate) ?>"
                           onclick="this.showPicker && this.showPicker()"
                           onchange="this.form.submit()">
                </div>
            </form>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <div class="bg-white border rounded-3 p-3">
                    <div class="small" style="color: #000;">Total Pemasukan</div>
                    <div class="h4 mb-0" style="color: #000;">Rp&nbsp;<?= number_format((float)($summaryDaily['total_income'] ?? 0), 0, ',', '.') ?></div>
                    <div class="d-flex flex-column gap-2 mt-2">
                        <span class="pm-pay-badge pm-pay-badge--cash" style="width: fit-content;">Cash: Rp <?= number_format($incomeCashTotal, 0, ',', '.') ?></span>
                        <span class="pm-pay-badge pm-pay-badge--transfer" style="width: fit-content;">Transfer: Rp <?= number_format($incomeTransferTotal, 0, ',', '.') ?></span>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="bg-white border rounded-3 p-3">
                    <div class="small" style="color: #000;">Total Pengeluaran</div>
                    <div class="h4 mb-0" style="color: #000;">Rp&nbsp;<?= number_format((float)($summaryDaily['total_expense'] ?? 0), 0, ',', '.') ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="bg-white border rounded-3 p-3">
                    <div class="small" style="color: #000;">Laba</div>
                    <div class="h4 mb-0" style="color: #000;">Rp&nbsp;<?= number_format($netDaily, 0, ',', '.') ?></div>
                </div>
            </div>
        </div>

        <div class="bg-white border rounded-3 p-3 mb-3 no-print">
            <canvas id="js-cashflow-chart-daily" style="max-height: 300px;"></canvas>
        </div>

        <div class="row g-3">
            <div class="col-12">
                <div class="bg-white border rounded-3 p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="d-flex align-items-center gap-2">
                            <div class="fw-semibold">Laporan Pemasukan</div>
                            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" id="js-income-toggle" aria-expanded="false" title="Buka/Tutup semua">
                                <span id="js-income-toggle-icon" style="display:inline-block; transition:transform 200ms ease; font-size: 14px;">▼</span>
                            </button>
                        </div>
                        <div class="text-muted small pm-income-summary">
                            <span class="pm-pay-badge pm-pay-badge--cash">Cash: Rp&nbsp;<?= number_format($incomeCashTotal, 0, ',', '.') ?></span>
                            <span class="pm-pay-badge pm-pay-badge--transfer">Transfer: Rp&nbsp;<?= number_format($incomeTransferTotal, 0, ',', '.') ?></span>
                            <span class="pm-pay-badge">Total: Rp&nbsp;<?= number_format($incomeTotal, 0, ',', '.') ?></span>
                        </div>
                    </div>
                    <div id="js-income-container" class="activity-container-collapsed">
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0 pm-cashflow-activity-table">
                                <thead>
                                    <tr>
                                        <th>Waktu</th>
                                        <th>Kategori</th>
                                        <th>Metode</th>
                                        <th>Nominal</th>
                                        <th>Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php if (!$incomeRows): ?>
                                    <tr><td colspan="5" class="text-muted">Belum ada pemasukan pada tanggal ini.</td></tr>
                                <?php else: ?>
                                    <?php
                                        $incomeGroups = ['cash' => [], 'transfer' => []];
                                        foreach ($incomeRows as $r) {
                                            $pm = (string)($r['payment_method'] ?? 'cash');
                                            $pm = $pm === 'transfer' ? 'transfer' : 'cash';
                                            $incomeGroups[$pm][] = $r;
                                        }
                                        $incomeGroupTotals = [
                                            'cash' => $incomeCashTotal,
                                            'transfer' => $incomeTransferTotal,
                                        ];
                                    ?>
                                    <?php foreach (['cash', 'transfer'] as $pmKey): ?>
                                        <?php if (!empty($incomeGroups[$pmKey])): ?>
                                            <?php
                                                $pmLabel = $pmKey === 'transfer' ? 'Transfer' : 'Cash';
                                                $pmBadgeClass = $pmKey === 'transfer' ? 'pm-pay-badge--transfer' : 'pm-pay-badge--cash';
                                            ?>
                                            <tr class="table-light">
                                                <td colspan="5" class="fw-semibold d-flex align-items-center justify-content-between">
                                                    <span><?= htmlspecialchars($pmLabel) ?></span>
                                                    <span class="text-muted">Rp&nbsp;<?= number_format((float)($incomeGroupTotals[$pmKey] ?? 0), 0, ',', '.') ?></span>
                                                </td>
                                            </tr>
                                            <?php foreach ($incomeGroups[$pmKey] as $r): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars(fmt_datetime_dmy_hi((string)($r['created_at'] ?? ''))) ?></td>
                                                    <td><?= htmlspecialchars((string)($r['category'] ?? '')) ?></td>
                                                    <td><span class="pm-pay-badge <?= $pmBadgeClass ?>"><?= htmlspecialchars($pmLabel) ?></span></td>
                                                    <td>Rp&nbsp;<?= number_format((float)($r['amount'] ?? 0), 0, ',', '.') ?></td>
                                                    <td><?= htmlspecialchars((string)($r['description'] ?? '')) ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <div class="bg-white border rounded-3 p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="d-flex align-items-center gap-2">
                            <div class="fw-semibold">Laporan Pengeluaran</div>
                            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" id="js-expense-toggle" aria-expanded="false" title="Buka/Tutup semua">
                                <span id="js-expense-toggle-icon" style="display:inline-block; transition:transform 200ms ease; font-size: 14px;">▼</span>
                            </button>
                        </div>
                        <div class="text-muted small">Total: Rp&nbsp;<?= number_format($expenseTotal, 0, ',', '.') ?></div>
                    </div>
                    <div id="js-expense-container" class="activity-container-collapsed">
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0 pm-cashflow-activity-table">
                                <thead>
                                    <tr>
                                        <th>Waktu</th>
                                        <th>Kategori</th>
                                        <th>Nominal</th>
                                        <th>Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php if (!$expenseRows): ?>
                                    <tr><td colspan="4" class="text-muted">Belum ada pengeluaran pada tanggal ini.</td></tr>
                                <?php else: ?>
                                    <?php
                                        $expenseGroups = [];
                                        foreach ($expenseRows as $r) {
                                            $raw = strtolower(trim((string)($r['category'] ?? '')));
                                            $key = $raw !== '' ? $raw : 'lainnya';
                                            $label = $raw !== '' ? (string)($r['category'] ?? '') : 'Lainnya';
                                            if (str_contains($raw, 'operasional') || str_contains($raw, 'operational')) {
                                                $key = 'operasional';
                                                $label = 'Operasional';
                                            } elseif (str_contains($raw, 'cuci') || str_contains($raw, 'washing') || str_contains($raw, 'wash')) {
                                                $key = 'cuci';
                                                $label = 'Cuci';
                                            } elseif (str_contains($raw, 'servis') || str_contains($raw, 'service') || str_contains($raw, 'maintenance')) {
                                                $key = 'servis';
                                                $label = 'Servis';
                                            }

                                            if (!isset($expenseGroups[$key])) {
                                                $expenseGroups[$key] = ['label' => $label, 'rows' => [], 'total' => 0.0];
                                            }
                                            $expenseGroups[$key]['rows'][] = $r;
                                            $expenseGroups[$key]['total'] += (float)($r['amount'] ?? 0);
                                        }
                                        $prio = ['operasional' => 10, 'cuci' => 20, 'servis' => 30, 'lainnya' => 999];
                                        uksort($expenseGroups, static function (string $a, string $b) use ($expenseGroups, $prio): int {
                                            $pa = $prio[$a] ?? 200;
                                            $pb = $prio[$b] ?? 200;
                                            if ($pa !== $pb) {
                                                return $pa <=> $pb;
                                            }
                                            return strcasecmp((string)($expenseGroups[$a]['label'] ?? $a), (string)($expenseGroups[$b]['label'] ?? $b));
                                        });
                                    ?>
                                    <?php foreach ($expenseGroups as $g): ?>
                                        <tr class="table-light">
                                            <td colspan="4" class="fw-semibold d-flex align-items-center justify-content-between">
                                                <span><?= htmlspecialchars((string)($g['label'] ?? '-')) ?></span>
                                                <span class="text-muted">Rp&nbsp;<?= number_format((float)($g['total'] ?? 0), 0, ',', '.') ?></span>
                                            </td>
                                        </tr>
                                        <?php foreach (($g['rows'] ?? []) as $r): ?>
                                            <?php $desc = pm_clean_expense_desc((string)($r['description'] ?? '')); ?>
                                            <tr>
                                                <td><?= htmlspecialchars(fmt_datetime_dmy_hi((string)($r['created_at'] ?? ''))) ?></td>
                                                <td><?= htmlspecialchars((string)($r['category'] ?? '')) ?></td>
                                                <td>Rp&nbsp;<?= number_format((float)($r['amount'] ?? 0), 0, ',', '.') ?></td>
                                                <td><?= htmlspecialchars($desc) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="tab-pane fade <?= $tab === 'bulanan' ? 'show active' : '' ?>" id="tab-bulanan" role="tabpanel" aria-labelledby="tab-bulanan-btn" tabindex="0">
        <div class="mb-3">
            <div class="text-muted">Periode: <?= htmlspecialchars($startDate ? fmt_date_dmy((string)$startDate) : '-') ?> s/d <?= htmlspecialchars($endDate ? fmt_date_dmy((string)$endDate) : '-') ?></div>
        </div>

        <div class="bg-white border rounded-3 p-3 mb-3">
            <form class="row g-2 align-items-end no-print" method="get">
                <input type="hidden" name="tab" value="bulanan">
                <div class="col-md-6">
                    <label class="form-label" for="js-cf-start">Dari</label>
                    <input class="form-control"
                           id="js-cf-start"
                           type="date"
                           name="start"
                           value="<?= htmlspecialchars((string)$startDate) ?>"
                           onclick="this.showPicker && this.showPicker()"
                           onchange="this.form.submit()">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="js-cf-end">Sampai</label>
                    <input class="form-control"
                           id="js-cf-end"
                           type="date"
                           name="end"
                           value="<?= htmlspecialchars((string)$endDate) ?>"
                           onclick="this.showPicker && this.showPicker()"
                           onchange="this.form.submit()">
                </div>
            </form>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <div class="bg-white border rounded-3 p-3">
                    <div class="small" style="color: #000;">Total Pemasukan</div>
                    <div class="h4 mb-0" style="color: #000;">Rp&nbsp;<?= number_format((float)($summaryMonthly['total_income'] ?? 0), 0, ',', '.') ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="bg-white border rounded-3 p-3">
                    <div class="small" style="color: #000;">Total Pengeluaran</div>
                    <div class="h4 mb-0" style="color: #000;">Rp&nbsp;<?= number_format((float)($summaryMonthly['total_expense'] ?? 0), 0, ',', '.') ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="bg-white border rounded-3 p-3">
                    <div class="small" style="color: #000;">Laba</div>
                    <div class="h4 mb-0" style="color: #000;">Rp&nbsp;<?= number_format($netMonthly, 0, ',', '.') ?></div>
                </div>
            </div>
        </div>

        <div class="bg-white border rounded-3 p-3 mb-3 no-print">
            <canvas id="js-cashflow-chart-monthly" style="max-height: 300px;"></canvas>
        </div>

        <div class="row g-3">
            <div class="col-12">
                <div class="bg-white border rounded-3 p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="fw-semibold">Laporan Pemasukan</div>
                        <div class="text-muted small">Total: Rp&nbsp;<?= number_format($incomeTotalMonthly, 0, ',', '.') ?></div>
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
                            <?php if (!$rowsMonthly): ?>
                                <tr><td colspan="2" class="text-muted">Belum ada data pemasukan.</td></tr>
                            <?php else: ?>
                                <?php foreach ($rowsMonthly as $r): ?>
                                    <?php
                                        $income = (float)($r['total_income'] ?? 0);
                                        $y = (int)($r['y'] ?? 0);
                                        $m = (int)($r['m'] ?? 0);
                                        $label = ($y > 0 && $m > 0) ? sprintf('%04d-%02d', $y, $m) : '-';
                                        $href = '/pegi/admin/cashflow/harian.php?' . http_build_query(array_filter([
                                            'tab' => 'bulanan',
                                            'start' => $startDate,
                                            'end' => $endDate,
                                            'month' => $label !== '-' ? $label : null,
                                            'type' => 'income',
                                        ], static fn($v) => $v !== null && $v !== ''));
                                    ?>
                                    <tr>
                                        <td><?= htmlspecialchars($label) ?></td>
                                        <td>
                                            <?php if ($label !== '-'): ?>
                                                <a class="text-decoration-none" href="<?= htmlspecialchars($href) ?>">Rp&nbsp;<?= number_format($income, 0, ',', '.') ?></a>
                                            <?php else: ?>
                                                Rp&nbsp;<?= number_format($income, 0, ',', '.') ?>
                                            <?php endif; ?>
                                        </td>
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
                        <div class="text-muted small">Total: Rp&nbsp;<?= number_format($expenseTotalMonthly, 0, ',', '.') ?></div>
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
                            <?php if (!$rowsMonthly): ?>
                                <tr><td colspan="2" class="text-muted">Belum ada data pengeluaran.</td></tr>
                            <?php else: ?>
                                <?php foreach ($rowsMonthly as $r): ?>
                                    <?php
                                        $expense = (float)($r['total_expense'] ?? 0);
                                        $y = (int)($r['y'] ?? 0);
                                        $m = (int)($r['m'] ?? 0);
                                        $label = ($y > 0 && $m > 0) ? sprintf('%04d-%02d', $y, $m) : '-';
                                        $href = '/pegi/admin/cashflow/harian.php?' . http_build_query(array_filter([
                                            'tab' => 'bulanan',
                                            'start' => $startDate,
                                            'end' => $endDate,
                                            'month' => $label !== '-' ? $label : null,
                                            'type' => 'expense',
                                        ], static fn($v) => $v !== null && $v !== ''));
                                    ?>
                                    <tr>
                                        <td><?= htmlspecialchars($label) ?></td>
                                        <td>
                                            <?php if ($label !== '-'): ?>
                                                <a class="text-decoration-none" href="<?= htmlspecialchars($href) ?>">Rp&nbsp;<?= number_format($expense, 0, ',', '.') ?></a>
                                            <?php else: ?>
                                                Rp&nbsp;<?= number_format($expense, 0, ',', '.') ?>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="tab-pane fade <?= $tab === 'tahunan' ? 'show active' : '' ?>" id="tab-tahunan" role="tabpanel" aria-labelledby="tab-tahunan-btn" tabindex="0">
        <div class="mb-3">
            <div class="text-muted">Periode: <?= htmlspecialchars($startY !== null ? (string)$startY : '-') ?> s/d <?= htmlspecialchars($endY !== null ? (string)$endY : '-') ?></div>
        </div>

        <div class="bg-white border rounded-3 p-3 mb-3">
            <form class="row g-2 align-items-end no-print" method="get">
                <input type="hidden" name="tab" value="tahunan">
                <div class="col-md-6">
                    <label class="form-label" for="js-cf-start-year">Dari Tahun</label>
                    <input class="form-control"
                           id="js-cf-start-year"
                           type="number"
                           name="start_year"
                           min="2000"
                           max="2100"
                           value="<?= htmlspecialchars((string)$startY) ?>"
                           onchange="this.form.submit()">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="js-cf-end-year">Sampai Tahun</label>
                    <input class="form-control"
                           id="js-cf-end-year"
                           type="number"
                           name="end_year"
                           min="2000"
                           max="2100"
                           value="<?= htmlspecialchars((string)$endY) ?>"
                           onchange="this.form.submit()">
                </div>
            </form>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <div class="bg-white border rounded-3 p-3">
                    <div class="small" style="color: #000;">Total Pemasukan</div>
                    <div class="h4 mb-0" style="color: #000;">Rp&nbsp;<?= number_format((float)($summaryYearly['total_income'] ?? 0), 0, ',', '.') ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="bg-white border rounded-3 p-3">
                    <div class="small" style="color: #000;">Total Pengeluaran</div>
                    <div class="h4 mb-0" style="color: #000;">Rp&nbsp;<?= number_format((float)($summaryYearly['total_expense'] ?? 0), 0, ',', '.') ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="bg-white border rounded-3 p-3">
                    <div class="small" style="color: #000;">Laba</div>
                    <div class="h4 mb-0" style="color: #000;">Rp&nbsp;<?= number_format($netYearly, 0, ',', '.') ?></div>
                </div>
            </div>
        </div>

        <div class="bg-white border rounded-3 p-3 mb-3 no-print">
            <canvas id="js-cashflow-chart-yearly" style="max-height: 300px;"></canvas>
        </div>

        <div class="row g-3">
            <div class="col-12">
                <div class="bg-white border rounded-3 p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="fw-semibold">Laporan Pemasukan</div>
                        <div class="text-muted small">Total: Rp&nbsp;<?= number_format($incomeTotalYearly, 0, ',', '.') ?></div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Tahun</th>
                                    <th>Pemasukan</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if (!$rowsYearly): ?>
                                <tr><td colspan="2" class="text-muted">Belum ada data pemasukan.</td></tr>
                            <?php else: ?>
                                <?php foreach ($rowsYearly as $r): ?>
                                    <?php
                                        $income = (float)($r['total_income'] ?? 0);
                                        $y = (int)($r['y'] ?? 0);
                                    ?>
                                    <tr>
                                        <td><?= htmlspecialchars($y > 0 ? (string)$y : '-') ?></td>
                                        <td>Rp&nbsp;<?= number_format($income, 0, ',', '.') ?></td>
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
                        <div class="text-muted small">Total: Rp&nbsp;<?= number_format($expenseTotalYearly, 0, ',', '.') ?></div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Tahun</th>
                                    <th>Pengeluaran</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if (!$rowsYearly): ?>
                                <tr><td colspan="2" class="text-muted">Belum ada data pengeluaran.</td></tr>
                            <?php else: ?>
                                <?php foreach ($rowsYearly as $r): ?>
                                    <?php
                                        $expense = (float)($r['total_expense'] ?? 0);
                                        $y = (int)($r['y'] ?? 0);
                                    ?>
                                    <tr>
                                        <td><?= htmlspecialchars($y > 0 ? (string)$y : '-') ?></td>
                                        <td>Rp&nbsp;<?= number_format($expense, 0, ',', '.') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</div>

<script>
(() => {
    const charts = [];

    const daily = document.getElementById('js-cashflow-chart-daily');
    if (daily) {
        charts.push(new Chart(daily, {
            type: 'doughnut',
            data: {
                labels: ['Pemasukan', 'Pengeluaran'],
                datasets: [{
                    data: [<?= $incomeTotal ?>, <?= $expenseTotal ?>],
                    backgroundColor: ['#198754', '#dc3545'],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } }
            }
        }));
    }

    const monthly = document.getElementById('js-cashflow-chart-monthly');
    if (monthly) {
        const labels = <?= json_encode(array_reverse(array_map(static function (array $r): string {
            $y = (int)($r['y'] ?? 0);
            $m = (int)($r['m'] ?? 0);
            return ($y > 0 && $m > 0) ? sprintf('%04d-%02d', $y, $m) : '-';
        }, $rowsMonthly))) ?>;
        const inc = <?= json_encode(array_reverse(array_map(static fn(array $r): float => (float)($r['total_income'] ?? 0), $rowsMonthly))) ?>;
        const exp = <?= json_encode(array_reverse(array_map(static fn(array $r): float => (float)($r['total_expense'] ?? 0), $rowsMonthly))) ?>;

        charts.push(new Chart(monthly, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    { label: 'Pemasukan', data: inc, backgroundColor: '#198754' },
                    { label: 'Pengeluaran', data: exp, backgroundColor: '#dc3545' }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { y: { beginAtZero: true } },
                plugins: { legend: { position: 'bottom' } }
            }
        }));
    }

    const yearly = document.getElementById('js-cashflow-chart-yearly');
    if (yearly) {
        const labels = <?= json_encode(array_reverse(array_map(static fn(array $r): string => ((int)($r['y'] ?? 0)) > 0 ? (string)(int)$r['y'] : '-', $rowsYearly))) ?>;
        const inc = <?= json_encode(array_reverse(array_map(static fn(array $r): float => (float)($r['total_income'] ?? 0), $rowsYearly))) ?>;
        const exp = <?= json_encode(array_reverse(array_map(static fn(array $r): float => (float)($r['total_expense'] ?? 0), $rowsYearly))) ?>;

        charts.push(new Chart(yearly, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    { label: 'Pemasukan', data: inc, backgroundColor: '#198754' },
                    { label: 'Pengeluaran', data: exp, backgroundColor: '#dc3545' }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { y: { beginAtZero: true } },
                plugins: { legend: { position: 'bottom' } }
            }
        }));
    }

    const qs = new URLSearchParams(window.location.search);
    const tab = qs.get('tab') || 'harian';
    const btn = document.querySelector('[data-bs-target="#tab-' + tab + '"]');
    if (btn && window.bootstrap && bootstrap.Tab) {
        const t = new bootstrap.Tab(btn);
        t.show();
    }

    const syncTabParam = (tabName) => {
        try {
            document.documentElement.dataset.pmPrintTab = String(tabName || 'harian');
        } catch {
        }
        try {
            const url = new URL(window.location.href);
            url.searchParams.set('tab', String(tabName || 'harian'));
            window.history.replaceState({}, '', url.pathname + '?' + url.searchParams.toString());
        } catch {
        }
    };

    syncTabParam(tab);

    document.addEventListener('shown.bs.tab', (e) => {
        const t = e.target;
        if (t instanceof HTMLElement) {
            const target = (t.getAttribute('data-bs-target') || '').trim();
            const m = target.match(/^#tab-(.+)$/);
            if (m && m[1]) {
                syncTabParam(m[1]);
            }
        }
        for (const c of charts) c.resize();
    });

    const incomeToggleBtn = document.getElementById('js-income-toggle');
    const incomeContainer = document.getElementById('js-income-container');
    const incomeToggleIcon = document.getElementById('js-income-toggle-icon');
    if (incomeToggleBtn && incomeContainer && incomeToggleIcon) {
        incomeToggleBtn.addEventListener('click', () => {
            const isExpanded = incomeContainer.classList.contains('activity-container-expanded');
            if (isExpanded) {
                incomeContainer.classList.remove('activity-container-expanded');
                incomeContainer.classList.add('activity-container-collapsed');
                incomeToggleIcon.style.transform = 'rotate(0deg)';
                incomeToggleBtn.setAttribute('aria-expanded', 'false');
            } else {
                incomeContainer.classList.remove('activity-container-collapsed');
                incomeContainer.classList.add('activity-container-expanded');
                incomeToggleIcon.style.transform = 'rotate(180deg)';
                incomeToggleBtn.setAttribute('aria-expanded', 'true');
            }
        });
    }

    const expenseToggleBtn = document.getElementById('js-expense-toggle');
    const expenseContainer = document.getElementById('js-expense-container');
    const expenseToggleIcon = document.getElementById('js-expense-toggle-icon');
    if (expenseToggleBtn && expenseContainer && expenseToggleIcon) {
        expenseToggleBtn.addEventListener('click', () => {
            const isExpanded = expenseContainer.classList.contains('activity-container-expanded');
            if (isExpanded) {
                expenseContainer.classList.remove('activity-container-expanded');
                expenseContainer.classList.add('activity-container-collapsed');
                expenseToggleIcon.style.transform = 'rotate(0deg)';
                expenseToggleBtn.setAttribute('aria-expanded', 'false');
            } else {
                expenseContainer.classList.remove('activity-container-collapsed');
                expenseContainer.classList.add('activity-container-expanded');
                expenseToggleIcon.style.transform = 'rotate(180deg)';
                expenseToggleBtn.setAttribute('aria-expanded', 'true');
            }
        });
    }
})();
</script>

<?php require_once $basePath . '/layout/footer.php'; ?>
