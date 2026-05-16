<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

final class WashingExpensesController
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
        $actor = current_user();
        $role = (string)($actor['role'] ?? '');
        if (!in_array($role, ['admin', 'employee'], true)) {
            http_response_code(403);
            echo '403 Forbidden';
            exit;
        }
        $actorId = (int)($actor['id'] ?? 0);

        db_ensure_cashflow_schema();
        db_ensure_maintenance_expenses_schema();

        $errors = [];
        $success = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_validate($_POST['csrf_token'] ?? null)) {
                $errors[] = 'Permintaan tidak valid.';
            } else {
                $action = (string)($_POST['action'] ?? '');

                if ($action === 'add_operasional') {
                    $date = trim((string)($_POST['expense_date'] ?? ''));
                    $description = trim((string)($_POST['description'] ?? ''));
                    $amount = parse_rupiah_amount($_POST['amount'] ?? 0);

                    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                        $errors[] = 'Tanggal tidak valid.';
                    }
                    if ($amount <= 0) {
                        $errors[] = 'Nominal harus lebih dari 0.';
                    }

                    if (!$errors) {
                        db()->begin_transaction();
                        try {
                            $descPart = $description !== '' ? $description : '-';
                            $fullDesc = '[OPERASIONAL] ' . $descPart;
                            $motorId = null;

                            $stmt = db()->prepare('INSERT INTO maintenance_expenses (expense_date, motor_id, description, amount, created_by) VALUES (?, ?, ?, ?, ?)');
                            $stmt->bind_param('sisdi', $date, $motorId, $fullDesc, $amount, $actorId);
                            $stmt->execute();
                            $expenseId = (int)db()->insert_id;

                            $flowType = 'expense';
                            $category = 'operasional';
                            $refTable = 'maintenance_expenses';
                            $stmtCf = db()->prepare('INSERT INTO cashflow (flow_date, flow_type, category, amount, description, ref_table, ref_id) VALUES (?, ?, ?, ?, ?, ?, ?)');
                            $stmtCf->bind_param('sssdssi', $date, $flowType, $category, $amount, $fullDesc, $refTable, $expenseId);
                            $stmtCf->execute();

                            db()->commit();
                            $success = 'Data pengeluaran operasional berhasil disimpan.';
                        } catch (\Throwable $e) {
                            db()->rollback();
                            $errors[] = 'Gagal menyimpan data pengeluaran operasional.';
                        }
                    }
                } elseif ($action === 'add_cuci') {
                    $date = trim((string)($_POST['expense_date'] ?? ''));
                    $motorId = (int)($_POST['motor_id'] ?? 0);
                    $description = trim((string)($_POST['description'] ?? ''));
                    $amount = parse_rupiah_amount($_POST['amount'] ?? 0);

                    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                        $errors[] = 'Tanggal tidak valid.';
                    }
                    if ($motorId <= 0) {
                        $errors[] = 'Motor wajib dipilih.';
                    }
                    if ($amount <= 0) {
                        $errors[] = 'Nominal harus lebih dari 0.';
                    }
                    if ($description === '') {
                        $errors[] = 'Keterangan wajib diisi.';
                    }

                    if (!$errors) {
                        $stmtMotor = db()->prepare('SELECT id FROM motors WHERE id = ? LIMIT 1');
                        $stmtMotor->bind_param('i', $motorId);
                        $stmtMotor->execute();
                        $motorRow = $stmtMotor->get_result()->fetch_row();
                        if (!$motorRow) {
                            $errors[] = 'Motor tidak ditemukan.';
                        }
                    }

                    if (!$errors) {
                        db()->begin_transaction();
                        try {
                            $fullDesc = '[CUCI] ' . $description;

                            $stmt = db()->prepare('INSERT INTO maintenance_expenses (expense_date, motor_id, description, amount, created_by) VALUES (?, ?, ?, ?, ?)');
                            $stmt->bind_param('sisdi', $date, $motorId, $fullDesc, $amount, $actorId);
                            $stmt->execute();
                            $expenseId = (int)db()->insert_id;

                            $flowType = 'expense';
                            $category = 'cuci';
                            $refTable = 'maintenance_expenses';
                            $stmtCf = db()->prepare('INSERT INTO cashflow (flow_date, flow_type, category, amount, description, ref_table, ref_id) VALUES (?, ?, ?, ?, ?, ?, ?)');
                            $stmtCf->bind_param('sssdssi', $date, $flowType, $category, $amount, $fullDesc, $refTable, $expenseId);
                            $stmtCf->execute();

                            db()->commit();
                            $success = 'Data pengeluaran cuci berhasil disimpan.';
                        } catch (\Throwable $e) {
                            db()->rollback();
                            $errors[] = 'Gagal menyimpan data pengeluaran cuci.';
                        }
                    }
                } elseif ($action === 'update_expense') {
                    $expenseId = (int)($_POST['expense_id'] ?? 0);
                    $description = trim((string)($_POST['description'] ?? ''));
                    $amount = parse_rupiah_amount($_POST['amount'] ?? 0);

                    if ($expenseId <= 0) {
                        $errors[] = 'Data pengeluaran tidak valid.';
                    }
                    if ($amount <= 0) {
                        $errors[] = 'Nominal harus lebih dari 0.';
                    }

                    $existing = null;
                    if (!$errors) {
                        $stmt = db()->prepare('SELECT id, expense_date, description FROM maintenance_expenses WHERE id = ? LIMIT 1');
                        $stmt->bind_param('i', $expenseId);
                        $stmt->execute();
                        $existing = $stmt->get_result()->fetch_assoc();
                        if (!$existing) {
                            $errors[] = 'Data pengeluaran tidak ditemukan.';
                        }
                    }

                    $category = '';
                    $flowType = 'expense';
                    $refTable = 'maintenance_expenses';
                    $expenseDate = '';
                    $fullDesc = '';

                    if (!$errors) {
                        $expenseDate = (string)($existing['expense_date'] ?? '');
                        $rawDesc = (string)($existing['description'] ?? '');
                        $isCuci = str_starts_with($rawDesc, '[CUCI] ');
                        $isOps = str_starts_with($rawDesc, '[OPERASIONAL] ');
                        if (!$isCuci && !$isOps) {
                            $errors[] = 'Jenis pengeluaran tidak valid.';
                        } elseif ($isCuci) {
                            if ($description === '') {
                                $errors[] = 'Keterangan wajib diisi.';
                            } else {
                                $category = 'cuci';
                                $fullDesc = '[CUCI] ' . $description;
                            }
                        } else {
                            $category = 'operasional';
                            $descPart = $description !== '' ? $description : '-';
                            $fullDesc = '[OPERASIONAL] ' . $descPart;
                        }
                    }

                    if (!$errors) {
                        db()->begin_transaction();
                        try {
                            $stmtU = db()->prepare('UPDATE maintenance_expenses SET description = ?, amount = ? WHERE id = ?');
                            $stmtU->bind_param('sdi', $fullDesc, $amount, $expenseId);
                            $stmtU->execute();

                            $stmtCfU = db()->prepare('UPDATE cashflow SET amount = ?, description = ?, category = ? WHERE ref_table = ? AND ref_id = ? AND flow_type = ?');
                            $stmtCfU->bind_param('dsssis', $amount, $fullDesc, $category, $refTable, $expenseId, $flowType);
                            $stmtCfU->execute();

                            $stmtCfCheck = db()->prepare('SELECT id FROM cashflow WHERE ref_table = ? AND ref_id = ? AND flow_type = ? LIMIT 1');
                            $stmtCfCheck->bind_param('sis', $refTable, $expenseId, $flowType);
                            $stmtCfCheck->execute();
                            $cfRow = $stmtCfCheck->get_result()->fetch_row();
                            if (!$cfRow) {
                                $stmtCfI = db()->prepare('INSERT INTO cashflow (flow_date, flow_type, category, amount, description, ref_table, ref_id) VALUES (?, ?, ?, ?, ?, ?, ?)');
                                $stmtCfI->bind_param('sssdssi', $expenseDate, $flowType, $category, $amount, $fullDesc, $refTable, $expenseId);
                                $stmtCfI->execute();
                            }

                            db()->commit();
                            $success = 'Data pengeluaran berhasil diperbarui & tersinkron ke cashflow.';
                        } catch (\Throwable $e) {
                            db()->rollback();
                            $errors[] = 'Gagal memperbarui data pengeluaran.';
                        }
                    }
                }
            }
        }

        $todayDate = date('Y-m-d');
        $where = "(me.description LIKE '[CUCI] %' OR me.description LIKE '[OPERASIONAL] %') AND me.expense_date = ?";
        $types = 's';
        $params = [$todayDate];

        $sql = "SELECT me.id, me.expense_date, me.description, me.amount, me.created_at,
                       m.plate_number, m.model, m.color AS motor_color,
                       u.name AS created_by_name
                FROM maintenance_expenses me
                LEFT JOIN motors m ON m.id = me.motor_id
                LEFT JOIN users u ON u.id = me.created_by
                WHERE $where
                ORDER BY me.expense_date DESC, me.id DESC
                LIMIT 300";
        $stmt = db()->prepare($sql);
        stmt_bind($stmt, $types, $params);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $allMotors = db()->query('SELECT id, plate_number, model FROM motors ORDER BY plate_number ASC')->fetch_all(MYSQLI_ASSOC);

        $basePath = $this->basePath;
        require $this->basePath . '/app/Views/admin/washing_expenses.php';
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
