<?php
declare(strict_types=1);

use App\Controllers\User\RentalsController;

$basePath = $basePath ?? dirname(__DIR__, 3);
$filter = $filter ?? '';
$summary = $summary ?? ['overdue' => 0, 'due_today' => 0, 'due_soon' => 0];
$errors = $errors ?? [];
$success = $success ?? '';
$focusTxId = $focusTxId ?? 0;
$rented = $rented ?? [];
$sewaBerakhir = $sewaBerakhir ?? [];
$availableMotors = $availableMotors ?? [];
$serviceItems = $serviceItems ?? [];
$serviceLimit = $serviceLimit ?? 5;
$serviceHasMore = $serviceHasMore ?? false;
$serviceHiddenCount = $serviceHiddenCount ?? 0;
$rentalPackages = $rentalPackages ?? [];

require_once $basePath . '/layout/header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-3">
    <h1 class="h4 mb-0">Monitoring Masa Sewa</h1>
</div>

<?php if ($success !== ''): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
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

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <a class="text-decoration-none d-block" href="/pegi/user/rentals.php?filter=overdue">
            <div class="bg-danger text-black border rounded-3 p-3 <?= $filter === 'overdue' ? 'border-dark border-2' : '' ?>">
                <div class="text-black fw-semibold" style="opacity: 0.75;">Terlambat</div>
                <div class="h3 mb-0"><?= number_format((int)$summary['overdue']) ?></div>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a class="text-decoration-none d-block" href="/pegi/user/rentals.php?filter=today">
            <div class="bg-warning text-dark border rounded-3 p-3 <?= $filter === 'today' ? 'border-dark border-2' : '' ?>">
                <div class="text-dark">Jatuh Tempo Hari Ini</div>
                <div class="h3 mb-0"><?= number_format((int)$summary['due_today']) ?></div>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a class="text-decoration-none d-block" href="/pegi/user/rentals.php?filter=soon">
            <div class="bg-info text-dark border rounded-3 p-3 <?= $filter === 'soon' ? 'border-dark border-2' : '' ?>">
                <div class="text-dark">H-1 / H-2</div>
                <div class="h3 mb-0"><?= number_format((int)$summary['due_soon']) ?></div>
            </div>
        </a>
    </div>
</div>

