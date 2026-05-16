<?php
declare(strict_types=1);

namespace App\Controllers\Admin {
    final class TransactionDetailController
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

            require_login();
            $user = current_user();
            $role = (string)($user['role'] ?? '');
            if (!in_array($role, ['admin', 'employee'], true)) {
                http_response_code(403);
                echo '403 Forbidden';
                exit;
            }
            $isAdmin = $role === 'admin';
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
            header('Expires: 0');
            db_backfill_transactions_daily_rate_from_totals();
            db_ensure_transactions_ktp_schema();
            db_ensure_transactions_customer_flag_schema();
            db_ensure_transactions_rent_end_schema();
            db_sync_transactions_rent_days_from_rent_end_at();

            $txId = (int)($_GET['id'] ?? 0);
            $transaction = null;
            $installments = [];
            $allTransactions = [];
            $primaryCustomerTx = null;
            $editErrors = [];
            $editSuccess = '';

            $customerTransactions = [];
            $customerSummary = [];
            $customerGroups = [];

            if (!$isAdmin && $txId > 0) {
                header('Location: /pegi/user/transaction_detail.php?id=' . $txId);
                exit;
            }

            if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$isAdmin) {
                $a = (string)($_POST['action'] ?? '');
                if ($a !== 'pay_customer_outstanding') {
                    http_response_code(403);
                    echo '403 Forbidden';
                    exit;
                }
            }

            if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string)($_POST['action'] ?? '') === 'update_customer') {
                if (!csrf_validate($_POST['csrf_token'] ?? null)) {
                    $editErrors[] = 'Permintaan tidak valid.';
                } else {
                    $postTxId = (int)($_POST['tx_id'] ?? 0);
                    $customerName = trim((string)($_POST['customer_name'] ?? ''));
                    $customerPhone = trim((string)($_POST['customer_phone'] ?? ''));
                    $customerAddress = trim((string)($_POST['customer_address'] ?? ''));
                    $customerNik = preg_replace('/\D+/', '', trim((string)($_POST['customer_nik'] ?? ''))) ?? '';
                    $removeKtp = (string)($_POST['remove_ktp'] ?? '') === '1';

                    if ($postTxId <= 0) {
                        $editErrors[] = 'Transaksi tidak valid.';
                    }
                    if ($customerName === '') {
                        $editErrors[] = 'Nama pelanggan wajib diisi.';
                    }
                    if ($customerAddress !== '' && mb_strlen($customerAddress) > 255) {
                        $editErrors[] = 'Alamat pelanggan terlalu panjang.';
                    }
                    if ($customerNik !== '' && (strlen($customerNik) < 10 || strlen($customerNik) > 20)) {
                        $editErrors[] = 'NIK KTP tidak valid.';
                    }

                    if (!$editErrors) {
                        db()->begin_transaction();
                        try {
                            $stmtCur = db()->prepare('SELECT ktp_photo_path FROM transactions WHERE id = ? FOR UPDATE');
                            $stmtCur->bind_param('i', $postTxId);
                            $stmtCur->execute();
                            $cur = $stmtCur->get_result()->fetch_assoc();
                            if (!$cur) {
                                throw new \RuntimeException('Not found');
                            }

                            $oldKtp = (string)($cur['ktp_photo_path'] ?? '');
                            $adminId = (int)(current_user()['id'] ?? 0);
                            $newKtp = admin_ktp_upload_from_request('ktp_photo', $adminId);

                            $hasUploadAttempt = !empty($_FILES['ktp_photo']) && is_array($_FILES['ktp_photo']) && (int)($_FILES['ktp_photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
                            if ($hasUploadAttempt && $newKtp === null) {
                                throw new \RuntimeException('Upload fail');
                            }

                            $finalKtp = $oldKtp;
                            if ($removeKtp) {
                                $finalKtp = '';
                            }
                            if ($newKtp !== null) {
                                $finalKtp = $newKtp;
                            }

                            $nikParam = $customerNik !== '' ? $customerNik : null;
                            $addrParam = $customerAddress !== '' ? $customerAddress : null;
                            $phoneParam = $customerPhone !== '' ? $customerPhone : null;
                            $ktpParam = $finalKtp !== '' ? $finalKtp : null;

                            $stmtUp = db()->prepare('UPDATE transactions SET customer_name = ?, customer_phone = ?, customer_address = ?, customer_nik = ?, ktp_photo_path = ? WHERE id = ?');
                            $stmtUp->bind_param('sssssi', $customerName, $phoneParam, $addrParam, $nikParam, $ktpParam, $postTxId);
                            $stmtUp->execute();

                            if (($removeKtp || $newKtp !== null) && $oldKtp !== '' && $oldKtp !== $finalKtp) {
                                admin_try_delete_storage_file($oldKtp);
                            }

                            db()->commit();
                            header('Location: /pegi/admin/transaction_detail.php?id=' . $postTxId);
                            exit;
                        } catch (\Throwable $e) {
                            db()->rollback();
                            if ($e instanceof \RuntimeException && $e->getMessage() === 'Upload fail') {
                                $editErrors[] = 'Upload foto KTP gagal atau format tidak didukung (jpg/png/webp).';
                            } else {
                                $editErrors[] = 'Gagal menyimpan perubahan pelanggan.';
                            }
                        }
                    }
                }
            }

            if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string)($_POST['action'] ?? '') === 'update_customer_global') {
                if (!csrf_validate($_POST['csrf_token'] ?? null)) {
                    $editErrors[] = 'Permintaan tidak valid.';
                } else {
                    $originalNik = preg_replace('/\D+/', '', trim((string)($_POST['original_nik'] ?? ''))) ?? '';
                    $originalName = trim((string)($_POST['original_name'] ?? ''));
                    $customerName = trim((string)($_POST['customer_name'] ?? ''));
                    $customerPhone = trim((string)($_POST['customer_phone'] ?? ''));
                    $customerAddress = trim((string)($_POST['customer_address'] ?? ''));
                    $customerNik = preg_replace('/\D+/', '', trim((string)($_POST['customer_nik'] ?? ''))) ?? '';

                    if ($customerName === '') {
                        $editErrors[] = 'Nama pelanggan wajib diisi.';
                    }
                    if ($customerAddress !== '' && mb_strlen($customerAddress) > 255) {
                        $editErrors[] = 'Alamat pelanggan terlalu panjang.';
                    }
                    if ($customerNik !== '' && (strlen($customerNik) < 10 || strlen($customerNik) > 20)) {
                        $editErrors[] = 'NIK KTP tidak valid.';
                    }
                    if ($originalNik === '' && $originalName === '') {
                        $editErrors[] = 'Pelanggan tidak valid.';
                    }

                    if (!$editErrors) {
                        $nikParam = $customerNik !== '' ? $customerNik : null;
                        $addrParam = $customerAddress !== '' ? $customerAddress : null;
                        $phoneParam = $customerPhone !== '' ? $customerPhone : null;

                        db()->begin_transaction();
                        try {
                            if ($originalNik !== '') {
                                $stmt = db()->prepare('UPDATE transactions SET customer_name = ?, customer_phone = ?, customer_address = ?, customer_nik = ? WHERE customer_nik = ?');
                                $stmt->bind_param('sssss', $customerName, $phoneParam, $addrParam, $nikParam, $originalNik);
                            } else {
                                $stmt = db()->prepare("UPDATE transactions SET customer_name = ?, customer_phone = ?, customer_address = ?, customer_nik = ?
                                                       WHERE LOWER(TRIM(customer_name)) = LOWER(TRIM(?)) AND (customer_nik IS NULL OR TRIM(customer_nik) = '')");
                                $stmt->bind_param('sssss', $customerName, $phoneParam, $addrParam, $nikParam, $originalName);
                            }
                            $stmt->execute();
                            db()->commit();

                            $nextNik = $customerNik !== '' ? $customerNik : $originalNik;
                            $nextName = $customerName !== '' ? $customerName : $originalName;
                            $qs = [];
                            if ($nextNik !== '') {
                                $qs[] = 'cust_nik=' . urlencode($nextNik);
                            }
                            if ($nextName !== '') {
                                $qs[] = 'cust_name=' . urlencode($nextName);
                            }
                            $qs[] = 'saved=1';
                            header('Location: /pegi/admin/transaction_detail.php?' . implode('&', $qs));
                            exit;
                        } catch (\Throwable $e) {
                            db()->rollback();
                            $editErrors[] = 'Gagal menyimpan perubahan pelanggan.';
                        }
                    }
                }
            }

            if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string)($_POST['action'] ?? '') === 'update_customer_ktp_global') {
                if (!csrf_validate($_POST['csrf_token'] ?? null)) {
                    $editErrors[] = 'Permintaan tidak valid.';
                } else {
                    $originalNik = preg_replace('/\D+/', '', trim((string)($_POST['original_nik'] ?? ''))) ?? '';
                    $originalName = trim((string)($_POST['original_name'] ?? ''));
                    $removeKtp = (int)($_POST['remove_ktp'] ?? 0) === 1;
                    $adminId = (int)(current_user()['id'] ?? 0);

                    $newKtp = admin_ktp_upload_from_request('ktp_photo', $adminId);
                    $hasUploadAttempt = !empty($_FILES['ktp_photo']) && is_array($_FILES['ktp_photo']) && (int)($_FILES['ktp_photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
                    if ($hasUploadAttempt && $newKtp === null) {
                        $editErrors[] = 'Upload foto KTP gagal atau format tidak didukung (jpg/png/webp).';
                    }
                    if (!$hasUploadAttempt && !$removeKtp) {
                        $editErrors[] = 'Pilih foto KTP baru atau centang hapus foto.';
                    }
                    if ($originalNik === '' && $originalName === '') {
                        $editErrors[] = 'Pelanggan tidak valid.';
                    }

                    if (!$editErrors) {
                        db()->begin_transaction();
                        try {
                            $oldPaths = [];
                            $types = '';
                            $params = [];
                            if ($originalNik !== '') {
                                $where = 'customer_nik = ?';
                                $types = 's';
                                $params = [$originalNik];
                            } else {
                                $where = "LOWER(TRIM(customer_name)) = LOWER(TRIM(?)) AND (customer_nik IS NULL OR TRIM(customer_nik) = '')";
                                $types = 's';
                                $params = [$originalName];
                            }

                            $stmtCur = db()->prepare("SELECT DISTINCT ktp_photo_path AS p FROM transactions WHERE $where FOR UPDATE");
                            stmt_bind($stmtCur, $types, $params);
                            $stmtCur->execute();
                            $curRows = $stmtCur->get_result()->fetch_all(MYSQLI_ASSOC);
                            foreach ($curRows as $r) {
                                $p = trim((string)($r['p'] ?? ''));
                                if ($p !== '') {
                                    $oldPaths[] = $p;
                                }
                            }

                            $finalKtp = $removeKtp ? '' : (string)$newKtp;
                            $stmtUp = db()->prepare("UPDATE transactions SET ktp_photo_path = ? WHERE $where");
                            $typesUp = 's' . $types;
                            $paramsUp = array_merge([$finalKtp], $params);
                            stmt_bind($stmtUp, $typesUp, $paramsUp);
                            $stmtUp->execute();

                            db()->commit();

                            if (($removeKtp || $newKtp !== null) && $oldPaths) {
                                $seen = [];
                                foreach ($oldPaths as $p) {
                                    if ($p === '' || $p === $finalKtp) {
                                        continue;
                                    }
                                    if (isset($seen[$p])) {
                                        continue;
                                    }
                                    $seen[$p] = true;
                                    admin_try_delete_storage_file($p);
                                }
                            }

                            $qs = [];
                            if ($originalNik !== '') {
                                $qs[] = 'cust_nik=' . urlencode($originalNik);
                            }
                            if ($originalName !== '') {
                                $qs[] = 'cust_name=' . urlencode($originalName);
                            }
                            $qs[] = 'saved=1';
                            header('Location: /pegi/admin/transaction_detail.php?' . implode('&', $qs));
                            exit;
                        } catch (\Throwable $e) {
                            db()->rollback();
                            $editErrors[] = 'Gagal menyimpan foto KTP.';
                        }
                    }
                }
            }

            if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string)($_POST['action'] ?? '') === 'update_customer_flag') {
                if (!csrf_validate($_POST['csrf_token'] ?? null)) {
                    $editErrors[] = 'Permintaan tidak valid.';
                } else {
                    $postTxId = (int)($_POST['tx_id'] ?? 0);
                    $flag = (string)($_POST['customer_flag'] ?? '');
                    $returnNik = preg_replace('/\D+/', '', (string)($_POST['return_cust_nik'] ?? '')) ?? '';
                    $returnName = trim((string)($_POST['return_cust_name'] ?? ''));
                    if (!in_array($flag, ['aman', 'tindak_lanjut', 'blacklist'], true)) {
                        $editErrors[] = 'Status pelanggan tidak valid.';
                    }
                    if ($postTxId <= 0) {
                        $editErrors[] = 'Transaksi tidak valid.';
                    }

                    if (!$editErrors) {
                        db()->begin_transaction();
                        try {
                            $stmtTx = db()->prepare("SELECT customer_name, customer_nik
                                                     FROM transactions
                                                     WHERE id = ?
                                                     FOR UPDATE");
                            $stmtTx->bind_param('i', $postTxId);
                            $stmtTx->execute();
                            $txRow = $stmtTx->get_result()->fetch_assoc();
                            if (!$txRow) {
                                throw new \RuntimeException('Not found');
                            }

                            $name = trim((string)($txRow['customer_name'] ?? ''));
                            $nik = preg_replace('/\D+/', '', (string)($txRow['customer_nik'] ?? '')) ?? '';

                            if ($nik !== '') {
                                $stmt = db()->prepare('UPDATE transactions SET customer_flag = ? WHERE customer_nik = ?');
                                $stmt->bind_param('ss', $flag, $nik);
                            } else {
                                $stmt = db()->prepare('UPDATE transactions SET customer_flag = ? WHERE LOWER(TRIM(customer_name)) = LOWER(TRIM(?))');
                                $stmt->bind_param('ss', $flag, $name);
                            }
                            $stmt->execute();

                            db()->commit();
                            if ($returnNik !== '' || $returnName !== '') {
                                $qs = [];
                                if ($returnNik !== '') {
                                    $qs[] = 'cust_nik=' . urlencode($returnNik);
                                }
                                if ($returnName !== '') {
                                    $qs[] = 'cust_name=' . urlencode($returnName);
                                }
                                $qs[] = 'saved=1';
                                header('Location: /pegi/admin/transaction_detail.php?' . implode('&', $qs));
                            } else {
                                header('Location: /pegi/admin/transaction_detail.php?id=' . $postTxId);
                            }
                            exit;
                        } catch (\Throwable $e) {
                            db()->rollback();
                            $editErrors[] = 'Gagal menyimpan status pelanggan.';
                        }
                    }
                }
            }

            if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string)($_POST['action'] ?? '') === 'update_rental_payment') {
                if (!csrf_validate($_POST['csrf_token'] ?? null)) {
                    $editErrors[] = 'Permintaan tidak valid.';
                } else {
                    $postTxId = (int)($_POST['tx_id'] ?? 0);
                    $transactionDate = trim((string)($_POST['transaction_date'] ?? ''));
                    $rentDays = (int)($_POST['rent_days'] ?? 0);
                    $dailyRate = (float)($_POST['daily_rate'] ?? 0);
                    $installmentAmount = (float)($_POST['installment_amount'] ?? 0);

                    if ($postTxId <= 0) {
                        $editErrors[] = 'Transaksi tidak valid.';
                    }
                    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $transactionDate)) {
                        $editErrors[] = 'Tanggal sewa tidak valid.';
                    }
                    if ($rentDays <= 0 || $rentDays > 365) {
                        $editErrors[] = 'Durasi sewa tidak valid.';
                    }
                    if ($dailyRate < 0) {
                        $editErrors[] = 'Tarif / hari tidak valid.';
                    }
                    if ($installmentAmount < 0) {
                        $editErrors[] = 'Nominal sudah dibayar tidak valid.';
                    }

                    if (!$editErrors) {
                        db()->begin_transaction();
                        try {
                            $stmtCur = db()->prepare("SELECT rent_days, daily_rate, total_amount, COALESCE(installment_amount, 0) AS installment_amount
                                                      FROM transactions
                                                      WHERE id = ?
                                                      FOR UPDATE");
                            $stmtCur->bind_param('i', $postTxId);
                            $stmtCur->execute();
                            $cur = $stmtCur->get_result()->fetch_assoc();
                            if (!$cur) {
                                throw new \RuntimeException('Not found');
                            }

                            $oldInstallment = (float)($cur['installment_amount'] ?? 0);

                            $newTotal = $dailyRate * $rentDays;
                            $newInstallment = $installmentAmount;
                            if ($newInstallment > $newTotal) {
                                $newInstallment = $newTotal;
                            }

                            $stmtUp = db()->prepare("UPDATE transactions
                                                     SET transaction_date = ?, rent_days = ?, daily_rate = ?, total_amount = ?, installment_amount = ?
                                                     WHERE id = ?");
                            $stmtUp->bind_param('sidddi', $transactionDate, $rentDays, $dailyRate, $newTotal, $newInstallment, $postTxId);
                            $stmtUp->execute();

                            $delta = $newInstallment - $oldInstallment;
                            if (abs($delta) > 0.00001) {
                                $desc = 'Penyesuaian pembayaran transaksi #' . $postTxId;
                                $refTable = 'transactions';
                                $stmtC = db()->prepare("INSERT INTO cashflow (flow_date, flow_type, category, amount, description, ref_table, ref_id)
                                                        VALUES (?, 'income', 'rental', ?, ?, ?, ?)");
                                $stmtC->bind_param('sdssi', $transactionDate, $delta, $desc, $refTable, $postTxId);
                                $stmtC->execute();
                            }

                            db()->commit();
                            header('Location: /pegi/admin/transaction_detail.php?id=' . $postTxId);
                            exit;
                        } catch (\Throwable $e) {
                            db()->rollback();
                            $editErrors[] = 'Gagal menyimpan rincian sewa & pembayaran.';
                        }
                    }
                }
            }

            if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string)($_POST['action'] ?? '') === 'pay_customer_outstanding') {
                if (!csrf_validate($_POST['csrf_token'] ?? null)) {
                    $editErrors[] = 'Permintaan tidak valid.';
                } else {
                    $custNikPay = preg_replace('/\D+/', '', (string)($_POST['cust_nik'] ?? '')) ?? '';
                    $custNamePay = trim((string)($_POST['cust_name'] ?? ''));
                    $payAmount = parse_rupiah_amount($_POST['pay_amount'] ?? 0);
                    $payMethod = (string)($_POST['payment_method'] ?? 'cash');
                    $payDateRaw = trim((string)($_POST['pay_date'] ?? ''));
                    $payDate = parse_id_date_detail($payDateRaw);

                    if ($custNikPay === '' || $custNamePay === '') {
                        $editErrors[] = 'Pelanggan tidak valid.';
                    }
                    if ($payAmount <= 0.00001) {
                        $editErrors[] = 'Nominal pembayaran tidak valid.';
                    }
                    if (!in_array($payMethod, ['cash', 'transfer'], true)) {
                        $editErrors[] = 'Metode pembayaran tidak valid.';
                    }
                    if ($payDate === null) {
                        $editErrors[] = 'Tanggal pembayaran tidak valid.';
                    }

                    if (!$editErrors) {
                        db()->begin_transaction();
                        try {
                            $stmtTx = db()->prepare("SELECT id, total_amount, COALESCE(installment_amount, 0) AS installment_amount
                                                     FROM transactions
                                                     WHERE LOWER(TRIM(customer_name)) = LOWER(TRIM(?))
                                                       AND customer_nik = ?
                                                       AND total_amount - COALESCE(installment_amount, 0) > 0.00001
                                                     ORDER BY transaction_date ASC, id ASC
                                                     FOR UPDATE");
                            $stmtTx->bind_param('ss', $custNamePay, $custNikPay);
                            $stmtTx->execute();
                            $rows = $stmtTx->get_result()->fetch_all(MYSQLI_ASSOC);

                            $remaining = $payAmount;
                            foreach ($rows as $r) {
                                if ($remaining <= 0.00001) {
                                    break;
                                }
                                $txIdPay = (int)($r['id'] ?? 0);
                                $total = (float)($r['total_amount'] ?? 0);
                                $paid = (float)($r['installment_amount'] ?? 0);
                                $out = max(0.0, $total - $paid);
                                if ($txIdPay <= 0 || $out <= 0.00001) {
                                    continue;
                                }
                                $delta = min($remaining, $out);
                                $newPaid = $paid + $delta;
                                if ($newPaid > $total) {
                                    $newPaid = $total;
                                    $delta = max(0.0, $newPaid - $paid);
                                }
                                if ($delta <= 0.00001) {
                                    continue;
                                }

                                $stmtUp = db()->prepare('UPDATE transactions SET installment_amount = ? WHERE id = ?');
                                $stmtUp->bind_param('di', $newPaid, $txIdPay);
                                $stmtUp->execute();

                                $desc = 'Pembayaran tunggakan pelanggan ' . $custNamePay . ' (transaksi #' . $txIdPay . ')';
                                $refTable = 'transactions';
                                $stmtC = db()->prepare("INSERT INTO cashflow (flow_date, flow_type, category, amount, payment_method, description, ref_table, ref_id)
                                                        VALUES (?, 'income', 'rental', ?, ?, ?, ?, ?)");
                                $stmtC->bind_param('sdsssi', $payDate, $delta, $payMethod, $desc, $refTable, $txIdPay);
                                $stmtC->execute();

                                $remaining -= $delta;
                            }

                            db()->commit();
                            header('Location: /pegi/admin/transaction_detail.php?cust_nik=' . urlencode($custNikPay) . '&cust_name=' . urlencode($custNamePay));
                            exit;
                        } catch (\Throwable $e) {
                            db()->rollback();
                            $editErrors[] = 'Gagal menyimpan pembayaran tunggakan.';
                        }
                    }
                }
            }

            $qCustomer = trim((string)($_GET['q_customer'] ?? ''));
            $qNik = preg_replace('/\D+/', '', (string)($_GET['q_nik'] ?? '')) ?? '';
            $custNik = preg_replace('/\D+/', '', (string)($_GET['cust_nik'] ?? '')) ?? '';
            $custName = trim((string)($_GET['cust_name'] ?? ''));

            if ($txId <= 0) {
                $norm = static function ($v): string {
                    return strtolower(trim((string)$v));
                };
                $digits = static function ($v): string {
                    return preg_replace('/\D+/', '', (string)$v) ?? '';
                };

                if ($custNik !== '' || $custName !== '') {
                    $whereCust = '1=1';
                    $typesCust = '';
                    $paramsCust = [];

                    if ($custNik !== '') {
                        if ($custName !== '') {
                            $whereCust .= ' AND t.customer_nik = ? AND t.customer_name = ?';
                            $typesCust .= 'ss';
                            $paramsCust[] = $custNik;
                            $paramsCust[] = $custName;
                        } else {
                            $whereCust .= ' AND t.customer_nik = ?';
                            $typesCust .= 's';
                            $paramsCust[] = $custNik;
                        }
                    } else {
                        $whereCust .= ' AND t.customer_name = ?';
                        $typesCust .= 's';
                        $paramsCust[] = $custName;
                    }

                    $sqlCust = "SELECT t.id, t.transaction_date, t.customer_name, t.customer_nik, t.customer_phone, t.customer_address, t.ktp_photo_path,
                                       COALESCE(t.customer_flag, 'aman') AS customer_flag,
                                       t.rent_days, t.daily_rate, t.total_amount,
                                       COALESCE(t.installment_amount, 0) AS installment_amount,
                                       COALESCE(t.rental_status, 'active') AS rental_status,
                                       t.notes,
                                       m.plate_number, m.model, m.color AS motor_color,
                                       u.name AS employee_name
                                FROM transactions t
                                JOIN motors m ON m.id = t.motor_id
                                LEFT JOIN users u ON u.id = t.employee_id
                                WHERE $whereCust
                                ORDER BY t.transaction_date DESC, t.id DESC";
                    $stmtCust = db()->prepare($sqlCust);
                    if ($typesCust !== '') {
                        $stmtCust->bind_param($typesCust, ...$paramsCust);
                    }
                    $stmtCust->execute();
                    $customerTransactions = $stmtCust->get_result()->fetch_all(MYSQLI_ASSOC);
                    if ($customerTransactions) {
                        foreach ($customerTransactions as $ct) {
                            if ((string)($ct['rental_status'] ?? 'active') === 'active') {
                                $primaryCustomerTx = $ct;
                                break;
                            }
                        }
                        if ($primaryCustomerTx === null) {
                            $primaryCustomerTx = $customerTransactions[0];
                        }
                    }

                    $customerSummary = [
                        'customer_name' => $custName,
                        'customer_nik' => $custNik,
                        'total_rentals' => 0,
                        'total_days' => 0,
                        'total_amount' => 0.0,
                        'total_paid' => 0.0,
                        'total_outstanding' => 0.0,
                    ];
                    if ($customerTransactions) {
                        $customerSummary['customer_name'] = (string)($customerTransactions[0]['customer_name'] ?? $custName);
                        $customerSummary['customer_nik'] = $digits($customerTransactions[0]['customer_nik'] ?? $custNik);
                    }
                    foreach ($customerTransactions as $ct) {
                        $customerSummary['total_rentals']++;
                        $days = (int)($ct['rent_days'] ?? 0);
                        $customerSummary['total_days'] += $days;
                        $total = (float)($ct['total_amount'] ?? 0);
                        $paid = (float)($ct['installment_amount'] ?? 0);
                        $customerSummary['total_amount'] += $total;
                        $customerSummary['total_paid'] += $paid;
                        $customerSummary['total_outstanding'] += max(0.0, $total - $paid);
                    }
                }

                $where = '1=1';
                $types = '';
                $params = [];

                if ($qCustomer !== '') {
                    $where .= ' AND t.customer_name LIKE ?';
                    $types .= 's';
                    $params[] = "%$qCustomer%";
                }
                if ($qNik !== '') {
                    $where .= ' AND t.customer_nik LIKE ?';
                    $types .= 's';
                    $params[] = "%$qNik%";
                }

                $sqlAll = "SELECT t.id, t.transaction_date, t.customer_name, t.customer_nik, t.rent_days, t.total_amount,
                                  COALESCE(t.installment_amount, 0) AS installment_amount,
                                  COALESCE(t.rental_status, 'active') AS rental_status,
                                  m.plate_number, m.model, m.color AS motor_color
                           FROM transactions t
                           JOIN motors m ON m.id = t.motor_id
                           WHERE $where
                           ORDER BY t.transaction_date DESC, t.id DESC";
                $stmtAll = db()->prepare($sqlAll);
                if ($types !== '') {
                    $stmtAll->bind_param($types, ...$params);
                }
                $stmtAll->execute();
                $allTransactions = $stmtAll->get_result()->fetch_all(MYSQLI_ASSOC);

                $groups = [];
                foreach ($allTransactions as $at) {
                    $name = trim((string)($at['customer_name'] ?? ''));
                    $nameNorm = $norm($name);
                    $nik = $digits($at['customer_nik'] ?? '');
                    $key = ($nik !== '' ? ('nik:' . $nik . '|name:' . $nameNorm) : ('tx:' . (int)($at['id'] ?? 0)));
                    if (!isset($groups[$key])) {
                        $groups[$key] = [
                            'key' => $key,
                            'customer_name' => $name,
                            'customer_nik' => $nik,
                            'latest_tx_id' => (int)($at['id'] ?? 0),
                            'latest_date' => (string)($at['transaction_date'] ?? ''),
                            'latest_plate' => (string)($at['plate_number'] ?? ''),
                            'latest_model' => (string)($at['model'] ?? ''),
                            'latest_motor_color' => (string)($at['motor_color'] ?? ''),
                            'latest_rental_status' => (string)($at['rental_status'] ?? 'active'),
                            'total_amount' => 0.0,
                            'total_paid' => 0.0,
                            'total_outstanding' => 0.0,
                            'total_days' => 0,
                            'total_rentals' => 0,
                        ];
                    }
                    $g = &$groups[$key];
                    $g['total_rentals']++;
                    $g['total_days'] += (int)($at['rent_days'] ?? 0);
                    $total = (float)($at['total_amount'] ?? 0);
                    $paid = (float)($at['installment_amount'] ?? 0);
                    $g['total_amount'] += $total;
                    $g['total_paid'] += $paid;
                    $g['total_outstanding'] += max(0.0, $total - $paid);
                    $txIdCur = (int)($at['id'] ?? 0);
                    if ($txIdCur > (int)$g['latest_tx_id']) {
                        $g['latest_tx_id'] = $txIdCur;
                        $g['latest_date'] = (string)($at['transaction_date'] ?? '');
                        $g['customer_name'] = $name;
                        $g['customer_nik'] = $nik;
                        $g['latest_plate'] = (string)($at['plate_number'] ?? '');
                        $g['latest_model'] = (string)($at['model'] ?? '');
                        $g['latest_motor_color'] = (string)($at['motor_color'] ?? '');
                        $g['latest_rental_status'] = (string)($at['rental_status'] ?? 'active');
                    }
                    unset($g);
                }
                $customerGroups = array_values($groups);
                usort($customerGroups, static function (array $a, array $b): int {
                    $da = (string)($a['latest_date'] ?? '');
                    $db = (string)($b['latest_date'] ?? '');
                    if ($da === $db) {
                        return ((int)($b['latest_tx_id'] ?? 0) <=> (int)($a['latest_tx_id'] ?? 0));
                    }
                    return strcmp($db, $da);
                });
            } else {
                $sql = "SELECT t.*, m.plate_number, m.model, m.color AS motor_color, u.name AS employee_name
                        FROM transactions t
                        JOIN motors m ON m.id = t.motor_id
                        LEFT JOIN users u ON u.id = t.employee_id
                        WHERE t.id = ?";
                $stmt = db()->prepare($sql);
                $stmt->bind_param('i', $txId);
                $stmt->execute();
                $transaction = $stmt->get_result()->fetch_assoc();

                if ($transaction) {
                    $sqlCf = "SELECT flow_date, amount, description
                              FROM cashflow
                              WHERE ref_table = 'transactions' AND ref_id = ? AND flow_type = 'income'
                              ORDER BY flow_date ASC, id ASC";
                    $stmtCf = db()->prepare($sqlCf);
                    $stmtCf->bind_param('i', $txId);
                    $stmtCf->execute();
                    $installments = $stmtCf->get_result()->fetch_all(MYSQLI_ASSOC);
                }
            }

            $allMotors = db()->query('SELECT id, plate_number, model FROM motors ORDER BY plate_number ASC')->fetch_all(MYSQLI_ASSOC);

            $basePath = $this->basePath;
            require $this->basePath . '/app/Views/admin/transaction_detail.php';
        }
    }
}

