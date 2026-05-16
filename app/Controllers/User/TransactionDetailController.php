<?php
declare(strict_types=1);

namespace App\Controllers\User;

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

        db_ensure_transactions_ktp_schema();
        db_ensure_transactions_rent_end_schema();
        db_sync_transactions_rent_days_from_rent_end_at();
        db_backfill_transactions_daily_rate_from_totals();
        db_ensure_cashflow_schema();

        require_login();
        $user = current_user();
        $role = (string)($user['role'] ?? '');
        if (!in_array($role, ['employee', 'admin'], true)) {
            http_response_code(403);
            echo '403 Forbidden';
            exit;
        }
        $isEmployee = $role === 'employee';

        $errors = [];

        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            http_response_code(400);
            echo 'Bad Request';
            exit;
        }

        $stmt = db()->prepare("SELECT t.id, t.transaction_date, t.rent_days, t.daily_rate, t.total_amount, t.notes, t.source,
                                      t.rent_end_at,
                                      t.customer_name, t.customer_phone, t.customer_address, t.customer_nik, t.ktp_photo_path,
                                      m.plate_number, m.model,
                                      u.name AS employee_name,
                                      DATE(CASE
                                        WHEN COALESCE(t.rental_status, 'active') = 'inactive' OR COALESCE(t.rent_days, 0) <= 0 THEN COALESCE(t.rent_end_at, NOW())
                                        ELSE DATE_ADD(TIMESTAMP(t.transaction_date, TIME(t.created_at)), INTERVAL GREATEST(COALESCE(t.rent_days, 0), 1) DAY)
                                      END) AS due_date,
                                      DATEDIFF(DATE(CASE
                                        WHEN COALESCE(t.rental_status, 'active') = 'inactive' OR COALESCE(t.rent_days, 0) <= 0 THEN COALESCE(t.rent_end_at, NOW())
                                        ELSE DATE_ADD(TIMESTAMP(t.transaction_date, TIME(t.created_at)), INTERVAL GREATEST(COALESCE(t.rent_days, 0), 1) DAY)
                                      END), CURDATE()) AS days_left
                               FROM transactions t
                               JOIN motors m ON m.id = t.motor_id
                               LEFT JOIN users u ON u.id = t.employee_id
                               WHERE t.id = ?
                               LIMIT 1");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $tx = $stmt->get_result()->fetch_assoc();

        if (!$tx) {
            http_response_code(404);
            echo 'Not Found';
            exit;
        }

        $custName = trim((string)($tx['customer_name'] ?? ''));
        $custNik = preg_replace('/\D+/', '', (string)($tx['customer_nik'] ?? '')) ?? '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string)($_POST['action'] ?? '') === 'pay_customer_outstanding') {
            if (!csrf_validate($_POST['csrf_token'] ?? null)) {
                $errors[] = 'Permintaan tidak valid.';
            } else {
                $paymentAmount = $this->parseRupiahAmount($_POST['payment_amount'] ?? 0);
                $paymentMethod = (string)($_POST['payment_method'] ?? 'cash');
                $paymentDateRaw = trim((string)($_POST['payment_date'] ?? ''));
                $paymentDate = $this->parseIdDate($paymentDateRaw);

                if ($custName === '' || $custNik === '') {
                    $errors[] = 'Pelanggan tidak valid (nama & NIK wajib ada).';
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
                        $stmtTx->bind_param('ss', $custName, $custNik);
                        $stmtTx->execute();
                        $rowsPay = $stmtTx->get_result()->fetch_all(MYSQLI_ASSOC);

                        $remaining = $paymentAmount;
                        foreach ($rowsPay as $rPay) {
                            if ($remaining <= 0.00001) {
                                break;
                            }
                            $txIdPay = (int)($rPay['id'] ?? 0);
                            $total = (float)($rPay['total_amount'] ?? 0);
                            $paid = (float)($rPay['installment_amount'] ?? 0);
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

                            $desc = 'Pembayaran tunggakan pelanggan ' . $custName . ' (transaksi #' . $txIdPay . ')';
                            $refTable = 'transactions';
                            $stmtC = db()->prepare("INSERT INTO cashflow (flow_date, flow_type, category, amount, payment_method, description, ref_table, ref_id)
                                                    VALUES (?, 'income', 'rental', ?, ?, ?, ?, ?)");
                            $stmtC->bind_param('sdsssi', $paymentDate, $delta, $paymentMethod, $desc, $refTable, $txIdPay);
                            $stmtC->execute();

                            $remaining -= $delta;
                        }

                        db()->commit();
                        header('Location: /pegi/user/transaction_detail.php?id=' . $id);
                        exit;
                    } catch (\Throwable $e) {
                        db()->rollback();
                        $errors[] = 'Gagal menyimpan pembayaran tunggakan.';
                    }
                }
            }
        }

        $customerOutstanding = 0.0;
        if ($custName !== '' && $custNik !== '') {
            $stmtOut = db()->prepare("SELECT COALESCE(SUM(GREATEST(total_amount - COALESCE(installment_amount, 0), 0)), 0) AS total_outstanding
                                      FROM transactions
                                      WHERE LOWER(TRIM(customer_name)) = LOWER(TRIM(?))
                                        AND customer_nik = ?");
            $stmtOut->bind_param('ss', $custName, $custNik);
            $stmtOut->execute();
            $outRow = $stmtOut->get_result()->fetch_assoc() ?: ['total_outstanding' => 0];
            $customerOutstanding = (float)($outRow['total_outstanding'] ?? 0);
        }

        $displayDays = (int)($tx['rent_days'] ?? 0);
        $displayDailyRate = $this->computeDisplayDailyRate(
            isset($tx['total_amount']) ? (float)$tx['total_amount'] : null,
            $displayDays,
            isset($tx['daily_rate']) ? (float)$tx['daily_rate'] : null
        );

        $daysLeft = isset($tx['days_left']) ? (int)$tx['days_left'] : 0;
        $badge = 'text-bg-success';
        $label = 'Aktif';
        if ($daysLeft < 0) {
            $badge = 'text-bg-danger';
            $label = 'Terlambat ' . abs($daysLeft) . ' hari';
        } elseif ($daysLeft === 0) {
            $badge = 'text-bg-warning';
            $label = 'Jatuh tempo hari ini';
        } elseif ($daysLeft <= 2) {
            $badge = 'text-bg-info';
            $label = 'H-' . $daysLeft;
        }

        $basePath = $this->basePath;
        require $this->basePath . '/app/Views/user/transaction_detail.php';
    }

    private function computeDisplayDailyRate(?float $totalAmount, int $displayDays, ?float $fallbackDailyRate): float
    {
        $total = (float)($totalAmount ?? 0);
        $fallback = (float)($fallbackDailyRate ?? 0);
        if ($displayDays > 0 && $total > 0.00001) {
            return $total / $displayDays;
        }
        return $fallback;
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
}

