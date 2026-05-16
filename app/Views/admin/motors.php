<?php
declare(strict_types=1);

$basePath = $basePath ?? dirname(__DIR__, 3);
$errors = $errors ?? [];
$success = $success ?? null;
$q = $q ?? trim((string)($_GET['q'] ?? ''));
$statusFilter = $statusFilter ?? trim((string)($_GET['status'] ?? ''));
$yearFilter = $yearFilter ?? null;
$motors = $motors ?? [];
$countMap = $countMap ?? ['available' => 0, 'rented' => 0];
$byModel = $byModel ?? [];
$modelColorByModel = $modelColorByModel ?? [];
$inferColorFromModel = $inferColorFromModel ?? static fn (?string $model): string => '';
$colorToCss = $colorToCss ?? static fn (?string $color): ?string => null;
$colorToBg = $colorToBg ?? static fn (?string $css): string => '';
$historyMotor = $historyMotor ?? null;
$motorHistory = $motorHistory ?? [];
$historyMotorId = $historyMotorId ?? (int)($_GET['history_motor_id'] ?? 0);
$historyFromDate = $historyFromDate ?? null;
$historyToDate = $historyToDate ?? null;

require_once $basePath . '/layout/header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-3">
    <h1 class="h4 mb-0">Data Motor</h1>
    <a class="btn btn-outline-secondary btn-sm js-back" href="/pegi/admin/dashboard.php">Kembali</a>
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
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <div class="bg-white border rounded-3 p-3">
            <div class="text-muted small fw-semibold">Gudang (Tersedia)</div>
            <div class="h3 mb-0 text-dark"><?= number_format((int)$countMap['available']) ?></div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="bg-white border rounded-3 p-3">
            <div class="text-muted small fw-semibold">Tersewa</div>
            <div class="h3 mb-0 text-dark"><?= number_format((int)$countMap['rented']) ?></div>
        </div>
    </div>
</div>

