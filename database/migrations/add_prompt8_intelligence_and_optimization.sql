-- ===================================================================
-- Migration: Prompt 8 - Advanced Financial Intelligence & Personalization
-- DompetCerdas Database Schema Update
--
-- Jalankan dengan memilih database lebih dulu (berkas ini tidak lagi
-- memaksa `USE dompet_cerdas` supaya bisa dipakai di hosting):
--   mysql -h HOST -u USER -p NAMA_DATABASE < database/migrations/add_prompt8_intelligence_and_optimization.sql
-- Instalasi baru cukup memakai schema_full.sql, yang sudah memuat semua
-- tabel dan index di bawah ini.
-- ===================================================================

-- 1. TABEL PREFERENSI PERSONALISASI PENGGUNA (user_preferences)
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
    `ai_enabled` TINYINT(1) NOT NULL DEFAULT 1,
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

-- 2. TABEL REKOMENDASI ANGGARAN (budget_recommendations)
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

-- 3. TABEL SIMULASI KEUANGAN (financial_simulations)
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

-- 4. OPTIMASI INDEX PADA TABEL-TABEL UTAMA (IF NOT EXISTS pattern via alter/procedure or safe ignores)
-- Note: MySQL 8+ mendukung penambahan index dengan aman jika belum ada
-- Index untuk pencarian & filtering transaksi
ALTER TABLE `transactions` 
    ADD INDEX `idx_tx_user_type_date` (`user_id`, `type`, `transaction_date`),
    ADD INDEX `idx_tx_user_category` (`user_id`, `category_id`),
    ADD INDEX `idx_tx_user_account` (`user_id`, `account_id`);

-- Index untuk filter tagihan dan tanggal jatuh tempo
ALTER TABLE `bills`
    ADD INDEX `idx_bills_user_due` (`user_id`, `due_date`);

-- Index untuk notifikasi berdasarkan waktu dan tipe
ALTER TABLE `notifications`
    ADD INDEX `idx_notif_user_created` (`user_id`, `created_at`);