namespace {
    function admin_ktp_upload_from_request(string $inputName, int $userId): ?string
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

        $base = 'ktp_admin_' . date('Ymd_His') . '_u' . $userId . '_' . bin2hex(random_bytes(4));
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

    function admin_try_delete_storage_file(string $rel): void
    {
        $rel = str_replace('\\', '/', $rel);
        if ($rel === '' || substr($rel, 0, 8) !== 'storage/') {
            return;
        }

        $storageReal = realpath(STORAGE_BASE);
        if (!is_string($storageReal) || $storageReal === '') {
            return;
        }

        $root = dirname(__DIR__, 3);
        $abs = realpath($root . DIRECTORY_SEPARATOR . $rel);
        if (!is_string($abs) || $abs === '' || !file_exists($abs)) {
            return;
        }

        if (strpos($abs, $storageReal) !== 0) {
            return;
        }

        @unlink($abs);
    }

    function parse_id_date_detail(string $input): ?string
    {
        $s = trim($input);
        if ($s === '') {
            return null;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $s)) {
            return $s;
        }
        $dt = DateTime::createFromFormat('d.m.Y', $s);
        if ($dt instanceof DateTime) {
            return $dt->format('Y-m-d');
        }
        $dt = DateTime::createFromFormat('d/m/Y', $s);
        if ($dt instanceof DateTime) {
            return $dt->format('Y-m-d');
        }
        return null;
    }

    function parse_rupiah_amount($input): float
    {
        $s = trim((string)$input);
        if ($s === '') {
            return 0.0;
        }
        $digits = preg_replace('/\D+/', '', $s) ?? '';
        if ($digits === '') {
            return 0.0;
        }
        return (float)((int)$digits);
    }

    function fmt_id_date_detail(?string $ymd): string
    {
        if (!$ymd) {
            return '-';
        }
        $dt = DateTime::createFromFormat('Y-m-d', $ymd);
        return $dt ? $dt->format('d/m/Y') : $ymd;
    }

    function compute_display_daily_rate(?float $totalAmount, int $displayDays, ?float $fallbackDailyRate): float
    {
        $total = (float)($totalAmount ?? 0);
        $fallback = (float)($fallbackDailyRate ?? 0);
        if ($displayDays > 0 && $total > 0.00001) {
            return $total / $displayDays;
        }
        return $fallback;
    }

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

    function motor_dot_color(?string $motorColor, ?string $model): string
    {
        $effectiveColor = trim((string)($motorColor ?? ''));
        if ($effectiveColor === '') {
            $effectiveColor = infer_color_from_model($model);
        }
        $key = strtolower(trim((string)$effectiveColor));
        $key = str_replace([' ', '_'], '-', $key);
        return match ($key) {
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
    }
}
