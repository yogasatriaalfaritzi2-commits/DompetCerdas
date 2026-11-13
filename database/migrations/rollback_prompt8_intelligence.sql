-- ===================================================================
-- Rollback Migration: Prompt 8 - Advanced Financial Intelligence
-- DompetCerdas Database Schema Rollback
--
-- PERINGATAN: berkas ini MENGHAPUS TABEL. Pilih database target dengan
-- sadar, misalnya: mysql -h HOST -u USER -p NAMA_DATABASE < berkas-ini
-- ===================================================================

DROP TABLE IF EXISTS `financial_simulations`;
DROP TABLE IF EXISTS `budget_recommendations`;
DROP TABLE IF EXISTS `user_preferences`;

-- Hapus index tambahan
ALTER TABLE `transactions` 
    DROP INDEX IF EXISTS `idx_tx_user_type_date`,
    DROP INDEX IF EXISTS `idx_tx_user_category`,
    DROP INDEX IF EXISTS `idx_tx_user_account`;

ALTER TABLE `bills`
    DROP INDEX IF EXISTS `idx_bills_user_due`;

ALTER TABLE `notifications`
    DROP INDEX IF EXISTS `idx_notif_user_created`;
