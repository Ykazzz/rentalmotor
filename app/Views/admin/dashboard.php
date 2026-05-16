<?php
declare(strict_types=1);

$basePath = $basePath ?? dirname(__DIR__, 3);
$errors = $errors ?? [];
$start = $start ?? '';
$end = $end ?? '';
$statusFilter = $statusFilter ?? '';
$debtFilter = $debtFilter ?? '';
$limitRaw = $limitRaw ?? '';
$qCustomer = $qCustomer ?? '';
$qNik = $qNik ?? '';
$hasDateFilter = $hasDateFilter ?? false;
$todayYmd = $todayYmd ?? date('Y-m-d');
$activityRows = $activityRows ?? [];
$summary = $summary ?? ['tx_count' => 0, 'income_per_day' => 0, 'expense_per_day' => 0, 'profit_per_day' => 0, 'total_income' => 0, 'total_expense' => 0];
$recent = $recent ?? [];
$focusTxId = $focusTxId ?? 0;
$customerOutstandingByKey = $customerOutstandingByKey ?? [];
$chartLabels = $chartLabels ?? [];
$chartIncome = $chartIncome ?? [];
$chartExpense = $chartExpense ?? [];
$allMotors = $allMotors ?? [];
$availableMotors = $availableMotors ?? [];
$rentalPackages = $rentalPackages ?? [];
$view = $view ?? trim((string)($_GET['view'] ?? ''));
$rented = $rented ?? [];
$serviceItems = $serviceItems ?? [];
$serviceLimit = $serviceLimit ?? 5;
$serviceHasMore = $serviceHasMore ?? false;
$serviceHiddenCount = $serviceHiddenCount ?? 0;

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
<style>
    .pm-stat-card *:not(.pm-pay-badge):not(.pm-pay-badge--cash):not(.pm-pay-badge--transfer) {
        color: #000 !important;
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
        color: #0a6a39 !important;
    }

    .pm-pay-badge--transfer {
        background: #eef2ff;
        border-color: #c7d2fe;
        color: #3730a3 !important;
    }

    .pm-maintenance-notif {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 22px;
        height: 22px;
        border-radius: 999px;
        background: #dc3545;
        color: #fff;
        border: 1px solid rgba(0, 0, 0, 0.12);
        box-shadow: 0 10px 18px rgba(220, 53, 69, 0.18);
    }

    .pm-maintenance-notif svg {
        width: 14px;
        height: 14px;
        display: block;
    }

    .pm-motor-lines--has-notif {
        position: relative;
        padding-right: 34px;
    }

    .pm-maintenance-notif--inline {
        position: absolute;
        right: -6px;
        top: 50%;
        transform: translateY(-62%);
    }
</style>

<?php
if ($view === 'master_board') {
    ?>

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
                                $returnTo = (string)($_SERVER['REQUEST_URI'] ?? '/pegi/admin/dashboard.php?view=master_board');
                                $href = '/pegi/admin/maintenance_expenses.php?prefill_motor_id=' . (int)$it['id'] . '&return=' . urlencode($returnTo) . '#js-servis-form';
                                $iconClass = $sev === 'danger' ? 'pm-service-icon--danger' : 'pm-service-icon--warn';
                                $ketClass = $sev === 'danger' ? 'pm-service-ket--danger' : 'pm-service-ket--warn';
                                $ketText = $sev === 'danger' ? 'Segera Servis !' : 'Harus Segera Di Servis';

                                $motorModel = trim((string)($it['model'] ?? ''));
                                $motorColor = trim((string)($it['motor_color'] ?? ''));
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
                            <tr class="<?= $rowClass ?>" role="button" tabindex="0" style="cursor: pointer;" onclick="window.location.href='<?= htmlspecialchars($href, ENT_QUOTES) ?>'">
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
                                            <span class="pm-motor-dot" style="background:<?= htmlspecialchars($motorDotColor) ?>"></span>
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

    <div class="bg-white border rounded-3 p-3">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h2 class="h6 mb-0">Motor Sedang Tersewa</h2>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-bordered text-center align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>Motor</th>
                        <th>Pelanggan</th>
                        <th>Mulai</th>
                        <th>Durasi</th>
                        <th>Tanggal Kembali</th>
                        <th>Status Masa Sewa</th>
                        <th>Tunggakan</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$rented): ?>
                    <tr><td colspan="7" class="text-muted">Tidak ada motor yang sedang tersewa.</td></tr>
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
                            $outstanding = (float)($r['outstanding_amount'] ?? 0);
                            $isOutstanding = $outstanding > 0.00001;

                            $motorPlate = trim((string)($r['plate_number'] ?? ''));
                            $motorModel = trim((string)($r['model'] ?? ''));
                            $motorColor = trim((string)($r['motor_color'] ?? ''));
                            $effectiveColor = $motorColor !== '' ? $motorColor : infer_color_from_model($motorModel);
                            $motorKey = strtolower(trim((string)$effectiveColor));
                            $motorKey = str_replace([' ', '_'], '-', $motorKey);
                            $motorDotColor = match ($motorKey) {
                                'hitam' => '#000000',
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
                        <tr>
                            <td class="text-center" style="min-width: 240px;">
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
                            <td class="text-start">
                                <div>
                                    <?php
                                        $customerNameRaw = trim((string)($r['customer_name'] ?? ''));
                                        $nikKey = preg_replace('/\D+/', '', (string)($r['customer_nik'] ?? '')) ?? '';
                                        $custHref = $nikKey !== ''
                                            ? ('/pegi/admin/transaction_detail.php?cust_nik=' . urlencode($nikKey) . '&cust_name=' . urlencode($customerNameRaw))
                                            : ('/pegi/admin/transaction_detail.php?cust_name=' . urlencode($customerNameRaw));
                                    ?>
                                    <?php if ($customerNameRaw !== '' || $nikKey !== ''): ?>
                                        <a class="link-dark fw-semibold text-decoration-none" href="<?= htmlspecialchars($custHref) ?>" style="color: #000 !important;">
                                            <?= htmlspecialchars($customerNameRaw !== '' ? $customerNameRaw : '-') ?>
                                        </a>
                                    <?php else: ?>
                                        <?= htmlspecialchars((string)($r['customer_name'] ?? '-')) ?>
                                    <?php endif; ?>
                                </div>
                                <div class="text-muted small"><?= htmlspecialchars((string)($r['customer_phone'] ?? '')) ?></div>
                            </td>
                            <?php
                                $startDateRaw = (string)($r['transaction_date'] ?? '');
                                $startTimeRaw = trim((string)($r['start_time'] ?? ''));
                                $startTimeShort = $startTimeRaw !== '' ? substr($startTimeRaw, 0, 5) : '';
                            ?>
                            <td>
                                <div><?= htmlspecialchars(fmt_date_dmy($startDateRaw)) ?></div>
                                <div class="text-muted small"><?= htmlspecialchars($startTimeShort !== '' ? $startTimeShort : '-') ?></div>
                            </td>
                            <td><?= number_format((int)($r['rent_days'] ?? 0)) ?> hari</td>
                            <td><?= htmlspecialchars(fmt_date_dmy((string)($r['due_date'] ?? ''))) ?></td>
                            <td><span class="badge <?= htmlspecialchars($badge) ?>"><?= htmlspecialchars($label) ?></span></td>
                            <td>
                                <?php if ($isOutstanding): ?>
                                    <span class="badge" style="background-color: #dc3545; color: #fff; border: 1px solid #dc3545;">Rp <?= number_format($outstanding, 0, ',', '.') ?></span>
                                <?php else: ?>
                                    <span class="badge" style="background-color: #198754; color: #fff; border: 1px solid #198754;">Lunas</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php
    require_once $basePath . '/layout/footer.php';
    exit;
} elseif ($view === 'detail') {
    ?>

    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <a class="text-decoration-none d-block" href="/pegi/admin/transaction_detail.php">
                <div class="bg-white border rounded-3 p-3 h-100 ui-link-card">
                    <div class="d-flex align-items-center gap-3">
                        <div class="ui-icon ui-icon-primary">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M7 3h10a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="1.8"/>
                                <path d="M8 8h8M8 12h8M8 16h6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                            </svg>
                        </div>
                        <div class="flex-grow-1">
                            <div class="fw-bold">Data konsumen</div>
                            <div class="text-muted small">Lihat transaksi & pelanggan</div>
                        </div>
                        <div class="ui-chevron">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="m9 18 6-6-6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-4">
            <a class="text-decoration-none d-block" href="/pegi/admin/customer_report.php">
                <div class="bg-white border rounded-3 p-3 h-100 ui-link-card">
                    <div class="d-flex align-items-center gap-3">
                        <div class="ui-icon ui-icon-success">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M4 19V5a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v14" stroke="currentColor" stroke-width="1.8"/>
                                <path d="M7 14v3M12 10v7M17 12v5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                            </svg>
                        </div>
                        <div class="flex-grow-1">
                            <div class="fw-bold">Detail Transaksi</div>
                            <div class="text-muted small">Rekap total hari & biaya</div>
                        </div>
                        <div class="ui-chevron">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="m9 18 6-6-6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-4">
            <a class="text-decoration-none d-block" href="/pegi/admin/total_tunggakan.php">
                <div class="bg-white border rounded-3 p-3 h-100 ui-link-card">
                    <div class="d-flex align-items-center gap-3">
                        <div class="ui-icon ui-icon-warning">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M12 3 2.8 19.2A2 2 0 0 0 4.53 22h14.94a2 2 0 0 0 1.73-2.8L12 3Z" stroke="currentColor" stroke-width="1.8"/>
                                <path d="M12 9v5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                                <path d="M12 17.5h.01" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
                            </svg>
                        </div>
                        <div class="flex-grow-1">
                            <div class="fw-bold">Total Tunggakan</div>
                            <div class="text-muted small">Ringkasan tunggakan</div>
                        </div>
                        <div class="ui-chevron">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="m9 18 6-6-6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <?php
    require_once $basePath . '/layout/footer.php';
    exit;
} elseif ($view === 'pengeluaran') {
    ?>

    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <a class="text-decoration-none d-block" href="/pegi/admin/maintenance_expenses.php">
                <div class="bg-white border rounded-3 p-4 h-100 ui-link-card">
                    <div class="d-flex align-items-center gap-3">
                        <div class="ui-icon ui-icon-primary">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M14 7a4 4 0 0 0-6.9 2.9L3 14l2 2 4.1-4.1A4 4 0 0 0 17 10l4 4-2 2-4-4a4 4 0 0 0-1-5Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>
                        <div class="flex-grow-1">
                            <div class="fw-bold fs-5">Servis Motor</div>
                            <div class="text-muted small">Catat & lihat pengeluaran servis motor</div>
                        </div>
                        <div class="ui-chevron">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="m9 18 6-6-6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-6">
            <a class="text-decoration-none d-block" href="/pegi/admin/washing_expenses.php">
                <div class="bg-white border rounded-3 p-4 h-100 ui-link-card">
                    <div class="d-flex align-items-center gap-3">
                        <div class="ui-icon ui-icon-success">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M12 2c2.5 3.5 5 6.4 5 10a5 5 0 1 1-10 0c0-3.6 2.5-6.5 5-10Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M9.5 14.2c.2 1.5 1.4 2.8 3 3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                            </svg>
                        </div>
                        <div class="flex-grow-1">
                            <div class="fw-bold fs-5">Cuci &amp; Operasional</div>
                            <div class="text-muted small">Catat & lihat pengeluaran cuci &amp; operasional</div>
                        </div>
                        <div class="ui-chevron">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="m9 18 6-6-6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <?php
    require_once $basePath . '/layout/footer.php';
    exit;
}
?>

