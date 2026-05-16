<?php
declare(strict_types=1);

$basePath = $basePath ?? dirname(__DIR__, 3);
$role = $role ?? (string)((current_user()['role'] ?? '') ?? '');
$isEmployee = $isEmployee ?? ($role === 'employee');
$errors = $errors ?? [];
$tx = $tx ?? [];
$id = $id ?? (int)($tx['id'] ?? 0);
$customerOutstanding = $customerOutstanding ?? 0.0;
$custName = $custName ?? trim((string)($tx['customer_name'] ?? ''));
$custNik = $custNik ?? (preg_replace('/\D+/', '', (string)($tx['customer_nik'] ?? '')) ?? '');
$badge = $badge ?? 'text-bg-success';
$label = $label ?? 'Aktif';
$displayDays = $displayDays ?? (int)($tx['rent_days'] ?? 0);
$displayDailyRate = $displayDailyRate ?? (float)($tx['daily_rate'] ?? 0);

require_once $basePath . '/layout/header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-3">
    <h1 class="h4 mb-0">Detail Transaksi</h1>
    <?php if (!$isEmployee): ?>
        <a class="btn btn-outline-secondary btn-sm js-back" href="/pegi/user/transactions.php">Kembali</a>
    <?php endif; ?>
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
    <div class="col-lg-6">
        <div class="bg-white border rounded-3 p-3">
            <h2 class="h6 mb-3">Informasi Sewa</h2>
            <dl class="row mb-0">
                <dt class="col-5 text-muted">Tanggal</dt>
                <dd class="col-7 mb-2"><?= htmlspecialchars(fmt_date_dmy((string)($tx['transaction_date'] ?? ''))) ?></dd>

                <dt class="col-5 text-muted">Motor</dt>
                <dd class="col-7 mb-2"><?= htmlspecialchars((string)($tx['plate_number'] ?? '') . ' - ' . (string)($tx['model'] ?? '')) ?></dd>

                <dt class="col-5 text-muted">Tanggal Kembali</dt>
                <dd class="col-7 mb-2"><?= htmlspecialchars(fmt_date_dmy((string)($tx['due_date'] ?? ''))) ?></dd>

                <dt class="col-5 text-muted">Status Masa Sewa</dt>
                <dd class="col-7 mb-2"><span class="badge <?= htmlspecialchars($badge) ?>"><?= htmlspecialchars($label) ?></span></dd>

                <?php if (!$isEmployee): ?>
                    <dt class="col-5 text-muted">Durasi</dt>
                    <dd class="col-7 mb-2"><?= number_format($displayDays) ?> hari</dd>

                    <dt class="col-5 text-muted">Tarif / Hari (Rata-rata)</dt>
                    <dd class="col-7 mb-2">Rp <?= number_format($displayDailyRate, 0, ',', '.') ?></dd>

                    <dt class="col-5 text-muted">Total</dt>
                    <dd class="col-7 mb-2">Rp <?= number_format((float)($tx['total_amount'] ?? 0), 0, ',', '.') ?></dd>

                    <dt class="col-5 text-muted">Sumber</dt>
                    <dd class="col-7 mb-0"><?= htmlspecialchars((string)($tx['source'] ?? 'web')) ?></dd>
                <?php endif; ?>
            </dl>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="bg-white border rounded-3 p-3">
            <h2 class="h6 mb-3">Data Pelanggan</h2>
            <dl class="row mb-0">
                <dt class="col-5 text-muted">Nama Pelanggan</dt>
                <dd class="col-7 mb-2"><?= htmlspecialchars((string)($tx['customer_name'] ?? '')) ?></dd>

                <dt class="col-5 text-muted">No. HP</dt>
                <dd class="col-7 mb-2"><?= htmlspecialchars((string)($tx['customer_phone'] ?? '')) ?></dd>

                <dt class="col-5 text-muted">Alamat</dt>
                <dd class="col-7 mb-2"><?= htmlspecialchars((string)($tx['customer_address'] ?? '')) ?></dd>

                <dt class="col-5 text-muted">NIK KTP</dt>
                <dd class="col-7 mb-2"><?= htmlspecialchars((string)($tx['customer_nik'] ?? '')) ?></dd>

                <dt class="col-5 text-muted">Karyawan</dt>
                <dd class="col-7 mb-2"><?= htmlspecialchars((string)($tx['employee_name'] ?? '-')) ?></dd>

                <dt class="col-5 text-muted">Catatan</dt>
                <dd class="col-7 mb-0"><?= htmlspecialchars((string)($tx['notes'] ?? '')) ?></dd>
            </dl>
        </div>
    </div>

    <div class="col-12">
        <div class="bg-white border rounded-3 p-3">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <h2 class="h6 mb-0">Tunggakan</h2>
                <div class="fw-semibold text-danger">Rp <?= number_format($customerOutstanding, 0, ',', '.') ?></div>
            </div>

            <?php if ($custName === '' || $custNik === ''): ?>
                <div class="text-muted">Pembayaran tunggakan membutuhkan nama & NIK pelanggan.</div>
            <?php elseif ($customerOutstanding <= 0.00001): ?>
                <div class="text-muted">Tidak ada tunggakan.</div>
            <?php else: ?>
                <form method="post" class="row g-2 align-items-end">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                    <input type="hidden" name="action" value="pay_customer_outstanding">
                    <div class="col-md-4">
                        <label class="form-label">Nominal</label>
                        <input class="form-control js-rupiah" name="payment_amount" value="<?= htmlspecialchars(number_format($customerOutstanding, 0, ',', '.')) ?>" required>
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
                        <input class="form-control" type="date" name="payment_date" value="<?= htmlspecialchars(date('Y-m-d')) ?>" required onclick="this.showPicker && this.showPicker()">
                    </div>
                    <div class="col-md-2 d-grid">
                        <button class="btn btn-primary" type="submit">Bayar</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-12">
        <div class="bg-white border rounded-3 p-3">
            <h2 class="h6 mb-3">Foto KTP</h2>
            <?php if (!empty($tx['ktp_photo_path'])): ?>
                <div class="border rounded-3 overflow-hidden bg-dark-subtle" style="max-width: 100%;">
                    <img
                        src="/pegi/user/ktp_photo.php?tx_id=<?= (int)$id ?>"
                        alt="Foto KTP"
                        class="ktp-photo"
                    >
                </div>
                <div class="mt-2">
                    <a class="btn btn-sm btn-outline-primary" href="/pegi/user/ktp_photo.php?tx_id=<?= (int)$id ?>" target="_blank" rel="noreferrer">Buka di tab baru</a>
                </div>
            <?php else: ?>
                <div class="text-muted">Tidak ada foto KTP.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once $basePath . '/layout/footer.php'; ?>
