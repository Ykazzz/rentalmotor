<?php
declare(strict_types=1);

$basePath = $basePath ?? dirname(__DIR__, 3);
$user = $user ?? null;
$role = $role ?? '';
$isAdmin = $isAdmin ?? false;
$txId = $txId ?? (int)($_GET['id'] ?? 0);
$transaction = $transaction ?? null;
$installments = $installments ?? [];
$allTransactions = $allTransactions ?? [];
$primaryCustomerTx = $primaryCustomerTx ?? null;
$editErrors = $editErrors ?? [];
$editSuccess = $editSuccess ?? '';
$qCustomer = $qCustomer ?? trim((string)($_GET['q_customer'] ?? ''));
$qNik = $qNik ?? preg_replace('/\D+/', '', (string)($_GET['q_nik'] ?? '')) ?? '';
$custNik = $custNik ?? preg_replace('/\D+/', '', (string)($_GET['cust_nik'] ?? '')) ?? '';
$custName = $custName ?? trim((string)($_GET['cust_name'] ?? ''));
$returnTo = trim((string)($_GET['return'] ?? ''));
$backHref = '/pegi/admin/transaction_detail.php';
if ($returnTo !== '' && str_starts_with($returnTo, '/pegi/')) {
    $backHref = $returnTo;
}
$isDetailView = ($txId > 0 || $custNik !== '' || $custName !== '');
$customerTransactions = $customerTransactions ?? [];
$customerSummary = $customerSummary ?? [];
$customerGroups = $customerGroups ?? [];
$allMotors = $allMotors ?? [];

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
    if ($txId > 0 && is_array($transaction)) {
        $d = trim((string)($transaction['transaction_date'] ?? ''));
        if ($d !== '') {
            $periodStart = date('d F Y', strtotime($d));
            $periodEnd = $periodStart;
        }
    } elseif ($customerTransactions) {
        $minD = null;
        $maxD = null;
        foreach ($customerTransactions as $ct) {
            $d = trim((string)($ct['transaction_date'] ?? ''));
            if ($d === '') continue;
            $minD = $minD === null || $d < $minD ? $d : $minD;
            $maxD = $maxD === null || $d > $maxD ? $d : $maxD;
        }
        if ($minD !== null) $periodStart = date('d F Y', strtotime($minD));
        if ($maxD !== null) $periodEnd = date('d F Y', strtotime($maxD));
    }
?>

