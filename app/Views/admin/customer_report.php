<?php
declare(strict_types=1);

$basePath = $basePath ?? dirname(__DIR__, 3);
$q = $q ?? trim((string)($_GET['q'] ?? ''));
$allCustomers = $allCustomers ?? [];
$transactions = $transactions ?? [];
$summary = $summary ?? ['total_rentals' => 0, 'total_days' => 0, 'total_amount' => 0.0];

if (!function_exists('color_to_css')) {
    function color_to_css(?string $color): ?string
    {
        $c = strtolower(trim((string)$color));
        $c = str_replace([' ', '_'], '-', $c);
        if ($c === '') {
            return null;
        }
        $map = [
            'hitam' => '#000000',
            'putih' => '#ffffff',
            'merah' => '#dc3545',
            'biru' => '#0d6efd',
            'hijau' => '#198754',
            'kuning' => '#ffc107',
            'abu' => '#6c757d',
            'abu-abu' => '#6c757d',
            'abuabu' => '#6c757d',
            'silver' => '#adb5bd',
            'coklat' => '#8b4513',
            'orange' => '#fd7e14',
            'ungu' => '#6f42c1',
            'gold' => '#d4af37',
            'emas' => '#d4af37',
        ];
        return $map[$c] ?? null;
    }
}

