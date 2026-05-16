<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

final class TotalTunggakanController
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
        db_ensure_transactions_ktp_schema();

        $sqlSummary = "SELECT COUNT(*) AS tx_count,
                              COUNT(DISTINCT LOWER(TRIM(customer_name))) AS customer_count,
                              COALESCE(SUM(GREATEST(total_amount - COALESCE(installment_amount, 0), 0)), 0) AS total_outstanding
                       FROM transactions
                       WHERE (total_amount - COALESCE(installment_amount, 0)) > 0.01";
        $summary = db()->query($sqlSummary)->fetch_assoc() ?: ['tx_count' => 0, 'customer_count' => 0, 'total_outstanding' => 0];

        $sqlList = "SELECT t.id, t.transaction_date, t.customer_name, t.customer_nik,
                           t.total_amount, COALESCE(t.installment_amount, 0) AS paid_amount,
                           GREATEST(t.total_amount - COALESCE(t.installment_amount, 0), 0) AS outstanding_amount,
                           COALESCE(t.rental_status, 'active') AS rental_status,
                           m.plate_number, m.model, m.color AS motor_color
                    FROM transactions t
                    JOIN motors m ON m.id = t.motor_id
                    WHERE (t.total_amount - COALESCE(t.installment_amount, 0)) > 0.01
                    ORDER BY outstanding_amount DESC, t.transaction_date DESC, t.id DESC
                    LIMIT 500";
        $rows = db()->query($sqlList)->fetch_all(MYSQLI_ASSOC);

        $basePath = $this->basePath;
        require $this->basePath . '/app/Views/admin/total_tunggakan.php';
    }
}