<div class="d-flex align-items-center justify-content-between mb-3">
    <div>
        <div class="pm-page-subtitle">Waktu sekarang: <span id="js-now"></span></div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <a class="text-decoration-none d-block" href="/pegi/user/transactions.php">
            <div class="bg-white border rounded-3 p-3 h-100 ui-link-card">
                <div class="d-flex align-items-center gap-3">
                    <div class="ui-icon ui-icon-primary">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                            <path d="M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z" stroke="currentColor" stroke-width="1.8"/>
                            <path d="M19 8v6M22 11h-6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <div class="flex-grow-1">
                        <div class="fw-bold">Input Konsumen</div>
                        <div class="text-muted small">Input data pelanggan</div>
                    </div>
                    <div class="ui-chevron">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="m9 18 6-6-6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-md-6">
        <a class="text-decoration-none d-block" href="/pegi/admin/motors.php">
            <div class="bg-white border rounded-3 p-3 h-100 ui-link-card">
                <div class="d-flex align-items-center gap-3">
                    <div class="ui-icon ui-icon-success">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M5 16l1.5-6A3 3 0 0 1 9.4 8h5.2a3 3 0 0 1 2.9 2L19 16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M7 16a2 2 0 1 0 0 4 2 2 0 0 0 0-4ZM17 16a2 2 0 1 0 0 4 2 2 0 0 0 0-4Z" stroke="currentColor" stroke-width="1.8"/>
                            <path d="M9 8V6a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <div class="flex-grow-1">
                        <div class="fw-bold">Data Motor</div>
                        <div class="text-muted small">Kelola armada</div>
                    </div>
                    <div class="ui-chevron">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="m9 18 6-6-6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </div>
                </div>
            </div>
        </a>
    </div>
</div>

<div class="bg-white border rounded-3 p-3 mb-3">
    <div class="d-flex align-items-center justify-content-between">
        <div class="fw-bold" style="color: var(--pm-gold);">Input Data</div>
    </div>

    <div class="mt-3">
<div class="row g-3 mb-3">
    <div class="col-12 col-md-6 col-xl-3">
        <div class="bg-white border rounded-3 p-3 pm-stat-card">
            <div class="d-flex align-items-start justify-content-between gap-3">
                <div>
                    <div class="text-muted small fw-semibold" style="color: #000;">Jumlah Transaksi</div>
                    <div class="h3 mb-0" style="color: #000;"><?= number_format((int)($summary['tx_count'] ?? 0)) ?></div>
                </div>
                <div class="pm-stat-icon pm-stat-icon-blue" aria-hidden="true" style="color: #000;">
                    <svg viewBox="0 0 24 24" fill="none">
                        <path d="M7 3h10a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="1.9"/>
                        <path d="M8 8h8M8 12h8M8 16h6" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/>
                    </svg>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-6 col-xl-3">
        <div class="bg-white border rounded-3 p-3 pm-stat-card">
            <div class="d-flex align-items-start justify-content-between gap-3">
                <div>
                    <div class="text-muted small fw-semibold" style="color: #000;">Pemasukan / Hari</div>
                    <div class="h3 mb-0" style="color: #000;">Rp <?= number_format((float)($summary['income_per_day'] ?? 0), 0, ',', '.') ?></div>
                    <div class="d-flex flex-column gap-2 mt-2">
                        <span class="pm-pay-badge pm-pay-badge--cash" style="width: fit-content;">Cash: Rp <?= number_format((float)($summary['income_cash_per_day'] ?? 0), 0, ',', '.') ?></span>
                        <span class="pm-pay-badge pm-pay-badge--transfer" style="width: fit-content;">Transfer: Rp <?= number_format((float)($summary['income_transfer_per_day'] ?? 0), 0, ',', '.') ?></span>
                    </div>
                </div>
                <div class="pm-stat-icon pm-stat-icon-green" aria-hidden="true" style="color: #000;">
                    <svg viewBox="0 0 24 24" fill="none">
                        <path d="M12 2v20" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/>
                        <path d="M17 6H9.8a3.2 3.2 0 0 0 0 6.4H14.2a3.2 3.2 0 0 1 0 6.4H7" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-6 col-xl-3">
        <div class="bg-white border rounded-3 p-3 pm-stat-card">
            <div class="d-flex align-items-start justify-content-between gap-3">
                <div>
                    <div class="text-muted small fw-semibold" style="color: #000;">Pengeluaran / Hari</div>
                    <div class="h3 mb-0" style="color: #000;">Rp <?= number_format((float)($summary['expense_per_day'] ?? 0), 0, ',', '.') ?></div>
                </div>
                <div class="pm-stat-icon pm-stat-icon-red" aria-hidden="true" style="color: #000;">
                    <svg viewBox="0 0 24 24" fill="none">
                        <path d="M4 19V5" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/>
                        <path d="M4 19h16" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/>
                        <path d="M8 9l3 4 3-2 4 6" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-6 col-xl-3">
        <div class="bg-white border rounded-3 p-3 pm-stat-card">
            <div class="d-flex align-items-start justify-content-between gap-3">
                <div>
                    <div class="text-muted small fw-semibold" style="color: #000;">Laba / Hari</div>
                    <div class="h3 mb-0" style="color: #000;">Rp <?= number_format((float)($summary['profit_per_day'] ?? 0), 0, ',', '.') ?></div>
                </div>
                <div class="pm-stat-icon pm-stat-icon-orange" aria-hidden="true" style="color: #000;">
                    <svg viewBox="0 0 24 24" fill="none">
                        <path d="M12 2v20" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/>
                        <path d="M8.5 9.5 12 6l3.5 3.5" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M8 14h8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/>
                    </svg>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="bg-white border rounded-3 p-3 mb-3">
    <h2 class="h6 mb-3">Grafik Pemasukan & Pengeluaran (14 Hari Terakhir)</h2>
    <canvas id="js-dashboard-chart" style="max-height: 300px;"></canvas>
</div>

