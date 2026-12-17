-- ===================================================================
-- DompetCerdas - Skema Database & Migrasi Lengkap (MySQL 8+ / MariaDB)
--
-- Berkas ini sengaja TIDAK berisi `CREATE DATABASE` / `USE`, supaya bisa
-- diimpor ke nama database apa pun yang diberikan hosting:
--   mysql -h HOST -u USER -p NAMA_DATABASE < database/migrations/schema_full.sql
-- Semua statement memakai IF NOT EXISTS sehingga aman dijalankan ulang.
-- ===================================================================

-- 1. TABEL PENGGUNA (users)
CREATE TABLE IF NOT EXISTS `users` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `avatar` VARCHAR(255) NULL,
    `phone` VARCHAR(25) NULL,
    `failed_login_attempts` INT UNSIGNED NOT NULL DEFAULT 0,
    `locked_until` DATETIME NULL,
    `last_login_at` DATETIME NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. TABEL REKENING / DOMPET KAS (accounts)
CREATE TABLE IF NOT EXISTS `accounts` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `provider` VARCHAR(50) NULL,
    `type` ENUM('cash', 'bank', 'ewallet', 'investment', 'credit') NOT NULL DEFAULT 'bank',
    `account_number` VARCHAR(50) NULL,
    `balance` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `color` VARCHAR(20) DEFAULT '#0d6efd',
    `icon` VARCHAR(50) DEFAULT 'bi-wallet2',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_accounts_user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. TABEL KATEGORI TRANSAKSI (categories)
CREATE TABLE IF NOT EXISTS `categories` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED NULL,
    `name` VARCHAR(50) NOT NULL,
    `type` ENUM('income', 'expense') NOT NULL,
    `icon` VARCHAR(50) DEFAULT 'bi-tag',
    `color` VARCHAR(20) DEFAULT '#0d6efd',
    `is_default` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_categories_user_id` (`user_id`),
    INDEX `idx_categories_type` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. TABEL TRANSAKSI KEUANGAN (transactions)
CREATE TABLE IF NOT EXISTS `transactions` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `account_id` BIGINT UNSIGNED NULL,
    `to_account_id` BIGINT UNSIGNED NULL,
    `payment_method` VARCHAR(50) NOT NULL DEFAULT 'cash',
    `category_id` BIGINT UNSIGNED NULL,
    `type` ENUM('income', 'expense', 'transfer') NOT NULL,
    `amount` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `transaction_date` DATE NOT NULL,
    `description` TEXT NULL,
    `attachment` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`account_id`) REFERENCES `accounts`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`to_account_id`) REFERENCES `accounts`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL,
    INDEX `idx_transactions_user_date` (`user_id`, `transaction_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. TABEL UTANG & PIUTANG (debts)
CREATE TABLE IF NOT EXISTS `debts` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `type` ENUM('debt', 'receivable') NOT NULL,
    `counterparty` VARCHAR(100) NOT NULL,
    `description` VARCHAR(255) NULL,
    `amount` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `due_date` DATE NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_debts_user_type` (`user_id`, `type`),
    INDEX `idx_debts_due` (`due_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5b. TABEL RIWAYAT PEMBAYARAN UTANG/PIUTANG (debt_payments)
CREATE TABLE IF NOT EXISTS `debt_payments` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `debt_id` BIGINT UNSIGNED NOT NULL,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `amount` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `payment_date` DATE NOT NULL,
    `notes` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`debt_id`) REFERENCES `debts`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_debt_payments_debt` (`debt_id`),
    INDEX `idx_debt_payments_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. TABEL TARGET TABUNGAN / IMPIAN (savings_goals)
CREATE TABLE IF NOT EXISTS `savings_goals` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `target_amount` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `current_amount` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `target_date` DATE NULL,
    `color` VARCHAR(20) DEFAULT '#198754',
    `icon` VARCHAR(50) DEFAULT 'bi-piggy-bank',
    `status` ENUM('active', 'achieved', 'cancelled') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_savings_goals_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. TABEL KONTRIBUSI TABUNGAN (savings_contributions)