if (!function_exists('css_to_bg_style')) {
    function css_to_bg_style(?string $css): string
    {
        $hex = trim((string)$css);
        if ($hex === '' || !preg_match('/^#([0-9a-f]{6})$/i', $hex)) {
            return '';
        }
        $h = ltrim($hex, '#');
        $r = hexdec(substr($h, 0, 2));
        $g = hexdec(substr($h, 2, 2));
        $b = hexdec(substr($h, 4, 2));
        $yiq = (($r * 299) + ($g * 587) + ($b * 114)) / 1000;
        $text = $yiq < 128 ? '#fff' : '#000';
        return 'background-color: ' . $hex . '; color:' . $text . ';';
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
?>

<?php
    $printedBy = 'Admin';
    if (function_exists('current_user')) {
        $cu = current_user();
        $nm = trim((string)($cu['name'] ?? ''));
        $em = trim((string)($cu['email'] ?? ''));
        $printedBy = $nm !== '' ? $nm : ($em !== '' ? $em : $printedBy);
    }

    $periodStart = '-';
    $periodEnd = '-';
    if ($transactions) {
        $minD = null;
        $maxD = null;
        foreach ($transactions as $t) {
            $d = trim((string)($t['transaction_date'] ?? ''));
            if ($d === '') continue;
            $minD = $minD === null || $d < $minD ? $d : $minD;
            $maxD = $maxD === null || $d > $maxD ? $d : $maxD;
        }
        if ($minD !== null) $periodStart = date('d F Y', strtotime($minD));
        if ($maxD !== null) $periodEnd = date('d F Y', strtotime($maxD));
    }

    $customerCount = is_array($allCustomers) ? count($allCustomers) : 0;
    $totalContributionAll = 0.0;
    foreach ($allCustomers as $c) {
        $totalContributionAll += (float)($c['total_amount'] ?? 0);
    }
?>

<?php if ($q !== ''): ?>
    <div class="pm-print-only pm-pdf-recap" style="padding: 4mm;">
        <div class="pm-pdf-top">
            <div class="right">
                <div class="pm-pdf-title">REKAPAN TRANSAKSI<br>PELANGGAN</div>
                <div class="pm-pdf-badge"><?= htmlspecialchars('NAMA ' . strtoupper((string)$q)) ?></div>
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
                    <div class="k">Total Sewa</div>
                    <div class="v">: <?= number_format((int)($summary['total_rentals'] ?? 0)) ?> kali</div>
                    <div class="k">Total Hari</div>
                    <div class="v">: <?= number_format((int)($summary['total_days'] ?? 0)) ?> hari</div>
                </div>
            </div>
            <div class="pm-pdf-total">
                <div class="k">TOTAL TRANSAKSI</div>
                <div class="v">Rp <?= number_format((float)($summary['total_amount'] ?? 0), 0, ',', '.') ?></div>
            </div>
        </div>

        <div class="pm-pdf-section-title">DETAIL TRANSAKSI</div>
        <table class="pm-pdf-table">
            <thead>
                <tr>
                    <th style="width: 120px;">TANGGAL</th>
                    <th style="width: 260px;">MOTOR</th>
                    <th style="width: 90px;">DURASI</th>
                    <th class="num" style="width: 120px;">TARIF/HARI</th>
                    <th class="num" style="width: 130px;">TOTAL</th>
                    <th>CATATAN</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$transactions): ?>
                <tr><td colspan="6" class="empty">Tidak ada data untuk nama tersebut.</td></tr>
            <?php else: ?>
                <?php foreach ($transactions as $t): ?>
                    <?php
                        $motorModel = (string)($t['model'] ?? '');
                        $motorColor = trim((string)($t['motor_color'] ?? ''));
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
                        $plate = trim((string)($t['plate_number'] ?? ''));
                        $model = trim((string)($t['model'] ?? ''));
                        $dateRaw = trim((string)($t['transaction_date'] ?? ''));
                        $dateLabel = $dateRaw !== '' ? date('d/m/Y', strtotime($dateRaw)) : '-';
                        $days = (int)($t['rent_days'] ?? 0);
                        $rate = (float)($t['daily_rate'] ?? 0);
                        $total = (float)($t['total_amount'] ?? 0);
                        $notes = trim((string)($t['notes'] ?? ''));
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
                        <td><?= number_format($days) ?> hari</td>
                        <td class="num">Rp <?= number_format($rate, 0, ',', '.') ?></td>
                        <td class="num">Rp <?= number_format($total, 0, ',', '.') ?></td>
                        <td><?= htmlspecialchars($notes !== '' ? $notes : '-') ?></td>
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
<?php else: ?>
    <div class="pm-print-only pm-pdf-recap" style="padding: 4mm;">
        <div class="pm-pdf-top">
            <div class="right">
                <div class="pm-pdf-title">DAFTAR PELANGGAN</div>
                <div class="pm-pdf-badge">SEMUA PELANGGAN</div>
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
                    <div class="k">Jumlah Pelanggan</div>
                    <div class="v">: <?= number_format($customerCount) ?></div>
                </div>
            </div>
            <div class="pm-pdf-total">
                <div class="k">TOTAL KONTRIBUSI</div>
                <div class="v">Rp <?= number_format($totalContributionAll, 0, ',', '.') ?></div>
            </div>
        </div>
        <div class="pm-pdf-section-title">RINGKASAN PELANGGAN</div>
        <table class="pm-pdf-table">
            <thead>
                <tr>
                    <th style="width: 60px;">NO</th>
                    <th style="width: 260px;">NAMA</th>
                    <th style="width: 160px;">TOTAL SEWA</th>
                    <th style="width: 160px;">TOTAL HARI</th>
                    <th class="num" style="width: 180px;">KONTRIBUSI</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($allCustomers)): ?>
                <tr><td colspan="5" class="empty">Belum ada data pelanggan.</td></tr>
            <?php else: ?>
                <?php $no = 1; foreach ($allCustomers as $cust): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td>
                            <div style="font-weight:900;"><?= htmlspecialchars((string)($cust['customer_name'] ?? '')) ?></div>
                            <div style="font-size:10px; color:#475569;">NIK: <?= htmlspecialchars((string)($cust['customer_nik'] ?? '-')) ?></div>
                        </td>
                        <td><?= number_format((int)($cust['total_rentals'] ?? 0)) ?> kali</td>
                        <td><?= number_format((int)($cust['total_days'] ?? 0)) ?> hari</td>
                        <td class="num">Rp <?= number_format((float)($cust['total_amount'] ?? 0), 0, ',', '.') ?></td>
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
<?php endif; ?>

