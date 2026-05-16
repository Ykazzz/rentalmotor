<?php
declare(strict_types=1);

namespace App\Controllers\Admin {

final class DashboardController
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
        db_ensure_transactions_ktp_schema();
        db_ensure_transactions_customer_flag_schema();
        db_ensure_transactions_rent_end_schema();
        db_sync_transactions_rent_days_from_rent_end_at();
        db_ensure_cashflow_schema();
        db_backfill_rental_income_cashflow();
        db_backfill_transactions_daily_rate_from_totals();
        db_ensure_motors_color_schema();
        db_sync_motor_status_from_transactions();
        db_ensure_maintenance_expenses_schema();
        db_ensure_rental_packages_schema();

        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_validate($_POST['csrf_token'] ?? null)) {
                $errors[] = 'Permintaan tidak valid.';
            } else {
                $action = (string)($_POST['action'] ?? '');
                if ($action === 'save_rental_package') {
                    $pkgId = (int)($_POST['package_id'] ?? 0);
                    $days = (int)($_POST['days'] ?? 0);
                    $defaultTotal = parse_rupiah_amount($_POST['default_total'] ?? 0);
                    $isActive = (int)($_POST['is_active'] ?? 1) ? 1 : 0;

                    if ($days <= 0 || $days > 60) {
                        $errors[] = 'Durasi paket harus 1 - 60 hari.';
                    }
                    if ($defaultTotal <= 0.00001) {
                        $errors[] = 'Harga default paket harus lebih dari 0.';
                    }

                    if (!$errors) {
                        try {
                            if ($pkgId > 0) {
                                $stmt = db()->prepare("UPDATE rental_packages
                                                       SET days = ?, default_total = ?, is_active = ?
                                                       WHERE id = ?");
                                $stmt->bind_param('idii', $days, $defaultTotal, $isActive, $pkgId);
                                $stmt->execute();
                            } else {
                                $stmt = db()->prepare("INSERT INTO rental_packages (days, default_total, is_active) VALUES (?, ?, ?)");
                                $stmt->bind_param('idi', $days, $defaultTotal, $isActive);
                                $stmt->execute();
                            }
                            header('Location: /pegi/admin/dashboard.php' . ($_SERVER['QUERY_STRING'] ? ('?' . $_SERVER['QUERY_STRING']) : ''));
                            exit;
                        } catch (\Throwable $e) {
                            $errors[] = 'Gagal menyimpan paket (durasi mungkin sudah ada).';
                        }
                    }
                } elseif ($action === 'toggle_rental_package') {
                    $pkgId = (int)($_POST['package_id'] ?? 0);
                    $isActive = (int)($_POST['is_active'] ?? 0) ? 1 : 0;
                    if ($pkgId <= 0) {
                        $errors[] = 'Paket tidak valid.';
                    }
                    if (!$errors) {
                        try {
                            $stmt = db()->prepare("UPDATE rental_packages SET is_active = ? WHERE id = ?");
                            $stmt->bind_param('ii', $isActive, $pkgId);
                            $stmt->execute();
                            header('Location: /pegi/admin/dashboard.php' . ($_SERVER['QUERY_STRING'] ? ('?' . $_SERVER['QUERY_STRING']) : ''));
                            exit;
                        } catch (\Throwable $e) {
                            $errors[] = 'Gagal mengubah status paket.';
                        }
                    }
                } elseif ($action === 'delete_rental_package') {
                    $pkgId = (int)($_POST['package_id'] ?? 0);
                    if ($pkgId <= 0) {
                        $errors[] = 'Paket tidak valid.';
                    }
                    if (!$errors) {
                        try {
                            $stmt = db()->prepare("DELETE FROM rental_packages WHERE id = ?");
                            $stmt->bind_param('i', $pkgId);
                            $stmt->execute();
                            header('Location: /pegi/admin/dashboard.php' . ($_SERVER['QUERY_STRING'] ? ('?' . $_SERVER['QUERY_STRING']) : ''));
                            exit;
                        } catch (\Throwable $e) {
                            $errors[] = 'Gagal menghapus paket.';
                        }
                    }
                } elseif ($action === 'update_installment') {
                    $txId = (int)($_POST['tx_id'] ?? 0);
                    $paymentAmount = parse_rupiah_amount($_POST['payment_amount'] ?? 0);
                    $paymentMethod = (string)($_POST['payment_method'] ?? 'cash');
                    $paymentDateRaw = trim((string)($_POST['payment_date'] ?? ''));
                    $paymentDate = parse_id_date($paymentDateRaw);
                    if ($txId <= 0) {
                        $errors[] = 'Transaksi tidak valid.';
                    }
                    if ($paymentAmount < 0) {
                        $errors[] = 'Nominal cicilan tidak valid.';
                    }
                    if (!in_array($paymentMethod, ['cash', 'transfer'], true)) {
                        $errors[] = 'Metode pembayaran tidak valid.';
                    }
                    if ($paymentDate === null) {
                        $errors[] = 'Tanggal cicilan tidak valid.';
                    }
                    if (!$errors) {
                        db()->begin_transaction();
                        try {
                            $stmtT = db()->prepare('SELECT customer_name, total_amount, installment_amount FROM transactions WHERE id = ? FOR UPDATE');
                            $stmtT->bind_param('i', $txId);
                            $stmtT->execute();
                            $tx = $stmtT->get_result()->fetch_assoc();
                            if (!$tx) {
                                throw new \RuntimeException('Not found');
                            }
                            $customerName = trim((string)($tx['customer_name'] ?? ''));
                            $total = (float)($tx['total_amount'] ?? 0);
                            $currentInstallment = (float)($tx['installment_amount'] ?? 0);
                            if ($paymentAmount <= 0.00001) {
                                throw new \RuntimeException('Payment must be positive');
                            }

                            $newInstallment = $currentInstallment + $paymentAmount;
                            if ($newInstallment > $total) {
                                $newInstallment = $total;
                            }
                            $delta = $newInstallment - $currentInstallment;

                            $stmtU = db()->prepare('UPDATE transactions SET installment_amount = ? WHERE id = ?');
                            $stmtU->bind_param('di', $newInstallment, $txId);
                            $stmtU->execute();

                            if ($delta > 0.00001) {
                                $desc = 'Cicilan transaksi ' . ($customerName !== '' ? $customerName : ('#' . $txId));
                                $refTable = 'transactions';
                                $stmtC = db()->prepare("INSERT INTO cashflow (flow_date, flow_type, category, amount, payment_method, description, ref_table, ref_id)
                                                        VALUES (?, 'income', 'rental', ?, ?, ?, ?, ?)");
                                $stmtC->bind_param('sdsssi', $paymentDate, $delta, $paymentMethod, $desc, $refTable, $txId);
                                $stmtC->execute();
                            }

                            db()->commit();
                            header('Location: /pegi/admin/dashboard.php' . ($_SERVER['QUERY_STRING'] ? ('?' . $_SERVER['QUERY_STRING']) : ''));
                            exit;
                        } catch (\Throwable $e) {
                            db()->rollback();
                            $errors[] = 'Gagal menyimpan cicilan.';
                        }
                    }
                } elseif ($action === 'pay_customer_outstanding') {
                    $customerName = trim((string)($_POST['customer_name'] ?? ''));
                    $customerNik = preg_replace('/\D+/', '', (string)($_POST['customer_nik'] ?? '')) ?? '';
                    $paymentAmount = parse_rupiah_amount($_POST['payment_amount'] ?? 0);
                    $paymentMethod = (string)($_POST['payment_method'] ?? 'cash');
                    $paymentDateRaw = trim((string)($_POST['payment_date'] ?? ''));
                    $paymentDate = parse_id_date($paymentDateRaw);

                    if ($customerName === '' || $customerNik === '') {
                        $errors[] = 'Pelanggan tidak valid.';
                    }
                    if ($paymentAmount <= 0.00001) {
                        $errors[] = 'Nominal pembayaran tidak valid.';
                    }
                    if (!in_array($paymentMethod, ['cash', 'transfer'], true)) {
                        $errors[] = 'Metode pembayaran tidak valid.';
                    }
                    if ($paymentDate === null) {
                        $errors[] = 'Tanggal pembayaran tidak valid.';
                    }

                    if (!$errors) {
                        db()->begin_transaction();
                        try {
                            $stmtTx = db()->prepare("SELECT id, total_amount, COALESCE(installment_amount, 0) AS installment_amount
                                                     FROM transactions
                                                     WHERE LOWER(TRIM(customer_name)) = LOWER(TRIM(?))
                                                       AND customer_nik = ?
                                                       AND total_amount - COALESCE(installment_amount, 0) > 0.00001
                                                     ORDER BY transaction_date ASC, id ASC
                                                     FOR UPDATE");
                            $stmtTx->bind_param('ss', $customerName, $customerNik);
                            $stmtTx->execute();
                            $rows = $stmtTx->get_result()->fetch_all(MYSQLI_ASSOC);

                            $remaining = $paymentAmount;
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

                                $stmtU = db()->prepare('UPDATE transactions SET installment_amount = ? WHERE id = ?');
                                $stmtU->bind_param('di', $newPaid, $txIdPay);
                                $stmtU->execute();

                                $desc = 'Pembayaran tunggakan pelanggan ' . $customerName . ' (transaksi #' . $txIdPay . ')';
                                $refTable = 'transactions';
                                $stmtC = db()->prepare("INSERT INTO cashflow (flow_date, flow_type, category, amount, payment_method, description, ref_table, ref_id)
                                                        VALUES (?, 'income', 'rental', ?, ?, ?, ?, ?)");
                                $stmtC->bind_param('sdsssi', $paymentDate, $delta, $paymentMethod, $desc, $refTable, $txIdPay);
                                $stmtC->execute();

                                $remaining -= $delta;
                            }

                            db()->commit();
                            header('Location: /pegi/admin/dashboard.php' . ($_SERVER['QUERY_STRING'] ? ('?' . $_SERVER['QUERY_STRING']) : ''));
                            exit;
                        } catch (\Throwable $e) {
                            db()->rollback();
                            $errors[] = 'Gagal menyimpan pembayaran tunggakan.';
                        }
                    }
                } elseif ($action === 'topup_manual') {
                    $txId = (int)($_POST['tx_id'] ?? 0);
                    $addDays = (int)($_POST['add_days'] ?? 0);
                    $topupDailyRateInput = parse_rupiah_amount($_POST['topup_daily_rate'] ?? 0);
                    $topupCashAmount = parse_rupiah_amount($_POST['topup_cash_amount'] ?? 0);
                    $topupTransferAmount = parse_rupiah_amount($_POST['topup_transfer_amount'] ?? 0);
                    $topupMode = (string)($_POST['topup_mode'] ?? 'non');
                    $topupPackageId = (int)($_POST['topup_package_id'] ?? 0);
                    $topupPackageTotalOverride = parse_rupiah_amount($_POST['topup_package_total'] ?? 0);
                    $topupDateRaw = trim((string)($_POST['topup_date'] ?? ''));
                    $topupDate = parse_id_date($topupDateRaw);
                    if ($txId <= 0) {
                        $errors[] = 'Transaksi tidak valid.';
                    }
                    if (!in_array($topupMode, ['non', 'paket'], true)) {
                        $topupMode = 'non';
                    }
                    $pkgLabel = '';
                    $pkgTotal = 0.0;
                    $topupDailyRate = $topupDailyRateInput;
                    $topupTotalExplicit = 0.0;

                    if ($topupMode === 'paket') {
                        if ($topupPackageId > 0) {
                            $stmtPkg = db()->prepare("SELECT id, days, default_total
                                                      FROM rental_packages
                                                      WHERE id = ? AND is_active = 1
                                                      LIMIT 1");
                            $stmtPkg->bind_param('i', $topupPackageId);
                            $stmtPkg->execute();
                            $pkg = $stmtPkg->get_result()->fetch_assoc();
                            if (!$pkg) {
                                $errors[] = 'Paket top up tidak valid atau tidak aktif.';
                            } else {
                                $pkgDays = (int)($pkg['days'] ?? 0);
                                $pkgDefault = (float)($pkg['default_total'] ?? 0);
                                if ($topupPackageTotalOverride > 0.00001) {
                                    $pkgTotal = $topupPackageTotalOverride;
                                } elseif ($topupDailyRateInput > 0.00001) {
                                    $pkgTotal = $topupDailyRateInput;
                                } else {
                                    $pkgTotal = $pkgDefault;
                                }
                                if ($pkgDays <= 0 || $pkgDays > 60) {
                                    $errors[] = 'Durasi paket top up tidak valid.';
                                }
                                if ($pkgTotal < 0) {
                                    $errors[] = 'Harga paket top up tidak valid.';
                                }
                                if (!$errors) {
                                    $addDays = $pkgDays;
                                    $topupTotalExplicit = max(0.0, $pkgTotal);
                                    $topupDailyRate = $addDays > 0 ? ($topupTotalExplicit / $addDays) : 0.0;
                                    $pkgLabel = 'paket ' . $addDays . ' hari (Rp ' . number_format($topupTotalExplicit, 0, ',', '.') . ')';
                                }
                            }
                        } else {
                            if ($addDays <= 0 || $addDays > 60) {
                                $errors[] = 'Top up hari harus 1 - 60.';
                            }
                            if ($topupDailyRateInput < 0) {
                                $errors[] = 'Nominal total top up tidak valid.';
                            }
                            if (!$errors) {
                                $topupTotalExplicit = max(0.0, $topupDailyRateInput);
                                $topupDailyRate = $addDays > 0 ? ($topupTotalExplicit / $addDays) : 0.0;
                            }
                        }
                    } else {
                        if ($addDays <= 0 || $addDays > 60) {
                            $errors[] = 'Top up hari harus 1 - 60.';
                        }
                        if ($topupDailyRate < 0) {
                            $errors[] = 'Harga top up per hari tidak valid.';
                        }
                        if (!$errors) {
                            $topupTotalExplicit = max(0.0, $topupDailyRateInput * $addDays);
                        }
                    }

                    if ($topupMode !== 'paket' && $topupPackageId > 0) {
                        $stmtPkg = db()->prepare("SELECT id, days, default_total
                                                  FROM rental_packages
                                                  WHERE id = ? AND is_active = 1
                                                  LIMIT 1");
                        $stmtPkg->bind_param('i', $topupPackageId);
                        $stmtPkg->execute();
                        $pkg = $stmtPkg->get_result()->fetch_assoc();
                        if (!$pkg) {
                            $errors[] = 'Paket top up tidak valid atau tidak aktif.';
                        } else {
                            $pkgDays = (int)($pkg['days'] ?? 0);
                            $pkgDefault = (float)($pkg['default_total'] ?? 0);
                            if ($topupPackageTotalOverride > 0.00001) {
                                $pkgTotal = $topupPackageTotalOverride;
                            } elseif ($topupDailyRateInput > 0.00001) {
                                $pkgTotal = $topupDailyRateInput;
                            } else {
                                $pkgTotal = $pkgDefault;
                            }
                            if ($pkgDays <= 0 || $pkgDays > 60) {
                                $errors[] = 'Durasi paket top up tidak valid.';
                            }
                            if ($pkgTotal < 0) {
                                $errors[] = 'Harga paket top up tidak valid.';
                            }
                            if (!$errors) {
                                $addDays = $pkgDays;
                                $topupDailyRate = $addDays > 0 ? ($pkgTotal / $addDays) : 0.0;
                                $pkgLabel = 'paket ' . $addDays . ' hari (Rp ' . number_format($pkgTotal, 0, ',', '.') . ')';
                            }
                        }
                    }
                    if ($topupCashAmount < 0) {
                        $errors[] = 'Nominal cash tidak valid.';
                    }
                    if ($topupDate === null) {
                        $errors[] = 'Tanggal top up tidak valid.';
                    }
                    if ($topupTransferAmount < 0) {
                        $errors[] = 'Nominal transfer tidak valid.';
                    }

                    if (!$errors) {
                        db()->begin_transaction();
                        try {
                            $stmtT = db()->prepare("SELECT motor_id, transaction_date, created_at, rent_days, daily_rate, total_amount, installment_amount, notes, rent_end_at,
                                                           COALESCE(rental_status, 'active') AS rental_status
                                                    FROM transactions WHERE id = ? FOR UPDATE");
                            $stmtT->bind_param('i', $txId);
                            $stmtT->execute();
                            $tx = $stmtT->get_result()->fetch_assoc();
                            if (!$tx) {
                                throw new \RuntimeException('Not found');
                            }
                            if ((string)($tx['rental_status'] ?? 'active') !== 'active') {
                                throw new \RuntimeException('Inactive');
                            }

                            $motorId = (int)($tx['motor_id'] ?? 0);
                            if ($motorId <= 0) {
                                throw new \RuntimeException('Invalid motor');
                            }

                            $currentRentDays = (int)($tx['rent_days'] ?? 0);
                            $currentDailyRate = (float)($tx['daily_rate'] ?? 0);
                            $currentTotal = (float)($tx['total_amount'] ?? 0);
                            $currentInstallment = (float)($tx['installment_amount'] ?? 0);
                            $newRentDays = $currentRentDays + $addDays;
                            $oldNotes = (string)($tx['notes'] ?? '');
                            $topupTotal = max(0.0, (float)$topupTotalExplicit);
                            $isFreeTopup = $topupTotal <= 0.00001;
                            $newTotal = $currentTotal + $topupTotal;
                            $newDailyRate = $currentDailyRate;
                            if (!$isFreeTopup && $topupDailyRate > 0.00001) {
                                $newDailyRate = $topupDailyRate;
                            }
                            if ($isFreeTopup) {
                                $append = ($oldNotes !== '' ? ' | ' : '') . 'topup +' . $addDays . ' hari (diskon) ' . $topupDate;
                            } else {
                                if ($topupMode === 'paket') {
                                    $label = $pkgLabel !== '' ? $pkgLabel : ('(Rp ' . number_format($topupTotal, 0, ',', '.') . ')');
                                    $append = ($oldNotes !== '' ? ' | ' : '') . 'topup +' . $addDays . ' hari paket ' . $label . ' ' . $topupDate;
                                } elseif ($topupPackageId > 0 && $pkgLabel !== '') {
                                    $append = ($oldNotes !== '' ? ' | ' : '') . 'topup +' . $addDays . ' hari ' . $pkgLabel . ' ' . $topupDate;
                                } else {
                                    $append = ($oldNotes !== '' ? ' | ' : '') . 'topup +' . $addDays . ' hari @Rp ' . number_format($topupDailyRate, 0, ',', '.') . ' (Rp ' . number_format($topupTotal, 0, ',', '.') . ') ' . $topupDate;
                                }
                            }
                            $newNotes = $oldNotes . $append;

                            $paidCash = 0.0;
                            $paidTransfer = 0.0;
                            if (!$isFreeTopup && $topupTotal > 0.00001) {
                                $paidCash = min($topupTotal, max(0.0, $topupCashAmount));
                                $paidTransfer = min(max(0.0, $topupTotal - $paidCash), max(0.0, $topupTransferAmount));
                            }
                            $paidAmount = $paidCash + $paidTransfer;
                            if ($paidAmount > ($topupTotal + 0.00001)) {
                                throw new \RuntimeException('Paid exceeds total');
                            }
                            $newInstallment = $currentInstallment;
                            if (!$isFreeTopup && $paidAmount > 0.00001) {
                                $newInstallment = $currentInstallment + $paidAmount;
                                if ($newInstallment > $newTotal) {
                                    $newInstallment = $newTotal;
                                }
                            }

                            $startDt = null;
                            $txDate = (string)($tx['transaction_date'] ?? '');
                            $createdAtRaw = (string)($tx['created_at'] ?? '');
                            $timeStr = '00:00:00';
                            if ($createdAtRaw !== '') {
                                $dtCreated = \DateTime::createFromFormat('Y-m-d H:i:s', $createdAtRaw)
                                    ?: (\DateTime::createFromFormat('Y-m-d H:i', $createdAtRaw) ?: null);
                                if ($dtCreated) {
                                    $timeStr = $dtCreated->format('H:i:s');
                                }
                            }
                            if ($txDate !== '') {
                                $startDt = \DateTime::createFromFormat('Y-m-d H:i:s', $txDate . ' ' . $timeStr)
                                    ?: (\DateTime::createFromFormat('Y-m-d H:i', $txDate . ' ' . substr($timeStr, 0, 5)) ?: null);
                            }

                            $endDt = null;
                            if ($startDt) {
                                $endDt = (clone $startDt)->modify('+' . $newRentDays . ' day');
                            } else {
                                $baseEndDt = null;
                                if (!empty($tx['rent_end_at'])) {
                                    $baseEndDt = \DateTime::createFromFormat('Y-m-d H:i:s', (string)$tx['rent_end_at']) ?: null;
                                }
                                if (!$baseEndDt) {
                                    $baseEndDt = new \DateTime();
                                }
                                $endDt = (clone $baseEndDt)->modify('+' . $addDays . ' day');
                            }

                            $endAt = $endDt->format('Y-m-d H:i:s');
                            $stmtU = db()->prepare("UPDATE transactions
                                                    SET rent_days = ?, daily_rate = ?, total_amount = ?, installment_amount = ?, notes = ?, rental_status = 'active', rent_end_at = ?
                                                    WHERE id = ?");
                            $stmtU->bind_param('idddssi', $newRentDays, $newDailyRate, $newTotal, $newInstallment, $newNotes, $endAt, $txId);
                            $stmtU->execute();

                            $stmtM = db()->prepare("UPDATE motors SET status = 'rented' WHERE id = ?");
                            $stmtM->bind_param('i', $motorId);
                            $stmtM->execute();

                            if ($paidCash > 0.00001 || $paidTransfer > 0.00001) {
                                $desc = 'Top up sewa transaksi #' . $txId . ' +' . $addDays . ' hari';
                                $refTable = 'transactions';
                                $stmtC = db()->prepare("INSERT INTO cashflow (flow_date, flow_type, category, amount, payment_method, description, ref_table, ref_id)
                                                        VALUES (?, 'income', 'rental', ?, ?, ?, ?, ?)");
                                if ($paidCash > 0.00001) {
                                    $method = 'cash';
                                    $stmtC->bind_param('sdsssi', $topupDate, $paidCash, $method, $desc, $refTable, $txId);
                                    $stmtC->execute();
                                }
                                if ($paidTransfer > 0.00001) {
                                    $method = 'transfer';
                                    $stmtC->bind_param('sdsssi', $topupDate, $paidTransfer, $method, $desc, $refTable, $txId);
                                    $stmtC->execute();
                                }
                            }

                            db()->commit();
                            $q = [];
                            parse_str((string)($_SERVER['QUERY_STRING'] ?? ''), $q);
                            $q['focus_tx'] = $txId;
                            header('Location: /pegi/admin/dashboard.php?' . http_build_query($q));
                            exit;
                        } catch (\Throwable $e) {
                            db()->rollback();
                            if ($e instanceof \RuntimeException && $e->getMessage() === 'Inactive') {
                                $errors[] = 'Status transaksi Non-aktif. Ubah ke Aktif dulu untuk melakukan top up.';
                            } elseif ($e instanceof \RuntimeException && $e->getMessage() === 'Paid exceeds total') {
                                $errors[] = 'Total bayar melebihi total top up.';
                            } else {
                                $errors[] = 'Gagal top up durasi sewa.';
                            }
                        }
                    }
                } elseif ($action === 'update_rental_status') {
                    $txId = (int)($_POST['tx_id'] ?? 0);
                    $rentalStatus = (string)($_POST['rental_status'] ?? '');
                    if ($txId <= 0) {
                        $errors[] = 'Transaksi tidak valid.';
                    }
                    if (!in_array($rentalStatus, ['active', 'inactive'], true)) {
                        $errors[] = 'Status tidak valid.';
                    }
                    if (!$errors) {
                        db()->begin_transaction();
                        try {
                            $stmtTx = db()->prepare("SELECT id, motor_id, COALESCE(rental_status, 'active') AS rental_status
                                                     FROM transactions WHERE id = ? FOR UPDATE");
                            $stmtTx->bind_param('i', $txId);
                            $stmtTx->execute();
                            $txRow = $stmtTx->get_result()->fetch_assoc();
                            if (!$txRow) {
                                throw new \RuntimeException('Not found');
                            }

                            $motorId = (int)($txRow['motor_id'] ?? 0);
                            if ($motorId <= 0) {
                                throw new \RuntimeException('Invalid motor');
                            }

                            $currentStatus = (string)($txRow['rental_status'] ?? 'active');
                            if ($rentalStatus === 'inactive') {
                                $stmtU = db()->prepare("UPDATE transactions
                                                        SET rental_status = 'inactive', rent_end_at = NOW()
                                                        WHERE id = ?");
                                $stmtU->bind_param('i', $txId);
                            } elseif ($currentStatus === 'inactive') {
                                $stmtTx2 = db()->prepare("SELECT customer_name, customer_phone, customer_address, customer_nik, ktp_photo_path, customer_flag, motor_id,
                                                                 total_amount, COALESCE(installment_amount, 0) AS installment_amount
                                                          FROM transactions
                                                          WHERE id = ?
                                                          FOR UPDATE");
                                $stmtTx2->bind_param('i', $txId);
                                $stmtTx2->execute();
                                $oldTx = $stmtTx2->get_result()->fetch_assoc();
                                if (!$oldTx) {
                                    throw new \RuntimeException('Not found');
                                }

                                $motorId2 = (int)($oldTx['motor_id'] ?? 0);
                                if ($motorId2 <= 0) {
                                    throw new \RuntimeException('Invalid motor');
                                }
                                $stmtMotor = db()->prepare("SELECT status, daily_rate FROM motors WHERE id = ? FOR UPDATE");
                                $stmtMotor->bind_param('i', $motorId2);
                                $stmtMotor->execute();
                                $motorRow = $stmtMotor->get_result()->fetch_assoc();
                                if (!$motorRow || (string)($motorRow['status'] ?? '') !== 'available') {
                                    throw new \RuntimeException('Motor not available');
                                }

                                $today = date('Y-m-d');
                                $user = current_user();
                                $employeeId = (int)($user['id'] ?? 0);
                                $customerName = (string)($oldTx['customer_name'] ?? '');
                                $customerPhone = (string)($oldTx['customer_phone'] ?? '');
                                $customerAddress = (string)($oldTx['customer_address'] ?? '');
                                $customerNik = (string)($oldTx['customer_nik'] ?? '');
                                $ktpPhotoPath = (string)($oldTx['ktp_photo_path'] ?? '');
                                $customerFlag = (string)($oldTx['customer_flag'] ?? '');

                                $addrParam = $customerAddress !== '' ? $customerAddress : null;
                                $nikParam = $customerNik !== '' ? $customerNik : null;
                                $ktpParam = $ktpPhotoPath !== '' ? $ktpPhotoPath : null;
                                $flagParam = $customerFlag !== '' ? $customerFlag : null;
                                $oldTotal = (float)($oldTx['total_amount'] ?? 0);
                                $oldInstallment = (float)($oldTx['installment_amount'] ?? 0);
                                $oldOutstanding = max(0.0, $oldTotal - $oldInstallment);
                                $notes = $oldOutstanding > 0.00001 ? ('Bawa tunggakan: Rp ' . number_format($oldOutstanding, 0, ',', '.')) : '';
                                $rentDays = 0;
                                $dailyRate = (float)($motorRow['daily_rate'] ?? 0);
                                $totalAmount = $oldOutstanding;
                                $installmentAmount = 0.0;
                                $statusActive = 'active';

                                $stmtIns = db()->prepare("INSERT INTO transactions
                                    (transaction_date, motor_id, employee_id, customer_name, customer_phone, customer_address, customer_nik, ktp_photo_path, rent_days, daily_rate, total_amount, installment_amount, notes, customer_flag, rental_status, rent_end_at)
                                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                                $stmtIns->bind_param('siisssssidddsss', $today, $motorId2, $employeeId, $customerName, $customerPhone, $addrParam, $nikParam, $ktpParam, $rentDays, $dailyRate, $totalAmount, $installmentAmount, $notes, $flagParam, $statusActive);
                                $stmtIns->execute();
                                $newTxId = (int)db()->insert_id;

                                $stmtClose = db()->prepare("UPDATE transactions
                                                            SET installment_amount = total_amount
                                                            WHERE id = ?");
                                $stmtClose->bind_param('i', $txId);
                                $stmtClose->execute();

                                $stmtM = db()->prepare("UPDATE motors SET status = 'rented' WHERE id = ? AND status = 'available'");
                                $stmtM->bind_param('i', $motorId2);
                                $stmtM->execute();
                                if ($stmtM->affected_rows < 1) {
                                    throw new \RuntimeException('Motor not available');
                                }
                            } else {
                                $stmtU = db()->prepare("UPDATE transactions SET rental_status = 'active' WHERE id = ?");
                                $stmtU->bind_param('i', $txId);
                            }
                            if (isset($stmtU)) {
                                $stmtU->execute();
                            }

                            if ($rentalStatus === 'inactive') {
                                $stmtM = db()->prepare("UPDATE motors SET status = 'available' WHERE id = ?");
                                $stmtM->bind_param('i', $motorId);
                                $stmtM->execute();
                            } else {
                                $stmtM = db()->prepare("UPDATE motors SET status = 'rented' WHERE id = ? AND status = 'available'");
                                $stmtM->bind_param('i', $motorId);
                                $stmtM->execute();
                            }

                            db()->commit();
                            if ($rentalStatus === 'active') {
                                if (isset($newTxId) && $newTxId > 0) {
                                    header('Location: /pegi/admin/dashboard.php?focus_tx=' . $newTxId);
                                } else {
                                    header('Location: /pegi/admin/dashboard.php?focus_tx=' . $txId);
                                }
                            } else {
                                header('Location: /pegi/admin/dashboard.php' . ($_SERVER['QUERY_STRING'] ? ('?' . $_SERVER['QUERY_STRING']) : ''));
                            }
                            exit;
                        } catch (\Throwable $e) {
                            db()->rollback();
                            $errors[] = 'Gagal menyimpan status.';
                        }
                    }
                } elseif ($action === 'delete_transaction') {
                    $txId = (int)($_POST['tx_id'] ?? 0);
                    if ($txId <= 0) {
                        $errors[] = 'Transaksi tidak valid.';
                    }
                    if (!$errors) {
                        db()->begin_transaction();
                        try {
                            $stmtTx = db()->prepare('SELECT motor_id, rental_status FROM transactions WHERE id = ? FOR UPDATE');
                            $stmtTx->bind_param('i', $txId);
                            $stmtTx->execute();
                            $txRow = $stmtTx->get_result()->fetch_assoc();

                            if ($txRow) {
                                $motorId = (int)$txRow['motor_id'];
                                $rentalStatus = (string)$txRow['rental_status'];

                                $stmtCf = db()->prepare("DELETE FROM cashflow WHERE ref_table = 'transactions' AND ref_id = ?");
                                $stmtCf->bind_param('i', $txId);
                                $stmtCf->execute();

                                $stmtDel = db()->prepare('DELETE FROM transactions WHERE id = ?');
                                $stmtDel->bind_param('i', $txId);
                                $stmtDel->execute();

                                if ($rentalStatus === 'active') {
                                    $stmtM = db()->prepare("UPDATE motors SET status = 'available' WHERE id = ?");
                                    $stmtM->bind_param('i', $motorId);
                                    $stmtM->execute();
                                }
                            }

                            db()->commit();
                            header('Location: /pegi/admin/dashboard.php' . ($_SERVER['QUERY_STRING'] ? ('?' . $_SERVER['QUERY_STRING']) : ''));
                            exit;
                        } catch (\Throwable $e) {
                            db()->rollback();
                            $errors[] = 'Gagal menghapus transaksi.';
                        }
                    }
                } elseif ($action === 'change_motor_unit') {
                    $txId = (int)($_POST['tx_id'] ?? 0);
                    $newMotorId = (int)($_POST['new_motor_id'] ?? 0);
                    if ($txId <= 0) {
                        $errors[] = 'Transaksi tidak valid.';
                    }
                    if ($newMotorId <= 0) {
                        $errors[] = 'Motor tujuan tidak valid.';
                    }
                    if (!$errors) {
                        db()->begin_transaction();
                        try {
                            $stmtTx = db()->prepare("SELECT id, motor_id, notes, COALESCE(rental_status, 'active') AS rental_status
                                                     FROM transactions
                                                     WHERE id = ?
                                                     FOR UPDATE");
                            $stmtTx->bind_param('i', $txId);
                            $stmtTx->execute();
                            $txRow = $stmtTx->get_result()->fetch_assoc();
                            if (!$txRow) {
                                throw new \RuntimeException('Not found');
                            }
                            if ((string)($txRow['rental_status'] ?? 'active') !== 'active') {
                                throw new \RuntimeException('Inactive');
                            }

                            $oldMotorId = (int)($txRow['motor_id'] ?? 0);
                            if ($oldMotorId <= 0) {
                                throw new \RuntimeException('Invalid motor');
                            }
                            if ($newMotorId === $oldMotorId) {
                                db()->commit();
                                header('Location: /pegi/admin/dashboard.php' . ($_SERVER['QUERY_STRING'] ? ('?' . $_SERVER['QUERY_STRING']) : ''));
                                exit;
                            }

                            $stmtOld = db()->prepare("SELECT plate_number, model FROM motors WHERE id = ? FOR UPDATE");
                            $stmtOld->bind_param('i', $oldMotorId);
                            $stmtOld->execute();
                            $oldM = $stmtOld->get_result()->fetch_assoc();
                            if (!$oldM) {
                                throw new \RuntimeException('Old motor not found');
                            }

                            $stmtNew = db()->prepare("SELECT status, plate_number, model, daily_rate FROM motors WHERE id = ? FOR UPDATE");
                            $stmtNew->bind_param('i', $newMotorId);
                            $stmtNew->execute();
                            $newM = $stmtNew->get_result()->fetch_assoc();
                            if (!$newM) {
                                throw new \RuntimeException('New motor not found');
                            }
                            if ((string)($newM['status'] ?? '') !== 'available') {
                                throw new \RuntimeException('Motor not available');
                            }

                            $oldPlate = (string)($oldM['plate_number'] ?? '');
                            $oldModel = (string)($oldM['model'] ?? '');
                            $newPlate = (string)($newM['plate_number'] ?? '');
                            $newModel = (string)($newM['model'] ?? '');

                            $oldNotes = (string)($txRow['notes'] ?? '');
                            $tag = 'GANTI UNIT: ' . $oldPlate . ' - ' . $oldModel . ' -> ' . $newPlate . ' - ' . $newModel . ' ' . date('Y-m-d H:i');
                            $newNotes = $oldNotes . ($oldNotes !== '' ? ' | ' : '') . $tag;

                            $stmtUpdTx = db()->prepare("UPDATE transactions SET motor_id = ?, notes = ? WHERE id = ?");
                            $stmtUpdTx->bind_param('isi', $newMotorId, $newNotes, $txId);
                            $stmtUpdTx->execute();

                            $stmtOldUp = db()->prepare("UPDATE motors SET status = 'available' WHERE id = ?");
                            $stmtOldUp->bind_param('i', $oldMotorId);
                            $stmtOldUp->execute();

                            $stmtNewUp = db()->prepare("UPDATE motors SET status = 'rented' WHERE id = ? AND status = 'available'");
                            $stmtNewUp->bind_param('i', $newMotorId);
                            $stmtNewUp->execute();
                            if ($stmtNewUp->affected_rows < 1) {
                                throw new \RuntimeException('Motor not available');
                            }

                            db()->commit();
                            header('Location: /pegi/admin/dashboard.php' . ($_SERVER['QUERY_STRING'] ? ('?' . $_SERVER['QUERY_STRING']) : ''));
                            exit;
                        } catch (\Throwable $e) {
                            db()->rollback();
                            if ($e instanceof \RuntimeException && $e->getMessage() === 'Inactive') {
                                $errors[] = 'Status transaksi Non-aktif. Ubah ke Aktif dulu untuk ganti unit.';
                            } else {
                                $errors[] = 'Gagal mengganti unit motor.';
                            }
                        }
                    }
                } elseif ($action === 'assign_motor_activate') {
                    $txId = (int)($_POST['tx_id'] ?? 0);
                    $newMotorId = (int)($_POST['new_motor_id'] ?? 0);
                    if ($txId <= 0) {
                        $errors[] = 'Transaksi tidak valid.';
                    }
                    if ($newMotorId <= 0) {
                        $errors[] = 'Motor tujuan tidak valid.';
                    }
                    if (!$errors) {
                        db()->begin_transaction();
                        try {
                            $stmtTx = db()->prepare("SELECT id, motor_id, COALESCE(rental_status, 'active') AS rental_status,
                                                            customer_name, customer_phone, customer_address, customer_nik, ktp_photo_path, customer_flag,
                                                            total_amount, COALESCE(installment_amount, 0) AS installment_amount
                                                     FROM transactions
                                                     WHERE id = ?
                                                     FOR UPDATE");
                            $stmtTx->bind_param('i', $txId);
                            $stmtTx->execute();
                            $txRow = $stmtTx->get_result()->fetch_assoc();
                            if (!$txRow) {
                                throw new \RuntimeException('Not found');
                            }
                            if ((string)($txRow['rental_status'] ?? 'active') !== 'inactive') {
                                throw new \RuntimeException('Not inactive');
                            }

                            $stmtNew = db()->prepare("SELECT status, plate_number, model FROM motors WHERE id = ? FOR UPDATE");
                            $stmtNew->bind_param('i', $newMotorId);
                            $stmtNew->execute();
                            $newM = $stmtNew->get_result()->fetch_assoc();
                            if (!$newM) {
                                throw new \RuntimeException('New motor not found');
                            }
                            if ((string)($newM['status'] ?? '') !== 'available') {
                                throw new \RuntimeException('Motor not available');
                            }

                            $today = date('Y-m-d');
                            $user = current_user();
                            $employeeId = (int)($user['id'] ?? 0);
                            $customerName = (string)($txRow['customer_name'] ?? '');
                            $customerPhone = (string)($txRow['customer_phone'] ?? '');
                            $customerAddress = (string)($txRow['customer_address'] ?? '');
                            $customerNik = (string)($txRow['customer_nik'] ?? '');
                            $ktpPhotoPath = (string)($txRow['ktp_photo_path'] ?? '');
                            $customerFlag = (string)($txRow['customer_flag'] ?? '');

                            $addrParam = $customerAddress !== '' ? $customerAddress : null;
                            $nikParam = $customerNik !== '' ? $customerNik : null;
                            $ktpParam = $ktpPhotoPath !== '' ? $ktpPhotoPath : null;
                            $flagParam = $customerFlag !== '' ? $customerFlag : null;
                            $oldTotal = (float)($txRow['total_amount'] ?? 0);
                            $oldInstallment = (float)($txRow['installment_amount'] ?? 0);
                            $oldOutstanding = max(0.0, $oldTotal - $oldInstallment);
                            $notes = $oldOutstanding > 0.00001 ? ('Bawa tunggakan: Rp ' . number_format($oldOutstanding, 0, ',', '.')) : '';
                            $rentDays = 0;
                            $dailyRate = 0.0;
                            $totalAmount = $oldOutstanding;
                            $installmentAmount = 0.0;
                            $statusActive = 'active';

                            $stmtIns = db()->prepare("INSERT INTO transactions
                                (transaction_date, motor_id, employee_id, customer_name, customer_phone, customer_address, customer_nik, ktp_photo_path, rent_days, daily_rate, total_amount, installment_amount, notes, customer_flag, rental_status, rent_end_at)
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                            $stmtIns->bind_param('siisssssidddsss', $today, $newMotorId, $employeeId, $customerName, $customerPhone, $addrParam, $nikParam, $ktpParam, $rentDays, $dailyRate, $totalAmount, $installmentAmount, $notes, $flagParam, $statusActive);
                            $stmtIns->execute();
                            $newTxId = (int)db()->insert_id;

                            $stmtClose = db()->prepare("UPDATE transactions
                                                        SET installment_amount = total_amount
                                                        WHERE id = ?");
                            $stmtClose->bind_param('i', $txId);
                            $stmtClose->execute();

                            $stmtNewUp = db()->prepare("UPDATE motors SET status = 'rented' WHERE id = ? AND status = 'available'");
                            $stmtNewUp->bind_param('i', $newMotorId);
                            $stmtNewUp->execute();
                            if ($stmtNewUp->affected_rows < 1) {
                                throw new \RuntimeException('Motor not available');
                            }

                            db()->commit();
                            header('Location: /pegi/admin/dashboard.php?focus_tx=' . $newTxId);
                            exit;
                        } catch (\Throwable $e) {
                            db()->rollback();
                            $errors[] = 'Gagal memilih unit untuk transaksi Non-aktif.';
                        }
                    }
                }
            }
        }

        $start = trim((string)($_GET['start'] ?? ''));
        $end = trim((string)($_GET['end'] ?? ''));
        $statusFilter = trim((string)($_GET['status'] ?? ''));
        $debtFilter = trim((string)($_GET['debt'] ?? ''));
        $limitRaw = trim((string)($_GET['limit'] ?? ''));
        $qCustomer = trim((string)($_GET['q_customer'] ?? ''));
        $qNik = preg_replace('/\D+/', '', (string)($_GET['q_nik'] ?? '')) ?? '';

        $hasDateFilter = ($start !== '' || $end !== '');
        $todayYmd = date('Y-m-d');

        $activityRows = [];
        $stmtAct = db()->prepare("SELECT a.customer_name, a.customer_nik, o.outstanding_total
                                  FROM (
                                      SELECT LOWER(TRIM(customer_name)) AS name_key,
                                             COALESCE(NULLIF(TRIM(customer_nik), ''), '') AS nik_key,
                                             MIN(customer_name) AS customer_name,
                                             COALESCE(NULLIF(TRIM(customer_nik), ''), '') AS customer_nik
                                      FROM transactions
                                      WHERE COALESCE(rental_status, 'active') = 'active'
                                        AND TRIM(customer_name) <> ''
                                      GROUP BY LOWER(TRIM(customer_name)), COALESCE(NULLIF(TRIM(customer_nik), ''), '')
                                  ) a
                                  JOIN (
                                      SELECT LOWER(TRIM(customer_name)) AS name_key,
                                             COALESCE(NULLIF(TRIM(customer_nik), ''), '') AS nik_key,
                                             SUM(GREATEST(total_amount - COALESCE(installment_amount, 0), 0)) AS outstanding_total
                                      FROM transactions
                                      WHERE TRIM(customer_name) <> ''
                                      GROUP BY LOWER(TRIM(customer_name)), COALESCE(NULLIF(TRIM(customer_nik), ''), '')
                                      HAVING SUM(GREATEST(total_amount - COALESCE(installment_amount, 0), 0)) > 0.00001
                                  ) o ON o.name_key = a.name_key AND o.nik_key = a.nik_key
                                  LEFT JOIN (
                                      SELECT LOWER(TRIM(t.customer_name)) AS name_key,
                                             COALESCE(NULLIF(TRIM(t.customer_nik), ''), '') AS nik_key,
                                             SUM(c.amount) AS paid_today
                                      FROM cashflow c
                                      JOIN transactions t ON t.id = c.ref_id
                                      WHERE c.flow_type = 'income'
                                        AND c.category = 'rental'
                                        AND c.ref_table = 'transactions'
                                        AND c.flow_date = ?
                                      GROUP BY LOWER(TRIM(t.customer_name)), COALESCE(NULLIF(TRIM(t.customer_nik), ''), '')
                                  ) p ON p.name_key = a.name_key AND p.nik_key = a.nik_key
                                  WHERE COALESCE(p.paid_today, 0) <= 0.00001
                                  ORDER BY o.outstanding_total DESC, a.customer_name ASC
                                  LIMIT 200");
        $stmtAct->bind_param('s', $todayYmd);
        $stmtAct->execute();
        $rowsAct = $stmtAct->get_result()->fetch_all(MYSQLI_ASSOC);
        foreach ($rowsAct as $r) {
            $activityRows[] = [
                'flow_date' => $todayYmd,
                'customer_name' => (string)($r['customer_name'] ?? ''),
                'customer_nik' => (string)($r['customer_nik'] ?? ''),
                'amount' => (float)($r['outstanding_total'] ?? 0),
            ];
        }

        $startDate = parse_id_date($start);
        $endDate = parse_id_date($end);
        if ($hasDateFilter) {
            if ($startDate !== null && $endDate === null) {
                $endDate = $startDate;
            } elseif ($startDate === null && $endDate !== null) {
                $startDate = $endDate;
            }
        } else {
            $startDate = null;
            $endDate = null;
        }

        $summaryStartDate = $hasDateFilter && $startDate !== null ? $startDate : $todayYmd;
        $summaryEndDate = $hasDateFilter && $endDate !== null ? $endDate : $todayYmd;
        if ($summaryStartDate > $summaryEndDate) {
            [$summaryStartDate, $summaryEndDate] = [$summaryEndDate, $summaryStartDate];
        }

        $allowedStatus = ['', 'active', 'inactive'];
        if (!in_array($statusFilter, $allowedStatus, true)) {
            $statusFilter = '';
        }
        $allowedDebt = ['', 'lunas', 'tunggakan'];
        if (!in_array($debtFilter, $allowedDebt, true)) {
            $debtFilter = '';
        }
        $limit = 10;
        if ($limitRaw === 'all') {
            $limit = null;
        } elseif ($limitRaw !== '' && ctype_digit($limitRaw)) {
            $lim = (int)$limitRaw;
            if (in_array($lim, [10, 50, 200], true)) {
                $limit = $lim;
            }
        }

        $where = '1=1';
        $types = '';
        $params = [];
        if ($startDate) {
            $where .= ' AND t.transaction_date >= ?';
            $types .= 's';
            $params[] = $startDate;
        }
        if ($endDate) {
            $where .= ' AND t.transaction_date <= ?';
            $types .= 's';
            $params[] = $endDate;
        }
        if ($statusFilter !== '') {
            $where .= ' AND COALESCE(t.rental_status, \'active\') = ?';
            $types .= 's';
            $params[] = $statusFilter;
        }
        if ($statusFilter === 'inactive') {
            $where .= " AND NOT EXISTS (
                            SELECT 1
                            FROM transactions t2
                            WHERE COALESCE(t2.rental_status, 'active') = 'active'
                              AND (
                                    (t.customer_nik IS NOT NULL AND TRIM(t.customer_nik) <> '' AND t2.customer_nik = t.customer_nik)
                                    OR
                                    ((t.customer_nik IS NULL OR TRIM(t.customer_nik) = '') AND LOWER(TRIM(t2.customer_name)) = LOWER(TRIM(t.customer_name)) AND (t2.customer_nik IS NULL OR TRIM(t2.customer_nik) = ''))
                                  )
                        )";
        }
        if ($qCustomer !== '') {
            $where .= ' AND t.customer_name LIKE ?';
            $types .= 's';
            $params[] = '%' . $qCustomer . '%';
        }
        if ($qNik !== '') {
            $where .= ' AND t.customer_nik LIKE ?';
            $types .= 's';
            $params[] = '%' . $qNik . '%';
        }
        if ($debtFilter === 'tunggakan') {
            $where .= ' AND (t.total_amount - COALESCE(t.installment_amount, 0)) > 0.00001';
        } elseif ($debtFilter === 'lunas') {
            $where .= ' AND (t.total_amount - COALESCE(t.installment_amount, 0)) <= 0.00001';
        }

        $summary = [];
        $sqlTxCountAll = "SELECT COUNT(*) AS tx_count FROM transactions";
        $stmtAll = db()->prepare($sqlTxCountAll);
        $stmtAll->execute();
        $summaryAll = $stmtAll->get_result()->fetch_assoc() ?: ['tx_count' => 0];
        $summary['tx_count'] = (int)($summaryAll['tx_count'] ?? 0);

        $whereCf = "c.flow_type = ? AND c.category = ? AND c.ref_table = 'transactions'";
        $typesCf = 'ss';
        $paramsCf = ['income', 'rental'];
        $whereCf .= ' AND c.flow_date >= ?';
        $typesCf .= 's';
        $paramsCf[] = $summaryStartDate;
        $whereCf .= ' AND c.flow_date <= ?';
        $typesCf .= 's';
        $paramsCf[] = $summaryEndDate;
        if ($statusFilter !== '') {
            $whereCf .= ' AND COALESCE(t.rental_status, \'active\') = ?';
            $typesCf .= 's';
            $paramsCf[] = $statusFilter;
        }
        if ($qCustomer !== '') {
            $whereCf .= ' AND t.customer_name LIKE ?';
            $typesCf .= 's';
            $paramsCf[] = '%' . $qCustomer . '%';
        }
        if ($qNik !== '') {
            $whereCf .= ' AND t.customer_nik LIKE ?';
            $typesCf .= 's';
            $paramsCf[] = '%' . $qNik . '%';
        }
        if ($debtFilter === 'tunggakan') {
            $whereCf .= ' AND (t.total_amount - COALESCE(t.installment_amount, 0)) > 0.00001';
        } elseif ($debtFilter === 'lunas') {
            $whereCf .= ' AND (t.total_amount - COALESCE(t.installment_amount, 0)) <= 0.00001';
        }

        $sqlIncome = "SELECT
                            COALESCE(SUM(c.amount), 0) AS total_income,
                            COALESCE(SUM(CASE WHEN c.payment_method = 'cash' THEN c.amount ELSE 0 END), 0) AS total_income_cash,
                            COALESCE(SUM(CASE WHEN c.payment_method = 'transfer' THEN c.amount ELSE 0 END), 0) AS total_income_transfer
                      FROM cashflow c
                      JOIN transactions t ON t.id = c.ref_id
                      WHERE $whereCf";
        $stmtIncome = db()->prepare($sqlIncome);
        stmt_bind($stmtIncome, $typesCf, $paramsCf);
        $stmtIncome->execute();
        $incomeRow = $stmtIncome->get_result()->fetch_assoc() ?: ['total_income' => 0, 'total_income_cash' => 0, 'total_income_transfer' => 0];
        $summary['total_income'] = $incomeRow['total_income'] ?? 0;
        $summary['total_income_cash'] = $incomeRow['total_income_cash'] ?? 0;
        $summary['total_income_transfer'] = $incomeRow['total_income_transfer'] ?? 0;

        $whereExp = "flow_type = ? AND ref_table = 'maintenance_expenses'";
        $typesExp = 's';
        $paramsExp = ['expense'];
        $whereExp .= ' AND flow_date >= ?';
        $typesExp .= 's';
        $paramsExp[] = $summaryStartDate;
        $whereExp .= ' AND flow_date <= ?';
        $typesExp .= 's';
        $paramsExp[] = $summaryEndDate;
        $sqlExpense = "SELECT COALESCE(SUM(amount), 0) AS total_expense
                       FROM cashflow
                       WHERE $whereExp";
        $stmtExp = db()->prepare($sqlExpense);
        stmt_bind($stmtExp, $typesExp, $paramsExp);
        $stmtExp->execute();
        $expRow = $stmtExp->get_result()->fetch_assoc() ?: ['total_expense' => 0];
        $summary['total_expense'] = $expRow['total_expense'] ?? 0;

        $dayCount = 1;
        if ($summaryStartDate && $summaryEndDate) {
            $a = \DateTime::createFromFormat('Y-m-d', $summaryStartDate);
            $b = \DateTime::createFromFormat('Y-m-d', $summaryEndDate);
            if ($a && $b) {
                $diff = $a->diff($b);
                $days = (int)($diff->days ?? 0);
                $dayCount = max(1, $days + 1);
            }
        }
        $summary['income_per_day'] = (float)($summary['total_income'] ?? 0) / max(1, $dayCount);
        $summary['income_cash_per_day'] = (float)($summary['total_income_cash'] ?? 0) / max(1, $dayCount);
        $summary['income_transfer_per_day'] = (float)($summary['total_income_transfer'] ?? 0) / max(1, $dayCount);
        $summary['expense_per_day'] = (float)($summary['total_expense'] ?? 0) / max(1, $dayCount);
        $summary['profit_per_day'] = (float)($summary['income_per_day'] ?? 0) - (float)($summary['expense_per_day'] ?? 0);

        $sqlRecentSelect = "SELECT t.id, t.motor_id, t.transaction_date, t.customer_name, t.customer_phone, t.customer_nik, t.customer_address,
                                   t.customer_flag, t.rent_days, t.total_amount,
                                   COALESCE(t.installment_amount, 0) AS installment_amount,
                                   COALESCE(t.rental_status, 'active') AS rental_status,
                                   GREATEST(t.total_amount - COALESCE(t.installment_amount, 0), 0) AS outstanding_amount,
                                   TIMESTAMP(t.transaction_date, TIME(t.created_at)) AS start_at,
                                   CASE
                                     WHEN COALESCE(t.rental_status, 'active') = 'inactive' OR COALESCE(t.rent_days, 0) <= 0 THEN COALESCE(t.rent_end_at, NOW())
                                     ELSE DATE_ADD(TIMESTAMP(t.transaction_date, TIME(t.created_at)), INTERVAL GREATEST(COALESCE(t.rent_days, 0), 1) DAY)
                                   END AS end_at,
                                   CASE
                                     WHEN COALESCE(t.rental_status, 'active') = 'inactive' OR COALESCE(t.rent_days, 0) <= 0 THEN 0
                                     ELSE TIMESTAMPDIFF(SECOND, NOW(), DATE_ADD(TIMESTAMP(t.transaction_date, TIME(t.created_at)), INTERVAL GREATEST(COALESCE(t.rent_days, 0), 1) DAY))
                                   END AS seconds_left,
                                   CASE
                                     WHEN COALESCE(t.rental_status, 'active') = 'inactive' OR COALESCE(t.rent_days, 0) <= 0 THEN COALESCE(t.rent_end_at, NOW())
                                     ELSE DATE_ADD(TIMESTAMP(t.transaction_date, TIME(t.created_at)), INTERVAL GREATEST(COALESCE(t.rent_days, 0), 1) DAY)
                                   END AS rent_end_at,
                                   m.plate_number, m.model, m.color AS motor_color,
                                   u.name AS employee_name,
                                   (SELECT MAX(expense_date) FROM maintenance_expenses WHERE motor_id = t.motor_id) AS last_service_date
                            FROM transactions t
                            LEFT JOIN motors m ON m.id = t.motor_id
                            LEFT JOIN users u ON u.id = t.employee_id";

        $recent = [];
        if ($statusFilter === '') {
            $sqlActive = $sqlRecentSelect . "
                            WHERE $where
                              AND COALESCE(t.rental_status, 'active') = 'active'
                            ORDER BY t.transaction_date DESC, t.id DESC
                            " . ($limit === null ? '' : ('LIMIT ' . (int)$limit));
            $stmtA = db()->prepare($sqlActive);
            stmt_bind($stmtA, $types, $params);
            $stmtA->execute();
            $recentActive = $stmtA->get_result()->fetch_all(MYSQLI_ASSOC);

            $sqlInactive = $sqlRecentSelect . "
                            WHERE $where
                              AND COALESCE(t.rental_status, 'active') = 'inactive'
                            ORDER BY t.transaction_date DESC, t.id DESC";
            $stmtI = db()->prepare($sqlInactive);
            stmt_bind($stmtI, $types, $params);
            $stmtI->execute();
            $recentInactive = $stmtI->get_result()->fetch_all(MYSQLI_ASSOC);

            $recent = array_merge($recentActive, $recentInactive);
        } else {
            $sqlRecent = $sqlRecentSelect . "
                        WHERE $where
                        ORDER BY (CASE WHEN COALESCE(t.rental_status, 'active') = 'active' THEN 0 ELSE 1 END) ASC,
                                 t.transaction_date DESC, t.id DESC
                        " . ($limit === null ? '' : ('LIMIT ' . (int)$limit));
            $stmt2 = db()->prepare($sqlRecent);
            stmt_bind($stmt2, $types, $params);
            $stmt2->execute();
            $recent = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);
        }

        $focusTxId = (int)($_GET['focus_tx'] ?? 0);
        if ($focusTxId > 0 && $recent) {
            $foundIdx = null;
            foreach ($recent as $i => $r) {
                if ((int)($r['id'] ?? 0) === $focusTxId) {
                    $foundIdx = $i;
                    break;
                }
            }
            if ($foundIdx !== null && $foundIdx > 0) {
                $item = $recent[$foundIdx];
                array_splice($recent, $foundIdx, 1);
                array_unshift($recent, $item);
            }
        }

        if ($recent) {
            $merged = [];
            $byKey = [];

            $norm = static function ($v): string {
                return strtolower(trim((string)$v));
            };
            $digits = static function ($v): string {
                return preg_replace('/\D+/', '', (string)$v) ?? '';
            };
            $keyOf = static function (array $r) use ($norm, $digits): string {
                $name = $norm($r['customer_name'] ?? '');
                $nik = $digits($r['customer_nik'] ?? '');
                if ($nik === '') {
                    return 'tx:' . (int)($r['id'] ?? 0);
                }
                return $name . '|nik:' . $nik;
            };

            foreach ($recent as $row) {
                $k = $keyOf($row);
                if (!isset($byKey[$k])) {
                    $byKey[$k] = count($merged);
                    $row['_merged_count'] = 1;
                    $merged[] = $row;
                    continue;
                }

                $idx = (int)$byKey[$k];
                $merged[$idx]['_merged_count'] = (int)($merged[$idx]['_merged_count'] ?? 1) + 1;
                $keepCount = (int)($merged[$idx]['_merged_count'] ?? 1);

                $keepStatus = (string)($merged[$idx]['rental_status'] ?? 'active');
                $rowStatus = (string)($row['rental_status'] ?? 'active');

                $shouldReplace = false;
                if ($keepStatus !== 'active' && $rowStatus === 'active') {
                    $shouldReplace = true;
                } elseif ($keepStatus === $rowStatus) {
                    $shouldReplace = (int)($row['id'] ?? 0) > (int)($merged[$idx]['id'] ?? 0);
                }
                if ($focusTxId > 0 && (int)($row['id'] ?? 0) === $focusTxId) {
                    $shouldReplace = true;
                }

                if ($shouldReplace) {
                    $row['_merged_count'] = $keepCount;
                    $merged[$idx] = $row;
                } else {
                    $merged[$idx]['_merged_count'] = $keepCount;
                }
            }

            $recent = $merged;
        }

        $customerOutstandingByKey = [];
        if ($recent) {
            $normCust = static function ($v): string {
                return strtolower(trim((string)$v));
            };
            $digitsCust = static function ($v): string {
                return preg_replace('/\D+/', '', (string)$v) ?? '';
            };

            $keys = [];
            foreach ($recent as $r) {
                $nik = $digitsCust($r['customer_nik'] ?? '');
                if ($nik === '') {
                    continue;
                }
                $nameNorm = $normCust($r['customer_name'] ?? '');
                $k = $nameNorm . '|nik:' . $nik;
                $keys[$k] = ['name' => (string)($r['customer_name'] ?? ''), 'nik' => $nik];
            }

            if ($keys) {
                $stmtDebt = db()->prepare("SELECT
                                                COALESCE(SUM(GREATEST(total_amount - COALESCE(installment_amount, 0), 0)), 0) AS total_outstanding
                                           FROM transactions
                                           WHERE LOWER(TRIM(customer_name)) = LOWER(TRIM(?))
                                             AND customer_nik = ?");
                foreach ($keys as $k => $v) {
                    $nameParam = (string)($v['name'] ?? '');
                    $nikParam = (string)($v['nik'] ?? '');
                    $stmtDebt->bind_param('ss', $nameParam, $nikParam);
                    $stmtDebt->execute();
                    $row = $stmtDebt->get_result()->fetch_assoc() ?: ['total_outstanding' => 0];
                    $customerOutstandingByKey[$k] = (float)($row['total_outstanding'] ?? 0);
                }
            }
        }

        $sqlProfitDay = "SELECT flow_date,
                                 SUM(CASE WHEN flow_type = 'income' THEN amount ELSE 0 END) AS daily_income,
                                 SUM(CASE WHEN flow_type = 'expense' THEN amount ELSE 0 END) AS daily_expense
                          FROM cashflow
                          WHERE flow_date >= DATE_SUB(CURDATE(), INTERVAL 14 DAY)
                          GROUP BY flow_date
                          ORDER BY flow_date ASC";
        $profitDays = db()->query($sqlProfitDay)->fetch_all(MYSQLI_ASSOC);
        $chartLabels = [];
        $chartIncome = [];
        $chartExpense = [];
        foreach ($profitDays as $pd) {
            $chartLabels[] = fmt_id_date($pd['flow_date']);
            $chartIncome[] = (float)$pd['daily_income'];
            $chartExpense[] = (float)$pd['daily_expense'];
        }

        $allMotors = db()->query("SELECT id, plate_number, model FROM motors WHERE status = 'rented' ORDER BY plate_number ASC")->fetch_all(MYSQLI_ASSOC);
        $availableMotors = db()->query("SELECT id, plate_number, model FROM motors WHERE status = 'available' ORDER BY plate_number ASC")->fetch_all(MYSQLI_ASSOC);

        $view = trim((string)($_GET['view'] ?? ''));
        $rented = [];
        $serviceItems = [];
        $serviceLimit = 5;
        $serviceHasMore = false;
        $serviceHiddenCount = 0;
        if ($view === 'master_board') {
            $sqlMaster = "SELECT m.id AS motor_id, m.plate_number, m.model, m.status, m.daily_rate, m.color AS motor_color,
                                 t.id AS tx_id, t.transaction_date, t.rent_days, t.customer_name, t.customer_phone,
                                 TIME(t.created_at) AS start_time,
                                 t.rent_end_at,
                                 t.total_amount, COALESCE(t.installment_amount, 0) AS installment_amount,
                                 GREATEST(t.total_amount - COALESCE(t.installment_amount, 0), 0) AS outstanding_amount,
                                 DATE(CASE
                                   WHEN COALESCE(t.rental_status, 'active') = 'inactive' OR COALESCE(t.rent_days, 0) <= 0 THEN COALESCE(t.rent_end_at, NOW())
                                   ELSE DATE_ADD(TIMESTAMP(t.transaction_date, TIME(t.created_at)), INTERVAL GREATEST(COALESCE(t.rent_days, 0), 1) DAY)
                                 END) AS due_date,
                                 DATEDIFF(DATE(CASE
                                   WHEN COALESCE(t.rental_status, 'active') = 'inactive' OR COALESCE(t.rent_days, 0) <= 0 THEN COALESCE(t.rent_end_at, NOW())
                                   ELSE DATE_ADD(TIMESTAMP(t.transaction_date, TIME(t.created_at)), INTERVAL GREATEST(COALESCE(t.rent_days, 0), 1) DAY)
                                 END), CURDATE()) AS days_left
                          FROM motors m
                          LEFT JOIN transactions t ON t.id = (
                              SELECT t2.id
                              FROM transactions t2
                              WHERE t2.motor_id = m.id
                              ORDER BY t2.transaction_date DESC, t2.id DESC
                              LIMIT 1
                          )
                          WHERE m.status = 'rented'
                          ORDER BY days_left ASC, m.plate_number ASC";
            $rented = db()->query($sqlMaster)->fetch_all(MYSQLI_ASSOC);

            $sqlService = "SELECT m.id, m.plate_number, m.model, m.color AS motor_color,
                                  (SELECT MAX(me.expense_date)
                                   FROM maintenance_expenses me
                                   WHERE me.motor_id = m.id
                                     AND me.description NOT LIKE '[CUCI] %'
                                     AND me.description NOT LIKE '[OPERASIONAL] %') AS last_service_date
                           FROM motors m
                           ORDER BY m.plate_number ASC";
            $serviceRows = db()->query($sqlService)->fetch_all(MYSQLI_ASSOC);

            $serviceRed = [];
            $serviceWarn = [];
            $today = new \DateTime('today');
            foreach ($serviceRows as $sr) {
                $lastRaw = (string)($sr['last_service_date'] ?? '');
                $days = null;
                if ($lastRaw !== '') {
                    try {
                        $lastDt = new \DateTime($lastRaw);
                        $diff = $lastDt->diff($today);
                        $days = $diff->invert ? 0 : (int)$diff->days;
                    } catch (\Throwable $e) {
                        $days = null;
                    }
                }

                $motorId = (int)($sr['id'] ?? 0);
                if ($lastRaw === '' || $days === null) {
                    continue;
                }

                if ($days >= 30) {
                    $serviceRed[] = ['id' => $motorId, 'plate' => (string)$sr['plate_number'], 'model' => (string)$sr['model'], 'motor_color' => (string)($sr['motor_color'] ?? ''), 'last' => $lastRaw, 'days' => $days];
                } elseif ($days >= 23) {
                    $serviceWarn[] = ['id' => $motorId, 'plate' => (string)$sr['plate_number'], 'model' => (string)$sr['model'], 'motor_color' => (string)($sr['motor_color'] ?? ''), 'last' => $lastRaw, 'days' => $days];
                }
            }

            foreach ($serviceRed as $it) {
                $it['sev'] = 'danger';
                $serviceItems[] = $it;
            }
            foreach ($serviceWarn as $it) {
                $it['sev'] = 'warn';
                $serviceItems[] = $it;
            }
            $serviceLimit = 5;
            $serviceHasMore = count($serviceItems) > $serviceLimit;
            $serviceHiddenCount = max(0, count($serviceItems) - $serviceLimit);
        }

        $rentalPackages = db()->query("SELECT id, days, default_total, is_active
                                       FROM rental_packages
                                       ORDER BY days ASC")->fetch_all(MYSQLI_ASSOC);

        $basePath = $this->basePath;
        require $this->basePath . '/app/Views/admin/dashboard.php';
    }
}
}

namespace {
    function parse_id_date(string $input): ?string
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

    function fmt_id_date(?string $ymd): string
    {
        $s = trim((string)$ymd);
        if ($s === '') {
            return '';
        }
        $dt = DateTime::createFromFormat('Y-m-d', $s);
        if (!$dt) {
            return $s;
        }
        return $dt->format('d/m/Y');
    }

    function fmt_id_datetime(?string $dtStr): string
    {
        $s = trim((string)$dtStr);
        if ($s === '') {
            return '';
        }
        $dt = DateTime::createFromFormat('Y-m-d H:i:s', $s) ?: DateTime::createFromFormat('Y-m-d H:i', $s);
        if (!$dt) {
            return $s;
        }
        return $dt->format('d/m/Y H:i');
    }

    function color_to_css(?string $color): ?string
    {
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
    }

    function css_to_bg_style(?string $css): string
    {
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
}
