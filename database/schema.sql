-- Home Expenses schema (MySQL 8 / MariaDB 10.4+)
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','family') NOT NULL DEFAULT 'admin',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  type ENUM('expense','income') NOT NULL,
  icon VARCHAR(60) NOT NULL DEFAULT 'bi-tag',
  color VARCHAR(20) NOT NULL DEFAULT '#C4A36A',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS income (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  title VARCHAR(160) NOT NULL,
  source VARCHAR(80) NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  income_date DATE NOT NULL,
  income_time TIME NULL,
  payment_method VARCHAR(40) NOT NULL DEFAULT 'cash',
  is_recurring TINYINT(1) NOT NULL DEFAULT 0,
  note TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  KEY idx_income_date (income_date),
  CONSTRAINT fk_income_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS fixed_templates (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(160) NOT NULL,
  category_id INT UNSIGNED NOT NULL,
  default_amount DECIMAL(12,2) NULL,
  due_day TINYINT UNSIGNED NOT NULL DEFAULT 1,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  note TEXT NULL,
  CONSTRAINT fk_fixed_cat FOREIGN KEY (category_id) REFERENCES categories(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS expenses (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  category_id INT UNSIGNED NOT NULL,
  title VARCHAR(160) NOT NULL,
  amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  expense_date DATE NOT NULL,
  expense_time TIME NULL,
  due_date DATE NULL,
  due_time TIME NULL,
  status ENUM('paid','unpaid') NOT NULL DEFAULT 'unpaid',
  payment_method ENUM('cash','bank','easypaisa','jazzcash','card','other') NOT NULL DEFAULT 'cash',
  is_fixed TINYINT(1) NOT NULL DEFAULT 0,
  fixed_template_id INT UNSIGNED NULL,
  fixed_month CHAR(7) NULL,
  attachment VARCHAR(255) NULL,
  note TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  UNIQUE KEY uq_fixed_month (fixed_template_id, fixed_month),
  KEY idx_exp_date (expense_date),
  KEY idx_exp_status (status),
  KEY idx_exp_cat (category_id),
  CONSTRAINT fk_exp_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_exp_cat FOREIGN KEY (category_id) REFERENCES categories(id),
  CONSTRAINT fk_exp_fixed FOREIGN KEY (fixed_template_id) REFERENCES fixed_templates(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS budgets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED NOT NULL,
  month CHAR(7) NOT NULL,
  limit_amount DECIMAL(12,2) NOT NULL,
  UNIQUE KEY uq_budget_cat_month (category_id, month),
  CONSTRAINT fk_budget_cat FOREIGN KEY (category_id) REFERENCES categories(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS savings_goals (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(160) NOT NULL,
  target_amount DECIMAL(12,2) NOT NULL,
  saved_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  target_date DATE NULL,
  target_time TIME NULL,
  note TEXT NULL,
  status ENUM('active','completed','paused') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS committee (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(160) NOT NULL,
  monthly_amount DECIMAL(12,2) NOT NULL,
  total_members INT UNSIGNED NOT NULL,
  start_month CHAR(7) NOT NULL,
  my_turn_month CHAR(7) NOT NULL,
  note TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
  `key` VARCHAR(80) NOT NULL PRIMARY KEY,
  `value` TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS udhaar_people (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  phone VARCHAR(30) NULL,
  note TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_udhaar_person_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS udhaar (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  person_id INT UNSIGNED NULL,
  person_name VARCHAR(120) NOT NULL,
  type ENUM('lena','dena') NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  paid_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  date DATE NOT NULL,
  entry_time TIME NULL,
  due_date DATE NULL,
  due_time TIME NULL,
  payment_method VARCHAR(40) NOT NULL DEFAULT 'cash',
  status ENUM('pending','settled') NOT NULL DEFAULT 'pending',
  note TEXT NULL,
  KEY idx_udhaar_person (person_id),
  KEY idx_udhaar_status (status, type),
  KEY idx_udhaar_due (status, due_date),
  CONSTRAINT fk_udhaar_person FOREIGN KEY (person_id) REFERENCES udhaar_people(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS udhaar_payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  udhaar_id INT UNSIGNED NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  paid_date DATE NOT NULL,
  paid_time TIME NOT NULL,
  payment_method VARCHAR(40) NOT NULL DEFAULT 'cash',
  note TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_udhaar_pay_entry (udhaar_id),
  CONSTRAINT fk_udhaar_pay_entry FOREIGN KEY (udhaar_id) REFERENCES udhaar(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