<?php if ($isDetailView): ?>
    <div class="pm-print-only pm-pdf-recap" style="padding: 4mm;">
        <div class="pm-pdf-top">
            <div class="right">
                <div class="pm-pdf-title"><?= $txId > 0 ? 'DETAIL TRANSAKSI' : 'DATA KONSUMEN' ?></div>
                <div class="pm-pdf-badge">
                    <?php if ($txId > 0): ?>
                        <?= htmlspecialchars('TRANSAKSI #' . $txId) ?>
                    <?php else: ?>
                        <?= htmlspecialchars('PELANGGAN ' . strtoupper($custName !== '' ? $custName : ($custNik !== '' ? $custNik : '-'))) ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="pm-pdf-divider"></div>
        <?php if ($txId > 0 && is_array($transaction)): ?>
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
                        <div class="k">Nama Pelanggan</div>
                        <div class="v">: <?= htmlspecialchars((string)($transaction['customer_name'] ?? '-')) ?></div>
                        <div class="k">NIK</div>
                        <div class="v">: <?= htmlspecialchars((string)($transaction['customer_nik'] ?? '-')) ?></div>
                    </div>
                </div>
                <div class="pm-pdf-total">
                    <div class="k">TOTAL BIAYA</div>
                    <div class="v">Rp <?= number_format((float)($transaction['total_amount'] ?? 0), 0, ',', '.') ?></div>
                </div>
            </div>
        <?php else: ?>
            <?php
                $printCustomerName = (string)($customerSummary['customer_name'] ?? '');
                if ($printCustomerName === '') {
                    $printCustomerName = $custName !== '' ? $custName : '-';
                }
                $printCustomerNik = (string)($customerSummary['customer_nik'] ?? '');
                if ($printCustomerNik === '') {
                    $printCustomerNik = $custNik !== '' ? $custNik : '-';
                }
                $printCustomerPhone = (string)($customerSummary['customer_phone'] ?? '');
                if ($printCustomerPhone === '' && is_array($primaryCustomerTx)) {
                    $printCustomerPhone = (string)($primaryCustomerTx['customer_phone'] ?? '');
                }
                if ($printCustomerPhone === '') {
                    $printCustomerPhone = '-';
                }
                $printCustomerAddress = (string)($customerSummary['customer_address'] ?? '');
                if ($printCustomerAddress === '' && is_array($primaryCustomerTx)) {
                    $printCustomerAddress = (string)($primaryCustomerTx['customer_address'] ?? '');
                }
                if ($printCustomerAddress === '') {
                    $printCustomerAddress = '-';
                }
                $printKtpPath = '';
                if (is_array($primaryCustomerTx)) {
                    $printKtpPath = (string)($primaryCustomerTx['ktp_photo_path'] ?? '');
                } elseif (!empty($customerTransactions) && is_array($customerTransactions[0] ?? null)) {
                    $printKtpPath = (string)($customerTransactions[0]['ktp_photo_path'] ?? '');
                }
                $printTotalOutstanding = (float)($customerSummary['total_outstanding'] ?? 0);
            ?>
            <div class="pm-pdf-grid">
                <div class="pm-pdf-info">
                    <div class="pm-pdf-h" style="font-size: 20px;">Data Pelanggan</div>
                    <div class="pm-pdf-kv" style="font-size: 18px; grid-template-columns: 170px 1fr;">
                        <div class="k">Nama</div>
                        <div class="v">: <?= htmlspecialchars($printCustomerName) ?></div>
                        <div class="k">NIK</div>
                        <div class="v">: <?= htmlspecialchars($printCustomerNik) ?></div>
                        <div class="k">No. HP</div>
                        <div class="v">: <?= htmlspecialchars($printCustomerPhone) ?></div>
                        <div class="k">Alamat</div>
                        <div class="v">: <?= htmlspecialchars($printCustomerAddress) ?></div>
                    </div>
                    <div style="margin-top: 14px;">
                        <div class="pm-pdf-total" style="flex: 0 0 auto; text-align: center;">
                            <div class="k">TOTAL TUNGGAKAN</div>
                            <div class="v">Rp <?= number_format($printTotalOutstanding, 0, ',', '.') ?></div>
                        </div>
                    </div>
                </div>
                <div class="pm-pdf-photo-wrap" style="margin-top: 0;">
                    <div class="pm-pdf-photo-title">Foto KTP</div>
                    <?php if ($printKtpPath !== ''): ?>
                        <?php $ktpVer = substr(sha1($printKtpPath), 0, 10); ?>
                        <img src="/pegi/<?= htmlspecialchars($printKtpPath) ?>?v=<?= htmlspecialchars($ktpVer) ?>" class="pm-pdf-photo" style="max-width: 70mm;" alt="KTP">
                    <?php else: ?>
                        <div class="pm-pdf-photo-empty" style="max-width: 70mm;">Belum ada foto KTP.</div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($txId > 0 && is_array($transaction)): ?>
            <div class="pm-pdf-section-title">RIWAYAT PEMBAYARAN / CICILAN</div>
            <table class="pm-pdf-table">
                <thead>
                    <tr>
                        <th style="width: 60px;">NO</th>
                        <th style="width: 140px;">TANGGAL</th>
                        <th class="num" style="width: 160px;">NOMINAL</th>
                        <th>KETERANGAN</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($installments)): ?>
                    <tr><td colspan="4" class="empty">Belum ada riwayat pembayaran.</td></tr>
                <?php else: ?>
                    <?php $no = 1; foreach ($installments as $inst): ?>
                        <?php $amt = (float)($inst['amount'] ?? 0); ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= htmlspecialchars(function_exists('fmt_id_date_detail') ? fmt_id_date_detail((string)($inst['flow_date'] ?? '')) : (string)($inst['flow_date'] ?? '-')) ?></td>
                            <td class="num">Rp <?= number_format($amt, 0, ',', '.') ?></td>
                            <td><?= htmlspecialchars((string)($inst['description'] ?? '-')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <?php if ($txId > 0 && is_array($transaction)): ?>
            <div class="pm-pdf-footer">
                <div>Generated: <?= htmlspecialchars(date('Y-m-d H:i:s')) ?></div>
                <div class="pm-pdf-page"></div>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="pm-recap-screen">
<div class="d-flex align-items-center justify-content-between mb-3">
    <h1 class="h4 mb-0">Data konsumen</h1>
    <div class="d-flex gap-2">
        <?php if ($isDetailView): ?>
            <button type="button" class="btn btn-primary btn-sm d-print-none" onclick="window.print()">Cetak PDF</button>
        <?php endif; ?>
        <?php if (!$isDetailView && $isAdmin): ?>
            <a class="btn btn-outline-secondary btn-sm d-print-none js-back" href="/pegi/admin/dashboard.php?view=detail">Kembali</a>
        <?php elseif ($isDetailView): ?>
            <a class="btn btn-outline-secondary btn-sm d-print-none js-back" href="<?= htmlspecialchars($backHref) ?>">Kembali</a>
        <?php endif; ?>
    </div>
</div>

<style>
@media print {
    details > summary { display: none !important; }
    details:not([open]) > *:not(summary) { display: block !important; }
}

.premium-mobility .pm-kv-table th,
.premium-mobility .pm-kv-table td {
    text-align: left !important;
    vertical-align: top;
}

.ktp-photo.ktp-photo--compact {
    height: 260px !important;
}

@media (max-width: 575.98px) {
    .ktp-photo.ktp-photo--compact {
        height: 220px !important;
    }
}

@media (max-width: 992px) {
    .pm-customer-groups-table {
        min-width: 760px;
    }

    .pm-customer-groups-table th,
    .pm-customer-groups-table td {
        white-space: nowrap;
    }

    .pm-customer-groups-table th:nth-child(2),
    .pm-customer-groups-table td:nth-child(2) {
        min-width: 240px;
        white-space: normal;
    }

    .pm-customer-groups-table th:nth-child(3),
    .pm-customer-groups-table td:nth-child(3) {
        min-width: 200px;
    }

    .pm-customer-groups-table th:nth-child(4),
    .pm-customer-groups-table td:nth-child(4) {
        min-width: 150px;
    }
}

@media (max-width: 992px) {
    .pm-customer-transactions-table {
        min-width: 940px;
    }

    .pm-customer-transactions-table th,
    .pm-customer-transactions-table td {
        white-space: nowrap;
    }

    .pm-customer-transactions-table .pm-total-cell {
        min-width: 170px;
    }

    .pm-customer-transactions-table .pm-status-cell {
        min-width: 190px;
    }

    .pm-customer-transactions-table .pm-motor-cell {
        min-width: 240px;
        white-space: normal;
    }
}
</style>

<?php if ($editErrors): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($editErrors as $err): ?>
                <li><?= htmlspecialchars($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ((string)($_GET['saved'] ?? '') === '1'): ?>
    <div class="alert alert-success">
        Perubahan pelanggan berhasil disimpan.
    </div>
<?php endif; ?>

<?php if ($txId <= 0): ?>
    <?php if (!($custNik !== '' || $custName !== '')): ?>
        <div class="bg-white border rounded-3 p-3 mb-3 d-print-none">
            <form class="row g-2 align-items-end" method="get" id="js-customer-filter-form">
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Pelanggan</label>
                    <input type="text" name="q_customer" class="form-control form-control-sm" placeholder="Nama..." value="<?= htmlspecialchars($qCustomer) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">NIK</label>
                    <input type="text" name="q_nik" class="form-control form-control-sm" placeholder="NIK..." value="<?= htmlspecialchars($qNik) ?>" inputmode="numeric">
                </div>
            </form>
        </div>
    <?php endif; ?>

    <div class="bg-white border rounded-3 p-3">
        <?php if (($custNik !== '' || $custName !== '')): ?>
            <?php if (empty($customerTransactions)): ?>
                <div class="text-muted">Tidak ada transaksi untuk pelanggan ini.</div>
            <?php else: ?>
                <div class="row g-3 mb-3">
                    <div class="col-md-8">
                        <div class="bg-white border rounded-3 p-2 h-100">
                            <div class="d-flex align-items-center justify-content-between mb-2 border-bottom pb-1">
                                <h2 class="h6 mb-0 fw-bold" style="color: #000;">Data Pelanggan</h2>
                                <?php if ($isAdmin): ?>
                                    <button class="btn btn-sm btn-outline-dark d-print-none" type="button" data-bs-toggle="collapse" data-bs-target="#js-edit-customer-global" aria-expanded="false">Edit</button>
                                <?php endif; ?>
                            </div>
                            <table class="table table-sm table-borderless mb-0 pm-kv-table">
                                <tbody>
                                    <tr>
                                        <th class="text-muted small fw-semibold align-top" style="width: 120px;">Nama</th>
                                        <td class="align-top" style="width: 12px;">:</td>
                                        <td class="fw-semibold align-top"><?= htmlspecialchars((string)($customerSummary['customer_name'] ?? $custName)) ?></td>
                                    </tr>
                                    <tr>
                                        <th class="text-muted small fw-semibold align-top">No. HP</th>
                                        <td class="align-top">:</td>
                                        <td class="fw-semibold align-top"><?= htmlspecialchars((string)($primaryCustomerTx['customer_phone'] ?? '-') ?: '-') ?></td>
                                    </tr>
                                    <tr>
                                        <th class="text-muted small fw-semibold align-top">NIK KTP</th>
                                        <td class="align-top">:</td>
                                        <td class="fw-semibold align-top"><?= htmlspecialchars((string)($customerSummary['customer_nik'] ?? $custNik) ?: '-') ?></td>
                                    </tr>
                                    <tr>
                                        <th class="text-muted small fw-semibold align-top">Alamat</th>
                                        <td class="align-top">:</td>
                                        <td class="fw-semibold align-top"><?= nl2br(htmlspecialchars((string)($primaryCustomerTx['customer_address'] ?? '-') ?: '-')) ?></td>
                                    </tr>
                                </tbody>
                            </table>

                            <?php if ($isAdmin): ?>
                                <?php
                                    $flag = (string)($primaryCustomerTx['customer_flag'] ?? '');
                                    if (!in_array($flag, ['aman', 'tindak_lanjut', 'blacklist'], true)) {
                                        $flag = 'aman';
                                    }
                                    $flagStyle = $flag === 'blacklist'
                                        ? 'background:#000;color:#fff;'
                                        : ($flag === 'tindak_lanjut' ? 'background:#F59E0B;color:#fff;' : 'background:#198754;color:#fff;');
                                ?>
                                <form method="post" class="row g-2 align-items-end mt-2">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="update_customer_flag">
                                    <input type="hidden" name="tx_id" value="<?= (int)($primaryCustomerTx['id'] ?? 0) ?>">
                                    <input type="hidden" name="return_cust_nik" value="<?= htmlspecialchars((string)($customerSummary['customer_nik'] ?? $custNik)) ?>">
                                    <input type="hidden" name="return_cust_name" value="<?= htmlspecialchars((string)($customerSummary['customer_name'] ?? $custName)) ?>">

                                    <div class="col-12">
                                        <div class="small text-muted mb-1">Status Pelanggan</div>
                                        <div class="d-flex gap-2">
                                            <select class="form-select form-select-sm" name="customer_flag" style="<?= htmlspecialchars($flagStyle) ?> font-weight:800;">
                                                <option value="aman" <?= $flag === 'aman' ? 'selected' : '' ?>>AMAN</option>
                                                <option value="tindak_lanjut" <?= $flag === 'tindak_lanjut' ? 'selected' : '' ?>>TINDAK LANJUT</option>
                                                <option value="blacklist" <?= $flag === 'blacklist' ? 'selected' : '' ?>>BLACKLIST</option>
                                            </select>
                                            <button class="btn btn-sm btn-primary" type="submit" style="min-width: 110px;">Simpan</button>
                                        </div>
                                    </div>
                                </form>

                                <div class="collapse mt-3" id="js-edit-customer-global">
                                    <form method="post" class="vstack gap-2">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="update_customer_global">
                                        <input type="hidden" name="original_nik" value="<?= htmlspecialchars((string)($customerSummary['customer_nik'] ?? $custNik)) ?>">
                                        <input type="hidden" name="original_name" value="<?= htmlspecialchars((string)($customerSummary['customer_name'] ?? $custName)) ?>">

                                        <div>
                                            <label class="form-label">Nama</label>
                                            <input class="form-control" name="customer_name" value="<?= htmlspecialchars((string)($customerSummary['customer_name'] ?? $custName)) ?>" required>
                                        </div>
                                        <div>
                                            <label class="form-label">No. HP</label>
                                            <input class="form-control" name="customer_phone" value="<?= htmlspecialchars((string)($primaryCustomerTx['customer_phone'] ?? '')) ?>">
                                        </div>
                                        <div>
                                            <label class="form-label">NIK KTP</label>
                                            <input class="form-control" name="customer_nik" inputmode="numeric" value="<?= htmlspecialchars((string)($customerSummary['customer_nik'] ?? $custNik)) ?>">
                                        </div>
                                        <div>
                                            <label class="form-label">Alamat</label>
                                            <input class="form-control" name="customer_address" value="<?= htmlspecialchars((string)($primaryCustomerTx['customer_address'] ?? '')) ?>">
                                        </div>
                                        <button class="btn btn-primary" type="submit">Simpan Perubahan</button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="bg-white border rounded-3 p-2 h-100">
                            <div class="d-flex align-items-center justify-content-between mb-2 border-bottom pb-1">
                                <h2 class="h6 mb-0 fw-bold" style="color: #000;">Foto KTP</h2>
                                <?php if ($isAdmin): ?>
                                    <button class="btn btn-sm btn-outline-dark d-print-none" type="button" data-bs-toggle="collapse" data-bs-target="#js-edit-ktp-global" aria-expanded="false">Edit</button>
                                <?php endif; ?>
                            </div>
                            <?php $ktpPath = (string)($primaryCustomerTx['ktp_photo_path'] ?? ''); ?>
                            <?php if ($ktpPath !== ''): ?>
                                <?php $ktpVer = substr(sha1($ktpPath), 0, 10); ?>
                                <a href="/pegi/<?= htmlspecialchars($ktpPath) ?>" target="_blank" rel="noreferrer">
                                    <img src="/pegi/<?= htmlspecialchars($ktpPath) ?>?v=<?= htmlspecialchars($ktpVer) ?>" class="rounded border ktp-photo ktp-photo--compact" alt="KTP">
                                </a>
                            <?php else: ?>
                                <div class="text-muted text-center py-4">Belum ada foto KTP.</div>
                            <?php endif; ?>

                            <?php if ($isAdmin): ?>
                                <div class="collapse mt-2 d-print-none" id="js-edit-ktp-global">
                                    <form method="post" enctype="multipart/form-data" class="vstack gap-2">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="update_customer_ktp_global">
                                        <input type="hidden" name="original_nik" value="<?= htmlspecialchars((string)($customerSummary['customer_nik'] ?? $custNik)) ?>">
                                        <input type="hidden" name="original_name" value="<?= htmlspecialchars((string)($customerSummary['customer_name'] ?? $custName)) ?>">

                                        <div>
                                            <label class="form-label">Ganti Foto KTP (opsional)</label>
                                            <input class="form-control form-control-sm" type="file" name="ktp_photo" accept="image/jpeg,image/png,image/webp">
                                            <div class="form-text">Format: jpg/png/webp.</div>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" value="1" id="rmKtpGlobal" name="remove_ktp">
                                            <label class="form-check-label" for="rmKtpGlobal">Hapus foto KTP yang tersimpan</label>
                                        </div>
                                        <button class="btn btn-primary btn-sm" type="submit">Simpan Foto</button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <?php if ($isAdmin): ?>
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <div class="bg-white border rounded-3 p-3 text-center">
                                <div class="text-muted small uppercase fw-bold">Total Sewa</div>
                                <div class="h3 mb-0"><?= number_format((int)$customerSummary['total_rentals']) ?></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="bg-white border rounded-3 p-3 text-center">
                                <div class="text-muted small uppercase fw-bold">Total Hari</div>
                                <div class="h3 mb-0"><?= number_format((int)$customerSummary['total_days']) ?></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="bg-white border rounded-3 p-3 text-center">
                                <div class="text-muted small uppercase fw-bold">Total Biaya</div>
                                <div class="h3 mb-0">Rp <?= number_format((float)$customerSummary['total_amount'], 0, ',', '.') ?></div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <div class="bg-white border rounded-3 p-3 text-center">
                                <div class="text-muted small uppercase fw-bold">Total Sudah Dibayar</div>
                                <div class="h3 mb-0 text-success">Rp <?= number_format((float)$customerSummary['total_paid'], 0, ',', '.') ?></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="bg-white border rounded-3 p-3 text-center">
                                <div class="text-muted small uppercase fw-bold">Total Tunggakan</div>
                                <div class="h3 mb-0 text-danger">Rp <?= number_format((float)$customerSummary['total_outstanding'], 0, ',', '.') ?></div>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="row g-3 mb-3">
                        <div class="col-12">
                            <div class="bg-white border rounded-3 p-3 text-center">
                                <div class="text-muted small uppercase fw-bold">Total Tunggakan</div>
                                <div class="h3 mb-0 text-danger">Rp <?= number_format((float)$customerSummary['total_outstanding'], 0, ',', '.') ?></div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ((float)($customerSummary['total_outstanding'] ?? 0) > 0.00001): ?>
                    <div class="bg-white border rounded-3 p-3 mb-3">
                        <div class="fw-semibold mb-2">Bayar Tunggakan</div>
                        <form method="post" class="row g-2 align-items-end">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                            <input type="hidden" name="action" value="pay_customer_outstanding">
                            <input type="hidden" name="cust_nik" value="<?= htmlspecialchars((string)($customerSummary['customer_nik'] ?? $custNik)) ?>">
                            <input type="hidden" name="cust_name" value="<?= htmlspecialchars((string)($customerSummary['customer_name'] ?? $custName)) ?>">

                            <div class="col-md-4">
                                <label class="form-label">Nominal</label>
                                <input class="form-control js-rupiah" name="pay_amount" value="<?= htmlspecialchars(number_format((float)($customerSummary['total_outstanding'] ?? 0), 0, ',', '.')) ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Metode</label>
                                <select class="form-select" name="payment_method" required>
                                    <option value="cash" selected>Cash</option>
                                    <option value="transfer">Transfer</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Tanggal</label>
                                <input class="form-control" type="date" name="pay_date" value="<?= htmlspecialchars(date('Y-m-d')) ?>" required onclick="this.showPicker && this.showPicker()">
                            </div>
                            <div class="col-md-2 d-grid">
                                <button class="btn btn-primary" type="submit">Bayar</button>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>

                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle text-center mb-0 pm-customer-transactions-table">
                        <thead class="table-dark">
                            <tr>
                                <th class="align-middle" style="width: 130px;">Tanggal</th>
                                <th class="align-middle pm-motor-cell" style="min-width: 220px;">Motor</th>
                                <?php if ($isAdmin): ?>
                                    <th class="align-middle" style="width: 90px;">Hari</th>
                                    <th class="align-middle pm-total-cell" style="width: 150px;">Total</th>
                                <?php endif; ?>
                                <th class="align-middle pm-status-cell" style="width: 130px;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($customerTransactions as $ct): ?>
                                <?php
                                    $total = (float)($ct['total_amount'] ?? 0);
                                    $paid = (float)($ct['installment_amount'] ?? 0);
                                    $isLunas = $paid >= $total - 0.00001;
                                    $rentalStatus = (string)($ct['rental_status'] ?? 'active');
                                    $isInactive = $rentalStatus === 'inactive';

                                    $motorPlate = trim((string)($ct['plate_number'] ?? ''));
                                    $motorModel = trim((string)($ct['model'] ?? ''));
                                    $motorDotColor = motor_dot_color((string)($ct['motor_color'] ?? ''), $motorModel);
                                ?>
                                <tr>
                                    <td><?= fmt_id_date_detail((string)($ct['transaction_date'] ?? '')) ?></td>
                                    <td class="pm-motor-cell">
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
                                    <?php if ($isAdmin): ?>
                                        <td><?= number_format((int)($ct['rent_days'] ?? 0)) ?></td>
                                        <td class="pm-total-cell">Rp&nbsp;<?= number_format($total, 0, ',', '.') ?></td>
                                    <?php endif; ?>
                                    <td class="pm-status-cell">
                                        <?php if ($isLunas): ?>
                                            <span class="pm-outstanding pm-outstanding--paid">
                                                <span class="pm-outstanding-ico" aria-hidden="true">
                                                    <svg viewBox="0 0 24 24" fill="none">
                                                        <path d="m20 6-11 11-5-5" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                                                    </svg>
                                                </span>
                                                <span>Lunas</span>
                                            </span>
                                        <?php else: ?>
                                            <span class="pm-outstanding pm-outstanding--unpaid">
                                                <span class="pm-outstanding-ico" aria-hidden="true">
                                                    <svg viewBox="0 0 24 24" fill="none">
                                                        <path d="M7 7l10 10M17 7 7 17" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/>
                                                    </svg>
                                                </span>
                                                <span>Belum Lunas</span>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <h2 class="h6 mb-3 border-bottom pb-2 fw-bold" style="color: #000;">Daftar Semua Transaksi Pelanggan</h2>
        <div class="table-responsive">
            <table class="table table-sm table-bordered text-center align-middle mb-0 pm-customer-groups-table">
                <thead class="table-dark">
                    <tr>
                        <th class="align-middle" style="width: 80px;">No</th>
                        <th class="align-middle" style="min-width: 220px;">Nama Pelanggan</th>
                        <th class="align-middle" style="width: 130px;">Status</th>
                        <th class="align-middle d-print-none" style="width: 140px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($customerGroups)): ?>
                        <tr><td colspan="4" class="text-muted p-3">Belum ada data transaksi.</td></tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($customerGroups as $g): ?>
                            <?php
                                $isLunas = (float)($g['total_outstanding'] ?? 0) <= 0.00001;
                                $nik = (string)($g['customer_nik'] ?? '');
                                $rentalStatus = (string)($g['latest_rental_status'] ?? 'active');
                                $isInactive = $rentalStatus === 'inactive';
                            ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td class="fw-bold">
                                    <?= htmlspecialchars((string)($g['customer_name'] ?? '')) ?>
                                    <?php if ($nik !== ''): ?>
                                        <div class="small text-muted"><?= htmlspecialchars($nik) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($isLunas): ?>
                                        <span class="pm-outstanding pm-outstanding--paid">
                                            <span class="pm-outstanding-ico" aria-hidden="true">
                                                <svg viewBox="0 0 24 24" fill="none">
                                                    <path d="m20 6-11 11-5-5" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                                                </svg>
                                            </span>
                                            <span>Lunas</span>
                                        </span>
                                    <?php else: ?>
                                        <span class="pm-outstanding pm-outstanding--unpaid">
                                            <span class="pm-outstanding-ico" aria-hidden="true">
                                                <svg viewBox="0 0 24 24" fill="none">
                                                    <path d="M7 7l10 10M17 7 7 17" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/>
                                                </svg>
                                            </span>
                                            <span>Belum Lunas</span>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="d-print-none">
                                    <?php if ($nik !== ''): ?>
                                        <a href="/pegi/admin/transaction_detail.php?cust_nik=<?= urlencode($nik) ?>&cust_name=<?= urlencode((string)($g['customer_name'] ?? '')) ?>" class="btn btn-sm btn-primary">
                                            Lihat Detail
                                        </a>
                                    <?php else: ?>
                                        <a href="/pegi/admin/transaction_detail.php?id=<?= (int)($g['latest_tx_id'] ?? 0) ?>" class="btn btn-sm btn-primary">
                                            Lihat Detail
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
<?php elseif (!$transaction): ?>
    <div class="alert alert-warning">
        Transaksi dengan ID #<?= $txId ?> tidak ditemukan.
    </div>
<?php else: ?>
    <div class="row g-3">
        <div class="col-md-6">
            <div class="bg-white border rounded-3 p-3 h-100">
                <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-2">
                    <h2 class="h6 mb-0 fw-bold" style="color: #000;">Data Pelanggan</h2>
                    <button class="btn btn-sm btn-outline-dark d-print-none" type="button" data-bs-toggle="collapse" data-bs-target="#js-edit-customer" aria-expanded="false">Edit</button>
                </div>
                <table class="table table-sm table-borderless mb-0">
                    <tr>
                        <th style="width: 140px;">Nama</th>
                        <td>: <?= htmlspecialchars($transaction['customer_name']) ?></td>
                    </tr>
                    <tr>
                        <th>No. HP</th>
                        <td>: <?= htmlspecialchars($transaction['customer_phone'] ?: '-') ?></td>
                    </tr>
                    <tr>
                        <th>NIK KTP</th>
                        <td>: <?= htmlspecialchars($transaction['customer_nik'] ?: '-') ?></td>
                    </tr>
                    <tr>
                        <th>Alamat</th>
                        <td>: <?= nl2br(htmlspecialchars($transaction['customer_address'] ?: '-')) ?></td>
                    </tr>
                </table>

                <?php
                    $flag = (string)($transaction['customer_flag'] ?? '');
                    if (!in_array($flag, ['aman', 'tindak_lanjut', 'blacklist'], true)) {
                        $flag = 'aman';
                    }
                    $flagLabel = $flag === 'blacklist' ? 'BLACKLIST' : ($flag === 'tindak_lanjut' ? 'TINDAK LANJUT' : 'AMAN');
                    $flagStyle = $flag === 'blacklist' ? 'background:#000;color:#fff;' : ($flag === 'tindak_lanjut' ? 'background:#ffc107;color:#fff;' : 'background:#198754;color:#fff;');
                ?>
                <form method="post" class="row g-2 align-items-end mt-3">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                    <input type="hidden" name="action" value="update_customer_flag">
                    <input type="hidden" name="tx_id" value="<?= (int)$transaction['id'] ?>">
                    <div class="col-12">
                        <div class="small text-muted mb-1">Status Pelanggan</div>
                        <div class="d-flex gap-2">
                            <select class="form-select form-select-sm" name="customer_flag" id="js-customer-flag-select" style="<?= htmlspecialchars($flagStyle) ?> font-weight:800;">
                                <option value="aman" <?= $flag === 'aman' ? 'selected' : '' ?>>AMAN</option>
                                <option value="tindak_lanjut" <?= $flag === 'tindak_lanjut' ? 'selected' : '' ?>>TINDAK LANJUT</option>
                                <option value="blacklist" <?= $flag === 'blacklist' ? 'selected' : '' ?>>BLACKLIST</option>
                            </select>
                            <button class="btn btn-sm btn-primary" type="submit" style="min-width: 110px;">Simpan</button>
                        </div>
                    </div>
                </form>

                <div class="collapse mt-3" id="js-edit-customer">
                    <form method="post" class="vstack gap-2" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                        <input type="hidden" name="action" value="update_customer">
                        <input type="hidden" name="tx_id" value="<?= (int)$transaction['id'] ?>">

                        <div>
                            <label class="form-label">Nama Pelanggan</label>
                            <input class="form-control" name="customer_name" value="<?= htmlspecialchars((string)$transaction['customer_name']) ?>" required>
                        </div>
                        <div>
                            <label class="form-label">No. HP</label>
                            <input class="form-control" name="customer_phone" value="<?= htmlspecialchars((string)($transaction['customer_phone'] ?? '')) ?>">
                        </div>
                        <div>
                            <label class="form-label">NIK KTP</label>
                            <input class="form-control" name="customer_nik" inputmode="numeric" value="<?= htmlspecialchars((string)($transaction['customer_nik'] ?? '')) ?>">
                        </div>
                        <div>
                            <label class="form-label">Alamat</label>
                            <input class="form-control" name="customer_address" value="<?= htmlspecialchars((string)($transaction['customer_address'] ?? '')) ?>">
                        </div>
                        <div>
                            <label class="form-label">Ganti Foto KTP (opsional)</label>
                            <input class="form-control" type="file" name="ktp_photo" accept="image/jpeg,image/png,image/webp">
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" value="1" id="rmKtp" name="remove_ktp">
                            <label class="form-check-label" for="rmKtp">Hapus foto KTP yang tersimpan</label>
                        </div>
                        <button class="btn btn-primary" type="submit">Simpan Perubahan</button>
                    </form>
                </div>

                <?php if (!empty($transaction['ktp_photo_path'])): ?>
                    <div class="mt-3">
                        <div class="small text-muted mb-1">Foto KTP:</div>
                        <?php $ktpVerTx = substr(sha1((string)$transaction['ktp_photo_path']), 0, 10); ?>
                        <a href="/pegi/<?= htmlspecialchars($transaction['ktp_photo_path']) ?>" target="_blank" rel="noreferrer">
                            <img src="/pegi/<?= htmlspecialchars($transaction['ktp_photo_path']) ?>?v=<?= htmlspecialchars($ktpVerTx) ?>" class="rounded border ktp-photo" alt="KTP">
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-md-6">
            <div class="bg-white border rounded-3 p-3 h-100">
                <h2 class="h6 mb-3 border-bottom pb-2 fw-bold" style="color: #000;">Data Motor</h2>
                <table class="table table-sm table-borderless mb-0">
                    <tr>
                        <th style="width: 140px;">Plat Nomor</th>
                        <td>: <strong><?= htmlspecialchars($transaction['plate_number']) ?></strong></td>
                    </tr>
                    <tr>
                        <th>Model/Tipe</th>
                        <td>: <?= htmlspecialchars($transaction['model']) ?></td>
                    </tr>
                    <tr>
                        <th>Warna</th>
                        <td>: <?= htmlspecialchars($transaction['motor_color'] ?: '-') ?></td>
                    </tr>
                    <tr>
                        <th>Petugas</th>
                        <td>: <?= htmlspecialchars($transaction['employee_name'] ?: '-') ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="col-md-12">
            <div class="bg-white border rounded-3 p-3">
                <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-2">
                    <h2 class="h6 mb-0 fw-bold" style="color: #000;">Rincian Sewa & Pembayaran</h2>
                    <button class="btn btn-sm btn-outline-dark d-print-none" type="button" data-bs-toggle="collapse" data-bs-target="#js-edit-rental" aria-expanded="false">Edit</button>
                </div>
                <?php
                    $displayDays = (int)($transaction['rent_days'] ?? 0);
                    $displayDailyRate = compute_display_daily_rate(
                        isset($transaction['total_amount']) ? (float)$transaction['total_amount'] : null,
                        $displayDays,
                        isset($transaction['daily_rate']) ? (float)$transaction['daily_rate'] : null
                    );
                ?>
                <div class="row g-4">
                    <div class="col-md-4">
                        <table class="table table-sm table-borderless mb-0">
                            <tr>
                                <th style="width: 140px;">Tanggal Sewa</th>
                                <td>: <?= fmt_id_date_detail($transaction['transaction_date']) ?></td>
                            </tr>
                            <tr>
                                <th>Durasi</th>
                                <td>: <?= number_format($displayDays) ?> hari</td>
                            </tr>
                            <tr>
                                <th>Tarif / Hari (Rata-rata)</th>
                                <td>: Rp <?= number_format($displayDailyRate, 0, ',', '.') ?></td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-4">
                        <table class="table table-sm table-borderless mb-0">
                            <tr>
                                <th style="width: 140px;">Total Biaya</th>
                                <td>: <strong>Rp <?= number_format((float)$transaction['total_amount'], 0, ',', '.') ?></strong></td>
                            </tr>
                            <tr>
                                <th>Sudah Dibayar</th>
                                <td class="text-success">: Rp <?= number_format((float)$transaction['installment_amount'], 0, ',', '.') ?></td>
                            </tr>
                            <tr>
                                <th>Sisa Tagihan</th>
                                <td class="text-danger">: <strong>Rp <?= number_format(max(0, $transaction['total_amount'] - $transaction['installment_amount']), 0, ',', '.') ?></strong></td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-4 text-center d-flex align-items-center justify-content-center border-start">
                        <?php
                            $isLunas = (float)$transaction['installment_amount'] >= (float)$transaction['total_amount'] - 0.00001;
                            $rentalStatus = (string)($transaction['rental_status'] ?? 'active');
                            $isInactive = $rentalStatus === 'inactive';
                        ?>
                        <?php if ($isLunas): ?>
                            <span class="pm-outstanding pm-outstanding--paid" style="min-width: 210px; padding: 12px 14px;">
                                <span class="pm-outstanding-ico" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none">
                                        <path d="m20 6-11 11-5-5" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </span>
                                <span>Lunas</span>
                            </span>
                        <?php else: ?>
                            <span class="pm-outstanding pm-outstanding--unpaid" style="min-width: 210px; padding: 12px 14px;">
                                <span class="pm-outstanding-ico" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none">
                                        <path d="M7 7l10 10M17 7 7 17" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"/>
                                    </svg>
                                </span>
                                <span>Belum Lunas</span>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="collapse mt-3" id="js-edit-rental">
                    <form method="post" class="vstack gap-2">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                        <input type="hidden" name="action" value="update_rental_payment">
                        <input type="hidden" name="tx_id" value="<?= (int)$transaction['id'] ?>">

                        <div class="row g-2">
                            <div class="col-md-3">
                                <label class="form-label">Tanggal Sewa</label>
                                <input class="form-control" type="date" name="transaction_date" value="<?= htmlspecialchars((string)$transaction['transaction_date']) ?>" required onclick="this.showPicker && this.showPicker()">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Durasi (hari)</label>
                                <input class="form-control" type="number" min="1" max="365" name="rent_days" value="<?= htmlspecialchars((string)$transaction['rent_days']) ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Tarif / Hari</label>
                                <input class="form-control js-rupiah" name="daily_rate" value="<?= htmlspecialchars((string)$transaction['daily_rate']) ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Sudah Dibayar</label>
                                <input class="form-control js-rupiah" name="installment_amount" value="<?= htmlspecialchars((string)$transaction['installment_amount']) ?>" required>
                            </div>
                        </div>

                        <button class="btn btn-primary" type="submit">Simpan Perubahan</button>
                        <div class="form-text">Total biaya otomatis dihitung: durasi × tarif. Jika “sudah dibayar” melebihi total, akan disesuaikan otomatis.</div>
                    </form>
                </div>

                <?php if ($transaction['notes']): ?>
                    <div class="mt-3 p-2 bg-light rounded border small">
                        <strong>Catatan:</strong>
                        <?php
                            $rawNotes = (string)$transaction['notes'];
                            $noteItems = preg_split("/\\s*\\|\\s*|\\R+/", $rawNotes) ?: [];
                            $noteItems = array_values(array_filter(array_map('trim', $noteItems), static fn ($v) => $v !== ''));
                            $noteCount = count($noteItems);
                            $notePreview = array_slice($noteItems, 0, 2);
                            $noteRest = array_slice($noteItems, 2);
                        ?>
                        <?php if (!$noteItems): ?>
                            <div class="text-muted">-</div>
                        <?php else: ?>
                            <ul class="mb-1 mt-1 ps-3">
                                <?php foreach ($notePreview as $it): ?>
                                    <li><?= htmlspecialchars($it) ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <?php if ($noteCount > 2): ?>
                                <details id="js-notes-details">
                                    <summary class="d-none">Lihat semua</summary>
                                    <ul class="mb-0 mt-2 ps-3">
                                        <?php foreach ($noteRest as $it): ?>
                                            <li><?= htmlspecialchars($it) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </details>
                                <div class="text-end mt-2">
                                    <button type="button" class="btn btn-link p-0 small text-primary fw-semibold" id="js-notes-toggle-open">
                                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" style="width:16px;height:16px;">
                                            <path d="m6 9 6 6 6-6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </button>
                                    <button type="button" class="btn btn-link p-0 small text-secondary fw-semibold d-none" id="js-notes-toggle-close">
                                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" style="width:16px;height:16px;">
                                            <path d="m18 15-6-6-6 6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </button>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-md-12">
            <div class="bg-white border rounded-3 p-3">
                <h2 class="h6 mb-3 border-bottom pb-2 text-primary fw-bold">Riwayat Pembayaran / Cicilan</h2>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered text-center align-middle mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>No</th>
                                <th>Tanggal</th>
                                <th>Nominal</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($installments)): ?>
                                <tr><td colspan="4" class="text-muted p-3">Belum ada riwayat pembayaran.</td></tr>
                            <?php else: ?>
                                <?php $no = 1; foreach ($installments as $inst): ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td><?= fmt_id_date_detail($inst['flow_date']) ?></td>
                                        <?php $amt = (float)($inst['amount'] ?? 0); ?>
                                        <td class="<?= $amt < -0.00001 ? 'text-danger' : 'text-success' ?> fw-bold">Rp <?= number_format($amt, 0, ',', '.') ?></td>
                                        <td class="text-start"><?= htmlspecialchars($inst['description']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
(() => {
  const sel = document.getElementById('js-customer-flag-select');
  if (sel instanceof HTMLSelectElement) {
    const map = {
      aman: 'background:#198754;color:#fff;',
      tindak_lanjut: 'background:#ffc107;color:#fff;',
      blacklist: 'background:#000;color:#fff;',
    };
    const apply = () => {
      const v = String(sel.value || 'aman');
      sel.setAttribute('style', (map[v] || map.aman) + ' font-weight:800;');
    };
    sel.addEventListener('change', apply);
    apply();
  }

  const details = document.getElementById('js-notes-details');
  const openBtn = document.getElementById('js-notes-toggle-open');
  const closeBtn = document.getElementById('js-notes-toggle-close');
  if (details instanceof HTMLDetailsElement && openBtn instanceof HTMLButtonElement && closeBtn instanceof HTMLButtonElement) {
    openBtn.setAttribute('aria-label', 'Buka catatan');
    openBtn.setAttribute('title', 'Buka catatan');
    closeBtn.setAttribute('aria-label', 'Tutup catatan');
    closeBtn.setAttribute('title', 'Tutup catatan');
    openBtn.addEventListener('click', (e) => {
      e.preventDefault();
      details.open = true;
      openBtn.classList.add('d-none');
      closeBtn.classList.remove('d-none');
    });
    closeBtn.addEventListener('click', (e) => {
      e.preventDefault();
      details.open = false;
      closeBtn.classList.add('d-none');
      openBtn.classList.remove('d-none');
    });
  }

  const filterForm = document.getElementById('js-customer-filter-form');
  if (filterForm instanceof HTMLFormElement) {
    const nameInput = filterForm.querySelector('input[name="q_customer"]');
    const nikInput = filterForm.querySelector('input[name="q_nik"]');
    const submitNow = () => {
      if (typeof filterForm.requestSubmit === 'function') {
        filterForm.requestSubmit();
      } else {
        filterForm.submit();
      }
    };
    const onEnter = (e) => {
      if (!(e instanceof KeyboardEvent)) return;
      if (e.key !== 'Enter') return;
      e.preventDefault();
      submitNow();
    };
    if (nameInput instanceof HTMLInputElement) nameInput.addEventListener('keydown', onEnter);
    if (nikInput instanceof HTMLInputElement) nikInput.addEventListener('keydown', onEnter);
  }
})();
</script>

</div>

<?php require_once $basePath . '/layout/footer.php'; ?>
