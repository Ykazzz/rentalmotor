<?php
declare(strict_types=1);

namespace App\Controllers\User;

require_once __DIR__ . '/../../Repositories/RentalsRepository.php';

use App\Repositories\RentalsRepository;

final class RentalsController
{
    private string $basePath;
    private RentalsRepository $repo;

    public function __construct(string $basePath)
    {
        $this->basePath = rtrim($basePath, '/\\');
        $this->repo = new RentalsRepository();
    }

    public function handle(): void
    {
        require_once $this->basePath . '/config/db.php';
        require_once $this->basePath . '/lib/auth.php';
        require_once $this->basePath . '/lib/csrf.php';

        require_role('employee');
        db_ensure_transactions_rent_end_schema();
        db_sync_transactions_rent_days_from_rent_end_at();
        db_ensure_cashflow_schema();
        db_ensure_rental_packages_schema();
        db_ensure_motors_color_schema();
        db_sync_motor_status_from_transactions();

        $filter = trim((string)($_GET['filter'] ?? ''));
        if (!in_array($filter, ['', 'overdue', 'today', 'soon'], true)) {
            $filter = '';
        }

        $errors = [];
        $success = '';
        $focusTxId = 0;
        $focusMove = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_validate($_POST['csrf_token'] ?? null)) {
                $errors[] = 'Permintaan tidak valid.';
            } else {
                $action = (string)($_POST['action'] ?? '');

                if ($action === 'update_rental_status') {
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
                            $currentStatus = (string)($txRow['rental_status'] ?? 'active');
                            if ($rentalStatus === 'inactive') {
                                if ($motorId <= 0) {
                                    throw new \RuntimeException('Invalid motor');
                                }
                                $stmtU = db()->prepare("UPDATE transactions
                                                        SET rental_status = 'inactive', rent_end_at = NOW()
                                                        WHERE id = ?");
                                $stmtU->bind_param('i', $txId);
                            } elseif ($currentStatus === 'inactive') {
                                $newMotorId = (int)($_POST['new_motor_id'] ?? 0);
                                if ($newMotorId <= 0) {
                                    throw new \RuntimeException('Pick motor');
                                }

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

                                $stmtMotor = db()->prepare("SELECT status, daily_rate FROM motors WHERE id = ? FOR UPDATE");
                                $stmtMotor->bind_param('i', $newMotorId);
                                $stmtMotor->execute();
                                $motorRow = $stmtMotor->get_result()->fetch_assoc();
                                if (!$motorRow || (string)($motorRow['status'] ?? '') !== 'available') {
                                    throw new \RuntimeException('Motor not available');
                                }

                                $today = date('Y-m-d');
                                $employeeId = (int)(current_user()['id'] ?? 0);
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
                                $stmtIns->bind_param('siisssssidddsss', $today, $newMotorId, $employeeId, $customerName, $customerPhone, $addrParam, $nikParam, $ktpParam, $rentDays, $dailyRate, $totalAmount, $installmentAmount, $notes, $flagParam, $statusActive);
                                $stmtIns->execute();
                                $newTxId = (int)db()->insert_id;

                                $stmtClose = db()->prepare("UPDATE transactions
                                                            SET installment_amount = total_amount
                                                            WHERE id = ?");
                                $stmtClose->bind_param('i', $txId);
                                $stmtClose->execute();

                                $stmtM = db()->prepare("UPDATE motors SET status = 'rented' WHERE id = ? AND status = 'available'");
                                $stmtM->bind_param('i', $newMotorId);
                                $stmtM->execute();
                                if ($stmtM->affected_rows < 1) {
                                    throw new \RuntimeException('Motor not available');
                                }

                                $motorId = $newMotorId;
                            } else {
                                if ($motorId <= 0) {
                                    throw new \RuntimeException('Invalid motor');
                                }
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
                            $success = 'Status berhasil disimpan.';
                            $focusTxId = isset($newTxId) && $newTxId > 0 ? $newTxId : $txId;
                            $focusMove = $rentalStatus === 'inactive' ? 'bottom' : 'top';
                        } catch (\Throwable $e) {
                            db()->rollback();
                            if ($e instanceof \RuntimeException && $e->getMessage() === 'Pick motor') {
                                $errors[] = 'Pilih unit motor terlebih dulu.';
                            } else {
                                $errors[] = 'Gagal menyimpan status.';
                            }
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
                                $success = 'Unit motor tidak berubah.';
                                $focusTxId = $txId;
                                $focusMove = 'top';
                            } else {
                                $stmtOld = db()->prepare("SELECT plate_number, model FROM motors WHERE id = ? FOR UPDATE");
                                $stmtOld->bind_param('i', $oldMotorId);
                                $stmtOld->execute();
                                $oldM = $stmtOld->get_result()->fetch_assoc();
                                if (!$oldM) {
                                    throw new \RuntimeException('Old motor not found');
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
                                $success = 'Unit motor berhasil diganti.';
                                $focusTxId = $txId;
                                $focusMove = 'top';
                            }
                        } catch (\Throwable $e) {
                            db()->rollback();
                            if ($e instanceof \RuntimeException && $e->getMessage() === 'Inactive') {
                                $errors[] = 'Status transaksi Non-aktif. Ubah ke Aktif dulu untuk ganti unit.';
                            } else {
                                $errors[] = 'Gagal mengganti unit motor.';
                            }
                        }
                    }
                } elseif ($action === 'topup_manual') {
                    $txId = (int)($_POST['tx_id'] ?? 0);
                    $addDays = (int)($_POST['add_days'] ?? 0);
                    $topupDailyRateInput = $this->parseRupiahAmount($_POST['topup_daily_rate'] ?? 0);
                    $topupCashAmount = $this->parseRupiahAmount($_POST['topup_cash_amount'] ?? 0);
                    $topupTransferAmount = $this->parseRupiahAmount($_POST['topup_transfer_amount'] ?? 0);
                    $topupMode = (string)($_POST['topup_mode'] ?? 'non');
                    $topupPackageId = (int)($_POST['topup_package_id'] ?? 0);
                    $topupPackageTotalOverride = $this->parseRupiahAmount($_POST['topup_package_total'] ?? 0);
                    $topupDateRaw = trim((string)($_POST['topup_date'] ?? ''));
                    $topupDate = $this->parseIdDate($topupDateRaw);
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
                            $success = 'Top up berhasil disimpan.';
                            $focusTxId = $txId;
                            $focusMove = 'top';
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
                }
            }
        }

