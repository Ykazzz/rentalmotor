<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

function db(): mysqli
{
    static $conn = null;
    if ($conn instanceof mysqli) {
        return $conn;
    }

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $conn->set_charset('utf8mb4');
    try {
        $conn->query("SET time_zone = '+07:00'");
    } catch (Throwable $e) {
    }
    return $conn;
}

function stmt_bind(mysqli_stmt $stmt, string $types, array $params): void
{
    if ($types === '' || !$params) {
        return;
    }
    $bind = [];
    $bind[] = $types;
    foreach ($params as $k => $v) {
        $bind[] = &$params[$k];
    }
    call_user_func_array([$stmt, 'bind_param'], $bind);
}

function db_has_column(string $table, string $column): bool
{
    $stmt = db()->prepare('SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1');
    $schema = DB_NAME;
    $stmt->bind_param('sss', $schema, $table, $column);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_row();
    return (bool)$row;
}

function db_ensure_transactions_ktp_schema(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    $alterParts = [];

    if (!db_has_column('transactions', 'customer_nik')) {
        $alterParts[] = "ADD COLUMN customer_nik VARCHAR(30) NULL";
    }
    if (!db_has_column('transactions', 'customer_wa')) {
        $alterParts[] = "ADD COLUMN customer_wa VARCHAR(30) NULL";
    }
    if (!db_has_column('transactions', 'customer_address')) {
        $alterParts[] = "ADD COLUMN customer_address VARCHAR(255) NULL";
    }
    if (!db_has_column('transactions', 'ktp_photo_path')) {
        $alterParts[] = "ADD COLUMN ktp_photo_path VARCHAR(255) NULL";
    }
    if (!db_has_column('transactions', 'ktp_description')) {
        $alterParts[] = "ADD COLUMN ktp_description VARCHAR(255) NULL";
    }
    if (!db_has_column('transactions', 'installment_amount')) {
        $alterParts[] = "ADD COLUMN installment_amount DECIMAL(12,2) NOT NULL DEFAULT 0";
    }
    if (!db_has_column('transactions', 'rental_status')) {
        $alterParts[] = "ADD COLUMN rental_status ENUM('active','inactive') NOT NULL DEFAULT 'active'";
    }
    if (!db_has_column('transactions', 'source')) {
        $alterParts[] = "ADD COLUMN source ENUM('web','wa') NOT NULL DEFAULT 'web'";
    }

    if (!$alterParts) {
        return;
    }

    try {
        db()->query('ALTER TABLE transactions ' . implode(', ', $alterParts));
    } catch (Throwable $e) {
    }
}

function db_ensure_transactions_customer_flag_schema(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    if (db_has_column('transactions', 'customer_flag')) {
        return;
    }

    try {
        db()->query("ALTER TABLE transactions ADD COLUMN customer_flag ENUM('aman','tindak_lanjut','blacklist') NULL");
    } catch (Throwable $e) {
    }
}

function db_ensure_transactions_rent_end_schema(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    if (db_has_column('transactions', 'rent_end_at')) {
        return;
    }

    try {
        db()->query("ALTER TABLE transactions ADD COLUMN rent_end_at DATETIME NULL");
    } catch (Throwable $e) {
    }
}

function db_sync_transactions_rent_days_from_rent_end_at(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    db_ensure_transactions_rent_end_schema();

    if (!db_has_column('transactions', 'rent_days') || !db_has_column('transactions', 'created_at')) {
        return;
    }

    try {
        db()->query("UPDATE transactions
                     SET rent_end_at = DATE_ADD(
                       TIMESTAMP(transaction_date, TIME(created_at)),
                       INTERVAL GREATEST(COALESCE(rent_days, 0), 1) DAY
                     )
                     WHERE rent_end_at IS NULL");
    } catch (Throwable $e) {
    }
}

if (!function_exists('fmt_date_dmy')) {
    function fmt_date_dmy(?string $dateStr): string
    {
        $s = trim((string)$dateStr);
        if ($s === '') {
            return '-';
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $s)) {
            $dt = DateTime::createFromFormat('Y-m-d', $s);
            return $dt ? $dt->format('d/m/Y') : $s;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}\s+\d{2}:\d{2}(:\d{2})?$/', $s)) {
            $dt = DateTime::createFromFormat('Y-m-d H:i:s', $s) ?: DateTime::createFromFormat('Y-m-d H:i', $s);
            return $dt ? $dt->format('d/m/Y') : $s;
        }
        return $s;
    }
}