<div class="bg-white border rounded-3 p-2 mb-2 pm-table-card">
    <div class="d-flex flex-column flex-sm-row align-items-start align-items-sm-center justify-content-between gap-1 mb-2 border-bottom pb-1">
        <div class="d-flex align-items-center gap-2">
            <h2 class="h6 mb-0">Log Aktivitas (Tunggakan - Belum Bayar Hari Ini)</h2>
            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" id="js-activity-toggle" aria-expanded="false" title="Buka/Tutup semua">
                <span id="js-activity-toggle-icon" style="display:inline-block; transition:transform 200ms ease; font-size: 14px;">▼</span>
            </button>
        </div>
        <div class="text-muted small fw-semibold">Hari ini: <?= htmlspecialchars(fmt_id_date($todayYmd)) ?></div>
    </div>
    <div id="js-activity-container" class="activity-container-collapsed">
        <div class="table-responsive">
            <table class="table table-sm small align-middle text-center mb-0 pm-rental-table">
                <thead>
                    <tr>
                        <th class="d-none d-md-table-cell" style="width: 180px; color: #000;">Tanggal</th>
                        <th style="color: #000;">Nama Pelanggan</th>
                        <th class="text-end" style="width: 150px; white-space: nowrap; color: #000;">Tunggakan</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$activityRows): ?>
                    <tr><td colspan="3" class="text-muted text-center py-2">Tidak ada pelanggan aktif menunggak (yang belum bayar hari ini).</td></tr>
                <?php else: ?>
                    <?php foreach ($activityRows as $ar): ?>
                        <?php
                            $dt = (string)($ar['flow_date'] ?? '');
                            $name = trim((string)($ar['customer_name'] ?? ''));
                            $nik = preg_replace('/\D+/', '', (string)($ar['customer_nik'] ?? '')) ?? '';
                            $amount = (float)($ar['amount'] ?? 0);
                        ?>
                        <tr>
                            <td class="d-none d-md-table-cell text-nowrap"><?= htmlspecialchars($dt !== '' ? fmt_id_date($dt) : '-') ?></td>
                            <td class="text-start">
                                <div class="text-muted small d-md-none" style="color: #000;"><?= htmlspecialchars($dt !== '' ? fmt_id_date($dt) : '-') ?></div>
                                <div class="fw-semibold" style="color: #000;"><?= htmlspecialchars($name !== '' ? $name : '-') ?></div>
                                <?php if ($nik !== ''): ?>
                                    <div class="text-muted small" style="color: #000;"><?= htmlspecialchars($nik) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap"><span class="badge" style="background-color: #dc3545; color: #fff; border: 1px solid #dc3545;">Rp&nbsp;<?= number_format($amount, 0, ',', '.') ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
.activity-container-collapsed {
    max-height: 200px;
    overflow-y: auto;
}

.activity-container-expanded {
    max-height: none;
    overflow-y: visible;
}

#js-activity-container .fw-semibold,
#js-activity-container .text-muted {
    color: #000 !important;
}


.customer-container-collapsed {
    max-height: 270px;
    overflow-y: auto;
}

.customer-container-expanded {
    max-height: none;
    overflow-y: visible;
}

.pm-customer-filter-wrap {
    display: block;
}

@media (max-width: 767.98px) {
    .pm-customer-filter-wrap {
        display: none;
    }

    .pm-customer-filter-wrap.is-open {
        display: block;
    }
}

#js-customer-container::-webkit-scrollbar {
    width: 6px;
}

#js-customer-container::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 3px;
}

#js-customer-container::-webkit-scrollbar-thumb {
    background: #888;
    border-radius: 3px;
}

#js-customer-container::-webkit-scrollbar-thumb:hover {
    background: #555;
}

#js-activity-container::-webkit-scrollbar {
    width: 6px;
}

#js-activity-container::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 3px;
}

#js-activity-container::-webkit-scrollbar-thumb {
    background: #888;
    border-radius: 3px;
}

#js-activity-container::-webkit-scrollbar-thumb:hover {
    background: #555;
}

#js-recent-scroll-body {
    scrollbar-width: none;
}

#js-recent-scroll-body::-webkit-scrollbar {
    height: 0;
}

.pm-rental-table .pm-timeline {
    display: inline-flex;
    flex-direction: column;
    align-items: center;
}

.pm-rental-table .pm-timeline-row {
    justify-content: center;
}

.pm-rental-table .pm-timeline-text {
    text-align: center;
}

.pm-timeline--mobile {
    display: flex;
    flex-direction: column;
    align-items: center;
}

.pm-timeline--mobile .pm-timeline-row {
    justify-content: center;
}

.pm-timeline--mobile .pm-timeline-text {
    text-align: center;
}

.pm-rental-table .pm-remaining-box {
    justify-content: center;
    width: 100%;
}

.pm-rental-table .pm-remaining-value {
    text-align: center;
    width: 100%;
}

.js-remaining {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 6px 12px;
    border-radius: 12px;
    border: 1px solid #E5E7EB;
    background: #fff;
    font-weight: 800;
    white-space: nowrap;
}

