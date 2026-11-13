-- Migration: Tambah tabel ai_rate_limits untuk pembatasan permintaan AI
-- DompetCerdas - Prompt 6

CREATE TABLE IF NOT EXISTS `ai_rate_limits` (
    `id`             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`        BIGINT UNSIGNED NOT NULL,
    `requests_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `window_start`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `created_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_ai_rate_limits_user` (`user_id`),
    CONSTRAINT `fk_ai_rate_limits_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