<?php if ($serviceItems): ?>
    <div class="bg-white pm-service-alert mb-3">
        <div class="pm-service-alert-head">
            <div>
                <div class="pm-service-alert-title">Notifikasi Servis Motor</div>
            </div>
        </div>
        <div class="pm-service-alert-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-bordered text-center align-middle mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th style="width: 90px;">Status</th>
                            <th style="width: 140px;">Tanggal</th>
                            <th style="min-width: 220px;">Motor</th>
                            <th style="min-width: 220px;">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($serviceItems as $idx => $it): ?>
                        <?php
                            $sev = (string)($it['sev'] ?? 'warn');
                            $isExtra = $idx >= $serviceLimit;
                            $rowClass = $isExtra ? 'd-none js-service-extra' : '';
                            $iconClass = $sev === 'danger' ? 'pm-service-icon--danger' : 'pm-service-icon--warn';
                            $ketClass = $sev === 'danger' ? 'pm-service-ket--danger' : 'pm-service-ket--warn';
                            $ketText = $sev === 'danger' ? 'Segera Servis !' : 'Harus Segera Di Servis';

                            $motorModel = trim((string)($it['model'] ?? ''));
                            $motorColor = trim((string)($it['motor_color'] ?? ''));
                            $effectiveColor = $motorColor !== '' ? $motorColor : RentalsController::inferColorFromModel($motorModel);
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
                        <tr class="<?= $rowClass ?>">
                            <td>
                                <div class="d-flex justify-content-center">
                                    <div class="pm-service-icon <?= $iconClass ?>" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none">
                                            <?php if ($sev === 'danger'): ?>
                                                <path d="M12 2 22 20H2L12 2Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                                            <?php endif; ?>
                                            <path d="M12 9v5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                                            <path d="M12 17.5h.01" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
                                        </svg>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= htmlspecialchars($it['last'] ? fmt_date_dmy($it['last']) : '-') ?></div>
                                <div class="text-muted small"><?= $it['days'] === null ? '-' : htmlspecialchars((string)$it['days'] . ' hari') ?></div>
                            </td>
                            <td>
                                <div class="pm-motor-box pm-motor-box--center">
                                    <div class="pm-motor-btn">
                                        <span class="pm-motor-dot" style="background:<?= htmlspecialchars($motorDotColor) ?>;"></span>
                                        <span class="pm-motor-lines">
                                            <span class="pm-motor-plate"><?= htmlspecialchars((string)($it['plate'] ?? '')) ?></span>
                                            <span class="pm-motor-model"><?= htmlspecialchars((string)($it['model'] ?? '')) ?></span>
                                        </span>
                                    </div>
                                </div>
                            </td>
                            <td><span class="pm-service-ket <?= $ketClass ?>"><?= htmlspecialchars($ketText) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($serviceHasMore): ?>
                        <tr id="js-service-more-row">
                            <td colspan="4" class="text-center bg-light">
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="js-service-more-btn">
                                    Buka semua (<?= number_format($serviceHiddenCount) ?> lagi)
                                </button>
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($serviceHasMore): ?>
            <script>
            (() => {
              const btn = document.getElementById('js-service-more-btn');
              const row = document.getElementById('js-service-more-row');
              if (!(btn instanceof HTMLButtonElement) || !(row instanceof HTMLTableRowElement)) return;
              btn.addEventListener('click', (e) => {
                e.preventDefault();
                document.querySelectorAll('.js-service-extra').forEach((tr) => tr.classList.remove('d-none'));
                row.remove();
              });
            })();
            </script>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<div class="bg-white border rounded-3 p-3 pm-table-card">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h2 class="h6 mb-0">Motor Sedang Tersewa</h2>
        <?php if ($filter !== ''): ?>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-dark">
                    <?= $filter === 'overdue' ? 'Filter: Terlambat' : ($filter === 'today' ? 'Filter: Jatuh Tempo Hari Ini' : 'Filter: H-1 / H-2') ?>
                </span>
                <a class="btn btn-sm btn-outline-dark" href="/pegi/user/rentals.php">Reset</a>
            </div>
        <?php endif; ?>
    </div>
    <div class="table-responsive" id="js-rented-scroll-body">
        <table class="table align-middle text-center mb-0 pm-rental-table" style="min-width: 980px;">
            <thead>
                <tr>
                    <th class="align-middle" style="min-width: 200px; white-space: nowrap;">Motor</th>
                    <th class="align-middle">Pelanggan</th>
                    <th class="align-middle" style="width: 140px; white-space: nowrap;">Mulai</th>
                    <th class="align-middle">Hari</th>
                    <th class="align-middle" style="width: 140px; white-space: nowrap;">Tanggal Kembali</th>
                    <th class="align-middle" style="width: 150px;">Status Masa Sewa</th>
                    <th class="align-middle" style="width: 170px;">Tunggakan</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$rented): ?>
                <tr><td colspan="7" class="text-muted"><?= $filter !== '' ? 'Tidak ada data untuk filter ini.' : 'Tidak ada motor yang sedang tersewa.' ?></td></tr>
            <?php else: ?>
                <?php foreach ($rented as $r): ?>
                    <?php
                        $left = isset($r['days_left']) ? (int)$r['days_left'] : 0;
                        $badge = 'text-bg-success';
                        $label = $left > 0 ? ('H-' . $left) : 'Tersewa';
                        if ($left < 0) {
                            $badge = 'text-bg-danger';
                            $label = 'Terlambat ' . abs($left) . ' hari';
                        } elseif ($left === 0) {
                            $badge = 'text-bg-warning';
                            $label = 'Jatuh tempo hari ini';
                        } elseif ($left <= 2) {
                            $badge = 'text-bg-info';
                            $label = 'H-' . $left;
                        }

                        $motorModel = trim((string)($r['model'] ?? ''));
                        $motorColor = trim((string)($r['motor_color'] ?? ''));
                        $effectiveColor = $motorColor !== '' ? $motorColor : RentalsController::inferColorFromModel($motorModel);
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

                        $plateDisplay = trim((string)($r['plate_number'] ?? ''));
                        $plateDisplay = $plateDisplay !== '' ? $plateDisplay : '-';
                        $modelDisplay = $motorModel !== '' ? $motorModel : '-';
                    ?>
                    <tr>
                        <td class="align-middle" style="min-width: 240px;">
                            <div class="pm-motor-box pm-motor-box--center">
                                <div class="pm-motor-btn">
                                    <span class="pm-motor-dot" style="background: <?= htmlspecialchars($motorDotColor) ?>;"></span>
                                    <span class="pm-motor-lines">
                                        <span class="pm-motor-plate"><?= htmlspecialchars($plateDisplay) ?></span>
                                        <span class="pm-motor-model"><?= htmlspecialchars($modelDisplay) ?></span>
                                    </span>
                                </div>
                            </div>
                        </td>
                        <td class="text-start">
                            <div>
                                <?php
                                    $custName = trim((string)($r['customer_name'] ?? ''));
                                    $custNik = preg_replace('/\D+/', '', (string)($r['customer_nik'] ?? '')) ?? '';
                                    $custHref = $custNik !== ''
                                        ? ('/pegi/admin/transaction_detail.php?cust_nik=' . urlencode($custNik) . '&cust_name=' . urlencode($custName))
                                        : ('/pegi/admin/transaction_detail.php?cust_name=' . urlencode($custName));
                                ?>
                                <?php if ($custName !== '' || $custNik !== ''): ?>
                                    <a class="link-dark fw-semibold text-decoration-none" href="<?= htmlspecialchars($custHref) ?>">
                                        <?= htmlspecialchars($custName !== '' ? $custName : '-') ?>
                                    </a>
                                <?php else: ?>
                                    <?= htmlspecialchars((string)($r['customer_name'] ?? '-')) ?>
                                <?php endif; ?>
                            </div>
                            <div class="text-muted small"><?= htmlspecialchars((string)($r['customer_phone'] ?? '')) ?></div>
                        </td>
                        <?php
                            $mulaiAt = (string)($r['start_at'] ?? '');
                            $mulaiText = $mulaiAt !== ''
                                ? fmt_datetime_dmy_hi($mulaiAt)
                                : fmt_date_dmy((string)($r['transaction_date'] ?? ''));
                            $mulaiParts = $mulaiText !== '' ? explode(' ', $mulaiText, 2) : [];
                            $mulaiDate = $mulaiParts[0] ?? $mulaiText;
                            $mulaiTime = $mulaiParts[1] ?? '';
                        ?>
                        <td>
                            <div class="d-inline-block text-center" style="min-width: 110px;">
                                <div><?= htmlspecialchars($mulaiDate !== '' ? $mulaiDate : '-') ?></div>
                                <?php if ($mulaiTime !== ''): ?>
                                    <div class="border-top my-1" style="opacity: .35;"></div>
                                    <div><?= htmlspecialchars($mulaiTime) ?></div>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td><?= number_format((int)($r['rent_days'] ?? 0)) ?> hari</td>
                        <td><?= htmlspecialchars(fmt_date_dmy((string)($r['due_date'] ?? ''))) ?></td>
                        <td><span class="badge <?= $badge ?>"><?= htmlspecialchars($label) ?></span></td>
                        <?php
                            $outstanding = (float)($r['outstanding_amount'] ?? 0);
                            $isOutstanding = $outstanding > 0.00001;
                        ?>
                        <td>
                            <?php if ($isOutstanding): ?>
                                <span class="badge" style="background-color: #dc3545; color: #fff; border: 1px solid #dc3545; white-space: nowrap;">
                                    Rp <?= number_format($outstanding, 0, ',', '.') ?>
                                </span>
                            <?php else: ?>
                                <span class="badge" style="background-color: #198754; color: #fff; border: 1px solid #198754; white-space: nowrap;">Lunas</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="bg-white border rounded-3 p-3 mt-3 pm-table-card">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h2 class="h6 mb-0">Sewa &amp; Berakhir</h2>
    </div>
    <?php if (!$sewaBerakhir): ?>
        <div class="text-muted">Belum ada data.</div>
    <?php else: ?>
        <div class="table-responsive" id="js-recent-scroll-body">
            <table class="table align-middle text-center mb-0 pm-rental-table" style="min-width: 980px;">
                <thead>
                    <tr>
                        <th class="align-middle" style="width: 100px; white-space: nowrap;">Sewa &amp; Berakhir</th>
                        <th class="align-middle" style="min-width: 200px; white-space: nowrap;">Motor</th>
                        <th class="align-middle">Pelanggan</th>
                        <th class="align-middle">Hari</th>
                        <th class="align-middle" style="white-space: nowrap; width: 140px;">Sisa</th>
                        <th class="align-middle" style="width: 150px;">Status</th>
                        <th class="align-middle" style="width: 200px;">Top up</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($sewaBerakhir as $r): ?>
                    <?php
                        $txId = (int)($r['tx_id'] ?? 0);
                        $startAt = (string)($r['start_at'] ?? '');
                        $endAt = (string)($r['end_at'] ?? '');
                        $endAtIso = $endAt !== '' ? str_replace(' ', 'T', $endAt) : '';

                        $fmtStart = $startAt !== '' ? fmt_datetime_dmy_hi($startAt) : '';
                        $fmtEnd = $endAt !== '' ? fmt_datetime_dmy_hi($endAt) : '';
                        $fmtStartParts = $fmtStart !== '' ? (explode(' ', $fmtStart, 2)) : [];
                        $fmtStartDate = $fmtStartParts[0] ?? $fmtStart;
                        $fmtStartTime = $fmtStartParts[1] ?? '';
                        $fmtEndParts = $fmtEnd !== '' ? (explode(' ', $fmtEnd, 2)) : [];
                        $fmtEndDate = $fmtEndParts[0] ?? $fmtEnd;
                        $fmtEndTime = $fmtEndParts[1] ?? '';

                        $motorModel = trim((string)($r['model'] ?? ''));
                        $motorColor = trim((string)($r['motor_color'] ?? ''));
                        $effectiveColor = $motorColor !== '' ? $motorColor : RentalsController::inferColorFromModel($motorModel);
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

                        $rentalStatus = (string)($r['rental_status'] ?? 'active');
                        if (!in_array($rentalStatus, ['active', 'inactive'], true)) {
                            $rentalStatus = 'active';
                        }
                        $statusBg = $rentalStatus === 'active' ? 'background-color: #198754;' : 'background-color: #dc3545;';

                        $plateDisplay = (string)($r['plate_number'] ?? '-');
                        $modelDisplay = $motorModel !== '' ? $motorModel : '-';
                        if ($rentalStatus === 'inactive') {
                            $plateDisplay = '-';
                            $modelDisplay = '-';
                            $motorDotColor = '#94A3B8';
                            $endAtIso = '';
                        }

                        $daysDisplay = (int)($r['rent_days'] ?? 0);

                        $custName = trim((string)($r['customer_name'] ?? ''));
                        $custNik = preg_replace('/\D+/', '', (string)($r['customer_nik'] ?? '')) ?? '';
                        $custHref = $custNik !== ''
                            ? ('/pegi/admin/transaction_detail.php?cust_nik=' . urlencode($custNik) . '&cust_name=' . urlencode($custName))
                            : ('/pegi/admin/transaction_detail.php?cust_name=' . urlencode($custName));

                        $rowFocus = '';
                    ?>
                    <tr class="<?= htmlspecialchars($rowFocus) ?>">
                        <td class="align-middle">
                            <div class="pm-timeline pm-timeline--mobile">
                                <div class="pm-timeline-row pm-timeline-row--start">
                                    <span class="pm-timeline-ico pm-timeline-ico--start" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none">
                                            <path d="M8 3v2M16 3v2" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                            <path d="M4.5 8h15" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                            <path d="M6 5h12a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                                        </svg>
                                    </span>
                                    <div class="pm-timeline-text">
                                        <span class="pm-timeline-date"><?= htmlspecialchars($fmtStartDate !== '' ? $fmtStartDate : '-') ?></span>
                                        <?php if ($fmtStartTime !== ''): ?>
                                            <span class="pm-timeline-sep">|</span>
                                            <span class="pm-timeline-time"><?= htmlspecialchars($fmtStartTime) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="pm-timeline-row pm-timeline-row--end">
                                    <span class="pm-timeline-ico pm-timeline-ico--end" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none">
                                            <path d="M8 3v2M16 3v2" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                            <path d="M4.5 8h15" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                            <path d="M6 5h12a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                                        </svg>
                                    </span>
                                    <div class="pm-timeline-text">
                                        <span class="pm-timeline-date"><?= htmlspecialchars($fmtEndDate !== '' ? $fmtEndDate : '-') ?></span>
                                        <?php if ($fmtEndTime !== ''): ?>
                                            <span class="pm-timeline-sep">|</span>
                                            <span class="pm-timeline-time"><?= htmlspecialchars($fmtEndTime) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="align-middle">
                            <?php if ($rentalStatus !== 'active'): ?>
                                <button class="btn btn-link p-0 text-decoration-none text-muted" type="button"
                                        data-bs-toggle="collapse" data-bs-target="#js-unit-inactive-<?= (int)$txId ?>"
                                        aria-expanded="false" style="font-weight: 700;">
                                    -
                                </button>
                                <div class="collapse mt-2" id="js-unit-inactive-<?= (int)$txId ?>">
                                    <form method="post" class="d-flex gap-2 align-items-center justify-content-center">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="update_rental_status">
                                        <input type="hidden" name="tx_id" value="<?= (int)$txId ?>">
                                        <input type="hidden" name="rental_status" value="active">
                                        <select class="form-select form-select-sm js-unit-select" name="new_motor_id" required style="max-width: 230px;" onchange="if (this.value) { this.form.submit(); }">
                                            <option value="" selected>Pilih unit tersedia...</option>
                                            <?php foreach ($availableMotors as $m): ?>
                                                <option value="<?= (int)$m['id'] ?>"><?= htmlspecialchars($m['plate_number'] . ' - ' . $m['model']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </form>
                                </div>
                            <?php else: ?>
                                <div class="pm-motor-box pm-motor-box--center mx-auto d-flex flex-column align-items-center">
                                    <button class="btn btn-link p-0 text-decoration-none fw-semibold pm-motor-btn" type="button" data-bs-toggle="collapse" data-bs-target="#js-unit-<?= (int)$txId ?>" aria-expanded="false">
                                        <span class="pm-motor-dot" style="background: <?= htmlspecialchars($motorDotColor) ?>;"></span>
                                        <span class="pm-motor-lines text-start">
                                            <span class="pm-motor-plate"><?= htmlspecialchars($plateDisplay) ?></span>
                                            <span class="pm-motor-model"><?= htmlspecialchars($modelDisplay) ?></span>
                                        </span>
                                    </button>
                                    <div class="collapse mt-2 w-100" id="js-unit-<?= (int)$txId ?>">
                                        <form method="post" class="d-flex gap-2 align-items-center justify-content-center">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                            <input type="hidden" name="action" value="change_motor_unit">
                                            <input type="hidden" name="tx_id" value="<?= (int)$txId ?>">
                                            <select class="form-select form-select-sm" name="new_motor_id" required style="max-width: 230px;" onchange="if (this.value) { this.form.submit(); }">
                                                <option value="" selected>Pilih unit tersedia...</option>
                                                <?php foreach ($availableMotors as $m): ?>
                                                    <?php if ((int)($r['motor_id'] ?? 0) > 0 && (int)$m['id'] === (int)$r['motor_id']) continue; ?>
                                                    <option value="<?= (int)$m['id'] ?>"><?= htmlspecialchars($m['plate_number'] . ' - ' . $m['model']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </form>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="text-start align-middle">
                            <div class="fw-semibold">
                                <?php if ($custName !== '' || $custNik !== ''): ?>
                                    <a class="link-dark fw-semibold text-decoration-none" href="<?= htmlspecialchars($custHref) ?>">
                                        <?= htmlspecialchars($custName !== '' ? $custName : '-') ?>
                                    </a>
                                <?php else: ?>
                                    <?= htmlspecialchars((string)($r['customer_name'] ?? '-')) ?>
                                <?php endif; ?>
                            </div>
                            <div class="text-muted small"><?= htmlspecialchars((string)($r['customer_phone'] ?? '')) ?></div>
                        </td>
                        <td class="align-middle">
                            <?= $rentalStatus === 'inactive' ? '-' : (number_format($daysDisplay) . ' hari') ?>
                        </td>
                        <td class="align-middle">
                            <div class="pm-remaining-box" style="display:inline-flex; white-space: nowrap;">
                                <div class="pm-remaining-value js-remaining" data-end-at="<?= htmlspecialchars($endAtIso) ?>"></div>
                            </div>
                        </td>
                        <td class="align-middle pm-status-td">
                            <?php if ($rentalStatus === 'active'): ?>
                                <form method="post" class="d-flex gap-2 justify-content-center pm-rental-status-form">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="update_rental_status">
                                    <input type="hidden" name="tx_id" value="<?= $txId ?>">
                                    <select class="form-select form-select-sm pm-status-select js-rental-status" name="rental_status" data-tx-id="<?= $txId ?>" data-current="<?= htmlspecialchars($rentalStatus) ?>" style="<?= htmlspecialchars($statusBg) ?> color:#fff; font-weight: 600;" onchange="this.form.submit()">
                                        <option value="active" <?= $rentalStatus === 'active' ? 'selected' : '' ?>>Aktif</option>
                                        <option value="inactive" <?= $rentalStatus === 'inactive' ? 'selected' : '' ?>>Non-aktif</option>
                                    </select>
                                </form>
                            <?php else: ?>
                                <span class="badge bg-danger text-white">Non-aktif</span>
                            <?php endif; ?>
                        </td>
                        <td class="align-middle">
                            <?php if ($rentalStatus !== 'active'): ?>
                                <span class="text-muted">-</span>
                            <?php else: ?>
                                <form method="post" class="d-flex flex-column gap-2">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="topup_manual">
                                    <input type="hidden" name="tx_id" value="<?= $txId ?>">
                                    <div class="d-flex gap-2 justify-content-center flex-nowrap">
                                        <input class="form-control form-control-sm" type="number" min="1" max="60" name="add_days" value="1" required style="max-width: 80px;">
                                        <select class="form-select form-select-sm js-topup-mode" name="topup_mode" style="min-width: 140px; max-width: 180px;">
                                            <option value="non" selected>Non paket</option>
                                            <option value="paket">Paket</option>
                                        </select>
                                        <input class="form-control form-control-sm js-rupiah" name="topup_daily_rate" value="0" placeholder="Rp/hr" required style="min-width: 150px; max-width: 180px;">
                                    </div>
                                    <div class="d-flex gap-2 justify-content-center flex-nowrap">
                                        <input class="form-control form-control-sm js-rupiah" name="topup_cash_amount" value="" placeholder="Nominal cash" style="min-width: 170px; max-width: 200px;">
                                        <input class="form-control form-control-sm js-rupiah" name="topup_transfer_amount" value="" placeholder="Nominal transfer" style="min-width: 170px; max-width: 200px;">
                                        <input class="form-control form-control-sm js-date-native"
                                               type="date"
                                               name="topup_date_native"
                                               value="<?= htmlspecialchars(date('Y-m-d')) ?>"
                                               style="display:none;"
                                               onclick="this.showPicker && this.showPicker()">
                                        <input class="form-control form-control-sm js-date-text"
                                               type="text"
                                               name="topup_date"
                                               value="<?= htmlspecialchars(date('d/m/Y')) ?>"
                                               placeholder="dd/mm/yyyy"
                                               inputmode="numeric"
                                               required
                                               style="width: 200px; min-width: 200px; flex: 0 0 200px;">
                                        <button class="btn btn-sm btn-primary" type="submit" style="min-width: 90px;">Simpan</button>
                                    </div>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
</div>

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

  document.querySelectorAll('.js-date-native').forEach((native) => {
    if (!(native instanceof HTMLInputElement)) return;
    const wrap = native.parentElement;
    if (!wrap) return;
    const text = wrap.querySelector('.js-date-text');
    if (!(text instanceof HTMLInputElement)) return;

    if (native.value && !text.value) {
      text.value = ymdToDmy(native.value);
    } else if (text.value && !dmyToYmd(text.value) && native.value) {
      text.value = ymdToDmy(native.value);
    }

    text.addEventListener('click', () => {
      if (native.showPicker) native.showPicker();
      native.focus();
    });

    text.addEventListener('input', () => {
      const ymd = dmyToYmd(text.value);
      if (ymd) native.value = ymd;
    });

    native.addEventListener('change', () => {
      text.value = ymdToDmy(native.value);
    });
  });

  function formatRemaining(msLeft) {
    if (msLeft <= 0) {
      return '0 hari';
    }
    const totalSec = Math.floor(msLeft / 1000);
    const days = Math.floor(totalSec / 86400);
    const hours = Math.floor((totalSec % 86400) / 3600);
    const mins = Math.floor((totalSec % 3600) / 60);
    if (days > 0) {
      return days + ' hari ' + String(hours).padStart(2, '0') + 'j';
    }
    return '0 hari ' + String(hours).padStart(2, '0') + 'j ' + String(mins).padStart(2, '0') + 'm';
  }

  const nodes = Array.from(document.querySelectorAll('.js-remaining'));
  function tick() {
    const now = Date.now();
    for (const el of nodes) {
      const endAt = el.getAttribute('data-end-at') || '';
      if (!endAt) {
        el.textContent = '-';
        continue;
      }
      const end = new Date(endAt);
      const msLeft = end.getTime() - now;
      el.textContent = formatRemaining(msLeft);
    }
  }

  tick();
  window.setInterval(tick, 30000);
})();
</script>
<script>
(() => {
    const el = document.getElementById('js-recent-scroll-body');
    if (!el) return;
    let isDown = false, startX, scrollLeft;
    el.addEventListener('mousedown', (e) => {
        isDown = true;
        el.classList.add('active');
        startX = e.pageX - el.offsetLeft;
        scrollLeft = el.scrollLeft;
    });
    el.addEventListener('mouseleave', () => {
        isDown = false;
        el.classList.remove('active');
    });
    el.addEventListener('mouseup', () => {
        isDown = false;
        el.classList.remove('active');
    });
    el.addEventListener('mousemove', (e) => {
        if (!isDown) return;
        e.preventDefault();
        const x = e.pageX - el.offsetLeft;
        const walk = (x - startX) * 2;
        el.scrollLeft = scrollLeft - walk;
    });
})();

