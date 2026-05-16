<?php
declare(strict_types=1);

$basePath = $basePath ?? dirname(__DIR__, 3);
$role = $role ?? (string)((current_user()['role'] ?? '') ?? '');
$errors = $errors ?? [];
$motors = $motors ?? [];
$rentalPackages = $rentalPackages ?? [];

require_once $basePath . '/layout/header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-3">
    <h1 class="h4 mb-0">Transaksi</h1>
    <?php if ($role === 'admin'): ?>
        <a class="btn btn-outline-secondary btn-sm js-back" href="/pegi/admin/dashboard.php">Kembali</a>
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
    <div class="col-12">
        <div class="bg-white border rounded-3 p-3">
            <h2 class="h6 mb-3">Input Transaksi Sewa Motor</h2>
            <form method="post" class="vstack gap-2" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                <input type="hidden" name="action" value="create">

                <div>
                    <label class="form-label">Tanggal</label>
                    <input class="form-control" type="date" name="transaction_date" value="<?= htmlspecialchars(date('Y-m-d')) ?>" required onclick="this.showPicker && this.showPicker()">
                </div>

                <div>
                    <label class="form-label">Jam Mulai Sewa</label>
                    <input class="form-control" type="text" name="start_time" value="<?= htmlspecialchars(date('H.i')) ?>" placeholder="14.50" inputmode="numeric" required>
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

                <div>
                    <label class="form-label">Alamat Pelanggan</label>
                    <input class="form-control" name="customer_address" placeholder="Alamat (opsional)">
                </div>

                <div>
                    <label class="form-label">NIK KTP Pelanggan</label>
                    <input class="form-control" name="customer_nik" inputmode="numeric" placeholder="16 digit (opsional)">
                </div>

                <div>
                    <label class="form-label">Foto KTP Pelanggan</label>
                    <input class="form-control" type="file" name="ktp_photo" accept="image/jpeg,image/png,image/webp">
                    <div class="form-text">Format: jpg/png/webp.</div>
                </div>

                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label">Durasi (hari)</label>
                        <input class="form-control" type="number" min="1" name="rent_days" value="1" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Tarif / Hari</label>
                        <input class="form-control js-rupiah" name="daily_rate" value="0" required>
                    </div>
                </div>

                <div>
                    <label class="form-label">Paket Harga (opsional)</label>
                    <select class="form-select js-rental-package" name="package_id">
                        <option value="">Tidak</option>
                        <?php foreach ($rentalPackages as $p): ?>
                            <?php
                                $pid = (int)($p['id'] ?? 0);
                                $days = (int)($p['days'] ?? 0);
                                $def = (float)($p['default_total'] ?? 0);
                                $label = $days > 0
                                    ? (number_format($days) . ' hari - Rp ' . number_format($def, 0, ',', '.'))
                                    : ('Paket #' . $pid);
                            ?>
                            <option value="<?= $pid ?>"
                                    data-days="<?= $days ?>"
                                    data-default-total="<?= htmlspecialchars((string)((int)$def)) ?>">
                                <?= htmlspecialchars($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text">Jika pilih paket, total biaya mengikuti harga paket (bisa diubah).</div>
                </div>

                <div class="js-package-total-wrap" style="display:none;">
                    <label class="form-label">Harga Paket (boleh diubah)</label>
                    <input class="form-control js-rupiah js-package-total" name="package_total" value="" placeholder="Nominal paket">
                </div>

                <div>
                    <label class="form-label">Pembayaran</label>
                    <select class="form-select" name="payment_type">
                        <option value="lunas" selected>Lunas</option>
                        <option value="cicilan">Cicilan</option>
                    </select>
                </div>

                <div>
                    <label class="form-label">Catatan (opsional)</label>
                    <input class="form-control" name="notes">
                </div>

                <button class="btn btn-primary" type="submit">Simpan</button>
                <div class="form-text">Total otomatis: durasi × tarif, atau mengikuti harga paket jika dipilih.</div>
            </form>
        </div>
    </div>

</div>

<script>
(() => {
  const pkgSel = document.querySelector('.js-rental-package');
  const daysInput = document.querySelector('input[name="rent_days"]');
  const rateInput = document.querySelector('input[name="daily_rate"]');
  const wrap = document.querySelector('.js-package-total-wrap');
  const totalInput = document.querySelector('.js-package-total');

  function setVisible(el, show) {
    if (!(el instanceof HTMLElement)) return;
    el.style.display = show ? '' : 'none';
  }
  function toInt(v) {
    const n = parseInt(String(v || '').replace(/[^\d]/g, ''), 10);
    return Number.isFinite(n) ? n : 0;
  }
  function formatId(n) {
    try {
      return new Intl.NumberFormat('id-ID').format(n);
    } catch (e) {
      return String(n);
    }
  }
  function syncFromPackage() {
    if (!(pkgSel instanceof HTMLSelectElement)) return;
    const opt = pkgSel.selectedOptions && pkgSel.selectedOptions[0] ? pkgSel.selectedOptions[0] : null;
    const pkgId = String(pkgSel.value || '');
    const hasPkg = pkgId !== '';
    setVisible(wrap, hasPkg);
    if (!hasPkg) {
      if (daysInput) daysInput.readOnly = false;
      return;
    }

    const pkgDays = opt ? toInt(opt.getAttribute('data-days')) : 0;
    const defTotal = opt ? toInt(opt.getAttribute('data-default-total')) : 0;
    if (daysInput instanceof HTMLInputElement && pkgDays > 0) {
      daysInput.value = String(pkgDays);
      daysInput.readOnly = true;
    }
    if (totalInput instanceof HTMLInputElement) {
      if (!toInt(totalInput.value) && defTotal > 0) {
        totalInput.value = formatId(defTotal);
        totalInput.dispatchEvent(new Event('input', { bubbles: true }));
      }
    }
    if (rateInput instanceof HTMLInputElement) {
      const tot = toInt((totalInput instanceof HTMLInputElement) ? totalInput.value : defTotal);
      const days = pkgDays > 0 ? pkgDays : toInt(daysInput instanceof HTMLInputElement ? daysInput.value : 0);
      if (tot > 0 && days > 0) {
        rateInput.value = formatId(Math.round(tot / days));
        rateInput.dispatchEvent(new Event('input', { bubbles: true }));
      }
    }
  }

  if (pkgSel instanceof HTMLSelectElement) {
    pkgSel.addEventListener('change', syncFromPackage);
  }
  if (totalInput instanceof HTMLInputElement) {
    totalInput.addEventListener('input', () => {
      if (!(pkgSel instanceof HTMLSelectElement) || !pkgSel.value) return;
      syncFromPackage();
    });
  }
})();
</script>

<?php require_once $basePath . '/layout/footer.php'; ?>
