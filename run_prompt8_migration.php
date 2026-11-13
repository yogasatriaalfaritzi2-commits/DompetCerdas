<?php

declare(strict_types=1);

/**
 * Migration Runner untuk Prompt 8
 */

define('BASE_PATH', __DIR__);
define('APP_PATH', BASE_PATH . '/app');

spl_autoload_register(function (string $class) {
    $prefix = 'App\\';
    $baseDir = APP_PATH . '/';
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) return;
    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
    if (file_exists($file)) require $file;
});

\App\Config\Env::load(BASE_PATH . '/.env');

try {
    $db = \App\Config\Database::getConnection();
    echo "[MIGRATE] Menjalankan migrasi Prompt 8...\n";

    // 1. user_preferences table
    $db->exec("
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
    ");
    echo "  -> Tabel user_preferences siap.\n";

    // 2. budget_recommendations table
    $db->exec("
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
    ");
    echo "  -> Tabel budget_recommendations siap.\n";

    // 3. financial_simulations table
    $db->exec("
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
    ");
    echo "  -> Tabel financial_simulations siap.\n";

    // 4. Safe index creation
    $indexes = [
        'transactions' => [
            'idx_tx_user_type_date' => '(`user_id`, `type`, `transaction_date`)',
            'idx_tx_user_category'  => '(`user_id`, `category_id`)',
            'idx_tx_user_account'   => '(`user_id`, `account_id`)',
        ],
        'bills' => [
            'idx_bills_user_due' => '(`user_id`, `due_date`)',
        ],
        'notifications' => [
            'idx_notif_user_created' => '(`user_id`, `created_at`)',
        ],
    ];

    foreach ($indexes as $table => $idxList) {
        // Ambil index yang sudah ada di tabel
        $existing = $db->query("SHOW INDEX FROM `{$table}`")->fetchAll(PDO::FETCH_ASSOC);
        $existingNames = array_unique(array_column($existing, 'Key_name'));

        foreach ($idxList as $idxName => $cols) {
            if (!in_array($idxName, $existingNames, true)) {
                $db->exec("ALTER TABLE `{$table}` ADD INDEX `{$idxName}` {$cols}");
                echo "  -> Index {$idxName} ditambahkan pada tabel {$table}.\n";
            } else {
                echo "  -> Index {$idxName} sudah ada pada tabel {$table}.\n";
            }
        }
    }

    echo "[SUCCESS] Seluruh migrasi database Prompt 8 sukses dijalankan!\n";
} catch (Throwable $e) {
    echo "[ERROR] Migrasi gagal: " . $e->getMessage() . "\n";
    exit(1);
}
