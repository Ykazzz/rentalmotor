<?php
declare(strict_types=1);

namespace App\Controllers\User;

final class TransactionsController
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

        db_ensure_transactions_ktp_schema();
        db_ensure_cashflow_schema();
        db_ensure_rental_packages_schema();
        db_backfill_rental_income_cashflow();

        require_login();
        $user = current_user();
        $role = (string)($user['role'] ?? '');
        if (!in_array($role, ['employee', 'admin'], true)) {
            http_response_code(403);
            echo '403 Forbidden';
            exit;
        }

        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_validate($_POST['csrf_token'] ?? null)) {
                $errors[] = 'Permintaan tidak valid.';
            } else {
                $action = (string)($_POST['action'] ?? '');
                if ($action === 'create') {
                    $transactionDate = trim((string)($_POST['transaction_date'] ?? ''));
                    $startTime = trim((string)($_POST['start_time'] ?? ''));
                    if (preg_match('/^(?:[01]\d|2[0-3])[.:][0-5]\d$/', $startTime)) {
                        $startTime = str_replace('.', ':', $startTime);
                    }
                    $motorId = (int)($_POST['motor_id'] ?? 0);
                    $customerName = trim((string)($_POST['customer_name'] ?? ''));
                    $customerPhone = trim((string)($_POST['customer_phone'] ?? ''));
                    $customerAddress = trim((string)($_POST['customer_address'] ?? ''));
                    $customerNik = preg_replace('/\D+/', '', trim((string)($_POST['customer_nik'] ?? ''))) ?? '';
                    $rentDays = (int)($_POST['rent_days'] ?? 1);
                    $dailyRateDigits = preg_replace('/\D+/', '', (string)($_POST['daily_rate'] ?? '')) ?? '';
                    $dailyRate = $dailyRateDigits !== '' ? (float)((int)$dailyRateDigits) : 0.0;
                    $packageId = (int)($_POST['package_id'] ?? 0);
                    $pkgDigits = preg_replace('/\D+/', '', (string)($_POST['package_total'] ?? '')) ?? '';
                    $packageTotalOverride = $pkgDigits !== '' ? (float)((int)$pkgDigits) : 0.0;
                    $paymentType = (string)($_POST['payment_type'] ?? 'lunas');
                    $notes = trim((string)($_POST['notes'] ?? ''));

                    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $transactionDate)) {
                        $errors[] = 'Tanggal transaksi tidak valid.';
                    }
                    if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $startTime)) {
                        $errors[] = 'Jam mulai sewa tidak valid.';
                    }
                    if ($motorId <= 0) {
                        $errors[] = 'Motor wajib dipilih.';
                    }
                    if ($customerName === '') {
                        $errors[] = 'Nama pelanggan wajib diisi.';
                    }
                    if ($customerAddress !== '' && mb_strlen($customerAddress) > 255) {
                        $errors[] = 'Alamat pelanggan terlalu panjang.';
                    }
                    if ($customerNik !== '' && (strlen($customerNik) < 10 || strlen($customerNik) > 20)) {
                        $errors[] = 'NIK KTP tidak valid.';
                    }
                    if ($rentDays <= 0) {
                        $errors[] = 'Durasi sewa harus lebih dari 0.';
                    }
                    if ($dailyRate < 0) {
                        $errors[] = 'Tarif harian tidak valid.';
                    }
                    if (!in_array($paymentType, ['lunas', 'cicilan'], true)) {
                        $errors[] = 'Jenis pembayaran tidak valid.';
                    }

                    if (!$errors) {
                        $effectiveDays = $rentDays;
                        $effectiveDailyRate = $dailyRate;
                        $effectiveTotal = 0.0;
                        $packageLabel = '';

                        if ($packageId > 0) {
                            $stmtPkg = db()->prepare("SELECT id, days, default_total
                                                      FROM rental_packages
                                                      WHERE id = ? AND is_active = 1
                                                      LIMIT 1");
                            $stmtPkg->bind_param('i', $packageId);
                            $stmtPkg->execute();
                            $pkg = $stmtPkg->get_result()->fetch_assoc();
                            if (!$pkg) {
                                $errors[] = 'Paket tidak valid atau tidak aktif.';
                            } else {
                                $effectiveDays = (int)($pkg['days'] ?? 0);
                                $defaultTotal = (float)($pkg['default_total'] ?? 0);
                                $effectiveTotal = $packageTotalOverride > 0.00001 ? $packageTotalOverride : $defaultTotal;
                                if ($effectiveDays <= 0) {
                                    $errors[] = 'Durasi paket tidak valid.';
                                }
                                if ($effectiveTotal <= 0.00001) {
                                    $errors[] = 'Harga paket tidak valid.';
                                }
                                if (!$errors) {
                                    $effectiveDailyRate = $effectiveTotal / max(1, $effectiveDays);
                                    $packageLabel = 'Paket ' . number_format($effectiveDays) . ' hari (Rp ' . number_format($effectiveTotal, 0, ',', '.') . ')';
                                }
                            }
                        }

                        if (!$errors) {
                            if ($packageId <= 0) {
                                $effectiveTotal = $dailyRate * $rentDays;
                            }
                            if ($packageId <= 0 && $effectiveTotal < 0) {
                                $errors[] = 'Total tidak valid.';
                            }
                        }
                    }

                    if (!$errors) {
                        $stmtCheck = db()->prepare('SELECT status FROM motors WHERE id = ? LIMIT 1');
                        $stmtCheck->bind_param('i', $motorId);
                        $stmtCheck->execute();
                        $motorRow = $stmtCheck->get_result()->fetch_assoc();
                        if (!$motorRow || (string)($motorRow['status'] ?? '') !== 'available') {
                            $errors[] = 'Motor tidak tersedia (stok gudang tidak mencukupi).';
                        }
                    }

                    $ktpPhotoPath = null;
                    if (!$errors) {
                        $employeeId = (int)($user['id'] ?? 0);
                        $ktpPhotoPath = $this->ktpUploadFromRequest('ktp_photo', $employeeId);
                        if (!empty($_FILES['ktp_photo']) && is_array($_FILES['ktp_photo']) && (int)($_FILES['ktp_photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE && $ktpPhotoPath === null) {
                            $errors[] = 'Upload foto KTP gagal atau format tidak didukung (jpg/png/webp).';
                        }
                    }

                    if (!$errors) {
                        $totalAmount = $effectiveTotal;
                        $installmentAmount = $paymentType === 'lunas' ? $totalAmount : 0.0;
                        $createdAt = $transactionDate . ' ' . $startTime . ':00';
                        if ($packageId > 0 && $packageLabel !== '') {
                            $notes = trim(($notes !== '' ? ($notes . ' | ') : '') . $packageLabel);
                        }
                        db()->begin_transaction();
                        try {
                            $employeeId = (int)($user['id'] ?? 0);
                            $stmt = db()->prepare('INSERT INTO transactions (transaction_date, motor_id, employee_id, customer_name, customer_phone, customer_address, customer_nik, ktp_photo_path, rent_days, daily_rate, total_amount, installment_amount, notes, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                            $nik = $customerNik !== '' ? $customerNik : null;
                            $addr = $customerAddress !== '' ? $customerAddress : null;
                            $stmt->bind_param('siisssssidddss', $transactionDate, $motorId, $employeeId, $customerName, $customerPhone, $addr, $nik, $ktpPhotoPath, $effectiveDays, $effectiveDailyRate, $totalAmount, $installmentAmount, $notes, $createdAt);
                            $stmt->execute();
                            $txId = (int)db()->insert_id;

                            $stmt2 = db()->prepare("UPDATE motors SET status = 'rented' WHERE id = ?");
                            $stmt2->bind_param('i', $motorId);
                            $stmt2->execute();

                            if ($paymentType === 'lunas' && $txId > 0 && $installmentAmount > 0) {
                                $desc = 'Pendapatan sewa transaksi #' . $txId;
                                $refTable = 'transactions';
                                $stmtC = db()->prepare("INSERT INTO cashflow (flow_date, flow_type, category, amount, payment_method, description, ref_table, ref_id)
                                                        VALUES (?, 'income', 'rental', ?, 'cash', ?, ?, ?)");
                                $stmtC->bind_param('sdssi', $transactionDate, $installmentAmount, $desc, $refTable, $txId);
                                $stmtC->execute();
                            }

                            db()->commit();
                            if ($txId > 0) {
                                header('Location: /pegi/user/transaction_detail.php?id=' . $txId);
                            } else {
                                header('Location: /pegi/user/transactions.php');
                            }
                            exit;
                        } catch (\Throwable $e) {
                            db()->rollback();
                            $errors[] = 'Gagal menyimpan transaksi.';
                        }
                    }
                }
            }
        }

        $motors = db()->query("SELECT id, plate_number, model, daily_rate, status FROM motors WHERE status = 'available' ORDER BY plate_number ASC")->fetch_all(MYSQLI_ASSOC);
        $rentalPackages = db()->query("SELECT id, days, default_total
                                       FROM rental_packages
                                       WHERE is_active = 1
                                       ORDER BY days ASC")->fetch_all(MYSQLI_ASSOC);

        $basePath = $this->basePath;
        require $this->basePath . '/app/Views/user/transactions.php';
    }

    private function ktpUploadFromRequest(string $inputName, int $userId): ?string
    {
        if (empty($_FILES[$inputName]) || !is_array($_FILES[$inputName])) {
            return null;
        }

        $f = $_FILES[$inputName];
        $err = (int)($f['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($err === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($err !== UPLOAD_ERR_OK) {
            return null;
        }

        $tmp = (string)($f['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            return null;
        }

        $finfo = function_exists('finfo_open') ? finfo_open(FILEINFO_MIME_TYPE) : false;
        $mime = '';
        if ($finfo) {
            $det = finfo_file($finfo, $tmp);
            if (is_string($det)) {
                $mime = $det;
            }
            finfo_close($finfo);
        }

        $ext = null;
        if ($mime === 'image/jpeg') {
            $ext = 'jpg';
        } elseif ($mime === 'image/png') {
            $ext = 'png';
        } elseif ($mime === 'image/webp') {
            $ext = 'webp';
        }
        if ($ext === null) {
            return null;
        }

        if (!is_dir(STORAGE_FOTO_KTP_DIR)) {
            @mkdir(STORAGE_FOTO_KTP_DIR, 0777, true);
        }

        $base = 'ktp_web_' . date('Ymd_His') . '_u' . $userId . '_' . bin2hex(random_bytes(4));
        $dir = rtrim(STORAGE_FOTO_KTP_DIR, '/\\') . DIRECTORY_SEPARATOR;

        $nameJpg = $base . '.jpg';
        $absJpg = $dir . $nameJpg;
        if (function_exists('pegi_try_compress_image_to_jpeg') && pegi_try_compress_image_to_jpeg($tmp, $absJpg, $mime)) {
            return 'storage/foto ktp/' . $nameJpg;
        }

        $name = $base . '.' . $ext;
        $abs = $dir . $name;
        if (!move_uploaded_file($tmp, $abs)) {
            return null;
        }

        return 'storage/foto ktp/' . $name;
    }
}
