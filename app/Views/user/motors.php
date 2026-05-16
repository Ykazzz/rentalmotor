<?php
declare(strict_types=1);

$basePath = $basePath ?? dirname(__DIR__, 3);
$q = $q ?? trim((string)($_GET['q'] ?? ''));
$statusFilter = $statusFilter ?? trim((string)($_GET['status'] ?? ''));
$counts = $counts ?? ['available' => 0, 'rented' => 0];
$motors = $motors ?? [];

require_once $basePath . '/layout/header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-3">
    <h1 class="h4 mb-0">Data Motor (Read-only)</h1>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <div class="bg-white border rounded-3 p-3">
            <div class="text-muted small fw-semibold">Tersedia</div>
            <div class="h3 mb-0 text-dark"><?= number_format((int)$counts['available']) ?></div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="bg-white border rounded-3 p-3">
            <div class="text-muted small fw-semibold">Tersewa</div>
            <div class="h3 mb-0 text-dark"><?= number_format((int)$counts['rented']) ?></div>
        </div>
    </div>
</div>

<div class="bg-white border rounded-3 p-3">
    <div class="filter-bar bg-light text-dark p-3 rounded-3 border mb-3">
        <form class="row g-2 align-items-end mb-0" method="get">
            <div class="col-md-6">
                <label class="form-label">Cari (Plat / Model)</label>
                <input class="form-control" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="contoh: B 1234 atau Vario">
            </div>
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select class="form-select" name="status">
                    <option value="" <?= $statusFilter === '' ? 'selected' : '' ?>>Semua</option>
                    <option value="available" <?= $statusFilter === 'available' ? 'selected' : '' ?>>Tersedia</option>
                    <option value="rented" <?= $statusFilter === 'rented' ? 'selected' : '' ?>>Tersewa</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-outline-secondary w-100" type="submit">Filter</button>
                <a class="btn btn-outline-secondary w-100" href="/pegi/user/motors.php">Reset</a>
            </div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-bordered align-middle text-center mb-0">
            <thead class="table-dark">
                <tr>
                    <th style="min-width: 120px; white-space: nowrap;">Plat</th>
                    <th style="width: 180px; white-space: nowrap;">Tipe Motor</th>
                    <th style="width: 140px;">Tahun Pembuatan</th>
                    <th style="width: 150px;">Status</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$motors): ?>
                <tr><td colspan="4" class="text-muted">Belum ada data motor.</td></tr>
            <?php else: ?>
                <?php foreach ($motors as $m): ?>
                    <?php
                        $s = (string)($m['status'] ?? '');
                        $label = $s === 'available' ? 'Tersedia' : 'Tersewa';
                        $model = trim((string)($m['model'] ?? ''));
                        $colorVal = trim((string)($m['color'] ?? ''));
                        $effectiveColor = $colorVal;
                        if ($effectiveColor === '') {
                            $tokens = preg_split('/\s+/', $model);
                            if (is_array($tokens) && $tokens) {
                                $last = strtolower((string)end($tokens));
                                $known = [
                                    'hitam', 'putih', 'merah', 'biru', 'hijau', 'kuning', 'abu', 'abu-abu',
                                    'silver', 'abuabu', 'coklat', 'orange', 'ungu', 'gold', 'emas',
                                ];
                                if (in_array($last, $known, true)) {
                                    $effectiveColor = $last;
                                }
                            }
                        }
                        $cKey = strtolower(trim($effectiveColor));
                        $cKey = str_replace([' ', '_'], '-', $cKey);
                        $mapCss = [
                            'hitam' => '#1F2937',
                            'merah' => '#DC2626',
                            'biru' => '#3B82F6',
                            'hijau' => '#16A34A',
                            'orange' => '#F59E0B',
                            'ungu' => '#7C3AED',
                            'putih' => '#CBD5E1',
                            'abu' => '#94A3B8',
                            'abu-abu' => '#94A3B8',
                            'abuabu' => '#94A3B8',
                            'silver' => '#94A3B8',
                            'kuning' => '#F59E0B',
                        ];
                        $motorDotColor = $mapCss[$cKey] ?? '#94A3B8';
                        $colorLabel = $colorVal !== '' ? $colorVal : trim((string)$effectiveColor);

                        $tipeMotor = $model;
                        if ($colorLabel !== '') {
                            $tipeMotor = preg_replace('/(\s+)' . preg_quote($colorLabel, '/') . '\s*$/iu', '', $tipeMotor) ?? $tipeMotor;
                            $tipeMotor = trim($tipeMotor);
                        }
                    ?>
                    <tr>
                        <td style="min-width: 120px; white-space: nowrap;"><?= htmlspecialchars((string)$m['plate_number']) ?></td>
                        <td class="text-center" style="width: 180px; max-width: 180px;">
                            <div class="pm-motor-box pm-motor-box--center mx-auto d-flex flex-column align-items-center">
                                <div class="pm-motor-btn">
                                    <span class="pm-motor-dot" style="background: <?= htmlspecialchars($motorDotColor) ?>;"></span>
                                    <span class="pm-motor-lines text-start">
                                        <span class="pm-motor-plate"><?= htmlspecialchars($tipeMotor !== '' ? $tipeMotor : '-') ?></span>
                                    </span>
                                </div>
                            </div>
                        </td>
                        <td><?= htmlspecialchars(trim((string)($m['manufacture_year'] ?? '')) !== '' ? (string)$m['manufacture_year'] : '-') ?></td>
                        <td><?= htmlspecialchars($label) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once $basePath . '/layout/footer.php'; ?>

