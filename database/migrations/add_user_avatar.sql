-- Foto profil pengguna.
-- Kolom `avatar` sudah terdaftar pada schema_full.sql; pernyataan di bawah aman dijalankan ulang
-- pada instalasi lama yang belum memilikinya (MariaDB mendukung IF NOT EXISTS).

ALTER TABLE `users`
    ADD COLUMN IF NOT EXISTS `avatar` VARCHAR(255) NULL AFTER `email`;
