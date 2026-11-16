-- ===================================================================
-- Migration: Prompt 9 - Security, Privacy & Audit (sesi multi-perangkat)
-- DompetCerdas Database Schema Update (ADITIF, aman dijalankan ulang)
--
-- Tidak menghapus tabel/kolom/data apa pun. Hanya menambah:
--   * tabel `user_sessions`  (pelacakan perangkat & sesi aktif)
--   * kolom `users.last_login_at`
--   * index `audit_logs.idx_audit_logs_user_created` (paginasi aktivitas)
--
-- Jalankan dengan memilih database lebih dulu (tanpa memaksa USE):
--   mysql -h HOST -u USER -p NAMA_DATABASE < database/migrations/add_prompt9_security_sessions.sql
--
-- Instalasi baru cukup memakai schema_full.sql (sudah memuat semua ini).
-- Pada hosting, Database::ensureSecuritySchema() menerapkan perubahan yang
-- sama secara otomatis saat boot, jadi berkas ini opsional/untuk dokumentasi.
-- ===================================================================

-- 1. TABEL SESI PERANGKAT (user_sessions)
-- session_hash = SHA-256 dari PHP session id; token sesi mentah tidak disimpan.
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

-- 2. KOLOM users.last_login_at (hanya bila belum ada)
SET @dc_sql := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'last_login_at') = 0,
    'ALTER TABLE `users` ADD COLUMN `last_login_at` DATETIME NULL AFTER `locked_until`', 'SELECT 1');
PREPARE dc_st FROM @dc_sql; EXECUTE dc_st; DEALLOCATE PREPARE dc_st;

-- 3. INDEX paginasi audit log (hanya bila belum ada)
SET @dc_sql := IF((SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'audit_logs' AND index_name = 'idx_audit_logs_user_created') = 0,
    'ALTER TABLE `audit_logs` ADD INDEX `idx_audit_logs_user_created` (`user_id`, `created_at`)', 'SELECT 1');
PREPARE dc_st FROM @dc_sql; EXECUTE dc_st; DEALLOCATE PREPARE dc_st;