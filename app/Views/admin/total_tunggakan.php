<?php
declare(strict_types=1);

$basePath = $basePath ?? dirname(__DIR__, 3);
$summary = $summary ?? ['tx_count' => 0, 'customer_count' => 0, 'total_outstanding' => 0];
$rows = $rows ?? [];

if (!function_exists('fmt_id_date_only')) {
    function fmt_id_date_only(?string $ymd): string
    {
        $s = trim((string)$ymd);
        if ($s === '') {
            return '-';
        }
        $dt = \DateTime::createFromFormat('Y-m-d', $s);
        return $dt ? $dt->format('d/m/Y') : $s;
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

if (!function_exists('motor_dot_color')) {
    function motor_dot_color(?string $motorColor, ?string $model): string
    {
        $effectiveColor = trim((string)($motorColor ?? ''));
        if ($effectiveColor === '') {
            $effectiveColor = infer_color_from_model($model);
        }
        $key = strtolower(trim((string)$effectiveColor));
        $key = str_replace([' ', '_'], '-', $key);
        return match ($key) {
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
    }
}

require_once $basePath . '/layout/header.php';
?>

<?php
    $printedBy = 'Admin';
    if (function_exists('current_user')) {
        $cu = current_user();
        $nm = trim((string)($cu['name'] ?? ''));
        $em = trim((string)($cu['email'] ?? ''));
        $printedBy = $nm !== '' ? $nm : ($em !== '' ? $em : $printedBy);
    }
    $reportBadge = 'LAPORAN TOTAL TUNGGAKAN';
?>

<div class="pm-print-only pm-pdf-recap" style="padding: 4mm;">
    <div class="pm-pdf-top">
        <div class="right">
            <div class="pm-pdf-title">TOTAL TUNGGAKAN</div>
            <div class="pm-pdf-badge"><?= htmlspecialchars($reportBadge) ?></div>
        </div>
    </div>
    <div class="pm-pdf-divider"></div>
    <div class="pm-pdf-grid">
        <div class="pm-pdf-info">
            <div class="pm-pdf-h">Informasi Rekap</div>
            <div class="pm-pdf-kv">
                <div class="k">Tanggal Cetak</div>
                <div class="v">: <?= htmlspecialchars(date('d F Y H:i:s')) ?></div>
                <div class="k">Dicetak Oleh</div>
                <div class="v">: <?= htmlspecialchars($printedBy) ?></div>
                <div class="k">Transaksi Menunggak</div>
                <div class="v">: <?= number_format((int)($summary['tx_count'] ?? 0)) ?></div>
                <div class="k">Jumlah Pelanggan</div>
                <div class="v">: <?= number_format((int)($summary['customer_count'] ?? 0)) ?></div>
            </div>
        </div>
        <div class="pm-pdf-total">
            <div class="k">TOTAL TUNGGAKAN</div>
            <div class="v">Rp <?= number_format((float)($summary['total_outstanding'] ?? 0), 0, ',', '.') ?></div>
        </div>
    </div>
    <div class="pm-pdf-section-title">RINCIAN TUNGGAKAN (BELUM DIBAYAR)</div>
    <table class="pm-pdf-table">
        <thead>
            <tr>
                <th style="width: 120px;">TANGGAL</th>
                <th style="width: 240px;">PELANGGAN</th>
                <th style="width: 260px;">MOTOR</th>
                <th class="num" style="width: 130px;">TOTAL</th>
                <th class="num" style="width: 130px;">DIBAYAR</th>
                <th class="num" style="width: 140px;">TUNGGAKAN</th>
                <th style="width: 120px;">STATUS</th>
            </tr>
        </thead>
        <tbody>
        <?php if (!$rows): ?>
            <tr><td colspan="7" class="empty">Tidak ada tunggakan.</td></tr>
        <?php else: ?>
            <?php foreach ($rows as $r): ?>
                <?php
                    $status = (string)($r['rental_status'] ?? 'active');
                    $motorPlate = trim((string)($r['plate_number'] ?? ''));
                    $motorModel = trim((string)($r['model'] ?? ''));
                    $motorDotColor = motor_dot_color((string)($r['motor_color'] ?? ''), $motorModel);
                    $nik = trim((string)($r['customer_nik'] ?? ''));
                ?>
                <tr>
                    <td><?= htmlspecialchars(fmt_id_date_only($r['transaction_date'] ?? null)) ?></td>
                    <td>
                        <div style="font-weight:900;"><?= htmlspecialchars((string)($r['customer_name'] ?? '-')) ?></div>
                        <div style="font-size:10px; color:#475569;">NIK: <?= htmlspecialchars($nik !== '' ? $nik : '-') ?></div>
                    </td>
                    <td>
                        <div class="pm-pdf-motor">
                            <span class="pm-pdf-dot" style="background: <?= htmlspecialchars($motorDotColor) ?>;"></span>
                            <div>
                                <div class="plate"><?= htmlspecialchars($motorPlate !== '' ? $motorPlate : '-') ?></div>
                                <div class="model"><?= htmlspecialchars($motorModel !== '' ? $motorModel : '-') ?></div>
                            </div>
                        </div>
                    </td>
                    <td class="num">Rp <?= number_format((float)($r['total_amount'] ?? 0), 0, ',', '.') ?></td>
                    <td class="num">Rp <?= number_format((float)($r['paid_amount'] ?? 0), 0, ',', '.') ?></td>
                    <td class="num">Rp <?= number_format((float)($r['outstanding_amount'] ?? 0), 0, ',', '.') ?></td>
                    <td><?= $status === 'active' ? 'Aktif' : 'Non-aktif' ?></td>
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

<div class="pm-recap-screen">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h1 class="h4 mb-0">Total Tunggakan</h1>
        <div class="d-flex gap-2 no-print">
            <a href="/pegi/admin/dashboard.php?view=detail" class="btn btn-outline-secondary btn-sm">Kembali</a>
            <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">Print / PDF</button>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="bg-white border rounded-3 p-3 text-center">
                <div class="small uppercase fw-bold" style="color: #000 !important;">Total Tunggakan</div>
                <div class="h3 mb-0" style="color: #dc3545 !important;">Rp <?= number_format((float)($summary['total_outstanding'] ?? 0), 0, ',', '.') ?></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="bg-white border rounded-3 p-3 text-center">
                <div class="small uppercase fw-bold" style="color: #000;">Transaksi Menunggak</div>
                <div class="h3 mb-0" style="color: #000;"><?= number_format((int)($summary['tx_count'] ?? 0)) ?></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="bg-white border rounded-3 p-3 text-center">
                <div class="small uppercase fw-bold" style="color: #000;">Jumlah Pelanggan</div>
                <div class="h3 mb-0" style="color: #000;"><?= number_format((int)($summary['customer_count'] ?? 0)) ?></div>
            </div>
        </div>
    </div>

    <div class="bg-white border rounded-3 p-3">
        <h2 class="h6 mb-3 border-bottom pb-2 fw-bold" style="color: #000;">Rincian Tunggakan (Belum Dibayar)</h2>
        <div class="table-responsive">
            <table class="table table-sm table-bordered text-center align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th class="align-middle" style="width: 130px;">Tanggal</th>
                        <th class="align-middle" style="min-width: 220px;">Pelanggan</th>
                        <th class="align-middle" style="min-width: 220px;">Motor</th>
                        <th class="align-middle" style="min-width: 160px; white-space: nowrap;">Total</th>
                        <th class="align-middle" style="min-width: 160px; white-space: nowrap;">Sudah Dibayar</th>
                        <th class="align-middle" style="min-width: 170px; white-space: nowrap;">Tunggakan</th>
                        <th class="align-middle" style="width: 130px;">Status Sewa</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$rows): ?>
                    <tr><td colspan="7" class="text-muted p-3">Tidak ada tunggakan.</td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $r): ?>
                        <?php
                            $status = (string)($r['rental_status'] ?? 'active');
                            $motorPlate = trim((string)($r['plate_number'] ?? ''));
                            $motorModel = trim((string)($r['model'] ?? ''));
                            $motorDotColor = motor_dot_color((string)($r['motor_color'] ?? ''), $motorModel);
                            $nik = trim((string)($r['customer_nik'] ?? ''));
                        ?>
                        <tr>
                            <td><?= htmlspecialchars(fmt_id_date_only($r['transaction_date'] ?? null)) ?></td>
                            <td class="fw-bold">
                                <?= htmlspecialchars((string)($r['customer_name'] ?? '-')) ?>
                                <div class="small text-muted fw-normal">NIK: <?= htmlspecialchars($nik !== '' ? $nik : '-') ?></div>
                            </td>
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
                            <td><span class="text-nowrap">Rp <?= number_format((float)($r['total_amount'] ?? 0), 0, ',', '.') ?></span></td>
                            <td>
                                <span class="badge" style="background-color: #198754; color: #fff; border: 1px solid #198754; white-space: nowrap;">
                                    Rp <?= number_format((float)($r['paid_amount'] ?? 0), 0, ',', '.') ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge" style="background-color: #dc3545; color: #fff; border: 1px solid #dc3545; white-space: nowrap;">
                                    Rp <?= number_format((float)($r['outstanding_amount'] ?? 0), 0, ',', '.') ?>
                                </span>
                            </td>
                            <td>
                                <span class="pm-status-pill <?= $status === 'active' ? 'pm-status-pill--active' : 'pm-status-pill--inactive' ?>">
                                    <?= $status === 'active' ? 'Aktif' : 'Non-aktif' ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once $basePath . '/layout/footer.php'; ?>
