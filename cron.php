<?php

declare(strict_types=1);

/**
 * DompetCerdas - Background Scheduler CLI Runner
 * 
 * Penggunaan di Hosting / Server (Linux Cron):
 * 0 1 * * * php /path/to/DompetCerdas/cron.php >> /path/to/DompetCerdas/storage/cron.log 2>&1
 * 
 * Mekanisme Anti-Eksekusi Ganda:
 * 1. File locking non-blocking (flock LOCK_EX | LOCK_NB) mencegah dua proses cron berjalan bersamaan.
 * 2. Cek kolom `last_run_date` pada tabel recurring_transactions memastikan transaksi tidak diduplikasi
 *    meskipun script cron dijalankan berulang kali pada hari yang sama.
 */

define('BASE_PATH', __DIR__);
define('APP_PATH', BASE_PATH . '/app');

// Autoloader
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
date_default_timezone_set(\App\Config\App::timezone());

$lockFile = BASE_PATH . '/storage/cron.lock';
$fp = fopen($lockFile, 'c+');

if (!$fp || !flock($fp, LOCK_EX | LOCK_NB)) {
    echo "[" . date('Y-m-d H:i:s') . "] CRON_LOCKED: Proses scheduler lain sedang berjalan. Keluar.\n";
    exit(0);
}

echo "[" . date('Y-m-d H:i:s') . "] START_CRON: Memulai eksekusi tugas terjadwal DompetCerdas...\n";

try {
    $planningService = new \App\Services\PlanningService();
    $db = \App\Config\Database::getConnection();

    // 1. Eksekusi Transaksi Berulang untuk semua pengguna
    $res = $planningService->processRecurringTransactions();
    echo "  -> Transaksi berulang diproses: {$res['processed']} transaksi.\n";

    // 2. Evaluasi Notifikasi Tagihan untuk semua pengguna aktif
    $users = $db->query("SELECT id FROM users")->fetchAll(PDO::FETCH_COLUMN);
    $userCount = 0;
    foreach ($users as $uId) {
        $planningService->checkUpcomingBills((int)$uId);
        $userCount++;
    }
    echo "  -> Pengecekan tagihan selesai untuk {$userCount} pengguna.\n";

    echo "[" . date('Y-m-d H:i:s') . "] FINISH_CRON: Seluruh tugas berhasil diselesaikan dengan aman.\n";
} catch (Throwable $e) {
    echo "[" . date('Y-m-d H:i:s') . "] ERROR_CRON: " . $e->getMessage() . "\n";
} finally {
    flock($fp, LOCK_UN);
    fclose($fp);
}
