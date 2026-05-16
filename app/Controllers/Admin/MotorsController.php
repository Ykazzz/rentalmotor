<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

final class MotorsController
{
    private string $basePath;

    public function __construct(string $basePath)
    {
        $this->basePath = rtrim($basePath, '/\\');
    }

    public function handle(): void
    {
        require_once $this->basePath . '/config/db.php';
        require_once $this->basePath . '/lib/auth.php';
        require_once $this->basePath . '/lib/csrf.php';

        require_role('admin');
        db_remove_motor_maintenance_status();
        db_ensure_motors_color_schema();
        db_ensure_motors_gps_schema();
        db_ensure_motors_year_schema();
        db_ensure_motors_description_schema();
        db_ensure_motors_tax_schema();
        db_sync_motor_status_from_transactions();

        $extractColorFromModel = static function (string $model, string $color): array {
            $model = trim($model);
            $color = trim($color);
            if ($model === '' || $color !== '') {
                return [$model, $color];
            }

            $tokens = preg_split('/\s+/', $model);
            if (!is_array($tokens) || count($tokens) < 2) {
                return [$model, $color];
            }

            $last = strtolower((string)end($tokens));
            $known = [
                'hitam', 'putih', 'merah', 'biru', 'hijau', 'kuning', 'abu', 'abu-abu',
                'silver', 'abuabu', 'coklat', 'orange', 'ungu', 'gold', 'emas',
            ];
            if (!in_array($last, $known, true)) {
                return [$model, $color];
            }

            array_pop($tokens);
            $modelClean = trim(implode(' ', $tokens));
            if ($modelClean === '') {
                return [$model, $color];
            }

            $colorValue = ucwords(str_replace('-', ' ', $last));
            return [$modelClean, $colorValue];
        };

        $colorToCss = static function (?string $color): ?string {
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
        };

        $inferColorFromModel = static function (?string $model): string {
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
        };

        $colorToBg = static function (?string $css): string {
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
        };

        $errors = [];
        $success = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_validate($_POST['csrf_token'] ?? null)) {
                $errors[] = 'Permintaan tidak valid.';
            } else {
                $action = (string)($_POST['action'] ?? '');

                if ($action === 'add_motor') {
                    $plate = strtoupper(trim((string)($_POST['plate_number'] ?? '')));
                    $model = trim((string)($_POST['model'] ?? ''));
                    $color = trim((string)($_POST['color'] ?? ''));
                    $description = trim((string)($_POST['description'] ?? ''));
                    $stnkTaxDue = trim((string)($_POST['stnk_tax_due'] ?? ''));
                    $regionalTaxDue = trim((string)($_POST['regional_tax_due'] ?? ''));
                    $yearRaw = trim((string)($_POST['manufacture_year'] ?? ''));
                    $manufactureYear = null;
                    if ($yearRaw !== '') {
                        if (!preg_match('/^\d{4}$/', $yearRaw)) {
                            $errors[] = 'Tahun pembuatan tidak valid.';
                        } else {
                            $y = (int)$yearRaw;
                            if ($y < 1900 || $y > 2100) {
                                $errors[] = 'Tahun pembuatan tidak valid.';
                            } else {
                                $manufactureYear = $y;
                            }
                        }
                    }
                    $gpsPhone = trim((string)($_POST['gps_phone'] ?? ''));
                    $gpsModem = trim((string)($_POST['gps_modem'] ?? ''));
                    $server = trim((string)($_POST['server'] ?? ''));
                    $dailyRate = 0.0;
                    $status = (string)($_POST['status'] ?? 'available');
                    [$model, $color] = $extractColorFromModel($model, $color);

                    if ($plate === '') {
                        $errors[] = 'Plat nomor wajib diisi.';
                    }
                    if ($model === '') {
                        $errors[] = 'Model motor wajib diisi.';
                    }
                    if (!in_array($status, ['available', 'rented'], true)) {
                        $errors[] = 'Status tidak valid.';
                    }
                    if ($stnkTaxDue !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $stnkTaxDue)) {
                        $errors[] = 'Tanggal pajak STNK tidak valid.';
                    }
                    if ($regionalTaxDue !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $regionalTaxDue)) {
                        $errors[] = 'Tanggal pajak daerah tidak valid.';
                    }