<div class="pm-recap-screen">
<div class="d-flex align-items-center justify-content-between mb-3">
    <h1 class="h4 mb-0">Detail Transaksi</h1>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-primary btn-sm d-print-none" onclick="window.print()">Cetak PDF</button>
        <a href="<?= $q !== '' ? '/pegi/admin/customer_report.php' : '/pegi/admin/dashboard.php?view=detail' ?>" class="btn btn-outline-secondary btn-sm d-print-none js-back">Kembali</a>
    </div>
</div>

<style>
@media print {
    details > summary { display: none !important; }
    details:not([open]) > *:not(summary) { display: block !important; }
}

@media (max-width: 992px) {
    .pm-history-table {
        min-width: 1020px;
    }

    .pm-history-table th,
    .pm-history-table td {
        white-space: nowrap;
    }

    .pm-history-table th:nth-child(2),
    .pm-history-table td:nth-child(2) {
        min-width: 240px;
        white-space: normal;
    }

    .pm-history-table th:nth-child(4),
    .pm-history-table td:nth-child(4) {
        min-width: 150px;
    }

    .pm-history-table th:nth-child(5),
    .pm-history-table td:nth-child(5) {
        min-width: 160px;
    }
}

.premium-mobility .pm-history-table th.pm-notes-cell,
.premium-mobility .pm-history-table td.pm-notes-cell {
    text-align: left !important;
}

@media (max-width: 768px) {
    .pm-customer-table {
        min-width: 980px;
    }

    .pm-customer-table th,
    .pm-customer-table td {
        white-space: nowrap;
    }

    .pm-customer-table th:nth-child(2),
    .pm-customer-table td:nth-child(2) {
        min-width: 220px;
        white-space: normal;
    }

    .pm-customer-table th:nth-child(3),
    .pm-customer-table td:nth-child(3) {
        min-width: 190px;
    }

    .pm-customer-table th:nth-child(4),
    .pm-customer-table td:nth-child(4) {
        min-width: 180px;
    }

    .pm-customer-table th:nth-child(5),
    .pm-customer-table td:nth-child(5) {
        min-width: 200px;
    }

    .pm-customer-table th:nth-child(6),
    .pm-customer-table td:nth-child(6) {
        min-width: 130px;
    }
}
</style>