<div class="row g-3 align-items-start justify-content-start">
    <div class="col-lg-5">
        <div class="bg-white border border-dark border-2 rounded-3 p-3 mb-3">
            <h2 class="h6 mb-3"><span class="bg-light text-dark border px-2 py-1 rounded">Tambah Motor</span></h2>
            <form method="post" class="vstack gap-2">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                <input type="hidden" name="action" value="add_motor">

                <div>
                    <label class="form-label">Plat Nomor</label>
                    <input class="form-control" name="plate_number" placeholder="B 1234 ABC" required>
                </div>
                <div>
                    <label class="form-label">Model</label>
                    <input class="form-control" id="js-add-model" name="model" placeholder="Vario 160" required>
                </div>
                <div>
                    <label class="form-label">Warna Motor</label>
                    <input class="form-control" id="js-add-color" name="color" placeholder="Putih">
                </div>
                <div>
                    <label class="form-label">Tahun Pembuatan</label>
                    <input class="form-control" type="number" min="1900" max="2100" name="manufacture_year" placeholder="contoh: 2020">
                </div>
                <div>
                    <label class="form-label">Pajak STNK / 5 Tahun (opsional)</label>
                    <input class="form-control" type="date" name="stnk_tax_due">
                </div>
                <div>
                    <label class="form-label">Pajak Daerah / 1 Tahun (opsional)</label>
                    <input class="form-control" type="date" name="regional_tax_due">
                </div>
                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label">GPS (No Telpon)</label>
                        <input class="form-control" name="gps_phone" placeholder="contoh: 0812xxxxxx">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">GPS (No Modem)</label>
                        <input class="form-control" name="gps_modem" placeholder="contoh: 08xxxxxxxxxx">
                    </div>
                </div>
                <div>
                    <label class="form-label">Server</label>
                    <input class="form-control" name="server" placeholder="oke (atau kosong)">
                </div>
                <div>
                    <label class="form-label">Keterangan</label>
                    <input class="form-control" name="description" placeholder="opsional">
                </div>
                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label">Status</label>
                        <input type="hidden" name="status" value="available">
                        <input class="form-control" value="Tersedia" disabled>
                    </div>
                </div>
                <button class="btn btn-primary" type="submit">Simpan</button>
            </form>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="bg-white border border-dark border-2 rounded-3 p-3 mb-3">
            <h2 class="h6 mb-3"><span class="bg-light text-dark border px-2 py-1 rounded">Ringkasan Stok per Model</span></h2>
            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle text-center mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>Model</th>
                            <th>Gudang</th>
                            <th>Tersewa</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$byModel): ?>
                        <tr><td colspan="4" class="text-muted">Belum ada data.</td></tr>
                    <?php else: ?>
                        <?php foreach ($byModel as $bm): ?>
                            <?php
                                $modelRaw = (string)($bm['model'] ?? '');
                                $colorValue = $modelColorByModel[$modelRaw] ?? '';
                                $colorKey = $colorValue !== '' ? $colorValue : $inferColorFromModel($modelRaw);
                                $bgCss = $colorToCss($colorKey);
                                $modelLabel = $modelRaw;
                                if ($colorKey !== '' && preg_match('/\b' . preg_quote($colorKey, '/') . '\s*$/iu', $modelLabel)) {
                                    $modelLabel = preg_replace('/(\s+)' . preg_quote($colorKey, '/') . '\s*$/iu', '', $modelLabel) ?? $modelLabel;
                                    $modelLabel = trim($modelLabel);
                                }

                                $motorKey = strtolower(trim((string)$colorKey));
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
                                    default => ($bgCss ?: '#94A3B8'),
                                };
                            ?>
                            <tr>
                                <td class="text-center">
                                    <div class="pm-motor-box pm-motor-box--center">
                                        <div class="pm-motor-btn">
                                            <span class="pm-motor-dot" style="background: <?= htmlspecialchars($motorDotColor) ?>;"></span>
                                            <span class="pm-motor-lines">
                                                <span class="pm-motor-plate"><?= htmlspecialchars($modelLabel !== '' ? $modelLabel : '-') ?></span>
                                                <span class="pm-motor-model"><?= htmlspecialchars($colorKey !== '' ? $colorKey : '-') ?></span>
                                            </span>
                                        </div>
                                    </div>
                                </td>
                                <td><?= number_format((int)($bm['available_count'] ?? 0)) ?></td>
                                <td><?= number_format((int)($bm['rented_count'] ?? 0)) ?></td>
                                <td><?= number_format((int)($bm['total_count'] ?? 0)) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="bg-white border border-dark border-2 rounded-3 p-3 w-100">
            <h2 class="h6 mb-3"><span class="bg-light text-dark border px-2 py-1 rounded">Daftar Motor</span></h2>
            <form class="row g-2 align-items-end mb-3" method="get" id="js-motor-filter-form">
                <div class="col-12">
                    <div class="bg-light text-dark border rounded p-2">
                        <div class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label class="form-label mb-1">Cari (Plat / Model)</label>
                    <input class="form-control" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="contoh: B 1234 atau Vario">
                </div>
                <div class="col-md-3">
                    <label class="form-label mb-1">Status</label>
                    <select class="form-select" name="status">
                        <option value="" <?= $statusFilter === '' ? 'selected' : '' ?>>Semua</option>
                        <option value="available" <?= $statusFilter === 'available' ? 'selected' : '' ?>>Tersedia</option>
                        <option value="rented" <?= $statusFilter === 'rented' ? 'selected' : '' ?>>Tersewa</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label mb-1">Tahun</label>
                    <input class="form-control" type="number" min="1900" max="2100" name="year" value="<?= htmlspecialchars($yearFilter !== null ? (string)$yearFilter : '') ?>" placeholder="YYYY">
                </div>
                <div class="col-md-2 d-grid">
                    <label class="form-label mb-1 d-none d-md-block">&nbsp;</label>
                    <button class="btn btn-outline-dark" type="button" data-bs-toggle="modal" data-bs-target="#js-edit-motor-modal" style="white-space: nowrap;">Edit</button>
                </div>
                        </div>
                    </div>
                </div>
            </form>

            <div class="modal fade" id="js-edit-motor-modal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-scrollable modal-lg">
                    <form method="post" class="modal-content">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                        <input type="hidden" name="action" value="update_motor">
                        <input type="hidden" name="id" value="">

                        <div class="modal-header">
                            <h5 class="modal-title">Edit Motor</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row g-2">
                                <div class="col-12">
                                    <label class="form-label">Pilih Motor</label>
                                    <select class="form-select" id="js-edit-motor-select" <?= $motors ? '' : 'disabled' ?>>
                                        <?php if (!$motors): ?>
                                            <option selected>Tidak ada data motor.</option>
                                        <?php else: ?>
                                            <?php foreach ($motors as $em): ?>
                                                <option
                                                    value="<?= (int)$em['id'] ?>"
                                                    data-id="<?= (int)$em['id'] ?>"
                                                    data-plate="<?= htmlspecialchars((string)($em['plate_number'] ?? ''), ENT_QUOTES) ?>"
                                                    data-model="<?= htmlspecialchars((string)($em['model'] ?? ''), ENT_QUOTES) ?>"
                                                    data-color="<?= htmlspecialchars((string)($em['color'] ?? ''), ENT_QUOTES) ?>"
                                                    data-year="<?= htmlspecialchars((string)($em['manufacture_year'] ?? ''), ENT_QUOTES) ?>"
                                                    data-stnk="<?= htmlspecialchars((string)($em['stnk_tax_due'] ?? ''), ENT_QUOTES) ?>"
                                                    data-regional="<?= htmlspecialchars((string)($em['regional_tax_due'] ?? ''), ENT_QUOTES) ?>"
                                                    data-gps-phone="<?= htmlspecialchars((string)($em['gps_phone'] ?? ''), ENT_QUOTES) ?>"
                                                    data-gps-modem="<?= htmlspecialchars((string)($em['gps_modem'] ?? ''), ENT_QUOTES) ?>"
                                                    data-server="<?= htmlspecialchars((string)($em['server'] ?? ''), ENT_QUOTES) ?>"
                                                    data-description="<?= htmlspecialchars((string)($em['description'] ?? ''), ENT_QUOTES) ?>"
                                                    data-status="<?= htmlspecialchars((string)($em['status'] ?? ''), ENT_QUOTES) ?>"
                                                >
                                                    <?= htmlspecialchars((string)($em['plate_number'] ?? '')) ?> - <?= htmlspecialchars((string)($em['model'] ?? '')) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </select>
                                </div>

                                    <div class="col-md-6">
                                        <label class="form-label">Plat Nomor</label>
                                        <input class="form-control" name="plate_number" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Model</label>
                                        <input class="form-control" name="model" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Warna Motor</label>
                                        <input class="form-control" name="color" placeholder="contoh: Putih">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Tahun Pembuatan</label>
                                        <input class="form-control" type="number" min="1900" max="2100" name="manufacture_year" placeholder="YYYY">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Status</label>
                                        <select class="form-select" name="status">
                                            <option value="available">Tersedia</option>
                                            <option value="rented">Tersewa</option>
                                        </select>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">Pajak STNK</label>
                                        <input class="form-control" type="date" name="stnk_tax_due">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Pajak Daerah</label>
                                        <input class="form-control" type="date" name="regional_tax_due">
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">GPS (No Telpon)</label>
                                        <input class="form-control" name="gps_phone">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">GPS (No Modem)</label>
                                        <input class="form-control" name="gps_modem">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Server</label>
                                        <input class="form-control" name="server">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Keterangan</label>
                                        <input class="form-control" name="description" placeholder="contoh: Rental / Pribadi">
                                    </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary" <?= $motors ? '' : 'disabled' ?>>Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle text-center mb-0">
                    <thead>
                        <tr>
                            <th style="min-width: 120px; white-space: nowrap;">Plat</th>
                            <th style="width: 180px; white-space: nowrap;">Tipe Motor</th>
                            <th style="width: 140px;">Tahun Pembuatan</th>
                            <th style="width: 150px;">Pajak STNK</th>
                            <th style="width: 150px;">Pajak Daerah</th>
                            <th style="width: 120px; white-space: nowrap;">Keterangan</th>
                            <th style="width: 270px;">GPS (No Telpon &amp; No Modem)</th>
                            <th style="width: 180px;">Server</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$motors): ?>
                        <tr><td colspan="8" class="text-muted">Belum ada data motor.</td></tr>
                    <?php else: ?>
                        <?php foreach ($motors as $m): ?>
                            <?php
                                $statusRaw = (string)($m['status'] ?? '');
                                $statusLabel = $statusRaw === 'available' ? 'Tersedia' : 'Tersewa';
                                $model = trim((string)($m['model'] ?? ''));
                                $colorVal = trim((string)($m['color'] ?? ''));
                                $effectiveColor = $colorVal !== '' ? $colorVal : $inferColorFromModel($model);
                                $colorCss = $colorToCss($effectiveColor);
                                $colorLabel = $colorVal !== '' ? $colorVal : trim((string)$inferColorFromModel($model));
                                $tipeMotor = $model;
                                if ($colorLabel !== '') {
                                    $tipeMotor = preg_replace('/(\s+)' . preg_quote($colorLabel, '/') . '\s*$/iu', '', $tipeMotor) ?? $tipeMotor;
                                    $tipeMotor = trim($tipeMotor);
                                }
                                $gpsPhone = trim((string)($m['gps_phone'] ?? ''));
                                $gpsModem = trim((string)($m['gps_modem'] ?? ''));
                                $server = trim((string)($m['server'] ?? ''));
                                $desc = trim((string)($m['description'] ?? ''));
                                $descLower = strtolower($desc);
                                $isRental = $descLower !== '' && strpos($descLower, 'rental') !== false;
                                $isPribadi = $descLower !== '' && strpos($descLower, 'pribadi') !== false;
                                $descLabel = '-';
                                if ($isRental && $isPribadi) {
                                    $descLabel = 'Rental + Pribadi';
                                } elseif ($isRental) {
                                    $descLabel = 'Rental';
                                } elseif ($isPribadi) {
                                    $descLabel = 'Pribadi';
                                }
                                $year = trim((string)($m['manufacture_year'] ?? ''));
                                $stnkTax = trim((string)($m['stnk_tax_due'] ?? ''));
                                $regionalTax = trim((string)($m['regional_tax_due'] ?? ''));
                                $fmtTax = static function (string $ymd): string {
                                    $s = trim($ymd);
                                    if ($s === '') {
                                        return '-';
                                    }
                                    $dt = DateTime::createFromFormat('Y-m-d', $s);
                                    return $dt ? $dt->format('d/m/Y') : $s;
                                };

                                $lastService = (string)($m['last_service_date'] ?? '');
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

                                if ($isMaintenanceDue && $statusRaw === 'available') {
                                    $motorBoxStyle = 'background: #FFF7ED; border-color: #F59E0B;';
                                } else {
                                    $motorBoxStyle = '';
                                }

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
                                    default => ($colorCss ?: '#94A3B8'),
                                };
                            ?>
                            <tr>
                                <td style="min-width: 120px; white-space: nowrap;"><?= htmlspecialchars((string)$m['plate_number']) ?></td>
                                <?php
                                    $linkParams = [
                                        'q' => $q,
                                        'status' => $statusFilter,
                                        'year' => $yearFilter !== null ? (string)$yearFilter : '',
                                        'history_motor_id' => (string)($m['id'] ?? ''),
                                        'hf' => $historyFromDate ?? '',
                                        'ht' => $historyToDate ?? '',
                                    ];
                                    $linkParams = array_filter($linkParams, static fn ($v) => $v !== '' && $v !== null);
                                    $historyHref = '/pegi/admin/motors.php?' . http_build_query($linkParams) . '#riwayat-unit';
                                ?>
                                <td class="text-center" style="width: 180px; max-width: 180px;">
                                    <a href="<?= htmlspecialchars($historyHref) ?>" class="text-decoration-none d-inline-block" style="max-width: 100%;">
                                        <div class="pm-motor-box pm-motor-box--center" style="<?= htmlspecialchars($motorBoxStyle) ?>">
                                            <div class="pm-motor-btn">
                                                <span class="pm-motor-dot" style="background: <?= htmlspecialchars($motorDotColor) ?>;"></span>
                                                <span class="pm-motor-lines">
                                                    <span class="pm-motor-plate"><?= htmlspecialchars($tipeMotor !== '' ? $tipeMotor : '-') ?></span>
                                                </span>
                                            </div>
                                        </div>
                                    </a>
                                </td>
                                <td><?= htmlspecialchars($year !== '' ? $year : '-') ?></td>
                                <td><?= htmlspecialchars($fmtTax($stnkTax)) ?></td>
                                <td><?= htmlspecialchars($fmtTax($regionalTax)) ?></td>
                                <td style="width: 120px; white-space: nowrap;"><?= htmlspecialchars($descLabel) ?></td>
                                <td>
                                    <div><?= htmlspecialchars($gpsPhone !== '' ? $gpsPhone : '-') ?></div>
                                    <div class="text-muted small"><?= htmlspecialchars($gpsModem !== '' ? $gpsModem : '-') ?></div>
                                </td>
                                <td><?= htmlspecialchars($server !== '' ? $server : '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php if ($historyMotor): ?>
            <div class="bg-white border border-dark border-2 rounded-3 p-3 mt-3" id="riwayat-unit">
                <h2 class="h6 mb-3"><span class="bg-light text-dark border px-2 py-1 rounded">Riwayat Sewa Unit</span></h2>

                <div class="mb-2 fw-semibold">
                    Unit: <?= htmlspecialchars((string)$historyMotor['plate_number']) ?> - <?= htmlspecialchars((string)$historyMotor['model']) ?>
                </div>

                <form class="row g-2 align-items-end mb-3" method="get">
                    <input type="hidden" name="q" value="<?= htmlspecialchars($q) ?>">
                    <input type="hidden" name="status" value="<?= htmlspecialchars($statusFilter) ?>">
                    <input type="hidden" name="year" value="<?= htmlspecialchars($yearFilter !== null ? (string)$yearFilter : '') ?>">
                    <input type="hidden" name="history_motor_id" value="<?= (int)$historyMotorId ?>">

                    <div class="col-md-3">
                        <label class="form-label mb-1 fw-bold small">Dari Tanggal</label>
                        <input class="form-control form-control-sm" type="date" name="hf" value="<?= htmlspecialchars((string)($historyFromDate ?? '')) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label mb-1 fw-bold small">Sampai Tanggal</label>
                        <input class="form-control form-control-sm" type="date" name="ht" value="<?= htmlspecialchars((string)($historyToDate ?? '')) ?>">
                    </div>
                    <div class="col-md-3 d-grid">
                        <button class="btn btn-sm btn-outline-dark" type="submit">Filter Tanggal</button>
                    </div>
                    <div class="col-md-3 d-grid">
                        <?php
                            $resetParams = [
                                'q' => $q,
                                'status' => $statusFilter,
                                'year' => $yearFilter !== null ? (string)$yearFilter : '',
                                'history_motor_id' => (string)$historyMotorId,
                            ];
                            $resetParams = array_filter($resetParams, static fn ($v) => $v !== '' && $v !== null);
                            $resetHref = '/pegi/admin/motors.php?' . http_build_query($resetParams) . '#riwayat-unit';
                        ?>
                        <a class="btn btn-sm btn-outline-dark" href="<?= htmlspecialchars($resetHref) ?>">Reset</a>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle mb-0">
                        <thead class="table-dark text-center">
                            <tr>
                                <th style="width: 90px;">ID</th>
                                <th style="width: 140px;">Tanggal Sewa</th>
                                <th style="width: 140px;">Berakhir</th>
                                <th>Pelanggan</th>
                                <th style="width: 90px;">Hari</th>
                                <th style="width: 130px; white-space: nowrap;">Total</th>
                                <th style="width: 130px; white-space: nowrap;">Dibayar</th>
                                <th style="width: 160px;">Tunggakan</th>
                                <th style="width: 110px;">Status</th>
                                <th style="width: 110px;">Detail</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!$motorHistory): ?>
                            <tr><td colspan="10" class="text-muted text-center">Belum ada riwayat untuk unit ini.</td></tr>
                        <?php else: ?>
                            <?php foreach ($motorHistory as $h): ?>
                                <?php
                                    $start = (string)($h['transaction_date'] ?? '');
                                    $rentDays = (int)($h['rent_days'] ?? 0);
                                    $end = '';
                                    if ($start !== '' && $rentDays > 0) {
                                        $dt = DateTime::createFromFormat('Y-m-d', $start);
                                        if ($dt) {
                                            $dt->modify('+' . $rentDays . ' day');
                                            $end = $dt->format('Y-m-d');
                                        }
                                    }
                                    $total = (float)($h['total_amount'] ?? 0);
                                    $paid = (float)($h['installment_amount'] ?? 0);
                                    $outstanding = max(0.0, $total - $paid);
                                    $isOutstanding = $outstanding > 0.00001;
                                    $status = (string)($h['rental_status'] ?? 'active');
                                    $statusLabel = $status === 'inactive' ? 'Non-aktif' : 'Aktif';
                                    $statusClass = $status === 'inactive' ? 'pm-status--inactive' : 'pm-status--active';
                                    $isIndirect = ((int)($h['motor_id'] ?? 0) !== (int)$historyMotorId);
                                ?>
                                <tr>
                                    <td class="text-center"><?= (int)$h['id'] ?></td>
                                    <td class="text-center"><?= htmlspecialchars($start !== '' ? (DateTime::createFromFormat('Y-m-d', $start)?->format('d/m/Y') ?? $start) : '-') ?></td>
                                    <td class="text-center"><?= htmlspecialchars($end !== '' ? (DateTime::createFromFormat('Y-m-d', $end)?->format('d/m/Y') ?? $end) : '-') ?></td>
                                    <td>
                                        <div class="fw-semibold"><?= htmlspecialchars((string)$h['customer_name']) ?></div>
                                        <div class="text-muted small"><?= htmlspecialchars(trim((string)($h['customer_phone'] ?? '')) !== '' ? (string)$h['customer_phone'] : '-') ?></div>
                                        <?php if ($isIndirect): ?>
                                            <div class="text-muted small">Pernah dipakai (ganti unit)</div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center"><?= number_format($rentDays) ?></td>
                                    <td class="text-center" style="white-space: nowrap;">Rp <?= number_format($total, 0, ',', '.') ?></td>
                                    <td class="text-center" style="white-space: nowrap;">Rp <?= number_format($paid, 0, ',', '.') ?></td>
                                    <td class="text-center">
                                        <?php if ($isOutstanding): ?>
                                            <span class="pm-outstanding pm-outstanding--due">
                                                <span class="pm-outstanding-ico" aria-hidden="true">
                                                    <svg viewBox="0 0 24 24" fill="none">
                                                        <path d="M12 9v5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                                        <path d="M12 17h.01" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
                                                        <path d="M10.3 4.3 2.7 18a2 2 0 0 0 1.8 3h15a2 2 0 0 0 1.8-3L13.7 4.3a2 2 0 0 0-3.4 0Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                                                    </svg>
                                                </span>
                                                <span>Rp <?= number_format($outstanding, 0, ',', '.') ?></span>
                                            </span>
                                        <?php else: ?>
                                            <span class="pm-outstanding pm-outstanding--paid">
                                                <span class="pm-outstanding-ico" aria-hidden="true">
                                                    <svg viewBox="0 0 24 24" fill="none">
                                                        <path d="m20 6-11 11-5-5" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                                                    </svg>
                                                </span>
                                                <span>Lunas</span>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="pm-status-select <?= htmlspecialchars($statusClass) ?> d-inline-flex align-items-center justify-content-center">
                                            <?= htmlspecialchars($statusLabel) ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <a class="btn btn-sm btn-outline-dark" href="/pegi/admin/transaction_detail.php?id=<?= (int)$h['id'] ?>">Lihat</a>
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
</div>