        $rentalPackages = db()->query("SELECT id, days, default_total, is_active
                                       FROM rental_packages
                                       WHERE is_active = 1
                                       ORDER BY days ASC")->fetch_all(MYSQLI_ASSOC);

        $rentedAll = $this->repo->fetchRentedAll();
        $summary = [
            'overdue' => 0,
            'due_today' => 0,
            'due_soon' => 0,
        ];

        foreach ($rentedAll as $row) {
            $left = isset($row['days_left']) ? (int)$row['days_left'] : 0;
            if ($left < 0) {
                $summary['overdue']++;
            } elseif ($left === 0) {
                $summary['due_today']++;
            } elseif ($left <= 2) {
                $summary['due_soon']++;
            }
        }

        $rented = $rentedAll;
        if ($filter !== '') {
            $rented = array_values(array_filter($rentedAll, static function (array $row) use ($filter): bool {
                $left = isset($row['days_left']) ? (int)$row['days_left'] : 0;
                if ($filter === 'overdue') {
                    return $left < 0;
                }
                if ($filter === 'today') {
                    return $left === 0;
                }
                return $left >= 1 && $left <= 2;
            }));
        }

        $inactiveAll = $this->repo->fetchInactiveLatestAll();
        $sewaBerakhir = $rented;
        if ($inactiveAll) {
            $byTx = [];
            foreach ($sewaBerakhir as $row) {
                $txId = (int)($row['tx_id'] ?? 0);
                if ($txId > 0) {
                    $byTx[$txId] = true;
                }
            }
            foreach ($inactiveAll as $row) {
                $txId = (int)($row['tx_id'] ?? 0);
                if ($txId > 0 && !isset($byTx[$txId])) {
                    $sewaBerakhir[] = $row;
                    $byTx[$txId] = true;
                }
            }
        }

        if ($sewaBerakhir) {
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
                    return 'tx:' . (int)($r['tx_id'] ?? 0);
                }
                return $name . '|nik:' . $nik;
            };

            foreach ($sewaBerakhir as $row) {
                $k = $keyOf($row);
                if (!isset($byKey[$k])) {
                    $byKey[$k] = count($merged);
                    $merged[] = $row;
                    continue;
                }

                $idx = (int)$byKey[$k];
                $keepStatus = (string)($merged[$idx]['rental_status'] ?? 'active');
                $rowStatus = (string)($row['rental_status'] ?? 'active');

                $shouldReplace = false;
                if ($keepStatus !== 'active' && $rowStatus === 'active') {
                    $shouldReplace = true;
                } elseif ($keepStatus === $rowStatus) {
                    $shouldReplace = (int)($row['tx_id'] ?? 0) > (int)($merged[$idx]['tx_id'] ?? 0);
                }
                if ($focusTxId > 0 && (int)($row['tx_id'] ?? 0) === $focusTxId) {
                    $shouldReplace = true;
                }

                if ($shouldReplace) {
                    $merged[$idx] = $row;
                }
            }

            $sewaBerakhir = $merged;
        }

        if ($focusTxId > 0 && $focusMove !== '' && $sewaBerakhir) {
            $foundIdx = null;
            foreach ($sewaBerakhir as $i => $r) {
                if ((int)($r['tx_id'] ?? 0) === $focusTxId) {
                    $foundIdx = $i;
                    break;
                }
            }
            if ($foundIdx !== null) {
                $item = $sewaBerakhir[$foundIdx];
                array_splice($sewaBerakhir, $foundIdx, 1);
                if ($focusMove === 'bottom') {
                    $sewaBerakhir[] = $item;
                } else {
                    array_unshift($sewaBerakhir, $item);
                }
            }
        }

        $availableMotors = $this->repo->fetchAvailableMotors();
        $serviceItems = $this->repo->fetchServiceItems();
        $serviceLimit = 5;
        $serviceHasMore = count($serviceItems) > $serviceLimit;
        $serviceHiddenCount = max(0, count($serviceItems) - $serviceLimit);

        $basePath = $this->basePath;
        require $this->basePath . '/app/Views/user/rentals.php';
    }

    private function parseIdDate(string $input): ?string
    {
        $s = trim($input);
        if ($s === '') {
            return null;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $s)) {
            return $s;
        }
        $dt = \DateTime::createFromFormat('d.m.Y', $s);
        if ($dt instanceof \DateTime) {
            return $dt->format('Y-m-d');
        }
        $dt = \DateTime::createFromFormat('d/m/Y', $s);
        if ($dt instanceof \DateTime) {
            return $dt->format('Y-m-d');
        }
        return null;
    }

    private function parseRupiahAmount($input): float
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

    public static function inferColorFromModel(?string $model): string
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