(() => {
    const el = document.getElementById('js-rented-scroll-body');
    if (!el) return;
    let isDown = false, startX, scrollLeft;
    el.addEventListener('mousedown', (e) => {
        isDown = true;
        el.classList.add('active');
        startX = e.pageX - el.offsetLeft;
        scrollLeft = el.scrollLeft;
    });
    el.addEventListener('mouseleave', () => {
        isDown = false;
        el.classList.remove('active');
    });
    el.addEventListener('mouseup', () => {
        isDown = false;
        el.classList.remove('active');
    });
    el.addEventListener('mousemove', (e) => {
        if (!isDown) return;
        e.preventDefault();
        const x = e.pageX - el.offsetLeft;
        const walk = (x - startX) * 2;
        el.scrollLeft = scrollLeft - walk;
    });
})();
</script>

<script>
(() => {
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
  function setVisible(el, show) {
    if (!(el instanceof HTMLElement)) return;
    el.style.display = show ? '' : 'none';
  }

  document.addEventListener('change', (e) => {
    const target = e.target;
    if (!(target instanceof HTMLSelectElement)) return;
    const form = target.closest('form');
    if (!(form instanceof HTMLFormElement)) return;
    const modeSel = form.querySelector('.js-topup-mode');
    const addDays = form.querySelector('input[name="add_days"]');
    const rate = form.querySelector('input[name="topup_daily_rate"]');

    if (target.classList.contains('js-topup-mode')) {
      const mode = String((target instanceof HTMLSelectElement ? target.value : '') || '');
      const isPaket = mode === 'paket';
      if (!isPaket) {
        if (addDays instanceof HTMLInputElement) addDays.readOnly = false;
        if (rate instanceof HTMLInputElement) rate.placeholder = 'Rp/hr';
        return;
      }
      if (addDays instanceof HTMLInputElement) addDays.readOnly = false;
      if (rate instanceof HTMLInputElement) rate.placeholder = 'Total';
      return;
    }
  });

  const modes = Array.from(document.querySelectorAll('.js-topup-mode'));
  for (const ms of modes) {
    if (!(ms instanceof HTMLSelectElement)) continue;
    ms.dispatchEvent(new Event('change', { bubbles: true }));
  }
})();
</script>

<?php require_once $basePath . '/layout/footer.php'; ?>
