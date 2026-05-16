<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

final class CustomerReportController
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

        require_role('admin');
        db_backfill_transactions_daily_rate_from_totals();

        $q = trim((string)($_GET['q'] ?? ''));

        $allCustomers = [];
        if ($q === '') {
            $sqlAll = "SELECT s.customer_name,
                              s.total_rentals,
                              s.total_days,
                              s.total_amount,
                              n.customer_nik
                       FROM (
                            SELECT customer_name,
                                   COUNT(*) AS total_rentals,
                                   SUM(COALESCE(rent_days, 0)) AS total_days,
                                   SUM(total_amount) AS total_amount
                            FROM transactions
                            GROUP BY customer_name
                       ) s
                       LEFT JOIN (
                            SELECT t1.customer_name, t1.customer_nik
                            FROM transactions t1
                            JOIN (
                                SELECT customer_name, MAX(id) AS max_id
                                FROM transactions
                                WHERE customer_nik IS NOT NULL AND TRIM(customer_nik) <> ''
                                GROUP BY customer_name
                            ) t2 ON t2.customer_name = t1.customer_name AND t2.max_id = t1.id
                       ) n ON n.customer_name = s.customer_name
                       ORDER BY s.customer_name ASC";
            $allCustomers = db()->query($sqlAll)->fetch_all(MYSQLI_ASSOC);
        }

        $transactions = [];
        $summary = [
            'total_rentals' => 0,
            'total_days' => 0,
            'total_amount' => 0.0,
        ];

        if ($q !== '') {
            $sql = "SELECT t.id, t.transaction_date, t.customer_name, t.rent_days,
                           t.rent_days AS effective_rent_days,
                           t.daily_rate, t.total_amount, t.notes,
                           m.plate_number, m.model, m.color AS motor_color
                    FROM transactions t
                    JOIN motors m ON m.id = t.motor_id
                    WHERE t.customer_name LIKE ?
                    ORDER BY t.transaction_date DESC, t.id DESC";
            $stmt = db()->prepare($sql);
            $like = '%' . $q . '%';
            $stmt->bind_param('s', $like);
            $stmt->execute();
            $transactions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

            foreach ($transactions as $t) {
                $summary['total_rentals']++;
                $summary['total_days'] += (int)($t['effective_rent_days'] ?? 0);
                $summary['total_amount'] += (float)($t['total_amount'] ?? 0);
            }
        }

        $basePath = $this->basePath;
        require $this->basePath . '/app/Views/admin/customer_report.php';
    }
}