.pm-remaining-badge-danger {
    background: linear-gradient(135deg, #EF4444 0%, #B91C1C 100%) !important;
    border-color: rgba(255, 255, 255, 0.35) !important;
    color: #fff !important;
    box-shadow: 0 10px 18px rgba(239, 68, 68, 0.22);
}

.pm-filter-sticky {
    position: sticky;
    top: 56px;
    z-index: 1025;
    background: #fff;
    margin: -16px -16px 0;
    padding: 16px 16px 12px;
    border-bottom: 1px solid #E5E7EB;
    border-top-left-radius: 16px;
    border-top-right-radius: 16px;
    box-shadow: 0 16px 32px rgba(16, 24, 40, 0.06);
    isolation: isolate;
}

@media (max-width: 991.98px) {
    .pm-filter-sticky {
        position: static;
        top: auto;
        z-index: auto;
        margin: 0;
        padding: 0;
        border-bottom: 0;
        border-radius: 0;
        box-shadow: none;
        background: transparent;
    }
}

@media (min-width: 768px) and (max-width: 1199.98px) and (orientation: landscape) {
    .pm-filter-sticky {
        position: static;
        top: auto;
        z-index: auto;
        margin: 0;
        padding: 0;
        border-bottom: 0;
        border-radius: 0;
        box-shadow: none;
        background: transparent;
    }
}

.pm-scroll-x {
    overflow-x: auto;
    overflow-y: hidden;
    height: 14px;
    border-radius: 999px;
    background: #F3F4F6;
    border: 1px solid #E5E7EB;
    box-shadow: 0 10px 26px rgba(16, 24, 40, 0.10);
    margin-top: 10px;
}

.pm-scroll-x-inner {
    height: 1px;
}

.pm-scroll-x.is-hidden {
    display: none;
}

.pm-unit-toggle {
    display: block;
    margin: 0 auto;
    line-height: 1;
    font-weight: 800;
    color: #000000 !important;
}

.pm-unit-toggle.btn-link {
    color: #000000 !important;
}

@media (min-width: 768px) and (max-width: 1199.98px) {
    .pm-rental-status-form {
        justify-content: center;
        width: 100%;
    }

    .pm-rental-status-form .js-rental-status {
        max-width: 220px;
        margin-left: auto;
        margin-right: auto;
    }

    .pm-rental-table td.pm-status-td {
        text-align: center !important;
    }

    .pm-rental-table td.pm-status-td > form {
        width: 100%;
        justify-content: center !important;
    }

    .pm-rental-table td.pm-status-td .pm-status-select {
        width: 150px !important;
        display: inline-block !important;
        margin-left: auto !important;
        margin-right: auto !important;
        text-align: center !important;
        text-align-last: center !important;
        -moz-text-align-last: center !important;
        padding-left: 36px !important;
        padding-right: 36px !important;
        appearance: none !important;
        -webkit-appearance: none !important;
        -moz-appearance: none !important;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none'%3E%3Cpath d='m6 9 6 6 6-6' stroke='%2364748B' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E") !important;
        background-repeat: no-repeat !important;
        background-position: right 10px center !important;
        background-size: 14px 14px !important;
    }

    .pm-rental-table td.pm-status-td {
        padding-left: 16px !important;
        padding-right: 16px !important;
    }
}
</style>

<script>
(() => {
    const init = () => {
        const toggleBtn = document.getElementById('js-activity-toggle');
        const container = document.getElementById('js-activity-container');
        const toggleIcon = document.getElementById('js-activity-toggle-icon');

        if (toggleBtn && container && toggleIcon) {
            let isExpanded = !container.classList.contains('activity-container-collapsed');
            toggleIcon.style.transform = isExpanded ? 'rotate(180deg)' : 'rotate(0deg)';
            toggleBtn.setAttribute('aria-expanded', isExpanded ? 'true' : 'false');

            toggleBtn.addEventListener('click', () => {
                isExpanded = !isExpanded;

                if (isExpanded) {
                    container.classList.remove('activity-container-collapsed');
                    container.classList.add('activity-container-expanded');
                    toggleIcon.style.transform = 'rotate(180deg)';
                    toggleBtn.setAttribute('aria-expanded', 'true');
                } else {
                    container.classList.remove('activity-container-expanded');
                    container.classList.add('activity-container-collapsed');
                    toggleIcon.style.transform = 'rotate(0deg)';
                    toggleBtn.setAttribute('aria-expanded', 'false');
                }
            });
        }

        const custToggleBtn = document.getElementById('js-customer-toggle');
        const custContainer = document.getElementById('js-customer-container');
        const custToggleIcon = document.getElementById('js-customer-toggle-icon');

        if (custToggleBtn && custContainer && custToggleIcon) {
            const custFilterWrap = document.getElementById('js-customer-filter-wrap');
            let isCustExpanded = !custContainer.classList.contains('customer-container-collapsed');
            custToggleIcon.style.transform = isCustExpanded ? 'rotate(180deg)' : 'rotate(0deg)';
            custToggleBtn.setAttribute('aria-expanded', isCustExpanded ? 'true' : 'false');
            if (custFilterWrap) {
                if (isCustExpanded) custFilterWrap.classList.add('is-open');
                else custFilterWrap.classList.remove('is-open');
            }

            custToggleBtn.addEventListener('click', () => {
                isCustExpanded = !isCustExpanded;

                if (isCustExpanded) {
                    custContainer.classList.remove('customer-container-collapsed');
                    custContainer.classList.add('customer-container-expanded');
                    custToggleIcon.style.transform = 'rotate(180deg)';
                    custToggleBtn.setAttribute('aria-expanded', 'true');
                    if (custFilterWrap) custFilterWrap.classList.add('is-open');
                } else {
                    custContainer.classList.remove('customer-container-expanded');
                    custContainer.classList.add('customer-container-collapsed');
                    custToggleIcon.style.transform = 'rotate(0deg)';
                    custToggleBtn.setAttribute('aria-expanded', 'false');
                    if (custFilterWrap) custFilterWrap.classList.remove('is-open');
                }
            });
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
</script>

<div class="bg-white border rounded-3 p-3 pm-table-card" id="js-dashboard-filter">
    <div class="pm-filter-sticky">
        <div class="d-flex flex-column flex-sm-row align-items-start align-items-sm-center justify-content-between gap-1 mb-2 border-bottom pb-1">
            <div class="d-flex align-items-center gap-2">
                <h2 class="h6 mb-0" style="color: #000;">Pelanggan</h2>
                <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" id="js-customer-toggle" aria-expanded="false" title="Buka/Tutup">
                    <span id="js-customer-toggle-icon" style="display:inline-block; transition:transform 200ms ease; font-size: 14px;">▼</span>
                </button>
            </div>
        </div>
        <div class="pm-customer-filter-wrap" id="js-customer-filter-wrap">
        <form class="row g-2 align-items-end mb-3" method="get" action="/pegi/admin/dashboard.php" id="js-dashboard-filter-form">
        <div class="col-md-3">
            <label class="form-label small fw-bold pm-field-label">Pelanggan</label>
            <div class="position-relative pm-search-wrap">
                <input type="text" name="q_customer" class="form-control pm-search-input" placeholder="Cari pelanggan..." value="<?= htmlspecialchars($qCustomer) ?>">
                <span class="pm-search-ico" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none">
                        <path d="M11 19a8 8 0 1 1 0-16 8 8 0 0 1 0 16Z" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                        <path d="m21 21-4.3-4.3" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                </span>
            </div>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-bold pm-field-label">NIK</label>
            <input type="text" name="q_nik" class="form-control pm-filter-select" placeholder="NIK..." value="<?= htmlspecialchars($qNik) ?>" inputmode="numeric">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-bold pm-field-label">Status</label>
            <select name="status" class="form-select pm-filter-select">
                <option value="">Semua</option>
                <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Aktif</option>
                <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Non-aktif</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-bold pm-field-label">Keterangan</label>
            <select name="debt" class="form-select pm-filter-select">
                <option value="">Semua</option>
                <option value="tunggakan" <?= $debtFilter === 'tunggakan' ? 'selected' : '' ?>>Tunggakan</option>
                <option value="lunas" <?= $debtFilter === 'lunas' ? 'selected' : '' ?>>Lunas</option>
            </select>
        </div>
        <div class="col-md-12 d-flex justify-content-end">
            <a class="btn btn-outline-secondary btn-sm" href="/pegi/admin/dashboard.php" id="js-dashboard-reset" data-scroll-target="js-sewa-berakhir">Reset</a>
        </div>
    </form>
    <div class="pm-scroll-x d-none d-md-block" id="js-recent-scroll-top" aria-hidden="true">
        <div class="pm-scroll-x-inner" id="js-recent-scroll-top-inner"></div>
    </div>
        </div>
    </div>
    <div id="js-sewa-berakhir"></div>
    <div id="js-customer-container" class="customer-container-collapsed">
    <div class="d-none">
        <?php if (!$recent): ?>
            <div class="text-muted">Belum ada transaksi.</div>
        <?php else: ?>
            <div class="d-flex flex-column gap-2">
                <?php foreach ($recent as $row): ?>
                    <?php
                        $outstandingTx = (float)($row['outstanding_amount'] ?? 0);
                        $startAt = (string)($row['start_at'] ?? '');
                        $endAt = (string)($row['end_at'] ?? '');
                        $endAtIso = $endAt !== '' ? str_replace(' ', 'T', $endAt) : '';
                        $rentalStatus = (string)($row['rental_status'] ?? 'active');
                        $installmentAmount = (float)($row['installment_amount'] ?? 0);
                        $totalAmount = (float)($row['total_amount'] ?? 0);
                        $motorModel = (string)($row['model'] ?? '');
                        $motorColor = trim((string)($row['motor_color'] ?? ''));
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
                            default => ($motorCss ?: '#94A3B8'),
                        };

                        $lastService = (string)($row['last_service_date'] ?? '');
                        $isMaintenanceDue = false;
                        if ($lastService !== '') {
                            $lastServiceDt = new DateTime($lastService);
                            $todayDt = new DateTime();
                            $diffService = $lastServiceDt->diff($todayDt);
                            $daysSinceService = (int)($diffService->days ?? 0);
                            if ($daysSinceService >= 23) {
                                $isMaintenanceDue = true;
                            }
                        }

                        $fmtStart = '';
                        if ($startAt !== '') {
                            $dtS = DateTime::createFromFormat('Y-m-d H:i:s', $startAt) ?: DateTime::createFromFormat('Y-m-d H:i', $startAt);
                            $fmtStart = $dtS ? $dtS->format('d/m/Y H:i') : $startAt;
                        }
                        $fmtEnd = '';
                        if ($endAt !== '') {
                            $dtE = DateTime::createFromFormat('Y-m-d H:i:s', $endAt) ?: DateTime::createFromFormat('Y-m-d H:i', $endAt);
                            $fmtEnd = $dtE ? $dtE->format('d/m/Y H:i') : $endAt;
                        }
                        $fmtStartParts = $fmtStart !== '' ? (explode(' ', $fmtStart, 2)) : [];
                        $fmtStartDate = $fmtStartParts[0] ?? $fmtStart;
                        $fmtStartTime = $fmtStartParts[1] ?? '';
                        $fmtEndParts = $fmtEnd !== '' ? (explode(' ', $fmtEnd, 2)) : [];
                        $fmtEndDate = $fmtEndParts[0] ?? $fmtEnd;
                        $fmtEndTime = $fmtEndParts[1] ?? '';

                        $nikKey = preg_replace('/\D+/', '', (string)($row['customer_nik'] ?? '')) ?? '';
                        $nameKey = strtolower(trim((string)($row['customer_name'] ?? '')));
                        $custKey = $nikKey !== '' ? ($nameKey . '|nik:' . $nikKey) : '';
                        $outstandingCustomer = ($custKey !== '' && isset($customerOutstandingByKey[$custKey]))
                            ? (float)$customerOutstandingByKey[$custKey]
                            : $outstandingTx;
                        $isOutstanding = $outstandingCustomer > 0.00001;
                        $tunggakanStyle = $isOutstanding ? 'background-color: #b30000; color: #fff; font-weight: 800;' : '';
                        $statusBg = $rentalStatus === 'active' ? 'background-color: #198754;' : 'background-color: #dc3545;';
                        $customerFlag = (string)($row['customer_flag'] ?? '');
                        $flagDotStyle = '';
                        $flagLabel = '';
                        if ($customerFlag === 'aman') {
                            $flagDotStyle = 'background-color: #198754;';
                            $flagLabel = 'Aman';
                        } elseif ($customerFlag === 'tindak_lanjut') {
                            $flagDotStyle = 'background-color: #ffc107; border: 1px solid #000;';
                            $flagLabel = 'Tindak lanjut';
                        } elseif ($customerFlag === 'blacklist') {
                            $flagDotStyle = 'background-color: #000;';
                            $flagLabel = 'Blacklist';
                        }

                        $customerNameRaw = (string)($row['customer_name'] ?? '');
                        $customerNikRaw = trim((string)($row['customer_nik'] ?? ''));
                        $returnTo = (string)($_SERVER['REQUEST_URI'] ?? '/pegi/admin/dashboard.php');
                        $customerDetailUrl = $nikKey !== ''
                            ? ('/pegi/admin/transaction_detail.php?cust_nik=' . urlencode($nikKey) . '&cust_name=' . urlencode($customerNameRaw) . '&return=' . urlencode($returnTo))
                            : ('/pegi/admin/transaction_detail.php?cust_name=' . urlencode($customerNameRaw) . '&return=' . urlencode($returnTo));
                    ?>
                    <div class="bg-white border border-dark border-2 rounded-3 p-3 js-tx-item" id="tx-<?= (int)$row['id'] ?>">
                        <div class="d-flex align-items-start justify-content-between gap-2">
                            <div class="fw-bold">
                                <a href="<?= htmlspecialchars($customerDetailUrl) ?>"
                                   class="text-decoration-none"
                                   style="color:#000 !important; font-weight: 800; display:inline-flex; align-items:center; gap: 6px;">
                                    <?php if ($flagDotStyle !== ''): ?>
                                        <span title="<?= htmlspecialchars($flagLabel) ?>" style="display:inline-block; width: 10px; height: 10px; border-radius: 50%; <?= htmlspecialchars($flagDotStyle) ?>"></span>
                                    <?php endif; ?>
                                    <span><?= htmlspecialchars($row['customer_name']) ?></span>
                                </a>
                                <?php if ($customerNikRaw !== ''): ?>
                                    <div class="text-muted small" style="color: #000;"><?= htmlspecialchars($customerNikRaw) ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="text-end">
                                <?php if ($isOutstanding): ?>
                                    <span class="badge" style="<?= htmlspecialchars($tunggakanStyle) ?>">Rp <?= number_format($outstandingCustomer, 0, ',', '.') ?></span>
                                <?php else: ?>
                                    <span class="badge bg-success text-white">Lunas</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="mt-2 pm-motor-box">
                            <?php if ($rentalStatus !== 'active'): ?>
                                <button class="btn btn-link p-0 text-decoration-none fw-semibold text-muted pm-unit-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#js-unit-inactive-<?= (int)$row['id'] ?>" aria-expanded="false">
                                    -
                                </button>
                                <div class="collapse mt-2" id="js-unit-inactive-<?= (int)$row['id'] ?>">
                                    <form method="post" class="d-flex gap-2 align-items-center">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="assign_motor_activate">
                                        <input type="hidden" name="tx_id" value="<?= (int)$row['id'] ?>">
                                        <select class="form-select form-select-sm js-unit-select" name="new_motor_id" required>
                                            <option value="" selected>Pilih unit tersedia...</option>
                                            <?php foreach ($availableMotors as $m): ?>
                                                <option value="<?= (int)$m['id'] ?>"><?= htmlspecialchars($m['plate_number'] . ' - ' . $m['model']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </form>
                                </div>
                            <?php else: ?>
                                <button class="btn btn-link p-0 text-decoration-none fw-semibold pm-motor-btn" type="button" data-bs-toggle="collapse" data-bs-target="#js-unit-<?= (int)$row['id'] ?>" aria-expanded="false">
                                    <span class="pm-motor-dot" style="background: <?= htmlspecialchars($motorDotColor) ?>;"></span>
                                    <span class="pm-motor-lines <?= $isMaintenanceDue ? 'pm-motor-lines--has-notif' : '' ?>">
                                        <span class="pm-motor-plate"><?= htmlspecialchars((string)$row['plate_number']) ?></span>
                                        <?php if ($isMaintenanceDue): ?>
                                            <span class="pm-maintenance-notif pm-maintenance-notif--inline" title="Harus segera servis" aria-label="Harus segera servis" role="img">
                                                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                                    <path d="M12 2 22 20H2L12 2Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/>
                                                    <path d="M12 9v5" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/>
                                                    <path d="M12 17.5h.01" stroke="currentColor" stroke-width="3.2" stroke-linecap="round"/>
                                                </svg>
                                            </span>
                                        <?php endif; ?>
                                        <span class="pm-motor-model"><?= htmlspecialchars((string)$row['model']) ?></span>
                                    </span>
                                </button>
                                <div class="collapse mt-2" id="js-unit-<?= (int)$row['id'] ?>">
                                    <form method="post" class="d-flex gap-2 align-items-center">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="change_motor_unit">
                                        <input type="hidden" name="tx_id" value="<?= (int)$row['id'] ?>">
                                        <select class="form-select form-select-sm js-unit-select" name="new_motor_id" required>
                                            <option value="" selected>Pilih unit tersedia...</option>
                                            <?php foreach ($availableMotors as $m): ?>
                                                <?php if ((int)$m['id'] === (int)$row['motor_id']) continue; ?>
                                                <option value="<?= (int)$m['id'] ?>"><?= htmlspecialchars($m['plate_number'] . ' - ' . $m['model']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="row g-2 mt-2">
                            <div class="col-12">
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
                                            <span class="pm-timeline-date"><?= htmlspecialchars($fmtStartDate) ?></span>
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
                                            <span class="pm-timeline-date"><?= htmlspecialchars($fmtEndDate) ?></span>
                                            <?php if ($fmtEndTime !== ''): ?>
                                                <span class="pm-timeline-sep">|</span>
                                                <span class="pm-timeline-time"><?= htmlspecialchars($fmtEndTime) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="text-muted small">Hari</div>
                                <div class="fw-semibold"><?= number_format((int)$row['rent_days']) ?></div>
                            </div>
                            <div class="col-6 text-center">
                                <div class="text-muted small">Sisa</div>
                                <div class="fw-semibold js-remaining" data-end-at="<?= htmlspecialchars($endAtIso) ?>"></div>
                            </div>
                            <div class="col-6">
                                <div class="text-muted small">Total</div>
                                <div class="fw-semibold">Rp <?= number_format((float)$row['total_amount'], 0, ',', '.') ?></div>
                            </div>
                        </div>

                        <div class="mt-3">
                            <div class="text-muted small mb-1">Status</div>
                            <form method="post" class="d-flex gap-2 pm-rental-status-form">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                <input type="hidden" name="action" value="update_rental_status">
                                <input type="hidden" name="tx_id" value="<?= (int)$row['id'] ?>">
                                <select class="form-select form-select-sm js-rental-status" name="rental_status" data-current="<?= htmlspecialchars($rentalStatus) ?>" data-tx-id="<?= (int)$row['id'] ?>" style="<?= $statusBg ?> color: #fff; font-weight: 600;">
                                    <option value="active" <?= $rentalStatus === 'active' ? 'selected' : '' ?>>Aktif</option>
                                    <option value="inactive" <?= $rentalStatus === 'inactive' ? 'selected' : '' ?>>Non-aktif</option>
                                </select>
                            </form>
                        </div>

                        <div class="mt-3">
                            <div class="text-muted small mb-1">Cicilan</div>
                            <form method="post" class="d-flex flex-column gap-2">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                <?php if ($nikKey !== ''): ?>
                                    <input type="hidden" name="action" value="pay_customer_outstanding">
                                    <input type="hidden" name="customer_name" value="<?= htmlspecialchars((string)($row['customer_name'] ?? '')) ?>">
                                    <input type="hidden" name="customer_nik" value="<?= htmlspecialchars((string)$nikKey) ?>">
                                <?php else: ?>
                                    <input type="hidden" name="action" value="update_installment">
                                    <input type="hidden" name="tx_id" value="<?= (int)$row['id'] ?>">
                                <?php endif; ?>
                                <input type="hidden" name="payment_date" value="<?= htmlspecialchars(date('Y-m-d')) ?>">

                                <div class="d-flex gap-2">
                                    <select class="form-select form-select-sm js-has-installment" style="width: 120px;">
                                        <option value="no" <?= !$isOutstanding ? 'selected' : '' ?>>Tidak</option>
                                        <option value="yes" <?= $isOutstanding ? 'selected' : '' ?>>Ya</option>
                                    </select>
                                    <select class="form-select form-select-sm js-payment-method" name="payment_method" style="width: 120px; display:none;">
                                        <option value="cash" selected>Cash</option>
                                        <option value="transfer">Transfer</option>
                                    </select>
                                    <input class="form-control form-control-sm js-payment-amount js-rupiah" name="payment_amount" value="" style="display:none;" placeholder="Nominal">
                                </div>
                                <div class="d-flex gap-2">
                                    <button class="btn btn-sm btn-outline-primary js-installment-save" type="submit" style="display:none;">OK</button>
                                </div>
                            </form>
                        </div>

                        <div class="mt-3 js-topup-wrap" <?= $rentalStatus === 'active' ? '' : 'style="display:none;"' ?>>
                            <div class="text-muted small mb-1">Top up</div>
                            <form method="post" class="d-flex flex-column gap-2">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                <input type="hidden" name="action" value="topup_manual">
                                <input type="hidden" name="tx_id" value="<?= (int)$row['id'] ?>">
                                <div class="d-flex gap-2">
                                    <input class="form-control form-control-sm" type="number" min="1" max="60" name="add_days" value="1" <?= $rentalStatus === 'active' ? '' : 'disabled' ?>>
                                    <select class="form-select form-select-sm js-topup-mode" name="topup_mode" style="min-width: 140px;" <?= $rentalStatus === 'active' ? '' : 'disabled' ?>>
                                        <option value="non" selected>Non paket</option>
                                        <option value="paket">Paket</option>
                                    </select>
                                    <input class="form-control form-control-sm js-rupiah" name="topup_daily_rate" value="0" placeholder="Rp/hr" <?= $rentalStatus === 'active' ? '' : 'disabled' ?>>
                                    <input class="form-control form-control-sm js-rupiah" name="topup_cash_amount" value="" placeholder="Nominal cash" style="min-width: 140px;" <?= $rentalStatus === 'active' ? '' : 'disabled' ?>>
                                </div>
                                <div class="d-flex gap-2 align-items-center flex-nowrap">
                                    <input class="form-control form-control-sm js-rupiah" name="topup_transfer_amount" value="" placeholder="Nominal transfer" style="min-width: 0; flex: 1 1 0;" <?= $rentalStatus === 'active' ? '' : 'disabled' ?>>
                                    <input class="form-control form-control-sm js-date-native" type="date" name="topup_date_native" value="<?= htmlspecialchars(date('Y-m-d')) ?>" style="display:none;" onclick="this.showPicker && this.showPicker()" <?= $rentalStatus === 'active' ? '' : 'disabled' ?>>
                                    <input class="form-control form-control-sm js-date-text" type="text" name="topup_date" value="<?= htmlspecialchars(date('d/m/Y')) ?>" placeholder="dd/mm/yyyy" inputmode="numeric" style="width: 180px; min-width: 180px; flex: 0 0 180px;" <?= $rentalStatus === 'active' ? '' : 'disabled' ?>>
                                    <button class="btn btn-sm btn-primary" type="submit">Simpan</button>
                                </div>
                            </form>
                        </div>

                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="table-responsive" id="js-recent-scroll-body">
        <table class="table align-middle text-center mb-0 pm-rental-table" style="min-width: 1280px;">
                    <thead>
                        <tr>
                            <th class="align-middle" style="width: 100px; white-space: nowrap;">Sewa & Berakhir</th>
                            <th class="align-middle" style="min-width: 200px; white-space: nowrap;">Motor</th>
                            <th class="align-middle">Pelanggan</th>
                            <th class="align-middle">Hari</th>
                            <th class="align-middle" style="white-space: nowrap; width: 140px;">Sisa</th>
                            <th class="align-middle" style="white-space: nowrap; width: 160px;">Total</th>
                            <th class="align-middle" style="width: 150px;">Status</th>
                            <th class="align-middle" style="width: 200px;">Cicilan</th>
                            <th class="align-middle" style="white-space: nowrap; width: 170px;">Tunggakan</th>
                            <th class="align-middle" style="width: 200px;">Top up</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$recent): ?>
                        <tr><td colspan="10" class="text-muted">Belum ada transaksi.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recent as $row): ?>
                            <?php
                                $outstandingTx = (float)($row['outstanding_amount'] ?? 0);
                                $startAt = (string)($row['start_at'] ?? '');
                                $endAt = (string)($row['end_at'] ?? '');
                                $endAtIso = $endAt !== '' ? str_replace(' ', 'T', $endAt) : '';
                                $rentalStatus = (string)($row['rental_status'] ?? 'active');
                                $installmentAmount = (float)($row['installment_amount'] ?? 0);
                                $totalAmount = (float)($row['total_amount'] ?? 0);
                                $txDate = (string)($row['transaction_date'] ?? '');
                                $motorModel = (string)($row['model'] ?? '');
                                $motorColor = trim((string)($row['motor_color'] ?? ''));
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
                                    default => ($motorCss ?: '#94A3B8'),
                                };
                                $customerFlag = (string)($row['customer_flag'] ?? '');
                                $flagDotStyle = '';
                                $flagLabel = '';
                                if ($customerFlag === 'aman') {
                                    $flagDotStyle = 'background-color: #198754;';
                                    $flagLabel = 'Aman';
                                } elseif ($customerFlag === 'tindak_lanjut') {
                                    $flagDotStyle = 'background-color: #ffc107; border: 1px solid #000;';
                                    $flagLabel = 'Tindak lanjut';
                                } elseif ($customerFlag === 'blacklist') {
                                    $flagDotStyle = 'background-color: #000;';
                                    $flagLabel = 'Blacklist';
                                }

                                $lastService = (string)($row['last_service_date'] ?? '');
                                $isMaintenanceDue = false;
                                if ($lastService !== '') {
                                    $lastServiceDt = new DateTime($lastService);
                                    $todayDt = new DateTime();
                                    $diffService = $lastServiceDt->diff($todayDt);
                                    $daysSinceService = (int)($diffService->days ?? 0);
                                    if ($daysSinceService >= 23) {
                                        $isMaintenanceDue = true;
                                    }
                                }

                                $fmtStart = '';
                                if ($startAt !== '') {
                                    $dtS = DateTime::createFromFormat('Y-m-d H:i:s', $startAt) ?: DateTime::createFromFormat('Y-m-d H:i', $startAt);
                                    $fmtStart = $dtS ? $dtS->format('d/m/Y H:i') : $startAt;
                                }
                                $fmtEnd = '';
                                if ($endAt !== '') {
                                    $dtE = DateTime::createFromFormat('Y-m-d H:i:s', $endAt) ?: DateTime::createFromFormat('Y-m-d H:i', $endAt);
                                    $fmtEnd = $dtE ? $dtE->format('d/m/Y H:i') : $endAt;
                                }
                                $fmtStartParts = $fmtStart !== '' ? (explode(' ', $fmtStart, 2)) : [];
                                $fmtStartDate = $fmtStartParts[0] ?? $fmtStart;
                                $fmtStartTime = $fmtStartParts[1] ?? '';
                                $fmtEndParts = $fmtEnd !== '' ? (explode(' ', $fmtEnd, 2)) : [];
                                $fmtEndDate = $fmtEndParts[0] ?? $fmtEnd;
                                $fmtEndTime = $fmtEndParts[1] ?? '';

                                $nikKey = preg_replace('/\D+/', '', (string)($row['customer_nik'] ?? '')) ?? '';
                                $nameKey = strtolower(trim((string)($row['customer_name'] ?? '')));
                                $custKey = $nikKey !== '' ? ($nameKey . '|nik:' . $nikKey) : '';
                                $outstandingCustomer = ($custKey !== '' && isset($customerOutstandingByKey[$custKey]))
                                    ? (float)$customerOutstandingByKey[$custKey]
                                    : $outstandingTx;
                                $isOutstanding = $outstandingCustomer > 0.00001;

                                $customerNameRaw = (string)($row['customer_name'] ?? '');
                                $customerNikRaw = trim((string)($row['customer_nik'] ?? ''));
                                $returnTo = (string)($_SERVER['REQUEST_URI'] ?? '/pegi/admin/dashboard.php');
                                $customerDetailUrl = $nikKey !== ''
                                    ? ('/pegi/admin/transaction_detail.php?cust_nik=' . urlencode($nikKey) . '&cust_name=' . urlencode($customerNameRaw) . '&return=' . urlencode($returnTo))
                                    : ('/pegi/admin/transaction_detail.php?cust_name=' . urlencode($customerNameRaw) . '&return=' . urlencode($returnTo));
                            ?>
                            <tr class="js-tx-item" id="tx-<?= (int)$row['id'] ?>">
                                <td class="align-middle">
                                    <div class="pm-timeline">
                                        <div class="pm-timeline-row pm-timeline-row--start">
                                            <span class="pm-timeline-ico pm-timeline-ico--start" aria-hidden="true">
                                                <svg viewBox="0 0 24 24" fill="none">
                                                    <path d="M8 3v2M16 3v2" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                                    <path d="M4.5 8h15" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                                    <path d="M6 5h12a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                                                </svg>
                                            </span>
                                            <div class="pm-timeline-text">
                                                <span class="pm-timeline-date"><?= htmlspecialchars($fmtStartDate) ?></span>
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
                                                <span class="pm-timeline-date"><?= htmlspecialchars($fmtEndDate) ?></span>
                                                <?php if ($fmtEndTime !== ''): ?>
                                                    <span class="pm-timeline-sep">|</span>
                                                    <span class="pm-timeline-time"><?= htmlspecialchars($fmtEndTime) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="align-middle" style="min-width: 240px;">
                                    <div class="pm-motor-box">
                                    <?php if ($rentalStatus !== 'active'): ?>
                                        <button class="btn btn-link p-0 text-decoration-none text-muted pm-unit-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#js-unit-inactive-desktop-<?= (int)$row['id'] ?>" aria-expanded="false">
                                            -
                                        </button>
                                        <div class="collapse mt-2" id="js-unit-inactive-desktop-<?= (int)$row['id'] ?>">
                                            <form method="post" class="d-flex gap-1 justify-content-center">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                                <input type="hidden" name="action" value="assign_motor_activate">
                                                <input type="hidden" name="tx_id" value="<?= (int)$row['id'] ?>">
                                                <select class="form-select form-select-sm js-unit-select" name="new_motor_id" required style="max-width: 260px;">
                                                    <option value="" selected>Pilih unit tersedia...</option>
                                                    <?php foreach ($availableMotors as $m): ?>
                                                        <option value="<?= (int)$m['id'] ?>"><?= htmlspecialchars($m['plate_number'] . ' - ' . $m['model']) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </form>
                                        </div>
                                    <?php else: ?>
                                        <button class="btn btn-link p-0 text-decoration-none pm-motor-btn" type="button" data-bs-toggle="collapse" data-bs-target="#js-unit-desktop-<?= (int)$row['id'] ?>" aria-expanded="false">
                                            <span class="pm-motor-dot" style="background: <?= htmlspecialchars($motorDotColor) ?>;"></span>
                                            <span class="pm-motor-lines <?= $isMaintenanceDue ? 'pm-motor-lines--has-notif' : '' ?>">
                                                <span class="pm-motor-plate"><?= htmlspecialchars((string)$row['plate_number']) ?></span>
                                                <?php if ($isMaintenanceDue): ?>
                                                    <span class="pm-maintenance-notif pm-maintenance-notif--inline" title="Harus segera servis" aria-label="Harus segera servis" role="img">
                                                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                                            <path d="M12 2 22 20H2L12 2Z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/>
                                                            <path d="M12 9v5" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/>
                                                            <path d="M12 17.5h.01" stroke="currentColor" stroke-width="3.2" stroke-linecap="round"/>
                                                        </svg>
                                                    </span>
                                                <?php endif; ?>
                                                <span class="pm-motor-model"><?= htmlspecialchars((string)$row['model']) ?></span>
                                            </span>
                                        </button>
                                        <div class="collapse mt-2" id="js-unit-desktop-<?= (int)$row['id'] ?>">
                                            <form method="post" class="d-flex gap-1 justify-content-center">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                                <input type="hidden" name="action" value="change_motor_unit">
                                                <input type="hidden" name="tx_id" value="<?= (int)$row['id'] ?>">
                                                <select class="form-select form-select-sm js-unit-select" name="new_motor_id" required style="max-width: 260px;">
                                                    <option value="" selected>Pilih unit tersedia...</option>
                                                    <?php foreach ($availableMotors as $m): ?>
                                                        <?php if ((int)$m['id'] === (int)$row['motor_id']) continue; ?>
                                                        <option value="<?= (int)$m['id'] ?>"><?= htmlspecialchars($m['plate_number'] . ' - ' . $m['model']) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                    </div>
                                </td>
                                <td class="align-middle" style="font-size: 0.85rem;">
                                    <a href="<?= htmlspecialchars($customerDetailUrl) ?>"
                                       class="text-decoration-none"
                                       style="color: #000000 !important; font-weight: 800; display:inline-flex; align-items:center; gap: 6px;">
                                        <?php if ($flagDotStyle !== ''): ?>
                                            <span title="<?= htmlspecialchars($flagLabel) ?>" style="display:inline-block; width: 10px; height: 10px; border-radius: 50%; <?= htmlspecialchars($flagDotStyle) ?>"></span>
                                        <?php endif; ?>
                                        <span><?= htmlspecialchars($row['customer_name']) ?></span>
                                    </a>
                                    <?php if (trim((string)($row['customer_nik'] ?? '')) !== ''): ?>
                                        <div class="text-muted small" style="font-weight: 600; color: #000000 !important;"><?= htmlspecialchars((string)($row['customer_nik'] ?? '')) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="align-middle"><?= number_format((int)$row['rent_days']) ?></td>
                                <td class="align-middle" style="white-space: nowrap;">
                                    <div class="pm-remaining-box" style="display:inline-flex; white-space: nowrap;">
                                        <div class="pm-remaining-value js-remaining" data-end-at="<?= htmlspecialchars($endAtIso) ?>" style="white-space: nowrap;"></div>
                                    </div>
                                </td>
                                <td class="align-middle" style="white-space: nowrap;">Rp <?= number_format((float)$row['total_amount'], 0, ',', '.') ?></td>
                                <td class="align-middle pm-status-td">
                                    <form method="post" class="d-flex gap-1 justify-content-center">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="update_rental_status">
                                        <input type="hidden" name="tx_id" value="<?= (int)$row['id'] ?>">
                                        <select class="form-select form-select-sm js-rental-status pm-status-select" name="rental_status" data-current="<?= htmlspecialchars($rentalStatus) ?>" data-tx-id="<?= (int)$row['id'] ?>">
                                            <option value="active" <?= $rentalStatus === 'active' ? 'selected' : '' ?>>Aktif</option>
                                            <option value="inactive" <?= $rentalStatus === 'inactive' ? 'selected' : '' ?>>Non-aktif</option>
                                        </select>
                                    </form>
                                </td>
                                <td class="align-middle">
                                    <form method="post" class="d-flex flex-column gap-1 align-items-center">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                        <?php if ($nikKey !== ''): ?>
                                            <input type="hidden" name="action" value="pay_customer_outstanding">
                                            <input type="hidden" name="customer_name" value="<?= htmlspecialchars((string)($row['customer_name'] ?? '')) ?>">
                                            <input type="hidden" name="customer_nik" value="<?= htmlspecialchars((string)$nikKey) ?>">
                                        <?php else: ?>
                                            <input type="hidden" name="action" value="update_installment">
                                            <input type="hidden" name="tx_id" value="<?= (int)$row['id'] ?>">
                                        <?php endif; ?>
                                        <input type="hidden" name="payment_date" value="<?= htmlspecialchars(date('Y-m-d')) ?>">
                                        <div class="d-flex gap-1 flex-nowrap">
                                            <select class="form-select form-select-sm js-has-installment" style="width: 110px;">
                                                <option value="no" <?= !$isOutstanding ? 'selected' : '' ?>>Tidak</option>
                                                <option value="yes" <?= $isOutstanding ? 'selected' : '' ?>>Ya</option>
                                            </select>
                                            <select class="form-select form-select-sm js-payment-method" name="payment_method" style="width: 110px; font-size: 0.75rem; padding: 2px 4px; display:none;">
                                                <option value="cash" selected>Cash</option>
                                                <option value="transfer">Transfer</option>
                                            </select>
                                            <input class="form-control form-control-sm js-payment-amount js-rupiah" name="payment_amount" value="" style="width: 120px; font-size: 0.75rem; padding: 2px 4px; display:none;" placeholder="Nominal">
                                        </div>
                                        <div class="d-flex gap-1 mt-1">
                                            <button class="btn btn-sm btn-outline-primary js-installment-save" type="submit" style="font-size: 0.7rem; padding: 0px 4px; display:none;">OK</button>
                                        </div>
                                    </form>
                                </td>
                                <td class="align-middle" style="white-space: nowrap;">
                                    <?php if ($isOutstanding): ?>
                                        <span class="badge" style="background-color: #dc3545; color: #fff; border: 1px solid #dc3545; white-space: nowrap;">Rp <?= number_format($outstandingCustomer, 0, ',', '.') ?></span>
                                    <?php else: ?>
                                        <span class="badge" style="background-color: #198754; color: #fff; border: 1px solid #198754; white-space: nowrap;">Lunas</span>
                                    <?php endif; ?>
                                </td>
                                <td class="align-middle">
                                    <div class="js-topup-wrap" <?= $rentalStatus === 'active' ? '' : 'style="display:none;"' ?>>
                                        <form method="post" class="d-flex flex-column gap-1 align-items-center">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                            <input type="hidden" name="action" value="topup_manual">
                                            <input type="hidden" name="tx_id" value="<?= (int)$row['id'] ?>">
                                            <div class="d-flex gap-1 flex-nowrap">
                                                <input class="form-control form-control-sm" type="number" min="1" max="60" name="add_days" value="1" style="width: 55px;" <?= $rentalStatus === 'active' ? '' : 'disabled' ?>>
                                                <select class="form-select form-select-sm js-topup-mode" name="topup_mode" style="width: 120px; font-size: 0.75rem; padding: 2px 4px;" <?= $rentalStatus === 'active' ? '' : 'disabled' ?>>
                                                    <option value="non" selected>Non</option>
                                                    <option value="paket">Paket</option>
                                                </select>
                                                <input class="form-control form-control-sm js-rupiah" name="topup_daily_rate" value="0" style="width: 120px; font-size: 0.75rem; padding: 2px 4px;" placeholder="Rp/hr" <?= $rentalStatus === 'active' ? '' : 'disabled' ?>>
                                            </div>
                                            <div class="d-flex gap-1 mt-1 flex-nowrap">
                                                <input class="form-control form-control-sm js-rupiah" name="topup_cash_amount" value="" style="width: 120px; font-size: 0.75rem; padding: 2px 4px;" placeholder="Cash" <?= $rentalStatus === 'active' ? '' : 'disabled' ?>>
                                                <input class="form-control form-control-sm js-rupiah" name="topup_transfer_amount" value="" style="width: 120px; font-size: 0.75rem; padding: 2px 4px;" placeholder="Transfer" <?= $rentalStatus === 'active' ? '' : 'disabled' ?>>
                                                <input class="form-control form-control-sm js-date-native" type="date" name="topup_date_native" value="<?= htmlspecialchars(date('Y-m-d')) ?>" style="width: 110px; display:none;" onclick="this.showPicker && this.showPicker()" <?= $rentalStatus === 'active' ? '' : 'disabled' ?>>
                                                <input class="form-control form-control-sm js-date-text" type="text" name="topup_date" value="<?= htmlspecialchars(date('d/m/Y')) ?>" style="width: 180px; min-width: 180px; flex: 0 0 180px;" placeholder="dd/mm/yyyy" inputmode="numeric" <?= $rentalStatus === 'active' ? '' : 'disabled' ?>>
                                                <button class="btn btn-sm btn-primary" type="submit" style="padding: 1px 10px;">Simpan</button>
                                            </div>
                                        </form>
                                    </div>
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

<script>
(() => {
  const form = document.getElementById('js-dashboard-filter-form');
  if (!(form instanceof HTMLFormElement)) return;

  const resetLink = document.getElementById('js-dashboard-reset');
  if (resetLink instanceof HTMLAnchorElement) {
    resetLink.addEventListener('click', (e) => {
      const targetId = resetLink.getAttribute('data-scroll-target') || '';
      const href = resetLink.getAttribute('href') || '/pegi/admin/dashboard.php';
      const url = new URL(href, window.location.href);
      if (targetId) {
        sessionStorage.setItem('pegi:scrollTarget:' + url.pathname, targetId);
      }
      e.preventDefault();
      window.location.href = url.pathname;
    });
  }

  const qInput = form.querySelector('input[name="q_customer"]');
  const nikInput = form.querySelector('input[name="q_nik"]');
  const statusSelect = form.querySelector('select[name="status"]');
  const debtSelect = form.querySelector('select[name="debt"]');

  let submitTimer = 0;
  const submitNow = () => {
    window.clearTimeout(submitTimer);
    if (typeof form.requestSubmit === 'function') {
      form.requestSubmit();
    } else {
      form.submit();
    }
  };

  if (statusSelect instanceof HTMLSelectElement) {
    statusSelect.addEventListener('change', () => submitNow());
  }
  if (debtSelect instanceof HTMLSelectElement) {
    debtSelect.addEventListener('change', () => submitNow());
  }
  if (qInput instanceof HTMLInputElement) {
    qInput.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') {
        e.preventDefault();
        submitNow();
      }
    });
  }
  if (nikInput instanceof HTMLInputElement) {
    nikInput.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') {
        e.preventDefault();
        submitNow();
      }
    });
  }
})();
</script>

