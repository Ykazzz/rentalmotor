<?php
declare(strict_types=1);

namespace App\Controllers\User;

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

        require_role('employee');
        db_sync_motor_status_from_transactions();
        db_remove_motor_maintenance_status();
        db_ensure_motors_color_schema();
        db_ensure_motors_year_schema();

        $q = trim((string)($_GET['q'] ?? ''));
        $statusFilter = trim((string)($_GET['status'] ?? ''));
        if (!in_array($statusFilter, ['', 'available', 'rented'], true)) {
            $statusFilter = '';
        }

        $counts = ['available' => 0, 'rented' => 0];
        $rowsCount = db()->query("SELECT status, COUNT(*) AS c FROM motors GROUP BY status")->fetch_all(MYSQLI_ASSOC);
        foreach ($rowsCount as $row) {
            $s = (string)($row['status'] ?? '');
            if (isset($counts[$s])) {
                $counts[$s] = (int)($row['c'] ?? 0);
            }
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

        $stmt = db()->prepare("SELECT id, plate_number, model, color, manufacture_year, status FROM motors WHERE $where ORDER BY plate_number ASC");
        stmt_bind($stmt, $types, $params);
        $stmt->execute();
        $motors = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $basePath = $this->basePath;
        require $this->basePath . '/app/Views/user/motors.php';
    }
}

