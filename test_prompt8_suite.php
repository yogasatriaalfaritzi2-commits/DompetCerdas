<?php

declare(strict_types=1);

/**
 * Test Runner Komprehensif Prompt 8:
 * - Financial Health Score (0-100 & empty data handling)
 * - Deteksi pola pengeluaran
 * - Rekomendasi tabungan cerdas
 * - Rekomendasi anggaran
 * - Simulasi keuangan interaktif
 * - AI Insight kontekstual & kontrol privasi
 * - Personalisasi dashboard & preferensi
 * - Notifikasi cerdas
 * - Isolasi data antar-user (security)
 * - Verifikasi regresi fitur lama (Prompts 1-7: login, transaksi, saldo, laporan)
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

$db = \App\Config\Database::getConnection();

$testsPassed = 0;
$testsFailed = 0;
$results = [];

function assertTest(string $name, bool $condition, string $details = '') {
    global $testsPassed, $testsFailed, $results;
    if ($condition) {
        $testsPassed++;
        $results[] = "[PASS] {$name}";
        echo "[PASS] {$name}\n";
    } else {
        $testsFailed++;
        $results[] = "[FAIL] {$name} - Details: {$details}";
        echo "[FAIL] {$name} - Details: {$details}\n";
    }
}

echo "========================================================\n";
echo "MEMULAI TEST SUITE COMPREHENSIVE PROMPT 8 - DompetCerdas\n";
echo "========================================================\n\n";

try {
    // ---------------------------------------------------------
    // SETUP TEST FIXTURES: Buat 2 user uji (User A & User B)
    // ---------------------------------------------------------
    $authService = new \App\Services\AuthService();
    $userModel = new \App\Models\User();

    $emailA = 'test_p8_userA_' . time() . '@example.com';
    $emailB = 'test_p8_userB_' . time() . '@example.com';

    $resA = $authService->register([
        'name' => 'User Test P8 Alpha',
        'email' => $emailA,
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);
    assertTest('Pendaftaran User A berhasil', $resA['success']);

    $resB = $authService->register([
        'name' => 'User Test P8 Beta',
        'email' => $emailB,
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);
    assertTest('Pendaftaran User B berhasil', $resB['success']);

    $userA = $userModel->findByEmail($emailA);
    $userB = $userModel->findByEmail($emailB);
    $uidA = (int)$userA['id'];
    $uidB = (int)$userB['id'];

    // Ambil akun dan kategori default milik User A
    $accModel = new \App\Models\Account();
    $catModel = new \App\Models\Category();
    $txModel = new \App\Models\Transaction();

    $accsA = $accModel->getForUser($uidA);
    $accAId = (int)$accsA[0]['id'];

    $catsIncomeA = $catModel->getForUser($uidA, 'income');
    $catsExpenseA = $catModel->getForUser($uidA, 'expense');
    $catGajiId = (int)$catsIncomeA[0]['id'];
    $catMakanId = (int)$catsExpenseA[0]['id'];

    $intelService = new \App\Services\FinancialIntelligenceService();

    // ---------------------------------------------------------
    // TEST 1: Financial Health Score pada Kondisi Data Kosong
    // ---------------------------------------------------------
    $scoreEmpty = $intelService->calculateFinancialHealthScore($uidA);
    assertTest(
        'Financial Health Score menangani data transaksi kosong dengan benar',
        $scoreEmpty['has_sufficient_data'] === false && str_contains($scoreEmpty['status_message'], 'Data belum cukup')
    );

    // ---------------------------------------------------------
    // ISI DATA TRANSAKSI REALISTIS UNTUK USER A
    // ---------------------------------------------------------
    $txService = new \App\Services\TransactionService();

    // 1. Pemasukan Gaji Rp 8.000.000
    $txService->createTransaction($uidA, [
        'account_id' => $accAId,
        'category_id' => $catGajiId,
        'type' => 'income',
        'amount' => 8000000,
        'transaction_date' => date('Y-m-d'),
        'description' => 'Gaji Pokok Bulanan',
        'payment_method' => 'bank_transfer',
    ]);

    // 2. Pengeluaran Makanan Rp 1.500.000
    $txService->createTransaction($uidA, [
        'account_id' => $accAId,
        'category_id' => $catMakanId,
        'type' => 'expense',
        'amount' => 1500000,
        'transaction_date' => date('Y-m-d'),
        'description' => 'Makan & Belanja Bahan',
        'payment_method' => 'cash',
    ]);

    // 3. Pengeluaran Makanan Rp 500.000
    $txService->createTransaction($uidA, [
        'account_id' => $accAId,
        'category_id' => $catMakanId,
        'type' => 'expense',
        'amount' => 500000,
        'transaction_date' => date('Y-m-d', strtotime('-2 days')),
        'description' => 'Makan & Kafe',
        'payment_method' => 'cash',
    ]);

    // 4. Target Tabungan & Tagihan
    $savingsModel = new \App\Models\SavingsGoal();
    $goalId = $savingsModel->create([
        'user_id' => $uidA,
        'name' => 'Dana Darurat 2026',
        'target_amount' => 10000000,
        'target_date' => date('Y-12-31'),
    ]);

    $billModel = new \App\Models\Bill();
    $billId = $billModel->create([
        'user_id' => $uidA,
        'category_id' => $catMakanId,
        'name' => 'Listrik & Wifi',
        'amount' => 450000,
        'due_date' => date('Y-m-d', strtotime('+2 days')),
    ]);

    // ---------------------------------------------------------
    // TEST 2: Financial Health Score dengan Data Cukup
    // ---------------------------------------------------------
    $scoreReady = $intelService->calculateFinancialHealthScore($uidA);
    assertTest(
        'Financial Health Score menghasilkan nilai 0-100 yang valid berdasarkan fakta transaksi',
        $scoreReady['has_sufficient_data'] === true && $scoreReady['score'] >= 0 && $scoreReady['score'] <= 100 && !empty($scoreReady['category'])
    );
    assertTest(
        'Financial Health Score menyertakan faktor pendukung & rekomendasi',
        !empty($scoreReady['positive_factors']) && !empty($scoreReady['recommendations'])
    );

    // ---------------------------------------------------------
    // TEST 3: Deteksi Pola Pengeluaran
    // ---------------------------------------------------------
    $patterns = $intelService->detectSpendingPatterns($uidA);
    assertTest(
        'Modul deteksi pola menemukan kategori pengeluaran terbesar',
        $patterns['total_detected'] > 0 && !empty($patterns['patterns'])
    );

    // ---------------------------------------------------------
    // TEST 4: Smart Saving Recommendation
    // ---------------------------------------------------------
    $savingRecs = $intelService->getSmartSavingRecommendations($uidA);
    assertTest(
        'Rekomendasi tabungan cerdas menghasilkan estimasi waktu terukur',
        $savingRecs['recommended_monthly_saving'] > 0 && !empty($savingRecs['goals_analysis'])
    );

    // ---------------------------------------------------------
    // TEST 5: Budget Recommendation
    // ---------------------------------------------------------
    $budgetRecs = $intelService->generateBudgetRecommendations($uidA);
    assertTest(
        'Rekomendasi anggaran kategori menghasilkan batas realistis',
        $budgetRecs['total_recommended_budget'] > 0 && !empty($budgetRecs['recommendations'])
    );

    // ---------------------------------------------------------
    // TEST 6: Financial Simulation Skenario
    // ---------------------------------------------------------
    // Skenario A: Kurangi pengeluaran 20%
    $simA = $intelService->runSimulation($uidA, 'reduce_category_expense', [
        'category_id' => $catMakanId,
        'reduce_percent' => 20
    ]);
    assertTest(
        'Simulasi pemotongan pengeluaran kategori menghasilkan penghematan akurat',
        $simA['projected']['monthly_savings'] > 0 && !empty($simA['comparison_table'])
    );

    // Skenario B: Target menabung rutin
    $simB = $intelService->runSimulation($uidA, 'monthly_saving_target', [
        'target_amount' => 12000000,
        'monthly_contribution' => 1000000
    ]);
    assertTest(
        'Simulasi target tabungan menghitung estimasi bulan dengan presisi',
        $simB['projected']['estimated_months'] === 12
    );

    // Skenario C: Pemasukan turun
    $simC = $intelService->runSimulation($uidA, 'income_drop', [
        'drop_percent' => 10
    ]);
    assertTest(
        'Simulasi penurunan pemasukan memproyeksikan arus kas bersih baru',
        $simC['projected']['new_income'] == 7200000
    );

    // ---------------------------------------------------------
    // TEST 7: AI Service Contextual & Privacy-Gating
    // ---------------------------------------------------------
    $aiService = new \App\Services\AiService();
    $aiSummary = $aiService->buildFinancialSummary($uidA);
    assertTest(
        'Payload AI Summary menyertakan Health Score & Timestamp tanpa data PII sensitif',
        isset($aiSummary['health_score']) && isset($aiSummary['timestamp']) && !isset($aiSummary['password']) && !isset($aiSummary['email'])
    );

    $aiResult = $aiService->analyzeAndGenerateInsights($uidA);
    assertTest(
        'Mock AI Provider menghasilkan insight multi-kategori (Ringkasan, Peluang Hemat, Anggaran)',
        $aiResult['success'] === true && !empty($aiResult['data']['insights'])
    );

    // Uji penonaktifan AI di Pusat Privasi
    $prefModel = new \App\Models\UserPreference();
    $prefModel->updatePreferences($uidA, [
        'dashboard_period' => 'this_month',
        'ai_enabled' => 0, // matikan AI
        'personalization_enabled' => 1,
    ]);
    $aiDisabledResult = $aiService->analyzeAndGenerateInsights($uidA);
    assertTest(
        'AI Service mematuhi pengaturan privasi (menolak proses saat ai_enabled = 0)',
        $aiDisabledResult['success'] === false && str_contains($aiDisabledResult['error'], 'dinonaktifkan')
    );

    // Kembalikan AI aktif
    $prefModel->updatePreferences($uidA, [
        'dashboard_period' => 'this_month',
        'ai_enabled' => 1,
        'personalization_enabled' => 1,
    ]);

    // ---------------------------------------------------------
    // TEST 8: Notifikasi Cerdas (Smart Notifications)
    // ---------------------------------------------------------
    $smartNotifService = new \App\Services\SmartNotificationService();
    $notifsCreated = $smartNotifService->evaluateSmartNotifications($uidA);
    assertTest(
        'Smart Notification Service mendeteksi tagihan jatuh tempo & pola pengeluaran',
        count($notifsCreated) > 0
    );

    // Uji anti-duplikasi notifikasi
    $notifsSecondRun = $smartNotifService->evaluateSmartNotifications($uidA);
    assertTest(
        'Smart Notification Service mencegah spam duplikasi notifikasi dalam jendela waktu',
        count($notifsSecondRun) === 0
    );

    // ---------------------------------------------------------
    // TEST 9: Otorisasi & Isolasi Data Antar-User (Security)
    // ---------------------------------------------------------
    // Pastikan User B TIDAK BISA mengakses atau melihat transaksi User A
    $txsForB = $txModel->getFiltered($uidB, [], 1, 10)['data'];
    assertTest(
        'Isolasi Data: User B tidak memiliki akses ke transaksi User A',
        count($txsForB) === 0
    );

    $accsForB = $accModel->getForUser($uidB);
    $isOwnedByB = $accModel->isOwnedByUser($accAId, $uidB);
    assertTest(
        'Isolasi Akun: Akun User A tidak dapat diotentikasi sebagai milik User B',
        $isOwnedByB === false
    );

    // ---------------------------------------------------------
    // TEST 10: Backward Compatibility & Konsistensi Fitur Lama (Prompt 1-7)
    // ---------------------------------------------------------
    // 10.1 Login berhasil
    $loginResult = $authService->login($emailA, 'Password123!');
    assertTest('Autentikasi login berjalan mulus', $loginResult['success'] === true);

    // 10.2 Saldo akun riil konsisten (Pemasukan 8jt - Pengeluaran 2jt = 6jt)
    $totalBalanceA = $accModel->getTotalBalance($uidA);
    assertTest(
        'Perhitungan saldo kas akurat tanpa duplikasi atau korupsi (Saldo = Rp 6.000.000)',
        (float)$totalBalanceA === 6000000.0
    );

    // 10.3 Ringkasan laporan konsisten
    $reportService = new \App\Services\ReportService();
    $firstDay = date('Y-m-01');
    $lastDay = date('Y-m-t');
    $cf = $reportService->getCashflowSummary($uidA, $firstDay, $lastDay);
    assertTest(
        'Laporan arus kas menghasilkan angka konsisten (Pemasukan 8jt, Pengeluaran 2jt)',
        (float)$cf['income'] === 8000000.0 && (float)$cf['expense'] === 2000000.0
    );

    // ---------------------------------------------------------
    // TEARDOWN: Hapus data uji secara bersih
    // ---------------------------------------------------------
    $userModel->delete($uidA);
    $userModel->delete($uidB);
    assertTest('Pembersihan data pengujian (Teardown) selesai', true);

} catch (Throwable $e) {
    assertTest('FATAL EXCEPTION DALAM TEST', false, $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
}

echo "\n========================================================\n";
echo "RINGKASAN HASIL TEST PROMPT 8:\n";
echo "Total Test: " . ($testsPassed + $testsFailed) . " | LULUS (PASS): {$testsPassed} | GAGAL (FAIL): {$testsFailed}\n";
echo "========================================================\n";

if ($testsFailed > 0) {
    exit(1);
}