<script>
(() => {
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
  const dangerMs = 3 * 60 * 60 * 1000;
  function syncDangerStyle(el, msLeft) {
    const scope = el.closest('.js-tx-item') || el.closest('tr') || document;
    const statusSel = scope.querySelector('.js-rental-status');
    const isActive = !(statusSel instanceof HTMLSelectElement) || statusSel.value === 'active';
    const isDanger = isActive && msLeft <= dangerMs;
    el.classList.toggle('pm-remaining-badge-danger', isDanger);
  }
  function tick() {
    const now = Date.now();
    for (const el of nodes) {
      const endAt = el.getAttribute('data-end-at') || '';
      if (!endAt) {
        el.textContent = '-';
        syncDangerStyle(el, Number.POSITIVE_INFINITY);
        continue;
      }
      const end = new Date(endAt);
      const msLeft = end.getTime() - now;
      el.textContent = formatRemaining(msLeft);
      syncDangerStyle(el, msLeft);
    }
  }

  tick();
  window.setInterval(tick, 30000);
})();
</script>

<script>
(() => {
  const top = document.getElementById('js-recent-scroll-top');
  const topInner = document.getElementById('js-recent-scroll-top-inner');
  const body = document.getElementById('js-recent-scroll-body');
  if (!(top instanceof HTMLElement) || !(topInner instanceof HTMLElement) || !(body instanceof HTMLElement)) return;

  let syncing = false;
  const syncVisibility = () => {
    const canScrollX = body.scrollWidth - body.clientWidth > 1;
    top.classList.toggle('is-hidden', !canScrollX);
  };

  const syncWidth = () => {
    topInner.style.width = body.scrollWidth + 'px';
    if (top.scrollLeft !== body.scrollLeft) {
      top.scrollLeft = body.scrollLeft;
    }
    syncVisibility();
  };

  top.addEventListener('scroll', () => {
    if (syncing) return;
    syncing = true;
    body.scrollLeft = top.scrollLeft;
    syncing = false;
  });

  body.addEventListener('scroll', () => {
    if (syncing) return;
    syncing = true;
    top.scrollLeft = body.scrollLeft;
    syncing = false;
  });

  syncWidth();
  window.addEventListener('resize', syncWidth);
  window.setTimeout(syncWidth, 60);
})();
</script>