<?php if ($q !== ''): ?>
    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="bg-white border rounded-3 p-3 text-center">
                <div class="small uppercase fw-bold" style="color: #000;">Total Sewa</div>
                <div class="h3 mb-0" style="color: #000;"><?= number_format((int)$summary['total_rentals']) ?></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="bg-white border rounded-3 p-3 text-center">
                <div class="small uppercase fw-bold" style="color: #000;">Total Hari</div>
                <div class="h3 mb-0" style="color: #000;"><?= number_format((int)$summary['total_days']) ?></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="bg-white border rounded-3 p-3 text-center">
                <div class="small uppercase fw-bold" style="color: #000;">Total Transaksi</div>
                <?php
                    $totalAmount = (float)($summary['total_amount'] ?? 0);
                    $isTotal200k = abs($totalAmount - 200000) < 0.00001;
                    $totalAmountStyle = $isTotal200k ? 'color: #198754;' : 'color: #000;';
                ?>
                <div class="h3 mb-0" style="<?= $totalAmountStyle ?>">Rp <?= number_format($totalAmount, 0, ',', '.') ?></div>
            </div>
        </div>
    </div>

    <div class="bg-white border rounded-3 p-3">
        <h2 class="h6 mb-3">Riwayat Sewa: <?= htmlspecialchars($q) ?></h2>
        <div class="table-responsive">
            <table class="table table-sm table-bordered align-middle text-center mb-0 pm-history-table">
                <thead class="table-dark">
                    <tr>
                        <th class="align-middle" style="width: 130px;">Tanggal</th>
                        <th class="align-middle" style="min-width: 220px;">Motor</th>
                        <th class="align-middle" style="width: 110px;">Durasi</th>
                        <th class="align-middle" style="width: 130px; white-space: nowrap;">Tarif/Hari</th>
                        <th class="align-middle" style="width: 140px;">Total</th>
                        <th class="align-middle pm-notes-cell" style="min-width: 260px;">Catatan</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$transactions): ?>
                    <tr><td colspan="6" class="text-muted text-center">Tidak ada data untuk nama tersebut.</td></tr>
                <?php else: ?>
                    <?php foreach ($transactions as $t): ?>
                        <?php
                            $motorModel = (string)($t['model'] ?? '');
                            $motorColor = trim((string)($t['motor_color'] ?? ''));
                            $effectiveColor = $motorColor !== '' ? $motorColor : infer_color_from_model($motorModel);
                            $motorCss = color_to_css($effectiveColor);
                            $motorBgStyle = css_to_bg_style($motorCss);
                            $motorBgStyleBgOnly = preg_replace('/(?<!-)color\s*:\s*[^;]+;?/i', '', $motorBgStyle) ?? '';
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
                                default => ($motorCss ?: '#94A3B8'),
                            };
                        ?>
                        <tr>
                            <td><?= htmlspecialchars(fmt_date_dmy((string)($t['transaction_date'] ?? ''))) ?></td>
                            <td>
                                <div class="pm-motor-box pm-motor-box--center">
                                    <div class="pm-motor-btn">
                                        <span class="pm-motor-dot" style="background: <?= htmlspecialchars($motorDotColor) ?>;"></span>
                                        <span class="pm-motor-lines">
                                            <span class="pm-motor-plate"><?= htmlspecialchars((string)($t['plate_number'] ?? '-')) ?></span>
                                            <span class="pm-motor-model"><?= htmlspecialchars((string)($t['model'] ?? '-')) ?></span>
                                        </span>
                                    </div>
                                </div>
                            </td>
                            <td><?= number_format((int)($t['effective_rent_days'] ?? 0)) ?> hari</td>
                            <td>Rp&nbsp;<?= number_format((float)($t['daily_rate'] ?? 0), 0, ',', '.') ?></td>
                            <td>Rp&nbsp;<?= number_format((float)($t['total_amount'] ?? 0), 0, ',', '.') ?></td>
                            <td class="pm-notes-cell">
                                <?php
                                    $rawNotes = trim((string)($t['notes'] ?? ''));
                                    $noteItems = preg_split("/\\s*\\|\\s*|\\R+/", $rawNotes) ?: [];
                                    $noteItems = array_values(array_filter(array_map('trim', $noteItems), static fn($v) => $v !== ''));
                                    $noteCount = count($noteItems);
                                    $notePreview = array_slice($noteItems, 0, 2);
                                    $noteRest = array_slice($noteItems, 2);
                                ?>
                                <?php if (!$noteItems): ?>
                                    <span class="text-muted">-</span>
                                <?php else: ?>
                                    <ul class="mb-1 ps-3 small">
                                        <?php foreach ($notePreview as $it): ?>
                                            <li><?= htmlspecialchars($it) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                    <?php if ($noteCount > 2): ?>
                                        <?php $notesId = 'js-notes-details-' . (int)($t['id'] ?? 0); ?>
                                        <details id="<?= htmlspecialchars($notesId) ?>">
                                            <summary class="d-none">Lihat semua</summary>
                                            <ul class="mb-0 mt-2 ps-3 small">
                                                <?php foreach ($noteRest as $it): ?>
                                                    <li><?= htmlspecialchars($it) ?></li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </details>
                                        <div class="text-end mt-1">
                                            <div class="d-inline-flex align-items-center gap-2">
                                                <button type="button" class="btn btn-link p-0 small fw-semibold js-notes-toggle" data-notes-target="<?= htmlspecialchars($notesId) ?>" style="color: #000;">
                                                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" style="width:16px;height:16px;">
                                                        <path d="m6 9 6 6 6-6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                                                    </svg>
                                                </button>
                                                <button type="button" class="btn btn-link p-0 small text-secondary fw-semibold d-none js-notes-close" data-notes-target="<?= htmlspecialchars($notesId) ?>">
                                                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" style="width:16px;height:16px;">
                                                        <path d="m18 15-6-6-6 6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                                                    </svg>
                                                </button>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php else: ?>
    <div class="bg-white border rounded-3 p-3">
        <h2 class="h6 mb-3 border-bottom pb-2 fw-bold" style="color: #000;">Daftar Semua Pelanggan</h2>
        <div class="table-responsive">
            <table class="table table-sm table-bordered align-middle text-center mb-0 pm-customer-table">
                <thead class="table-dark">
                    <tr>
                        <th class="align-middle" style="width: 80px;">No</th>
                        <th class="align-middle" style="min-width: 220px;">Nama Pelanggan</th>
                        <th class="align-middle" style="width: 180px;">Total Frekuensi Sewa</th>
                        <th class="align-middle" style="width: 170px;">Total Durasi (Hari)</th>
                        <th class="align-middle" style="width: 190px;">Total Kontribusi (Rp)</th>
                        <th class="align-middle d-print-none" style="width: 120px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($allCustomers)): ?>
                        <tr><td colspan="6" class="text-muted p-3">Belum ada data pelanggan.</td></tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($allCustomers as $cust): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td class="fw-bold">
                                    <?= htmlspecialchars((string)($cust['customer_name'] ?? '')) ?>
                                    <div class="small text-muted fw-normal">
                                        NIK: <?= htmlspecialchars((string)($cust['customer_nik'] ?? '-')) ?>
                                    </div>
                                </td>
                                <td><?= number_format((int)($cust['total_rentals'] ?? 0)) ?> kali</td>
                                <td><?= number_format((int)($cust['total_days'] ?? 0)) ?> hari</td>
                                <td class="text-success fw-bold">Rp <?= number_format((float)($cust['total_amount'] ?? 0), 0, ',', '.') ?></td>
                                <td class="d-print-none">
                                    <a href="/pegi/admin/customer_report.php?q=<?= urlencode((string)($cust['customer_name'] ?? '')) ?>" class="btn btn-sm btn-primary">Lihat Rekapan</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

 </div>

