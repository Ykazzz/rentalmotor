<?php
declare(strict_types=1);

$basePath = $basePath ?? dirname(__DIR__, 3);
$role = $role ?? (string)((current_user()['role'] ?? '') ?? '');
$errors = $errors ?? [];
$success = $success ?? '';
$rows = $rows ?? [];
$allMotors = $allMotors ?? [];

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

<div class="d-flex align-items-center justify-content-between mb-3">
    <div>
        <h1 class="pm-page-title mb-0">Pengeluaran Operasional</h1>
    </div>
    <?php if ($role === 'admin'): ?>
        <a class="btn btn-outline-secondary pm-filter-btn js-back" href="/pegi/admin/dashboard.php?view=pengeluaran">Kembali</a>
    <?php endif; ?>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars((string)$success) ?></div>
<?php endif; ?>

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
        <div class="bg-white p-3 pm-table-card">
            <h2 class="h6 mb-3 fw-bold">Pengeluaran Cuci</h2>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                <input type="hidden" name="action" value="add_cuci">
                <div class="mb-3">
                    <label class="form-label small fw-bold pm-field-label">Tanggal</label>
                    <input type="hidden" class="js-date-iso" name="expense_date" value="<?= htmlspecialchars(date('Y-m-d')) ?>">
                    <input class="form-control pm-search-input js-date-native" type="date" value="<?= htmlspecialchars(date('Y-m-d')) ?>" style="position:absolute; left:-9999px; width:1px; height:1px; opacity:0;" onclick="this.showPicker && this.showPicker()">
                    <input class="form-control pm-search-input js-date-text" type="text" value="<?= htmlspecialchars(date('d/m/Y')) ?>" placeholder="dd/mm/yyyy" inputmode="numeric" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold pm-field-label">Motor (Plat No)</label>
                    <select class="form-select pm-filter-select" name="motor_id" required>
                        <option value="">Pilih Motor...</option>
                        <?php foreach ($allMotors as $m): ?>
                            <option value="<?= (int)$m['id'] ?>">
                                <?= htmlspecialchars((string)$m['plate_number'] . ' - ' . (string)$m['model']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold pm-field-label">Keterangan</label>
                    <input class="form-control pm-search-input" name="description" placeholder="Contoh: Cuci salju, cuci biasa..." required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold pm-field-label">Nominal</label>
                    <input class="form-control pm-search-input js-rupiah" name="amount" required>
                </div>
                <button class="btn btn-primary pm-filter-btn w-100" type="submit">Simpan Pengeluaran Cuci</button>
            </form>
        </div>
    </div>

    <div class="col-12">
        <div class="bg-white p-3 pm-table-card mb-3">
            <h2 class="h6 mb-3 fw-bold">Operasional</h2>
            <form method="post" class="row g-2 align-items-end">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                <input type="hidden" name="action" value="add_operasional">
                <input type="hidden" class="js-date-iso" name="expense_date" id="js-op-date" value="<?= htmlspecialchars(date('Y-m-d')) ?>">

                <div class="col-12 col-lg-4">
                    <label class="form-label small fw-bold pm-field-label">Tanggal</label>
                    <input class="form-control pm-search-input js-date-native" type="date" value="<?= htmlspecialchars(date('Y-m-d')) ?>" style="position:absolute; left:-9999px; width:1px; height:1px; opacity:0;" onclick="this.showPicker && this.showPicker()">
                    <input class="form-control pm-search-input js-date-text" type="text" value="<?= htmlspecialchars(date('d/m/Y')) ?>" placeholder="dd/mm/yyyy" inputmode="numeric" required>
                </div>
                <div class="col-12 col-lg-4">
                    <label class="form-label small fw-bold pm-field-label">Keterangan (opsional)</label>
                    <input class="form-control pm-search-input" name="description" placeholder="Contoh: Beli ATK, bensin, parkir...">
                </div>
                <div class="col-12 col-lg-4">
                    <label class="form-label small fw-bold pm-field-label">Nominal</label>
                    <input class="form-control pm-search-input js-rupiah" name="amount" required>
                </div>
                <div class="col-12 d-grid">
                    <button class="btn btn-primary pm-filter-btn" type="submit">Simpan Operasional</button>
                </div>
            </form>
        </div>

        <div class="bg-white p-3 pm-table-card">
            <h2 class="h6 mb-3 fw-bold">Daftar Riwayat Cuci &amp; Operasional</h2>
            <div class="table-responsive">
                <table class="table table-sm pm-rental-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="min-width: 110px;">Tanggal</th>
                            <th style="min-width: 200px;">Motor</th>
                            <th>Keterangan</th>
                            <th style="min-width: 130px;">Nominal</th>
                            <th style="min-width: 120px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$rows): ?>
                        <tr><td colspan="5" class="text-muted p-3">Belum ada data pengeluaran.</td></tr>
                    <?php else: ?>
                        <?php foreach ($rows as $r): ?>
                            <?php
                                $rowId = (int)($r['id'] ?? 0);
                                $formId = 'js-expense-form-' . $rowId;
                                $rawDesc = (string)($r['description'] ?? '');
                                $isCuci = str_starts_with($rawDesc, '[CUCI] ');
                                $isOps = str_starts_with($rawDesc, '[OPERASIONAL] ');
                                $cleanDesc = $rawDesc;
                                if ($isCuci) {
                                    $cleanDesc = substr($rawDesc, 7);
                                } elseif ($isOps) {
                                    $cleanDesc = substr($rawDesc, 13);
                                }
                                $cleanDesc = trim($cleanDesc);
                                $editDescValue = ($isOps && $cleanDesc === '-') ? '' : $cleanDesc;

                                $motorPlate = trim((string)($r['plate_number'] ?? ''));
                                $motorModel = trim((string)($r['model'] ?? ''));
                                $motorColor = trim((string)($r['motor_color'] ?? ''));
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

                                $dateRaw = (string)($r['expense_date'] ?? '');
                                $dateLabel = $dateRaw !== '' ? date('d/m/Y', strtotime($dateRaw)) : '-';
                                $amountInt = (int)round((float)($r['amount'] ?? 0));
                                $amountFormatted = number_format((float)$amountInt, 0, ',', '.');
                            ?>
                            <tr class="js-expense-row" data-original-desc="<?= htmlspecialchars($editDescValue) ?>" data-original-amount="<?= htmlspecialchars((string)$amountInt) ?>">
                                <td><span class="text-nowrap"><?= htmlspecialchars($dateLabel) ?></span></td>
                                <td>
                                    <div class="pm-motor-box pm-motor-box--center">
                                        <div class="pm-motor-btn">
                                            <span class="pm-motor-dot" style="background: <?= htmlspecialchars($motorDotColor) ?>;"></span>
                                            <span class="pm-motor-lines">
                                                <span class="pm-motor-plate"><?= htmlspecialchars($motorPlate !== '' ? $motorPlate : '-') ?></span>
                                                <span class="pm-motor-model"><?= htmlspecialchars($motorModel !== '' ? $motorModel : ($isOps ? 'Operasional' : '-')) ?></span>
                                            </span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="js-expense-view text-break"><?= htmlspecialchars($cleanDesc) ?></span>
                                    <input class="form-control form-control-sm d-none js-expense-input"
                                           name="description"
                                           value="<?= htmlspecialchars($editDescValue) ?>"
                                           form="<?= htmlspecialchars($formId) ?>">
                                </td>
                                <td>
                                    <span class="js-expense-view text-nowrap fw-semibold text-danger">Rp <?= htmlspecialchars($amountFormatted) ?></span>
                                    <input class="form-control form-control-sm d-none js-expense-input js-rupiah"
                                           name="amount"
                                           inputmode="numeric"
                                           value="<?= htmlspecialchars($amountFormatted) ?>"
                                           form="<?= htmlspecialchars($formId) ?>"
                                           required>
                                </td>
                                <td class="text-nowrap">
                                    <form method="post" id="<?= htmlspecialchars($formId) ?>" class="d-inline">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="update_expense">
                                        <input type="hidden" name="expense_id" value="<?= (int)$rowId ?>">
                                        <button type="button" class="btn btn-sm btn-outline-primary js-expense-edit">Edit</button>
                                        <button type="submit" class="btn btn-sm btn-primary d-none js-expense-save">Simpan</button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary d-none js-expense-cancel">Batal</button>
                                    </form>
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

<style>
@media (max-width: 1199.98px) {
    .js-date-text {
        min-width: 140px;
    }
}
</style>

<script>
(() => {
    function ymdToDmy(ymd) {
        if (!ymd || !/^\d{4}-\d{2}-\d{2}$/.test(ymd)) return '';
        const [y, m, d] = ymd.split('-');
        return d + '/' + m + '/' + y;
    }

    function dmyToYmd(dmy) {
        const s = String(dmy || '').trim();
        if (!s) return '';
        const m = s.match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/);
        if (!m) return '';
        const d = String(m[1]).padStart(2, '0');
        const mo = String(m[2]).padStart(2, '0');
        const y = m[3];
        return y + '-' + mo + '-' + d;
    }

    const dateTexts = Array.from(document.querySelectorAll('.js-date-text'));
    for (const text of dateTexts) {
        if (!(text instanceof HTMLInputElement)) continue;
        const container = text.parentElement;
        if (!container) continue;
        const native = container.querySelector('.js-date-native');
        const iso = container.querySelector('.js-date-iso');
        if (!(native instanceof HTMLInputElement) || !(iso instanceof HTMLInputElement)) continue;

        if (!iso.value) {
            iso.value = native.value || '';
        }
        if (!text.value) {
            text.value = ymdToDmy(iso.value) || '';
        }

        const syncIsoFromText = () => {
            const ymd = dmyToYmd(text.value);
            if (ymd) {
                iso.value = ymd;
                native.value = ymd;
            }
        };

        text.addEventListener('click', () => {
            if (native.showPicker) native.showPicker();
            native.focus();
        });
        text.addEventListener('input', syncIsoFromText);
        native.addEventListener('change', () => {
            iso.value = native.value;
            text.value = ymdToDmy(native.value);
        });
        syncIsoFromText();
    }

    const rupiahInputs = document.querySelectorAll('.js-rupiah');
    rupiahInputs.forEach((input) => {
        input.addEventListener('input', function() {
            let value = this.value.replace(/\D/g, '');
            if (value) {
                this.value = new Intl.NumberFormat('id-ID').format(parseInt(value));
            }
        });
        const form = input.closest('form');
        if (form) {
            form.addEventListener('submit', function() {
                const amountInput = this.querySelector('input[name="amount"]');
                if (amountInput) {
                    const rawValue = amountInput.value.replace(/\./g, '');
                    const hiddenInput = document.createElement('input');
                    hiddenInput.type = 'hidden';
                    hiddenInput.name = 'amount';
                    hiddenInput.value = rawValue;
                    amountInput.name = '';
                    this.appendChild(hiddenInput);
                }
            });
        }
    });

    const expenseTable = document.querySelector('.pm-rental-table');
    if (expenseTable) {
        expenseTable.addEventListener('click', (ev) => {
            const target = ev.target;
            if (!(target instanceof Element)) return;
            const row = target.closest('.js-expense-row');
            if (!(row instanceof HTMLTableRowElement)) return;

            const onEdit = target.closest('.js-expense-edit');
            const onCancel = target.closest('.js-expense-cancel');

            if (onEdit) {
                row.querySelectorAll('.js-expense-view').forEach((el) => el.classList.add('d-none'));
                row.querySelectorAll('.js-expense-input').forEach((el) => el.classList.remove('d-none'));
                row.querySelectorAll('.js-expense-edit').forEach((el) => el.classList.add('d-none'));
                row.querySelectorAll('.js-expense-save, .js-expense-cancel').forEach((el) => el.classList.remove('d-none'));
                return;
            }

            if (onCancel) {
                const desc = String(row.getAttribute('data-original-desc') || '');
                const amountDigits = String(row.getAttribute('data-original-amount') || '');
                const descInput = row.querySelector('input[name="description"]');
                const amountInput = row.querySelector('input[name="amount"]');
                if (descInput instanceof HTMLInputElement) {
                    descInput.value = desc;
                }
                if (amountInput instanceof HTMLInputElement) {
                    const num = parseInt(amountDigits || '0', 10);
                    amountInput.value = num > 0 ? new Intl.NumberFormat('id-ID').format(num) : '';
                }

                row.querySelectorAll('.js-expense-view').forEach((el) => el.classList.remove('d-none'));
                row.querySelectorAll('.js-expense-input').forEach((el) => el.classList.add('d-none'));
                row.querySelectorAll('.js-expense-edit').forEach((el) => el.classList.remove('d-none'));
                row.querySelectorAll('.js-expense-save, .js-expense-cancel').forEach((el) => el.classList.add('d-none'));
            }
        });
    }
})();
</script>

<?php require_once $basePath . '/layout/footer.php'; ?>