<?php require_once $basePath . '/layout/footer.php'; ?>

<style>
.bg-dark .form-label { color: #fff; }
.bg-dark .form-control::placeholder { color: rgba(255,255,255,0.65); }
</style>

<script>
(() => {
  const modelEl = document.getElementById('js-add-model');
  const colorEl = document.getElementById('js-add-color');
  if (!(modelEl instanceof HTMLInputElement) || !(colorEl instanceof HTMLInputElement)) return;

  const trim = (v) => String(v || '').trim();

  const cssByColor = (c) => {
    const k = String(c || '').trim().toLowerCase().split(' ').join('-').split('_').join('-');
    const map = {
      'hitam': '#000000',
      'putih': '#6c757d',
      'merah': '#dc3545',
      'biru': '#0d6efd',
      'hijau': '#198754',
      'kuning': '#ffc107',
      'abu': '#6c757d',
      'abu-abu': '#6c757d',
      'abuabu': '#6c757d',
      'silver': '#adb5bd',
      'coklat': '#8b4513',
      'orange': '#fd7e14',
      'ungu': '#6f42c1',
      'gold': '#d4af37',
      'emas': '#d4af37',
    };
    return map[k] || '';
  };

  const applyColorStyle = () => {
    const c = trim(colorEl.value);
    const css = cssByColor(c);
    colorEl.style.color = css || '';
    colorEl.style.fontWeight = css ? '600' : '';
  };

  colorEl.addEventListener('input', () => {
    applyColorStyle();
  });

  applyColorStyle();
})();
</script>

<script>
(() => {
  const form = document.getElementById('js-motor-filter-form');
  if (!(form instanceof HTMLFormElement)) return;

  const qInput = form.querySelector('input[name="q"]');
  const statusSelect = form.querySelector('select[name="status"]');
  const yearInput = form.querySelector('input[name="year"]');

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
  const onEnter = (e) => {
    if (!(e instanceof KeyboardEvent)) return;
    if (e.key !== 'Enter') return;
    e.preventDefault();
    submitNow();
  };
  if (yearInput instanceof HTMLInputElement) {
    yearInput.addEventListener('keydown', onEnter);
  }
  if (qInput instanceof HTMLInputElement) {
    qInput.addEventListener('keydown', onEnter);
  }
})();
</script>

<script>
(() => {
  const modalEl = document.getElementById('js-edit-motor-modal');
  if (!modalEl) return;

  const select = document.getElementById('js-edit-motor-select');
  const form = modalEl.querySelector('form');
  if (!(form instanceof HTMLFormElement)) return;

  const setValue = (name, value) => {
    const el = form.querySelector(`[name="${name}"]`);
    if (!(el instanceof HTMLInputElement) && !(el instanceof HTMLSelectElement) && !(el instanceof HTMLTextAreaElement)) return;
    el.value = value ?? '';
  };

  const normalizeKey = (s) => String(s || '').trim().toLowerCase().split(' ').join('-').split('_').join('-');
  const ucWords = (s) => String(s || '').split('-').join(' ').replace(/\b\w/g, (m) => m.toUpperCase());
  const knownColors = new Set([
    'hitam', 'putih', 'merah', 'biru', 'hijau', 'kuning', 'abu', 'abu-abu', 'abuabu',
    'silver', 'coklat', 'orange', 'ungu', 'gold', 'emas',
  ]);
  const splitModelColor = (modelRaw, colorRaw) => {
    const model = String(modelRaw || '').trim();
    const color = String(colorRaw || '').trim();
    if (!model) return { model: '', color: color };

    const tokens = model.split(/\s+/).filter(Boolean);
    if (!tokens.length) return { model: model, color: color };

    const last = normalizeKey(tokens[tokens.length - 1]);
    const colorKey = normalizeKey(color);

    if (!color && knownColors.has(last) && tokens.length >= 2) {
      tokens.pop();
      return { model: tokens.join(' ').trim(), color: ucWords(last) };
    }

    if (colorKey && knownColors.has(colorKey) && last === colorKey && tokens.length >= 2) {
      tokens.pop();
      return { model: tokens.join(' ').trim(), color: color };
    }

    return { model: model, color: color };
  };

  const applyFromSelected = () => {
    if (!(select instanceof HTMLSelectElement)) return;
    const opt = select.selectedOptions && select.selectedOptions[0];
    if (!(opt instanceof HTMLOptionElement)) return;
    const d = opt.dataset || {};
    const parts = splitModelColor(d.model || '', d.color || '');
    setValue('id', d.id || opt.value || '');
    setValue('plate_number', d.plate || '');
    setValue('model', parts.model || '');
    setValue('color', parts.color || '');
    setValue('manufacture_year', d.year || '');
    setValue('stnk_tax_due', d.stnk || '');
    setValue('regional_tax_due', d.regional || '');
    setValue('gps_phone', d.gpsPhone || '');
    setValue('gps_modem', d.gpsModem || '');
    setValue('server', d.server || '');
    setValue('description', d.description || '');
    setValue('status', d.status || 'available');
  };

  if (select instanceof HTMLSelectElement) {
    select.addEventListener('change', applyFromSelected);
  }

  modalEl.addEventListener('show.bs.modal', () => {
    applyFromSelected();
  });
})();
</script>