<script>
(() => {
  document.querySelectorAll('.js-notes-toggle').forEach((btn) => {
    if (!(btn instanceof HTMLButtonElement)) return;
    btn.setAttribute('aria-label', 'Lihat semua');
    btn.setAttribute('title', 'Lihat semua');
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      const targetId = btn.getAttribute('data-notes-target') || '';
      const el = targetId ? document.getElementById(targetId) : null;
      if (el instanceof HTMLDetailsElement) {
        el.open = true;
        btn.classList.add('d-none');
        const wrap = btn.closest('div');
        const closeBtn = wrap ? wrap.querySelector('.js-notes-close[data-notes-target="' + CSS.escape(targetId) + '"]') : null;
        if (closeBtn instanceof HTMLButtonElement) {
          closeBtn.classList.remove('d-none');
          closeBtn.setAttribute('aria-label', 'Tutup');
          closeBtn.setAttribute('title', 'Tutup');
        }
      }
    });
  });

  document.querySelectorAll('.js-notes-close').forEach((btn) => {
    if (!(btn instanceof HTMLButtonElement)) return;
    btn.setAttribute('aria-label', 'Tutup');
    btn.setAttribute('title', 'Tutup');
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      const targetId = btn.getAttribute('data-notes-target') || '';
      const el = targetId ? document.getElementById(targetId) : null;
      if (el instanceof HTMLDetailsElement) {
        el.open = false;
      }
      btn.classList.add('d-none');
      const wrap = btn.closest('div');
      const openBtn = wrap ? wrap.querySelector('.js-notes-toggle[data-notes-target="' + CSS.escape(targetId) + '"]') : null;
      if (openBtn instanceof HTMLButtonElement) {
        openBtn.classList.remove('d-none');
      }
    });
  });
})();
</script>

<?php require_once $basePath . '/layout/footer.php'; ?>