<script>
(() => {
    const ctx = document.getElementById('js-dashboard-chart');
    if (!ctx) return;
    const labels = <?= json_encode($chartLabels) ?>;
    const showPoints = Array.isArray(labels) && labels.length <= 1;
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Pemasukan',
                    data: <?= json_encode($chartIncome) ?>,
                    borderColor: '#16A34A',
                    backgroundColor: 'rgba(22, 163, 74, 0.08)',
                    borderWidth: 2,
                    pointRadius: showPoints ? 4 : 0,
                    pointHitRadius: 10,
                    fill: true,
                    tension: 0.35
                },
                {
                    label: 'Pengeluaran',
                    data: <?= json_encode($chartExpense) ?>,
                    borderColor: '#EF4444',
                    backgroundColor: 'rgba(239, 68, 68, 0.08)',
                    borderWidth: 2,
                    pointRadius: showPoints ? 4 : 0,
                    pointHitRadius: 10,
                    fill: true,
                    tension: 0.35
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: {
                    grid: { color: '#E5E7EB' },
                    ticks: { color: '#6B7280' }
                },
                y: {
                    beginAtZero: true,
                    grid: { color: '#E5E7EB' },
                    ticks: { color: '#6B7280' }
                }
            },
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        color: '#374151',
                        boxWidth: 10,
                        boxHeight: 10,
                        usePointStyle: true,
                        pointStyle: 'circle',
                        font: { family: 'Inter, system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif', weight: '600' }
                    }
                }
            }
        }
    });
})();
</script>

