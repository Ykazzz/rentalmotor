CREATE DATABASE IF NOT EXISTS abil_rental CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE abil_rental;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','employee') NOT NULL DEFAULT 'employee',
  wa_number VARCHAR(30) NULL,
  status ENUM('pending','active','rejected') NOT NULL DEFAULT 'active',
  approved_at DATETIME NULL,
  approved_by INT UNSIGNED NULL,
  rejected_at DATETIME NULL,
  rejected_by INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_users_email (email),
  UNIQUE KEY uniq_users_wa (wa_number)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS motors (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  plate_number VARCHAR(20) NOT NULL,
  model VARCHAR(100) NOT NULL,
  color VARCHAR(50) NULL,
  manufacture_year SMALLINT UNSIGNED NULL,
  gps_phone VARCHAR(30) NULL,
  gps_modem VARCHAR(30) NULL,
  server VARCHAR(20) NULL,
  description VARCHAR(255) NULL,
  daily_rate DECIMAL(12,2) NOT NULL DEFAULT 0,
  status ENUM('available','rented') NOT NULL DEFAULT 'available',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_motors_plate (plate_number)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS transactions (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  transaction_date DATE NOT NULL,
  motor_id INT UNSIGNED NOT NULL,
  employee_id INT UNSIGNED NULL,
  customer_name VARCHAR(120) NOT NULL,
  customer_phone VARCHAR(30) NULL,
  customer_address VARCHAR(255) NULL,
  customer_nik VARCHAR(30) NULL,
  customer_wa VARCHAR(30) NULL,
  ktp_photo_path VARCHAR(255) NULL,
  ktp_description VARCHAR(255) NULL,
  rent_days INT UNSIGNED NOT NULL DEFAULT 1,
  daily_rate DECIMAL(12,2) NOT NULL,
  total_amount DECIMAL(12,2) NOT NULL,
  installment_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  rental_status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  notes VARCHAR(255) NULL,
  source ENUM('web','wa') NOT NULL DEFAULT 'web',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_tx_date (transaction_date),
  KEY idx_tx_motor (motor_id),
  KEY idx_tx_employee (employee_id),
  CONSTRAINT fk_tx_motor FOREIGN KEY (motor_id) REFERENCES motors(id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_tx_employee FOREIGN KEY (employee_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS maintenance_expenses (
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
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cashflow (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  flow_date DATE NOT NULL,
  flow_type ENUM('income','expense') NOT NULL,
  category VARCHAR(50) NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  description VARCHAR(255) NULL,
  ref_table VARCHAR(50) NULL,
  ref_id INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_cf_date (flow_date),
  KEY idx_cf_type (flow_type),
  KEY idx_cf_category (category),
  KEY idx_cf_ref (ref_table, ref_id)
) ENGINE=InnoDB;
