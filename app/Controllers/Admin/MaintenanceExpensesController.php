<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

final class MaintenanceExpensesController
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

        db_ensure_cashflow_schema();
        db_ensure_maintenance_expenses_schema();

        $admin = current_user();
        $adminId = (int)($admin['id'] ?? 0);

        $errors = [];
        $success = null;

        $view = trim((string)($_GET['view'] ?? ''));
        $isRecap = $view === 'rekap';

        $currentMonth = date('Y-m');
        $currentYear = (int)date('Y');
        $currentMonthNum = (int)date('m');
        $firstDayOfMonth = date('Y-m-01');
        $today = new \DateTime('today');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_validate($_POST['csrf_token'] ?? null)) {
                $errors[] = 'Permintaan tidak valid.';
            } else {
                $action = (string)($_POST['action'] ?? '');
                if ($action === 'save_service') {
                    $motorId = (int)($_POST['motor_id'] ?? 0);
                    $expenseDate = trim((string)($_POST['expense_date'] ?? ''));
                    $description = trim((string)($_POST['description'] ?? ''));
                    $amount = parse_rupiah_amount($_POST['amount'] ?? 0);
                    $selectedMonthPost = trim((string)($_POST['selected_month'] ?? ''));
                    $returnTo = trim((string)($_POST['return'] ?? ''));
                    if (!preg_match('/^\d{4}-\d{2}$/', $selectedMonthPost)) {
                        $selectedMonthPost = $currentMonth;
                    }
                    $prevMonth = date('Y-m', strtotime('-1 month'));

                    if ($motorId <= 0) {
                        $errors[] = 'Motor tidak valid.';
                    }
                    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $expenseDate)) {
                        $errors[] = 'Tanggal tidak valid.';
                    }
                    if ($amount <= 0) {
                        $errors[] = 'Nominal harus lebih dari 0.';
                    }
                    if (!in_array($selectedMonthPost, [$currentMonth, $prevMonth], true)) {
                        $errors[] = 'Input hanya bisa untuk bulan ini atau bulan sebelumnya.';
                    } elseif ($expenseDate !== '' && !str_starts_with($expenseDate, $selectedMonthPost . '-')) {
                        $errors[] = 'Tanggal harus sesuai dengan bulan yang dipilih.';
                    }

                    if (!$errors) {
                        db()->begin_transaction();
                        try {
                            $descPart = $description !== '' ? $description : '-';
                            $fullDesc = '[SERVIS] ' . $descPart;

                            $stmt = db()->prepare('INSERT INTO maintenance_expenses (expense_date, motor_id, description, amount, created_by) VALUES (?, ?, ?, ?, ?)');
                            $stmt->bind_param('sisdi', $expenseDate, $motorId, $fullDesc, $amount, $adminId);
                            $stmt->execute();
                            $expenseId = (int)db()->insert_id;

                            $refTable = 'maintenance_expenses';
                            $flowType = 'expense';
                            $category = 'servis';
                            $stmt2 = db()->prepare('INSERT INTO cashflow (flow_date, flow_type, category, amount, description, ref_table, ref_id) VALUES (?, ?, ?, ?, ?, ?, ?)');
                            $stmt2->bind_param('sssdssi', $expenseDate, $flowType, $category, $amount, $fullDesc, $refTable, $expenseId);
                            $stmt2->execute();

                            db()->commit();
                            $success = 'Data servis berhasil disimpan.';
                            $redirect = '/pegi/admin/maintenance_expenses.php?month=' . urlencode($selectedMonthPost);
                            if ($returnTo !== '' && str_starts_with($returnTo, '/pegi/')) {
                                $redirect .= '&return=' . urlencode($returnTo);
                            }
                            header('Location: ' . $redirect);
                            exit;
                        } catch (\Throwable $e) {
                            db()->rollback();
                            $errors[] = 'Gagal menyimpan data servis.';
                        }
                    }
                }
            }
        }

        $selectedMonth = trim((string)($_GET['month'] ?? $currentMonth));
        if (!preg_match('/^\d{4}-\d{2}$/', $selectedMonth)) {
            $selectedMonth = $currentMonth;
        }
        [$selectedYear, $selectedMonthNum] = explode('-', $selectedMonth);
        $selectedYear = (int)$selectedYear;
        $selectedMonthNum = (int)$selectedMonthNum;

        $recapMonths = [];
        $recapSelectedTotal = 0.0;
        $recapSelectedCount = 0;
        $recapDetailRows = [];
        if ($isRecap) {
            $sqlRecap = "SELECT DATE_FORMAT(expense_date, '%Y-%m') AS ym,
                                COUNT(*) AS cnt,
                                COALESCE(SUM(amount), 0) AS total_amount
                         FROM maintenance_expenses
                         WHERE description LIKE '[SERVIS] %'
                         GROUP BY DATE_FORMAT(expense_date, '%Y-%m')
                         ORDER BY ym DESC
                         LIMIT 24";
            $recapMonths = db()->query($sqlRecap)->fetch_all(MYSQLI_ASSOC);

            $sqlDetail = "SELECT me.expense_date, me.amount, me.description,
                                 m.plate_number, m.model, m.color
                          FROM maintenance_expenses me
                          LEFT JOIN motors m ON m.id = me.motor_id
                          WHERE me.description LIKE '[SERVIS] %'
                            AND DATE_FORMAT(me.expense_date, '%Y-%m') = ?
                          ORDER BY me.expense_date DESC, m.plate_number ASC";
            $stmtDetail = db()->prepare($sqlDetail);
            $stmtDetail->bind_param('s', $selectedMonth);
            $stmtDetail->execute();
            $recapDetailRows = $stmtDetail->get_result()->fetch_all(MYSQLI_ASSOC);
            foreach ($recapDetailRows as $r) {
                $recapSelectedTotal += (float)($r['amount'] ?? 0);
                $recapSelectedCount++;
            }
        }

        $allMotors = db()->query("SELECT id, plate_number, model, color FROM motors ORDER BY plate_number ASC")->fetch_all(MYSQLI_ASSOC);

        $sqlLastService = "SELECT m.id,
                                  (SELECT MAX(me.expense_date)
                                   FROM maintenance_expenses me
                                   WHERE me.motor_id = m.id
                                     AND me.description NOT LIKE '[CUCI] %'
                                     AND me.description NOT LIKE '[OPERASIONAL] %') AS last_service_date
                           FROM motors m";
        $lastServiceRows = db()->query($sqlLastService)->fetch_all(MYSQLI_ASSOC);
        $lastServiceMap = [];
        $daysSinceServiceMap = [];
        foreach ($lastServiceRows as $lr) {
            $motorId = (int)$lr['id'];
            $lastServiceMap[$motorId] = (string)($lr['last_service_date'] ?? '');

            $lastRaw = (string)($lr['last_service_date'] ?? '');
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
            $daysSinceServiceMap[$motorId] = $days;
        }

        $serviceDataSelectedMonth = [];
        $sqlServiceSelectedMonth = "SELECT me.motor_id, me.expense_date, me.description, me.amount
                                    FROM maintenance_expenses me
                                    WHERE me.description NOT LIKE '[CUCI] %'
                                      AND me.description NOT LIKE '[OPERASIONAL] %'
                                      AND DATE_FORMAT(me.expense_date, '%Y-%m') = ?";
        $stmtService = db()->prepare($sqlServiceSelectedMonth);
        $stmtService->bind_param('s', $selectedMonth);
        $stmtService->execute();
        $serviceRows = $stmtService->get_result()->fetch_all(MYSQLI_ASSOC);

        foreach ($serviceRows as $sr) {
            $motorId = (int)$sr['motor_id'];
            if (!isset($serviceDataSelectedMonth[$motorId])) {
                $serviceDataSelectedMonth[$motorId] = $sr;
            }
        }

        $basePath = $this->basePath;
        require $this->basePath . '/app/Views/admin/maintenance_expenses.php';
    }
}

if (!function_exists('parse_rupiah_amount')) {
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
}