CREATE TABLE IF NOT EXISTS `savings_contributions` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `savings_goal_id` BIGINT UNSIGNED NOT NULL,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `account_id` BIGINT UNSIGNED NULL,
    `amount` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `contribution_date` DATE NOT NULL,
    `notes` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`savings_goal_id`) REFERENCES `savings_goals`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`account_id`) REFERENCES `accounts`(`id`) ON DELETE SET NULL,
    INDEX `idx_contributions_goal` (`savings_goal_id`),
    INDEX `idx_contributions_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. TABEL TRANSAKSI BERULANG (recurring_transactions)
CREATE TABLE IF NOT EXISTS `recurring_transactions` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `account_id` BIGINT UNSIGNED NULL,
    `category_id` BIGINT UNSIGNED NULL,
    `type` ENUM('income', 'expense') NOT NULL,
    `amount` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `frequency` ENUM('daily', 'weekly', 'monthly', 'yearly') NOT NULL DEFAULT 'monthly',
    `start_date` DATE NOT NULL,
    `end_date` DATE NULL,
    `last_run_date` DATE NULL,
    `description` VARCHAR(255) NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`account_id`) REFERENCES `accounts`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL,
    INDEX `idx_recurring_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. TABEL TAGIHAN / PENGINGAT PEMBAYARAN (bills)
