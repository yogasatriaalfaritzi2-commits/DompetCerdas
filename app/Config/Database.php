<?php

declare(strict_types=1);

namespace App\Config;

use PDO;
use PDOException;
use RuntimeException;

class Database
{
    private static ?PDO $connection = null;
    private static ?bool $ready = null;

    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            $host = Env::get('DB_HOST', '127.0.0.1');
            $port = Env::get('DB_PORT', '3306');
            $db   = Env::get('DB_NAME', 'dompet_cerdas');
            // Wasmer Edge menyuntik DB_USERNAME/DB_PASSWORD; .env lokal memakai DB_USER/DB_PASS.
            $user = Env::get('DB_USER', Env::get('DB_USERNAME', 'root'));
            $pass = Env::get('DB_PASS', Env::get('DB_PASSWORD', ''));
            $charset = Env::get('DB_CHARSET', 'utf8mb4');

            $dsn = "mysql:host={$host};port={$port};dbname={$db};charset={$charset}";

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                // Database jarak jauh bisa tidak merespons (port diblokir firewall).
                // Tanpa batas ini halaman menggantung sampai timeout TCP, bukan balas 503.
                PDO::ATTR_TIMEOUT            => 5,
            ];

            // Server MySQL hosting biasanya memaksa TLS. Kosongkan DB_SSL_CA untuk jaringan lokal (XAMPP).
            $sslCa = (string)(Env::get('DB_SSL_CA', '') ?? '');
            if ($sslCa !== '') {
                $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
                if (Env::get('DB_SSL_VERIFY', true) === false) {
                    $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
                }
            }

            try {
                self::$connection = new PDO($dsn, (string)$user, (string)$pass, $options);
            } catch (PDOException $e) {
                // If running in development, allow catching or show friendly message
                throw new RuntimeException("Koneksi database gagal: " . $e->getMessage(), (int)$e->getCode(), $e);
            }
        }

        return self::$connection;
    }

    public static function checkConnection(): bool
    {
        try {
            self::getConnection();
            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Sama seperti checkConnection(), tapi hasilnya diingat selama request berjalan
     * supaya satu halaman tidak mencoba koneksi berkali-kali saat server mati.
     */
    public static function isReady(): bool
    {
        if (self::$ready === null) {
            self::$ready = self::checkConnection();
        }

        return self::$ready;
    }

    // Skema otomatis untuk database baru (mis. MySQL terkelola Wasmer); no-op bila tabel sudah ada.
    public static function ensureSchema(): void
    {
        $pdo = self::getConnection();
        if ($pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn() === false) {
            $file = dirname(__DIR__, 2) . '/database/migrations/schema_full.sql';
            $sql = (string)file_get_contents($file);
            $clean = [];
            foreach (preg_split('/\r\n|\r|\n/', $sql) ?: [] as $line) {
                $t = trim($line);
                if ($t === '' || str_starts_with($t, '--') || str_starts_with($t, '#')) {
                    continue;
                }
                $clean[] = $line;
            }

            foreach (explode(';', implode("\n", $clean)) as $stmt) {
                $stmt = trim($stmt);
                if ($stmt !== '') {
                    $pdo->exec($stmt);
                }
            }
        }

        // Penambahan aditif Prompt 9 (sesi perangkat, last_login, index audit)
        // tetap diterapkan pada database yang sudah berjalan, tanpa menyentuh data.
        self::ensureSecuritySchema($pdo);
    }

    /**
     * Migrasi aditif idempotent untuk fitur keamanan multi-perangkat.
     * Aman dijalankan berulang: hanya menambah bila belum ada. Kegagalan di
     * sini tidak boleh menggagalkan boot — aplikasi tetap jalan tanpa pelacakan sesi.
     */
    private static function ensureSecuritySchema(PDO $pdo): void
    {
        try {
            $pdo->exec(
                "CREATE TABLE IF NOT EXISTS `user_sessions` (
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
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );

            // Sesi PHP di database: tahan terhadap instance hosting yang berganti/restart.
            $pdo->exec(
                "CREATE TABLE IF NOT EXISTS `php_sessions` (
                    `id` VARCHAR(128) NOT NULL PRIMARY KEY,
                    `data` MEDIUMBLOB NOT NULL,
                    `last_activity` DATETIME NOT NULL,
                    INDEX `idx_php_sessions_activity` (`last_activity`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );

            if ($pdo->query("SHOW COLUMNS FROM `users` LIKE 'last_login_at'")->fetchColumn() === false) {
                $pdo->exec("ALTER TABLE `users` ADD COLUMN `last_login_at` DATETIME NULL AFTER `locked_until`");
            }

            if ($pdo->query("SHOW INDEX FROM `audit_logs` WHERE Key_name = 'idx_audit_logs_user_created'")->fetchColumn() === false) {
                $pdo->exec("ALTER TABLE `audit_logs` ADD INDEX `idx_audit_logs_user_created` (`user_id`, `created_at`)");
            }
        } catch (\Throwable) {
            // Biarkan aplikasi tetap berjalan; SessionService degrade dengan anggun.
        }
    }
}
