<?php
declare(strict_types=1);

namespace App\Repositories;

final class RentalsRepository
{
    public function fetchRentedAll(): array
    {
        $sql = "SELECT m.id AS motor_id, m.plate_number, m.model, m.status, m.daily_rate,
                       m.color AS motor_color,
                       t.id AS tx_id, t.transaction_date, t.rent_days, t.customer_name, t.customer_phone, t.customer_nik,
                       t.rent_end_at,
                       t.total_amount, COALESCE(t.installment_amount, 0) AS installment_amount,
                       COALESCE(t.rental_status, 'active') AS rental_status,
                       GREATEST(t.total_amount - COALESCE(t.installment_amount, 0), 0) AS outstanding_amount,
                       TIMESTAMP(t.transaction_date, TIME(t.created_at)) AS start_at,
                       CASE
                         WHEN COALESCE(t.rental_status, 'active') = 'inactive' OR COALESCE(t.rent_days, 0) <= 0 THEN COALESCE(t.rent_end_at, NOW())
                         ELSE DATE_ADD(TIMESTAMP(t.transaction_date, TIME(t.created_at)), INTERVAL GREATEST(COALESCE(t.rent_days, 0), 1) DAY)
                       END AS end_at,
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
        return db()->query($sql)->fetch_all(MYSQLI_ASSOC);
    }

    public function fetchInactiveLatestAll(): array
    {
        $sqlInactive = "SELECT m.id AS motor_id, m.plate_number, m.model, m.status, m.daily_rate,
                               m.color AS motor_color,
                               t.id AS tx_id, t.transaction_date, t.rent_days, t.customer_name, t.customer_phone, t.customer_nik,
                               t.rent_end_at,
                               t.total_amount, COALESCE(t.installment_amount, 0) AS installment_amount,
                               COALESCE(t.rental_status, 'active') AS rental_status,
                               GREATEST(t.total_amount - COALESCE(t.installment_amount, 0), 0) AS outstanding_amount,
                               TIMESTAMP(t.transaction_date, TIME(t.created_at)) AS start_at,
                               CASE
                                 WHEN COALESCE(t.rental_status, 'active') = 'inactive' OR COALESCE(t.rent_days, 0) <= 0 THEN COALESCE(t.rent_end_at, NOW())
                                 ELSE DATE_ADD(TIMESTAMP(t.transaction_date, TIME(t.created_at)), INTERVAL GREATEST(COALESCE(t.rent_days, 0), 1) DAY)
                               END AS end_at,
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
                        WHERE t.id IS NOT NULL
                          AND COALESCE(t.rental_status, 'active') = 'inactive'
                        ORDER BY t.transaction_date DESC, t.id DESC, m.plate_number ASC";
        return db()->query($sqlInactive)->fetch_all(MYSQLI_ASSOC);
    }

    public function fetchAvailableMotors(): array
    {
        return db()->query("SELECT id, plate_number, model FROM motors WHERE status = 'available' ORDER BY plate_number ASC")->fetch_all(MYSQLI_ASSOC);
    }

    public function fetchServiceItems(): array
    {
        $items = [];
        try {
            db_ensure_maintenance_expenses_schema();
            $sqlService = "SELECT m.id, m.plate_number, m.model, m.color AS motor_color,
                                  (SELECT MAX(me.expense_date)
                                   FROM maintenance_expenses me
                                   WHERE me.motor_id = m.id
                                     AND me.description NOT LIKE '[CUCI] %'
                                     AND me.description NOT LIKE '[OPERASIONAL] %') AS last_service_date
                           FROM motors m
                           ORDER BY m.plate_number ASC";
            $serviceRows = db()->query($sqlService)->fetch_all(MYSQLI_ASSOC);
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
                if ($lastRaw === '' || $days === null || $motorId <= 0) {
                    continue;
                }

                if ($days >= 30) {
                    $items[] = ['sev' => 'danger', 'id' => $motorId, 'plate' => (string)$sr['plate_number'], 'model' => (string)$sr['model'], 'motor_color' => (string)($sr['motor_color'] ?? ''), 'last' => $lastRaw, 'days' => $days];
                } elseif ($days >= 23) {
                    $items[] = ['sev' => 'warn', 'id' => $motorId, 'plate' => (string)$sr['plate_number'], 'model' => (string)$sr['model'], 'motor_color' => (string)($sr['motor_color'] ?? ''), 'last' => $lastRaw, 'days' => $days];
                }
            }
        } catch (\Throwable $e) {
            $items = [];
        }
        return $items;
    }
}