<script>
(() => {
  const rows = Array.from(document.querySelectorAll('form .js-has-installment'));
  for (const select of rows) {
    const form = select.closest('form');
    if (!form) continue;
    const sync = () => {
      const paymentAmount = form.querySelector('.js-payment-amount');
      const paymentMethod = form.querySelector('.js-payment-method');
      const saveBtn = form.querySelector('.js-installment-save');
      const show = select.value === 'yes' && !select.disabled;
      if (paymentAmount) paymentAmount.style.display = show ? '' : 'none';
      if (paymentMethod) paymentMethod.style.display = show ? '' : 'none';
      if (saveBtn) saveBtn.style.display = show ? '' : 'none';
    };
    select.addEventListener('change', sync);
    sync();
  }
})();
</script>

<script>
(() => {
  const selects = Array.from(document.querySelectorAll('.js-rental-status'));
  const applyStyle = (sel) => {
    sel.classList.toggle('pm-status--active', sel.value === 'active');
    sel.classList.toggle('pm-status--inactive', sel.value !== 'active');
  };
  const syncTopup = (sel) => {
    const scope = sel.closest('.js-tx-item') || sel.closest('tr');
    if (!scope) return;
    const topup = scope.querySelector('.js-topup-wrap');
    if (topup) {
      topup.style.display = sel.value === 'active' ? '' : 'none';
    }
  };
  const openMotorPicker = (sel) => {
    const txId = sel.getAttribute('data-tx-id');
    if (!txId) return;
    const scope = sel.closest('.js-tx-item') || sel.closest('tr') || document;
    const btnMobile = scope.querySelector(`[data-bs-target="#js-unit-inactive-${txId}"]`);
    const btnDesktop = scope.querySelector(`[data-bs-target="#js-unit-inactive-desktop-${txId}"]`);
    const btn = btnDesktop || btnMobile;
    if (btn instanceof HTMLElement) {
      btn.click();
    }
    const collapseId = btnDesktop ? `js-unit-inactive-desktop-${txId}` : `js-unit-inactive-${txId}`;
    const collapseEl = document.getElementById(collapseId);
    if (!collapseEl) return;
    window.setTimeout(() => {
      const motorSelect = collapseEl.querySelector('select[name="new_motor_id"]');
      if (motorSelect instanceof HTMLSelectElement) {
        motorSelect.focus();
      }
    }, 180);
  };
  for (const sel of selects) {
    sel.addEventListener('change', () => {
      const prev = sel.getAttribute('data-current') || '';
      if (prev === 'inactive' && sel.value === 'active') {
        sel.value = 'inactive';
        applyStyle(sel);
        syncTopup(sel);
        openMotorPicker(sel);
        return;
      }
      applyStyle(sel);
      syncTopup(sel);
      const form = sel.closest('form');
      if (!form) return;
      if (typeof form.requestSubmit === 'function') {
        form.requestSubmit();
      } else {
        form.submit();
      }
    });
    applyStyle(sel);
    syncTopup(sel);
  }
})();
</script>