CREATE TABLE IF NOT EXISTS `bills` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `category_id` BIGINT UNSIGNED NULL,
    `name` VARCHAR(100) NOT NULL,
    `amount` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `due_date` DATE NOT NULL,
    `frequency` ENUM('once', 'monthly', 'yearly') NOT NULL DEFAULT 'monthly',
    `status` ENUM('unpaid', 'paid', 'overdue') NOT NULL DEFAULT 'unpaid',
    `paid_at` DATETIME NULL,
    `reminder_days` TINYINT UNSIGNED NOT NULL DEFAULT 3,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL,
    INDEX `idx_bills_user_status` (`user_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. TABEL NOTIFIKASI PENGGUNA (notifications)
CREATE TABLE IF NOT EXISTS `notifications` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `title` VARCHAR(150) NOT NULL,
    `message` TEXT NOT NULL,
    `type` ENUM('info', 'warning', 'success', 'danger') NOT NULL DEFAULT 'info',
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `action_url` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_notifications_user` (`user_id`, `is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. TABEL LOG AUDIT AKTIVITAS & KEAMANAN (audit_logs)
CREATE TABLE IF NOT EXISTS `audit_logs` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED NULL,
    `action` VARCHAR(50) NOT NULL,
    `entity` VARCHAR(50) NOT NULL,
    `entity_id` BIGINT UNSIGNED NULL,
    `details` TEXT NULL,
    `ip_address` VARCHAR(45) NULL,
    `user_agent` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    INDEX `idx_audit_logs_user` (`user_id`),
    INDEX `idx_audit_logs_action` (`action`),
    INDEX `idx_audit_logs_user_created` (`user_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 17. SESI PERANGKAT PENGGUNA (user_sessions) — Pusat Keamanan multi-perangkat.
-- session_hash = SHA-256 dari PHP session id, sehingga token sesi mentah tidak
-- pernah tersimpan di database (kebocoran DB tidak langsung membajak sesi).
CREATE TABLE IF NOT EXISTS `user_sessions` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `session_hash` CHAR(64) NOT NULL,
    `ip_address` VARCHAR(45) NULL,
    `user_agent` VARCHAR(500) NULL,
    `device_label` VARCHAR(120) NULL,
    `last_activity` DATETIME NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `revoked_at` DATETIME NULL,
    UNIQUE KEY `uq_user_sessions_hash` (`session_hash`),
    INDEX `idx_user_sessions_user` (`user_id`),
    INDEX `idx_user_sessions_activity` (`last_activity`),
    CONSTRAINT `fk_user_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. TABEL PREFERENSI PERSONALISASI PENGGUNA (user_preferences)
CREATE TABLE IF NOT EXISTS `user_preferences` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `dashboard_period` VARCHAR(20) NOT NULL DEFAULT 'this_month',
    `widget_health_score` TINYINT(1) NOT NULL DEFAULT 1,
    `widget_spending_patterns` TINYINT(1) NOT NULL DEFAULT 1,
    `widget_saving_recommendations` TINYINT(1) NOT NULL DEFAULT 1,
    `widget_budget_recommendations` TINYINT(1) NOT NULL DEFAULT 1,
    `widget_quick_simulation` TINYINT(1) NOT NULL DEFAULT 1,
    `widget_trend_chart` TINYINT(1) NOT NULL DEFAULT 1,
    `widget_accounts_list` TINYINT(1) NOT NULL DEFAULT 1,
    `widget_recent_transactions` TINYINT(1) NOT NULL DEFAULT 1,
    `personalization_enabled` TINYINT(1) NOT NULL DEFAULT 1,
    `notif_budget_alert` TINYINT(1) NOT NULL DEFAULT 1,
    `notif_bill_due` TINYINT(1) NOT NULL DEFAULT 1,
    `notif_savings_target` TINYINT(1) NOT NULL DEFAULT 1,
    `notif_spending_increase` TINYINT(1) NOT NULL DEFAULT 1,
    `notif_pattern_change` TINYINT(1) NOT NULL DEFAULT 1,
    `notif_monthly_summary` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_user_preferences_user` (`user_id`),
    CONSTRAINT `fk_user_preferences_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. TABEL REKOMENDASI ANGGARAN (budget_recommendations)
CREATE TABLE IF NOT EXISTS `budget_recommendations` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `category_id` BIGINT UNSIGNED NOT NULL,
    `recommended_amount` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `historical_average` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `rationale` TEXT NULL,
    `period_month` INT NOT NULL,
    `period_year` INT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_budget_rec_user` (`user_id`, `period_year`, `period_month`),
    CONSTRAINT `fk_budget_rec_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_budget_rec_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. TABEL SIMULASI KEUANGAN (financial_simulations)
CREATE TABLE IF NOT EXISTS `financial_simulations` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `title` VARCHAR(150) NOT NULL,
    `scenario_type` VARCHAR(50) NOT NULL,
    `parameters` JSON NOT NULL,
    `results` JSON NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_simulations_user` (`user_id`),
    CONSTRAINT `fk_simulations_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. SESI PHP DI DATABASE (php_sessions)
-- Menyimpan data sesi PHP agar tetap hidup saat instance hosting berganti/restart.
-- Tanpa ini, berkas sesi yang hilang membuat pengguna tiba-tiba diminta login lagi.
CREATE TABLE IF NOT EXISTS `php_sessions` (
    `id` VARCHAR(128) NOT NULL PRIMARY KEY,
    `data` MEDIUMBLOB NOT NULL,
    `last_activity` DATETIME NOT NULL,
    INDEX `idx_php_sessions_activity` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. INDEX OPTIMASI
-- Dibuat hanya bila belum ada, sehingga seluruh berkas ini aman dijalankan ulang.
SET @dc_sql := IF((SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'transactions' AND index_name = 'idx_tx_user_type_date') = 0,
    'ALTER TABLE `transactions` ADD INDEX `idx_tx_user_type_date` (`user_id`, `type`, `transaction_date`)', 'SELECT 1');
PREPARE dc_st FROM @dc_sql; EXECUTE dc_st; DEALLOCATE PREPARE dc_st;

SET @dc_sql := IF((SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'transactions' AND index_name = 'idx_tx_user_category') = 0,
    'ALTER TABLE `transactions` ADD INDEX `idx_tx_user_category` (`user_id`, `category_id`)', 'SELECT 1');
PREPARE dc_st FROM @dc_sql; EXECUTE dc_st; DEALLOCATE PREPARE dc_st;

SET @dc_sql := IF((SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'transactions' AND index_name = 'idx_tx_user_account') = 0,
    'ALTER TABLE `transactions` ADD INDEX `idx_tx_user_account` (`user_id`, `account_id`)', 'SELECT 1');
PREPARE dc_st FROM @dc_sql; EXECUTE dc_st; DEALLOCATE PREPARE dc_st;

SET @dc_sql := IF((SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'bills' AND index_name = 'idx_bills_user_due') = 0,
    'ALTER TABLE `bills` ADD INDEX `idx_bills_user_due` (`user_id`, `due_date`)', 'SELECT 1');
PREPARE dc_st FROM @dc_sql; EXECUTE dc_st; DEALLOCATE PREPARE dc_st;

SET @dc_sql := IF((SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'notifications' AND index_name = 'idx_notif_user_created') = 0,
    'ALTER TABLE `notifications` ADD INDEX `idx_notif_user_created` (`user_id`, `created_at`)', 'SELECT 1');
PREPARE dc_st FROM @dc_sql; EXECUTE dc_st; DEALLOCATE PREPARE dc_st;