                    if (!$errors) {
                        try {
                            $yearParam = $manufactureYear !== null ? (string)$manufactureYear : null;
                            $descParam = $description !== '' ? $description : null;
                            $stnkParam = $stnkTaxDue !== '' ? $stnkTaxDue : null;
                            $regionalParam = $regionalTaxDue !== '' ? $regionalTaxDue : null;
                            $stmt = db()->prepare('INSERT INTO motors (plate_number, model, color, manufacture_year, stnk_tax_due, regional_tax_due, gps_phone, gps_modem, server, description, daily_rate, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                            $stmt->bind_param('ssssssssssds', $plate, $model, $color, $yearParam, $stnkParam, $regionalParam, $gpsPhone, $gpsModem, $server, $descParam, $dailyRate, $status);
                            $stmt->execute();
                            header('Location: /pegi/admin/motors.php');
                            exit;
                        } catch (\mysqli_sql_exception $e) {
                            if ((int)$e->getCode() === 1062) {
                                $errors[] = 'Plat nomor sudah terdaftar.';
                            } else {
                                $errors[] = 'Gagal menambahkan motor.';
                            }
                        }
                    }
                } elseif ($action === 'update_motor') {
                    $id = (int)($_POST['id'] ?? 0);
                    $plate = strtoupper(trim((string)($_POST['plate_number'] ?? '')));
                    $model = trim((string)($_POST['model'] ?? ''));
                    $color = trim((string)($_POST['color'] ?? ''));
                    $description = trim((string)($_POST['description'] ?? ''));
                    $stnkTaxDue = trim((string)($_POST['stnk_tax_due'] ?? ''));
                    $regionalTaxDue = trim((string)($_POST['regional_tax_due'] ?? ''));
                    $yearRaw = trim((string)($_POST['manufacture_year'] ?? ''));
                    $manufactureYear = null;
                    if ($yearRaw !== '') {
                        if (!preg_match('/^\d{4}$/', $yearRaw)) {
                            $errors[] = 'Tahun pembuatan tidak valid.';
                        } else {
                            $y = (int)$yearRaw;
                            if ($y < 1900 || $y > 2100) {
                                $errors[] = 'Tahun pembuatan tidak valid.';
                            } else {
                                $manufactureYear = $y;
                            }
                        }
                    }
                    $gpsPhone = trim((string)($_POST['gps_phone'] ?? ''));
                    $gpsModem = trim((string)($_POST['gps_modem'] ?? ''));
                    $server = trim((string)($_POST['server'] ?? ''));
                    $status = (string)($_POST['status'] ?? 'available');
                    if ($id <= 0) {
                        $errors[] = 'Motor tidak valid.';
                    }
                    if ($plate === '') {
                        $errors[] = 'Plat nomor wajib diisi.';
                    }
                    if ($model === '') {
                        $errors[] = 'Model motor wajib diisi.';
                    }
                    if (!in_array($status, ['available', 'rented'], true)) {
                        $errors[] = 'Status tidak valid.';
                    }
                    if ($stnkTaxDue !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $stnkTaxDue)) {
                        $errors[] = 'Tanggal pajak STNK tidak valid.';
                    }
                    if ($regionalTaxDue !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $regionalTaxDue)) {
                        $errors[] = 'Tanggal pajak daerah tidak valid.';
                    }
                    [$model, $color] = $extractColorFromModel($model, $color);
                    if (!$errors) {
                        $yearParam = $manufactureYear !== null ? (string)$manufactureYear : null;
                        $descParam = $description !== '' ? $description : null;
                        $stnkParam = $stnkTaxDue !== '' ? $stnkTaxDue : null;
                        $regionalParam = $regionalTaxDue !== '' ? $regionalTaxDue : null;

                        $stmtDup = db()->prepare('SELECT id FROM motors WHERE plate_number = ? AND id <> ? LIMIT 1');
                        $stmtDup->bind_param('si', $plate, $id);
                        $stmtDup->execute();
                        $dup = $stmtDup->get_result()->fetch_assoc();
                        if ($dup) {
                            $errors[] = 'Plat nomor sudah terdaftar.';
                        } else {
                            $stmt = db()->prepare('UPDATE motors SET plate_number = ?, model = ?, color = ?, manufacture_year = ?, stnk_tax_due = ?, regional_tax_due = ?, gps_phone = ?, gps_modem = ?, server = ?, description = ?, status = ? WHERE id = ?');
                            $stmt->bind_param('sssssssssssi', $plate, $model, $color, $yearParam, $stnkParam, $regionalParam, $gpsPhone, $gpsModem, $server, $descParam, $status, $id);
                            $stmt->execute();
                            header('Location: /pegi/admin/motors.php');
                            exit;
                        }
                    }
                }
            }
        }

        $q = trim((string)($_GET['q'] ?? ''));
        $statusFilter = trim((string)($_GET['status'] ?? ''));
        if (!in_array($statusFilter, ['', 'available', 'rented'], true)) {
            $statusFilter = '';
        }
        $yearRaw = trim((string)($_GET['year'] ?? ''));
        $yearFilter = null;
        if ($yearRaw !== '' && preg_match('/^\d{4}$/', $yearRaw)) {
            $y = (int)$yearRaw;
            if ($y >= 1900 && $y <= 2100) {
                $yearFilter = $y;
            }
        }

        $historyMotorId = (int)($_GET['history_motor_id'] ?? 0);
        $historyFrom = trim((string)($_GET['hf'] ?? ''));
        $historyTo = trim((string)($_GET['ht'] ?? ''));
        $historyFromDate = null;
        $historyToDate = null;
        if ($historyFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $historyFrom)) {
            $historyFromDate = $historyFrom;
        }
        if ($historyTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $historyTo)) {
            $historyToDate = $historyTo;
        }
        if ($historyFromDate !== null && $historyToDate === null) {
            $historyToDate = $historyFromDate;
        } elseif ($historyFromDate === null && $historyToDate !== null) {
            $historyFromDate = $historyToDate;
        }
        if ($historyFromDate !== null && $historyToDate !== null && $historyFromDate > $historyToDate) {
            [$historyFromDate, $historyToDate] = [$historyToDate, $historyFromDate];
        }

        $where = '1=1';
        $types = '';
        $params = [];
        if ($q !== '') {
            $where .= ' AND (plate_number LIKE ? OR model LIKE ?)';
            $types .= 'ss';
            $like = '%' . $q . '%';
            $params[] = $like;
            $params[] = $like;
        }
        if ($statusFilter !== '') {
            $where .= ' AND status = ?';
            $types .= 's';
            $params[] = $statusFilter;
        }
        if ($yearFilter !== null) {
            $where .= ' AND manufacture_year = ?';
            $types .= 'i';
            $params[] = $yearFilter;
        }

        $sqlMotors = "SELECT m.*,
                             (SELECT MAX(expense_date) FROM maintenance_expenses WHERE motor_id = m.id) AS last_service_date
                      FROM motors m
                      WHERE $where
                      ORDER BY m.plate_number ASC";
        $stmtList = db()->prepare($sqlMotors);
        stmt_bind($stmtList, $types, $params);
        $stmtList->execute();
        $motors = $stmtList->get_result()->fetch_all(MYSQLI_ASSOC);

        $historyMotor = null;
        $motorHistory = [];
        if ($historyMotorId > 0) {
            $stmtHM = db()->prepare('SELECT id, plate_number, model FROM motors WHERE id = ? LIMIT 1');
            $stmtHM->bind_param('i', $historyMotorId);
            $stmtHM->execute();
            $historyMotor = $stmtHM->get_result()->fetch_assoc() ?: null;

            if ($historyMotor) {
                $whereH = '(t.motor_id = ? OR t.notes LIKE ?)';
                $typesH = 'is';
                $paramsH = [$historyMotorId, '%GANTI UNIT:%' . (string)$historyMotor['plate_number'] . '%'];

                if ($historyFromDate !== null) {
                    $whereH .= ' AND t.transaction_date >= ?';
                    $typesH .= 's';
                    $paramsH[] = $historyFromDate;
                }
                if ($historyToDate !== null) {
                    $whereH .= ' AND t.transaction_date <= ?';
                    $typesH .= 's';
                    $paramsH[] = $historyToDate;
                }

                $sqlH = "SELECT t.id, t.motor_id, t.transaction_date, t.created_at, t.rent_days, t.daily_rate, t.total_amount,
                                COALESCE(t.installment_amount, 0) AS installment_amount,
                                COALESCE(t.rental_status, 'active') AS rental_status,
                                t.customer_name, t.customer_phone,
                                u.name AS employee_name,
                                t.notes
                         FROM transactions t
                         LEFT JOIN users u ON u.id = t.employee_id
                         WHERE $whereH
                         ORDER BY t.transaction_date DESC, t.id DESC
                         LIMIT 500";
                $stmtH = db()->prepare($sqlH);
                stmt_bind($stmtH, $typesH, $paramsH);
                $stmtH->execute();
                $motorHistory = $stmtH->get_result()->fetch_all(MYSQLI_ASSOC);
            }
        }

        $counts = db()->query("SELECT status, COUNT(*) AS c FROM motors GROUP BY status")->fetch_all(MYSQLI_ASSOC);
        $countMap = ['available' => 0, 'rented' => 0];
        foreach ($counts as $row) {
            $s = (string)($row['status'] ?? '');
            if (isset($countMap[$s])) {
                $countMap[$s] = (int)($row['c'] ?? 0);
            }
        }

        $byModel = db()->query("SELECT model,
                                       SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) AS available_count,
                                       SUM(CASE WHEN status = 'rented' THEN 1 ELSE 0 END) AS rented_count,
                                       COUNT(*) AS total_count
                                FROM motors
                                GROUP BY model
                                ORDER BY model ASC")->fetch_all(MYSQLI_ASSOC);

        $modelColorByModel = [];
        $modelColorRows = db()->query("SELECT model,
                                              TRIM(COALESCE(color, '')) AS color,
                                              COUNT(*) AS c
                                       FROM motors
                                       GROUP BY model, TRIM(COALESCE(color, ''))
                                       ORDER BY model ASC, c DESC")->fetch_all(MYSQLI_ASSOC);
        foreach ($modelColorRows as $r) {
            $m = (string)($r['model'] ?? '');
            $c = trim((string)($r['color'] ?? ''));
            if ($m === '' || $c === '' || isset($modelColorByModel[$m])) {
                continue;
            }
            $modelColorByModel[$m] = $c;
        }

        $basePath = $this->basePath;
        require $this->basePath . '/app/Views/admin/motors.php';
    }
}