<script>
(() => {
  document.addEventListener('change', (e) => {
    const target = e.target;
    if (!(target instanceof HTMLElement)) return;
    const sel = target.closest('.js-unit-select');
    if (!(sel instanceof HTMLSelectElement)) return;
    if (!sel.value) return;
    const form = sel.closest('form');
    if (!(form instanceof HTMLFormElement)) return;
    if (typeof form.requestSubmit === 'function') {
      form.requestSubmit();
    } else {
      form.submit();
    }
  });
})();
</script>

<script>
(() => {
  const params = new URLSearchParams(window.location.search);
  const focus = params.get('focus_tx');
  if (!focus) return;
  window.scrollTo(0, 0);
  const el = document.getElementById('tx-' + focus);
  if (el) {
    el.style.outline = '3px solid #0d6efd';
    el.style.outlineOffset = '2px';
    window.setTimeout(() => {
      el.style.outline = '';
      el.style.outlineOffset = '';
    }, 1600);
  }
  params.delete('focus_tx');
  const qs = params.toString();
  const url = window.location.pathname + (qs ? ('?' + qs) : '') + window.location.hash;
  window.history.replaceState({}, '', url);
})();
</script>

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

  const now = new Date();
  const todayYmd = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0') + '-' + String(now.getDate()).padStart(2, '0');
  const todayDmy = ymdToDmy(todayYmd);

  const nowEl = document.getElementById('js-now');
  if (nowEl) {
    const pad2 = (n) => String(n).padStart(2, '0');
    const tickNow = () => {
      const d = new Date();
      const text = pad2(d.getDate()) + '/' + pad2(d.getMonth() + 1) + '/' + d.getFullYear() + ' ' + pad2(d.getHours()) + ':' + pad2(d.getMinutes()) + ':' + pad2(d.getSeconds());
      nowEl.textContent = text;
    };
    tickNow();
    window.setInterval(tickNow, 1000);
  }

  const serverTodayYmd = '<?= htmlspecialchars($todayYmd) ?>';
  window.setInterval(() => {
    const d = new Date();
    const ymd = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    if (ymd !== serverTodayYmd) {
      window.location.reload();
    }
  }, 30000);

  const forms = Array.from(document.querySelectorAll('form'));
  for (const form of forms) {
    const natives = Array.from(form.querySelectorAll('.js-date-native'));
    for (const native of natives) {
      const wrapper = native.parentElement;
      if (!wrapper) continue;
      const text = wrapper.querySelector('.js-date-text');
      if (!(text instanceof HTMLInputElement) || !(native instanceof HTMLInputElement)) continue;

      if (!native.value) {
        native.value = todayYmd;
      }
      if (!text.value) {
        text.value = ymdToDmy(native.value) || todayDmy;
      } else if (!dmyToYmd(text.value) && native.value) {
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
    }
  }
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
      const mode = String(target.value || '');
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