if (!function_exists('fmt_datetime_dmy_hi')) {
    function fmt_datetime_dmy_hi(?string $dateTimeStr): string
    {
        $s = trim((string)$dateTimeStr);
        if ($s === '') {
            return '-';
        }
        $dt = DateTime::createFromFormat('Y-m-d H:i:s', $s) ?: DateTime::createFromFormat('Y-m-d H:i', $s);
        return $dt ? $dt->format('d/m/Y H:i') : $s;
    }
}

function db_ensure_users_wa_schema(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    if (db_has_column('users', 'wa_number')) {
        return;
    }

    try {
        db()->query("ALTER TABLE users ADD COLUMN wa_number VARCHAR(30) NULL");
    } catch (Throwable $e) {
    }
}

function db_ensure_users_approval_schema(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    $alterParts = [];

    if (!db_has_column('users', 'status')) {
        $alterParts[] = "ADD COLUMN status ENUM('pending','active','inactive','rejected') NOT NULL DEFAULT 'active'";
    }
    if (!db_has_column('users', 'approved_at')) {
        $alterParts[] = "ADD COLUMN approved_at DATETIME NULL";
    }
    if (!db_has_column('users', 'approved_by')) {
        $alterParts[] = "ADD COLUMN approved_by INT UNSIGNED NULL";
    }
    if (!db_has_column('users', 'rejected_at')) {
        $alterParts[] = "ADD COLUMN rejected_at DATETIME NULL";
    }
    if (!db_has_column('users', 'rejected_by')) {
        $alterParts[] = "ADD COLUMN rejected_by INT UNSIGNED NULL";
    }

    if ($alterParts) {
        try {
            db()->query('ALTER TABLE users ' . implode(', ', $alterParts));
        } catch (Throwable $e) {
        }
    }

    if (db_has_column('users', 'status')) {
        try {
            db()->query("ALTER TABLE users MODIFY COLUMN status ENUM('pending','active','inactive','rejected') NOT NULL DEFAULT 'active'");
        } catch (Throwable $e) {
        }
    }
}

function db_remove_motor_maintenance_status(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    try {
        db()->query("UPDATE motors SET status = 'available' WHERE status = 'maintenance'");
    } catch (Throwable $e) {
    }
}

function db_sync_motor_status_from_transactions(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    try {
        db()->query("UPDATE motors m
                     LEFT JOIN (
                       SELECT motor_id, MAX(id) AS latest_id
                       FROM transactions
                       GROUP BY motor_id
                     ) lt ON lt.motor_id = m.id
                     LEFT JOIN transactions t ON t.id = lt.latest_id
                     SET m.status = CASE
                       WHEN t.id IS NULL THEN 'available'
                       WHEN COALESCE(t.rental_status, 'active') = 'active' THEN 'rented'
                       ELSE 'available'
                     END");
    } catch (Throwable $e) {
    }
}

function db_ensure_motors_color_schema(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    if (db_has_column('motors', 'color')) {
        return;
    }

    try {
        db()->query("ALTER TABLE motors ADD COLUMN color VARCHAR(50) NULL AFTER model");
    } catch (Throwable $e) {
    }
}

function db_ensure_motors_gps_schema(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    $alterParts = [];
    if (!db_has_column('motors', 'gps_phone')) {
        $alterParts[] = "ADD COLUMN gps_phone VARCHAR(30) NULL";
    }
    if (!db_has_column('motors', 'gps_modem')) {
        $alterParts[] = "ADD COLUMN gps_modem VARCHAR(30) NULL";
    }
    if (!db_has_column('motors', 'server')) {
        $alterParts[] = "ADD COLUMN server VARCHAR(20) NULL";
    }
    if (!$alterParts) {
        return;
    }

    try {
        db()->query('ALTER TABLE motors ' . implode(', ', $alterParts));
    } catch (Throwable $e) {
    }
}

function db_ensure_motors_year_schema(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    if (db_has_column('motors', 'manufacture_year')) {
        return;
    }

    try {
        db()->query("ALTER TABLE motors ADD COLUMN manufacture_year SMALLINT UNSIGNED NULL AFTER color");
    } catch (Throwable $e) {
    }
}

function db_ensure_motors_description_schema(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    if (db_has_column('motors', 'description')) {
        return;
    }

    try {
        db()->query("ALTER TABLE motors ADD COLUMN description VARCHAR(255) NULL AFTER server");
    } catch (Throwable $e) {
    }
}

function db_ensure_motors_tax_schema(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    $alterParts = [];
    if (!db_has_column('motors', 'stnk_tax_due')) {
        $alterParts[] = "ADD COLUMN stnk_tax_due DATE NULL";
    }
    if (!db_has_column('motors', 'regional_tax_due')) {
        $alterParts[] = "ADD COLUMN regional_tax_due DATE NULL";
    }
    if (!$alterParts) {
        return;
    }

    try {
        db()->query('ALTER TABLE motors ' . implode(', ', $alterParts));
    } catch (Throwable $e) {
    }
}

function db_has_table(string $table): bool
{
    $stmt = db()->prepare('SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? LIMIT 1');
    $schema = DB_NAME;
    $stmt->bind_param('ss', $schema, $table);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_row();
    return (bool)$row;
}

function db_ensure_cashflow_schema(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    if (db_has_table('cashflow')) {
        if (!db_has_column('cashflow', 'payment_method')) {
            try {
                db()->query("ALTER TABLE cashflow ADD COLUMN payment_method ENUM('cash','transfer') NOT NULL DEFAULT 'cash' AFTER amount");
            } catch (Throwable $e) {
            }
        }
        return;
    }

    try {
        db()->query("CREATE TABLE cashflow (
          id INT UNSIGNED NOT NULL AUTO_INCREMENT,
          flow_date DATE NOT NULL,
          flow_type ENUM('income','expense') NOT NULL,
          category VARCHAR(50) NOT NULL,
          amount DECIMAL(12,2) NOT NULL,
          payment_method ENUM('cash','transfer') NOT NULL DEFAULT 'cash',
          description VARCHAR(255) NULL,
          ref_table VARCHAR(50) NULL,
          ref_id INT UNSIGNED NULL,
          created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (id),
          KEY idx_cf_date (flow_date),
          KEY idx_cf_type (flow_type),
          KEY idx_cf_category (category),
          KEY idx_cf_ref (ref_table, ref_id)
        ) ENGINE=InnoDB");
    } catch (Throwable $e) {
    }
}

function db_ensure_maintenance_expenses_schema(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    if (db_has_table('maintenance_expenses')) {
        return;
    }

    try {
        db()->query("CREATE TABLE maintenance_expenses (
          id INT UNSIGNED NOT NULL AUTO_INCREMENT,
          expense_date DATE NOT NULL,
          motor_id INT UNSIGNED NULL,
          description VARCHAR(255) NOT NULL,
          amount DECIMAL(12,2) NOT NULL,
          created_by INT UNSIGNED NULL,
          created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (id),
          KEY idx_me_date (expense_date),
          KEY idx_me_motor (motor_id),
          KEY idx_me_created_by (created_by),
          CONSTRAINT fk_me_motor FOREIGN KEY (motor_id) REFERENCES motors(id) ON DELETE SET NULL ON UPDATE CASCADE,
          CONSTRAINT fk_me_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
        ) ENGINE=InnoDB");
    } catch (Throwable $e) {
    }
}

function db_ensure_rental_packages_schema(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    if (db_has_table('rental_packages')) {
        if (!db_has_column('rental_packages', 'is_active')) {
            try {
                db()->query("ALTER TABLE rental_packages ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER default_total");
            } catch (Throwable $e) {
            }
        }
        return;
    }

    try {
        db()->query("CREATE TABLE rental_packages (
          id INT UNSIGNED NOT NULL AUTO_INCREMENT,
          days INT UNSIGNED NOT NULL,
          default_total DECIMAL(12,2) NOT NULL DEFAULT 0,
          is_active TINYINT(1) NOT NULL DEFAULT 1,
          created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (id),
          UNIQUE KEY uq_pkg_days (days),
          KEY idx_pkg_active (is_active)
        ) ENGINE=InnoDB");
    } catch (Throwable $e) {
    }
}

function db_backfill_rental_income_cashflow(): void
{
    db_ensure_cashflow_schema();
    db_ensure_transactions_ktp_schema();

    try {
        db()->query("INSERT INTO cashflow (flow_date, flow_type, category, amount, payment_method, description, ref_table, ref_id)
                     SELECT t.transaction_date, 'income', 'rental', t.total_amount, 'cash',
                            CONCAT('Pendapatan sewa transaksi #', t.id), 'transactions', t.id
                     FROM transactions t
                     LEFT JOIN cashflow c
                       ON c.ref_table = 'transactions'
                      AND c.ref_id = t.id
                      AND c.flow_type = 'income'
                      AND c.category = 'rental'
                     WHERE t.installment_amount >= t.total_amount
                       AND t.total_amount > 0.00001
                       AND c.id IS NULL");
    } catch (Throwable $e) {
    }
}

function db_backfill_transactions_daily_rate_from_totals(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    try {
        db()->query("UPDATE transactions
                     SET daily_rate = ROUND(total_amount / rent_days, 2)
                     WHERE (daily_rate IS NULL OR daily_rate <= 0.00001)
                       AND COALESCE(rent_days, 0) > 0
                       AND COALESCE(total_amount, 0) > 0.00001
                       AND (notes IS NULL OR notes NOT LIKE '%Bawa tunggakan:%')");
    } catch (Throwable $e) {
    }
}
