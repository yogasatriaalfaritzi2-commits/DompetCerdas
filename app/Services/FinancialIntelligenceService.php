<?php

declare(strict_types=1);

namespace App\Services;

use App\Config\Database;
use App\Models\Transaction;
use App\Models\Bill;
use App\Models\SavingsGoal;
use App\Models\Debt;
use App\Models\Account;
use PDO;

/**
 * FinancialIntelligenceService
 * Menghitung Smart Financial Health Score (0-100), Deteksi Pola Pengeluaran,
 * Rekomendasi Tabungan Cerdas, Rekomendasi Anggaran, dan Simulasi Skenario Keuangan.
 * Semua perhitungan berbasis data transaksi nyata tanpa nilai acak/dummy.
 */
class FinancialIntelligenceService
{
    private PDO $db;
    private Transaction $txModel;
    private Bill $billModel;
    private SavingsGoal $savingsModel;
    private Debt $debtModel;
    private Account $accountModel;

    public function __construct()
    {
        $this->db = Database::getConnection();
        $this->txModel = new Transaction();
        $this->billModel = new Bill();
        $this->savingsModel = new SavingsGoal();
        $this->debtModel = new Debt();
        $this->accountModel = new Account();
    }

    // =========================================================================
    // 1. SMART FINANCIAL HEALTH SCORE (0 - 100)
    // =========================================================================

    /**
     * Menghitung Skor Kesehatan Finansial (0-100) berbasis 6 pilar objektif:
     * 1. Rasio Pengeluaran terhadap Pemasukan (Bobot 25 poin)
     * 2. Stabilitas & Konsistensi Tabungan (Bobot 20 poin)
     * 3. Progres Target Tabungan & Dana Tersisa (Bobot 20 poin)
     * 4. Kedisiplinan Kewajiban & Tagihan (Bobot 15 poin)
     * 5. Manajemen Utang / Liabilitas (Bobot 10 poin)
     * 6. Ketahanan Dana Kas (Cash Buffer) (Bobot 10 poin)
     */
    public function calculateFinancialHealthScore(int $userId): array
    {
        // Cek kecukupan data transaksi historis
        $stmtCount = $this->db->prepare("
            SELECT COUNT(*) AS total_tx,
                   COALESCE(SUM(CASE WHEN type = 'income' THEN 1 ELSE 0 END), 0) AS income_tx,
                   COALESCE(SUM(CASE WHEN type = 'expense' THEN 1 ELSE 0 END), 0) AS expense_tx
            FROM transactions
            WHERE user_id = :uid
        ");
        $stmtCount->execute(['uid' => $userId]);
        $txCounts = $stmtCount->fetch();

        $totalTx = (int)($txCounts['total_tx'] ?? 0);
        $incomeTx = (int)($txCounts['income_tx'] ?? 0);
        $expenseTx = (int)($txCounts['expense_tx'] ?? 0);

        // Jika transaksi masih sangat sedikit (< 3 total atau tanpa pemasukan/pengeluaran), beri status data belum cukup
        if ($totalTx < 3 || ($incomeTx === 0 && $expenseTx === 0)) {
            return [
                'has_sufficient_data' => false,
                'status_message'     => 'Data belum cukup untuk menghitung skor secara akurat.',
                'score'              => 0,
                'category'           => 'Belum Ada Penilaian',
                'category_badge'     => 'secondary',
                'summary'            => 'Catat minimal 3 transaksi pemasukan dan pengeluaran agar sistem dapat menganalisis kesehatan keuangan Anda secara objektif.',
                'positive_factors'   => [],
                'negative_factors'   => [],
                'recommendations'    => [
                    'Mulai dengan mencatat pemasukan bulanan dan pengeluaran harian Anda.',
                    'Daftarkan tagihan rutin Anda agar jatuh tempo dapat terpantau.',
                    'Buat target tabungan pertama untuk dana darurat.'
                ],
                'breakdown'          => [],
            ];
        }

        // Ambil data agregat 3 bulan terakhir untuk stabilitas tren
        $currentMonth = (int)date('n');
        $currentYear = (int)date('Y');
        $m1 = $this->txModel->getMonthlySummary($userId, $currentMonth, $currentYear);

        $prevTime = strtotime("-1 month");
        $m2 = $this->txModel->getMonthlySummary($userId, (int)date('n', $prevTime), (int)date('Y', $prevTime));

        $totalIncomeRecent = (float)$m1['income'];
        $totalExpenseRecent = (float)$m1['expense'];
        $netSavingsRecent = (float)$m1['net_savings'];

        // Fallback jika bulan ini baru mulai dan belum ada pemasukan, gunakan bulan lalu jika ada
        $incomeBase = $totalIncomeRecent > 0 ? $totalIncomeRecent : (float)$m2['income'];
        $expenseBase = $totalExpenseRecent > 0 ? $totalExpenseRecent : (float)$m2['expense'];

        $totalBalance = $this->accountModel->getTotalBalance($userId);
        $savingsGoals = $this->savingsModel->getAllForUser($userId);
        $bills = $this->billModel->getAllForUser($userId);
        $debtsSummary = $this->debtModel->getSummary($userId);

        $score = 0;
        $positiveFactors = [];
        $negativeFactors = [];
        $recommendations = [];
        $breakdown = [];

        // -------------------------------------------------------------
        // Pilar 1: Rasio Pengeluaran vs Pemasukan (Maks 25)
        // -------------------------------------------------------------
        $pilar1 = 0;
        if ($incomeBase > 0) {
            $expenseRatio = ($expenseBase / $incomeBase) * 100;
            if ($expenseRatio <= 50) {
                $pilar1 = 25;
                $positiveFactors[] = "Rasio pengeluaran sangat sehat (" . round($expenseRatio, 1) . "% dari pemasukan).";
            } elseif ($expenseRatio <= 70) {
                $pilar1 = 20;
                $positiveFactors[] = "Pengeluaran terkendali dengan baik (" . round($expenseRatio, 1) . "% dari pemasukan).";
            } elseif ($expenseRatio <= 90) {
                $pilar1 = 12;
                $negativeFactors[] = "Pengeluaran mendekati pemasukan (" . round($expenseRatio, 1) . "%). Ruang gerak menabung menipis.";
                $recommendations[] = "Pangkas pengeluaran non-esensial agar rasio pengeluaran berada di bawah 70%.";
            } elseif ($expenseRatio <= 100) {
                $pilar1 = 5;
                $negativeFactors[] = "Pengeluaran hampir menghabiskan seluruh pemasukan (" . round($expenseRatio, 1) . "%).";
                $recommendations[] = "Segera lakukan evaluasi anggaran untuk pos gaya hidup dan belanja diskresioner.";
            } else {
                $pilar1 = 0;
                $negativeFactors[] = "Terjadi defisit arus kas (pengeluaran melampaui pemasukan sebesar " . round($expenseRatio, 1) . "%).";
                $recommendations[] = "Prioritaskan penghentian pengeluaran tambahan dan cari pos darurat untuk menutup defisit.";
            }
        } else {
            // Belum ada data pemasukan tercatat
            $pilar1 = 5;
            $negativeFactors[] = "Belum ada catatan pemasukan bulan ini untuk menghitung rasio arus kas.";
            $recommendations[] = "Catat pemasukan rutin Anda untuk evaluasi rasio keuangan yang lebih akurat.";
        }
        $breakdown['expense_ratio_score'] = $pilar1;
        $score += $pilar1;

        // -------------------------------------------------------------
        // Pilar 2: Stabilitas & Konsistensi Menabung (Maks 20)
        // -------------------------------------------------------------
        $pilar2 = 0;
        if ($incomeBase > 0 && $netSavingsRecent > 0) {
            $savingsRate = ($netSavingsRecent / $incomeBase) * 100;
            if ($savingsRate >= 20) {
                $pilar2 = 20;
                $positiveFactors[] = "Tingkat tabungan (saving rate) sangat kuat di atas 20% (" . round($savingsRate, 1) . "%).";
            } elseif ($savingsRate >= 10) {
                $pilar2 = 15;
                $positiveFactors[] = "Menabung secara teratur sebesar " . round($savingsRate, 1) . "% dari pemasukan.";
            } else {
                $pilar2 = 8;
                $negativeFactors[] = "Persentase tabungan masih di bawah 10% (" . round($savingsRate, 1) . "%).";
                $recommendations[] = "Tingkatkan porsi tabungan secara bertahap menuju standar ideal 10-20%.";
            }
        } elseif ($netSavingsRecent <= 0 && $expenseBase > 0) {
            $pilar2 = 0;
            $negativeFactors[] = "Arus kas bersih saat ini negatif atau impas, belum ada sisa untuk ditabung.";
            $recommendations[] = "Sisihkan tabungan di awal bulan begitu pemasukan masuk (pay yourself first).";
        } else {
            $pilar2 = 5;
        }
        $breakdown['savings_rate_score'] = $pilar2;
        $score += $pilar2;

        // -------------------------------------------------------------
        // Pilar 3: Progres Target Tabungan & Impian (Maks 20)
        // -------------------------------------------------------------
        $pilar3 = 0;
        if (!empty($savingsGoals)) {
            $totalTarget = 0.0;
            $totalCollected = 0.0;
            foreach ($savingsGoals as $g) {
                $totalTarget += (float)$g['target_amount'];
                $totalCollected += (float)$g['current_amount'];
            }
            $overallGoalPct = $totalTarget > 0 ? ($totalCollected / $totalTarget) * 100 : 0;

            if ($overallGoalPct >= 75) {
                $pilar3 = 20;
                $positiveFactors[] = "Target tabungan berjalan sangat baik (tercapai " . round($overallGoalPct, 1) . "% dari total target).";
            } elseif ($overallGoalPct >= 40) {
                $pilar3 = 15;
                $positiveFactors[] = "Ada progres konsisten pada target tabungan (" . round($overallGoalPct, 1) . "%).";
            } elseif ($overallGoalPct > 0) {
                $pilar3 = 10;
                $positiveFactors[] = "Target tabungan sudah mulai terisi dana.";
            } else {
                $pilar3 = 5;
                $negativeFactors[] = "Target tabungan telah dibuat namun belum ada kontribusi dana yang masuk.";
                $recommendations[] = "Lakukan setoran perdana ke target tabungan Anda untuk membangun momentum.";
            }
        } else {
            $pilar3 = 5;
            $negativeFactors[] = "Belum memiliki target tabungan yang aktif.";
            $recommendations[] = "Buat target tabungan seperti Dana Darurat atau Impian Finansial di menu Tabungan.";
        }
        $breakdown['savings_goal_score'] = $pilar3;
        $score += $pilar3;

        // -------------------------------------------------------------
        // Pilar 4: Kedisiplinan Tagihan & Utilitas (Maks 15)
        // -------------------------------------------------------------
        $pilar4 = 15;
        $overdueBills = 0;
        $unpaidBills = 0;
        foreach ($bills as $b) {
            if ($b['status'] === 'overdue') {
                $overdueBills++;
            } elseif ($b['status'] === 'unpaid') {
                $unpaidBills++;
            }
        }

        if ($overdueBills > 0) {
            $pilar4 = max(0, 15 - ($overdueBills * 6));
            $negativeFactors[] = "Terdapat {$overdueBills} tagihan yang terlambat dibayar (overdue).";
            $recommendations[] = "Selesaikan tagihan yang telah jatuh tempo untuk menghindari akumulasi denda atau penalti.";
        } else {
            if (count($bills) > 0) {
                $positiveFactors[] = "Tidak ada tagihan yang terlambat (seluruh tagihan terkontrol rapi).";
            } else {
                $pilar4 = 12; // Netral jika belum ada tagihan terdaftar
            }
        }
        $breakdown['bill_discipline_score'] = $pilar4;
        $score += $pilar4;

        // -------------------------------------------------------------
        // Pilar 5: Manajemen Utang & Liabilitas (Maks 10)
        // -------------------------------------------------------------
        $pilar5 = 10;
        $totalDebt = (float)($debtsSummary['debt'] ?? 0);
        $overdueDebt = (int)($debtsSummary['overdue'] ?? 0);

        if ($overdueDebt > 0) {
            $pilar5 = 0;
            $negativeFactors[] = "Terdapat kewajiban utang yang melewati tanggal jatuh tempo.";
            $recommendations[] = "Prioritaskan pelunasan utang yang jatuh tempo demi menjaga reputasi keuangan Anda.";
        } elseif ($totalDebt > 0 && $incomeBase > 0) {
            $debtToIncome = ($totalDebt / $incomeBase) * 100;
            if ($debtToIncome > 150) {
                $pilar5 = 3;
                $negativeFactors[] = "Total utang cukup besar dibanding pemasukan bulanan (" . round($debtToIncome, 1) . "%).";
                $recommendations[] = "Fokuskan strategi pelunasan utang (debt snowball/avalanche) sebelum menambah pengeluaran baru.";
            } elseif ($debtToIncome > 50) {
                $pilar5 = 6;
                $negativeFactors[] = "Beban utang aktif masih membutuhkan alokasi rutin.";
            } else {
                $pilar5 = 9;
                $positiveFactors[] = "Tingkat utang berada dalam batas yang sangat terkendali.";
            }
        } else {
            $positiveFactors[] = "Bebas dari beban utang aktif.";
        }
        $breakdown['debt_management_score'] = $pilar5;
        $score += $pilar5;

        // -------------------------------------------------------------
        // Pilar 6: Ketahanan Dana Kas (Cash Buffer) (Maks 10)
        // -------------------------------------------------------------
        $pilar6 = 0;
        if ($expenseBase > 0) {
            $monthsBuffer = $totalBalance / $expenseBase;
            if ($monthsBuffer >= 3.0) {
                $pilar6 = 10;
                $positiveFactors[] = "Ketahanan dana kas sangat prima (dapat menutup " . round($monthsBuffer, 1) . " bulan pengeluaran).";
            } elseif ($monthsBuffer >= 1.0) {
                $pilar6 = 7;
                $positiveFactors[] = "Saldo kas cukup untuk memenuhi kebutuhan dasar 1-2 bulan ke depan.";
            } elseif ($monthsBuffer >= 0.5) {
                $pilar6 = 4;
                $negativeFactors[] = "Dana kas cair kurang dari 1 bulan pengeluaran standar.";
                $recommendations[] = "Bangun cadangan kas minimal senilai 1 bulan pengeluaran untuk antisipasi kondisi tak terduga.";
            } else {
                $pilar6 = 1;
                $negativeFactors[] = "Saldo kas sangat minim dibanding rata-rata pengeluaran.";
                $recommendations[] = "Tingkatkan saldo kas likuid pada rekening utama Anda.";
            }
        } else {
            $pilar6 = $totalBalance > 0 ? 8 : 2;
        }
        $breakdown['cash_buffer_score'] = $pilar6;
        $score += $pilar6;

        // Pastikan skor berada dalam rentang 0 - 100
        $finalScore = min(100, max(0, $score));

        // Tentukan Kategori Kondisi Keuangan
        if ($finalScore >= 85) {
            $category = 'Sangat Sehat';
            $badge = 'success';
            $summaryText = 'Kondisi finansial Anda sangat prima! Arus kas teratur, tabungan berjalan optimal, dan risiko kewajiban terkendali.';
        } elseif ($finalScore >= 70) {
            $category = 'Sehat';
            $badge = 'info';
            $summaryText = 'Kondisi keuangan berada dalam kategori stabil dan sehat dengan ruang untuk terus meningkatkan tabungan.';
        } elseif ($finalScore >= 50) {
            $category = 'Cukup / Perlu Perhatian';
            $badge = 'warning';
            $summaryText = 'Keuangan Anda relatif seimbang, namun ada beberapa pos pengeluaran dan kewajiban yang perlu dioptimalkan.';
        } else {
            $category = 'Kurang Sehat / Kritis';
            $badge = 'danger';
            $summaryText = 'Peringatan: Pola pengeluaran atau beban kewajiban Anda melebihi kapasitas arus kas saat ini. Perlu evaluasi segera.';
        }

        if (empty($recommendations)) {
            $recommendations[] = 'Pertahankan disiplin pencatatan dan tingkatkan alokasi pada instrumen investasi produktif.';
        }

        return [
            'has_sufficient_data' => true,
            'status_message'     => 'Kalkulasi berhasil berdasarkan data transaksi nyata.',
            'score'              => $finalScore,
            'category'           => $category,
            'category_badge'     => $badge,
            'summary'            => $summaryText,
            'positive_factors'   => $positiveFactors,
            'negative_factors'   => $negativeFactors,
            'recommendations'    => $recommendations,
            'breakdown'          => $breakdown,
        ];
    }

    // =========================================================================
    // 2. DETEKSI POLA PENGELUARAN (SPENDING PATTERN DETECTION)
    // =========================================================================

    /**
     * Mendeteksi pola pengeluaran penting dari data historis:
     * - Kategori pengeluaran terbesar
     * - Kenaikan pengeluaran dibanding bulan sebelumnya
     * - Pengeluaran yang semakin sering
     * - Pengeluaran berulang
     * - Periode / hari dengan pengeluaran tinggi
     * - Kategori yang melebihi rata-rata historis
     * - Potensi pemborosan
     */
    public function detectSpendingPatterns(int $userId): array
    {
        $patterns = [];

        $currentMonth = (int)date('n');
        $currentYear = (int)date('Y');
        $prevTime = strtotime("-1 month");
        $prevMonth = (int)date('n', $prevTime);
        $prevYear = (int)date('Y', $prevTime);

        // 1. Kategori Pengeluaran Terbesar Bulan Berjalan
        $stmtTop = $this->db->prepare("
            SELECT c.name, c.color, c.icon, 
                   SUM(t.amount) AS total_amount,
                   COUNT(t.id) AS tx_count
            FROM transactions t
            LEFT JOIN categories c ON t.category_id = c.id
            WHERE t.user_id = :uid 
              AND t.type = 'expense'
              AND MONTH(t.transaction_date) = :m
              AND YEAR(t.transaction_date) = :y
            GROUP BY t.category_id, c.name, c.color, c.icon
            ORDER BY total_amount DESC
            LIMIT 5
        ");
        $stmtTop->execute(['uid' => $userId, 'm' => $currentMonth, 'y' => $currentYear]);
        $topCategories = $stmtTop->fetchAll();

        $totalMonthlyExpense = 0.0;
        foreach ($topCategories as $tc) {
            $totalMonthlyExpense += (float)$tc['total_amount'];
        }

        if (!empty($topCategories)) {
            $top1 = $topCategories[0];
            $pct = $totalMonthlyExpense > 0 ? round(((float)$top1['total_amount'] / $totalMonthlyExpense) * 100, 1) : 0;
            $patterns[] = [
                'type'       => 'top_category',
                'severity'   => 'info',
                'title'      => 'Kategori Pengeluaran Terbesar: ' . ($top1['name'] ?? 'Umum'),
                'description'=> "Pos pengeluaran '{$top1['name']}' menyerap porsi terbesar bulan ini dengan total Rp " . number_format((float)$top1['total_amount'], 0, ',', '.') . " ({$pct}% dari total pengeluaran tercatat).",
                'metric'     => "Rp " . number_format((float)$top1['total_amount'], 0, ',', '.'),
            ];
        }

        // 2. Kenaikan Pengeluaran vs Bulan Sebelumnya per Kategori
        $stmtCompare = $this->db->prepare("
            SELECT 
                c.id, c.name,
                COALESCE(SUM(CASE WHEN MONTH(t.transaction_date) = :m1 AND YEAR(t.transaction_date) = :y1 THEN t.amount ELSE 0 END), 0) AS current_amount,
                COALESCE(SUM(CASE WHEN MONTH(t.transaction_date) = :m2 AND YEAR(t.transaction_date) = :y2 THEN t.amount ELSE 0 END), 0) AS prev_amount
            FROM transactions t
            JOIN categories c ON t.category_id = c.id
            WHERE t.user_id = :uid AND t.type = 'expense'
              AND (
                (MONTH(t.transaction_date) = :m3 AND YEAR(t.transaction_date) = :y3)
                OR (MONTH(t.transaction_date) = :m4 AND YEAR(t.transaction_date) = :y4)
              )
            GROUP BY c.id, c.name
            HAVING current_amount > 0 AND prev_amount > 0
        ");
        $stmtCompare->execute([
            'uid' => $userId,
            'm1'  => $currentMonth,
            'y1'  => $currentYear,
            'm2'  => $prevMonth,
            'y2'  => $prevYear,
            'm3'  => $currentMonth,
            'y3'  => $currentYear,
            'm4'  => $prevMonth,
            'y4'  => $prevYear,
        ]);
        $comparisons = $stmtCompare->fetchAll();

        foreach ($comparisons as $cmp) {
            $curr = (float)$cmp['current_amount'];
            $prev = (float)$cmp['prev_amount'];
            if ($prev > 0) {
                $increasePct = (($curr - $prev) / $prev) * 100;
                if ($increasePct >= 30.0 && ($curr - $prev) >= 100000) {
                    $patterns[] = [
                        'type'       => 'spending_surge',
                        'severity'   => 'warning',
                        'title'      => "Kenaikan Tajam Pengeluaran {$cmp['name']}",
                        'description'=> "Pengeluaran pada pos '{$cmp['name']}' melonjak " . round($increasePct, 1) . "% dibanding bulan lalu (dari Rp " . number_format($prev, 0, ',', '.') . " menjadi Rp " . number_format($curr, 0, ',', '.') . ").",
                        'metric'     => "+" . round($increasePct, 1) . "% (Naik Rp " . number_format($curr - $prev, 0, ',', '.') . ")",
                    ];
                }
            }
        }

        // 3. Frekuensi Pengeluaran Semakin Sering
        $stmtFreq = $this->db->prepare("
            SELECT c.name, COUNT(t.id) AS tx_count, SUM(t.amount) AS total_val
            FROM transactions t
            JOIN categories c ON t.category_id = c.id
            WHERE t.user_id = :uid AND t.type = 'expense'
              AND t.transaction_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            GROUP BY c.name
            HAVING tx_count >= 8
            ORDER BY tx_count DESC
            LIMIT 2
        ");
        $stmtFreq->execute(['uid' => $userId]);
        $frequentList = $stmtFreq->fetchAll();

        foreach ($frequentList as $freq) {
            $patterns[] = [
                'type'       => 'high_frequency',
                'severity'   => 'info',
                'title'      => "Frekuensi Transaksi Tinggi: {$freq['name']}",
                'description'=> "Anda melakukan pencatatan transaksi pada pos '{$freq['name']}' sebanyak {$freq['tx_count']} kali dalam 30 hari terakhir. Periksa apakah ada pengeluaran mikro yang dapat dikonsolidasikan.",
                'metric'     => "{$freq['tx_count']} kali transaksi",
            ];
        }

        // 4. Hari / Periode dengan Pengeluaran Tertinggi (Weekend vs Weekday)
        $stmtDay = $this->db->prepare("
            SELECT 
                CASE 
                    WHEN DAYOFWEEK(transaction_date) IN (1, 7) THEN 'Akhir Pekan (Weekend)'
                    ELSE 'Hari Kerja (Weekday)'
                END AS day_type,
                COUNT(id) AS tx_count,
                SUM(amount) AS total_amount,
                AVG(amount) AS avg_amount
            FROM transactions
            WHERE user_id = :uid AND type = 'expense'
              AND transaction_date >= DATE_SUB(CURDATE(), INTERVAL 60 DAY)
            GROUP BY day_type
        ");
        $stmtDay->execute(['uid' => $userId]);
        $dayStats = $stmtDay->fetchAll();

        if (count($dayStats) === 2) {
            $weekend = null;
            $weekday = null;
            foreach ($dayStats as $ds) {
                if (str_contains($ds['day_type'], 'Akhir Pekan')) $weekend = $ds;
                else $weekday = $ds;
            }

            if ($weekend && $weekday && (float)$weekend['avg_amount'] > ((float)$weekday['avg_amount'] * 1.5)) {
                $patterns[] = [
                    'type'       => 'weekend_spending',
                    'severity'   => 'warning',
                    'title'      => 'Kecenderungan Belanja Tinggi di Akhir Pekan',
                    'description'=> 'Rata-rata nominal per transaksi di akhir pekan (Rp ' . number_format((float)$weekend['avg_amount'], 0, ',', '.') . ') lebih tinggi dari hari kerja biasa (Rp ' . number_format((float)$weekday['avg_amount'], 0, ',', '.') . '). Waspadai belanja rekreasional impulsif.',
                    'metric'     => "Rata-rata Rp " . number_format((float)$weekend['avg_amount'], 0, ',', '.') . "/transaksi",
                ];
            }
        }

        // 5. Potensi Pemborosan / Pengeluaran Berulang Terdeteksi
        $stmtRecurring = $this->db->prepare("
            SELECT description, amount, COUNT(*) AS repeat_count
            FROM transactions
            WHERE user_id = :uid AND type = 'expense'
              AND description IS NOT NULL AND TRIM(description) != ''
              AND transaction_date >= DATE_SUB(CURDATE(), INTERVAL 60 DAY)
            GROUP BY description, amount
            HAVING repeat_count >= 3
            ORDER BY repeat_count DESC, amount DESC
            LIMIT 2
        ");
        $stmtRecurring->execute(['uid' => $userId]);
        $repeats = $stmtRecurring->fetchAll();

        foreach ($repeats as $rep) {
            $patterns[] = [
                'type'       => 'recurring_pattern',
                'severity'   => 'info',
                'title'      => 'Pengeluaran Berulang Terdeteksi: ' . $rep['description'],
                'description'=> "Transaksi dengan nominal Rp " . number_format((float)$rep['amount'], 0, ',', '.') . " untuk '{$rep['description']}' berulang sebanyak {$rep['repeat_count']} kali dalam 2 bulan terakhir.",
                'metric'     => "{$rep['repeat_count']}x terjadi",
            ];
        }

        return [
            'total_detected' => count($patterns),
            'patterns'       => $patterns,
            'top_categories' => $topCategories,
        ];
    }

    // =========================================================================
    // 3. SMART SAVING RECOMMENDATION (REKOMENDASI TABUNGAN CERDAS)
    // =========================================================================

    /**
     * Memberikan rekomendasi tabungan bulanan berbasis kapasitas kas riil dan simulasi percepatan target.
     */
    public function getSmartSavingRecommendations(int $userId): array
    {
        $currentMonth = (int)date('n');
        $currentYear = (int)date('Y');
        $monthly = $this->txModel->getMonthlySummary($userId, $currentMonth, $currentYear);

        $income = (float)$monthly['income'];
        $expense = (float)$monthly['expense'];
        $surplus = $income - $expense;

        // Ambil target tabungan aktif
        $goals = $this->savingsModel->getAllForUser($userId);

        // Hitung batas tabungan ideal (20% dari pemasukan atau 50% dari surplus jika positif)
        $recommendedMonthlySaving = 0.0;
        if ($surplus > 0) {
            $recommendedMonthlySaving = round($surplus * 0.6, -3); // 60% surplus disisihkan
        } elseif ($income > 0) {
            $recommendedMonthlySaving = round($income * 0.1, -3); // minimal 10%
        } else {
            $recommendedMonthlySaving = 250000.0; // default dasar
        }

        $goalRecommendations = [];
        foreach ($goals as $g) {
            $rem = (float)$g['remaining'];
            if ($rem <= 0) continue;

            $estMonths = $recommendedMonthlySaving > 0 ? (int)ceil($rem / $recommendedMonthlySaving) : 0;
            $acceleratedSaving = $recommendedMonthlySaving * 1.5;
            $estAcceleratedMonths = $acceleratedSaving > 0 ? (int)ceil($rem / $acceleratedSaving) : 0;

            $goalRecommendations[] = [
                'goal_id'                => $g['id'],
                'name'                   => $g['name'],
                'target_amount'          => (float)$g['target_amount'],
                'current_amount'         => (float)$g['current_amount'],
                'remaining'              => $rem,
                'target_date'            => $g['target_date'],
                'percentage'             => $g['percentage'],
                'est_months_normal'      => $estMonths,
                'est_months_accelerated' => $estAcceleratedMonths,
                'time_saved_months'      => max(0, $estMonths - $estAcceleratedMonths),
            ];
        }

        return [
            'monthly_income'            => $income,
            'monthly_expense'           => $expense,
            'monthly_surplus'           => $surplus,
            'recommended_monthly_saving'=> $recommendedMonthlySaving,
            'savings_rate_recommended'  => $income > 0 ? round(($recommendedMonthlySaving / $income) * 100, 1) : 0,
            'goals_analysis'            => $goalRecommendations,
            'note'                      => 'Kalkulasi berbasis surplus arus kas aktual Anda. Sisihkan dana secara terencana.',
        ];
    }

    // =========================================================================
    // 4. BUDGET RECOMMENDATION (REKOMENDASI ANGGARAN CERDAS)
    // =========================================================================

    /**
     * Menghasilkan rekomendasi batas anggaran untuk setiap kategori pengeluaran:
     * - Membandingkan rata-rata historis pengeluaran (3 bulan terakhir)
     * - Memperhatikan pemasukan bulanan agar total anggaran tidak melebihi pendapatan
     * - Menggunakan prinsip alokasi proporsional berdasarkan data riil pengguna
     */
    public function generateBudgetRecommendations(int $userId): array
    {
        $currentMonth = (int)date('n');
        $currentYear = (int)date('Y');

        // Ambil pemasukan rata-rata 3 bulan terakhir
        $stmtIncome = $this->db->prepare("
            SELECT COALESCE(AVG(monthly_income), 0) AS avg_income
            FROM (
                SELECT MONTH(transaction_date) AS m, YEAR(transaction_date) AS y, SUM(amount) AS monthly_income
                FROM transactions
                WHERE user_id = :uid AND type = 'income'
                  AND transaction_date >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)
                GROUP BY YEAR(transaction_date), MONTH(transaction_date)
            ) AS inc_tbl
        ");
        $stmtIncome->execute(['uid' => $userId]);
        $avgMonthlyIncome = (float)($stmtIncome->fetchColumn() ?: 0.0);

        // Ambil pengeluaran historis per kategori 3 bulan terakhir
        $stmtCat = $this->db->prepare("
            SELECT c.id AS category_id, c.name, c.color, c.icon,
                   AVG(monthly_total) AS avg_amount,
                   MAX(monthly_total) AS max_amount,
                   MIN(monthly_total) AS min_amount
            FROM (
                SELECT t.category_id, MONTH(t.transaction_date) AS m, YEAR(t.transaction_date) AS y, SUM(t.amount) AS monthly_total
                FROM transactions t
                WHERE t.user_id = :uid AND t.type = 'expense' AND t.category_id IS NOT NULL
                  AND t.transaction_date >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)
                GROUP BY t.category_id, YEAR(t.transaction_date), MONTH(t.transaction_date)
            ) AS cat_history
            JOIN categories c ON cat_history.category_id = c.id
            GROUP BY c.id, c.name, c.color, c.icon
            ORDER BY avg_amount DESC
        ");
        $stmtCat->execute(['uid' => $userId]);
        $catHistories = $stmtCat->fetchAll();

        $recommendations = [];
        $totalRecommendedBudget = 0.0;

        foreach ($catHistories as $cat) {
            $avg = (float)$cat['avg_amount'];
            // Optimasi wajar: tetapkan batas anggaran sekitar 90% s.d 95% dari rata-rata historis (potensi hemat 5-10%)
            $recommendedLimit = round($avg * 0.95, -3);
            if ($recommendedLimit < 50000) {
                $recommendedLimit = ceil($avg);
            }

            $rationale = "Berdasarkan rata-rata pengeluaran 3 bulan terakhir sebesar Rp " . number_format($avg, 0, ',', '.') . ", anggaran disarankan dipatok Rp " . number_format($recommendedLimit, 0, ',', '.') . " untuk memberi ruang penghematan terukur.";

            $recommendations[] = [
                'category_id'        => (int)$cat['category_id'],
                'category_name'      => $cat['name'],
                'category_color'     => $cat['color'] ?? '#0d6efd',
                'category_icon'      => $cat['icon'] ?? 'bi-tag',
                'historical_average' => $avg,
                'recommended_amount' => $recommendedLimit,
                'potential_saving'   => max(0, $avg - $recommendedLimit),
                'rationale'          => $rationale,
            ];
            $totalRecommendedBudget += $recommendedLimit;
        }

        return [
            'average_monthly_income'    => $avgMonthlyIncome,
            'total_recommended_budget'  => $totalRecommendedBudget,
            'budget_income_ratio'       => $avgMonthlyIncome > 0 ? round(($totalRecommendedBudget / $avgMonthlyIncome) * 100, 1) : 0,
            'recommendations'           => $recommendations,
            'label_notice'              => 'Rekomendasi berdasarkan pola transaksi Anda.',
            'period'                    => [
                'month' => $currentMonth,
                'year'  => $currentYear,
                'label' => date('F Y')
            ]
        ];
    }

    // =========================================================================
    // 5. FINANCIAL SIMULATION (SIMULASI KEUANGAN INTERAKTIF)
    // =========================================================================

    /**
     * Menjalankan simulasi skenario finansial tanpa mengubah transaksi asli:
     * - Skenario A: Kurangi pengeluaran kategori tertentu X%
     * - Skenario B: Tambah tabungan Rp Y per bulan -> berapa lama target tercapai
     * - Skenario C: Pemasukan turun X% -> dampak terhadap saldo & anggaran
     * - Skenario D: Berapa pengeluaran harus dipangkas agar target tabungan tercapai dalam Z bulan
     */
    public function runSimulation(int $userId, string $scenarioType, array $params): array
    {
        $currentMonth = (int)date('n');
        $currentYear = (int)date('Y');
        $monthly = $this->txModel->getMonthlySummary($userId, $currentMonth, $currentYear);

        $baselineIncome = (float)$monthly['income'];
        $baselineExpense = (float)$monthly['expense'];
        $baselineSavings = $baselineIncome - $baselineExpense;

        $results = [
            'scenario_type'     => $scenarioType,
            'baseline'          => [
                'income'  => $baselineIncome,
                'expense' => $baselineExpense,
                'savings' => $baselineSavings,
            ],
            'projected'         => [],
            'comparison_table'  => [],
            'chart_data'        => [],
            'summary_text'      => '',
        ];

        switch ($scenarioType) {
            case 'reduce_category_expense':
                $categoryId = (int)($params['category_id'] ?? 0);
                $reducePercent = min(90, max(1, (float)($params['reduce_percent'] ?? 20)));

                // Ambil pengeluaran kategori tersebut bulan ini
                $stmt = $this->db->prepare("
                    SELECT c.name, COALESCE(SUM(t.amount), 0) AS cat_expense
                    FROM transactions t
                    JOIN categories c ON t.category_id = c.id
                    WHERE t.user_id = :uid AND t.category_id = :cid AND t.type = 'expense'
                      AND MONTH(t.transaction_date) = :m AND YEAR(t.transaction_date) = :y
                    GROUP BY c.name
                ");
                $stmt->execute(['uid' => $userId, 'cid' => $categoryId, 'm' => $currentMonth, 'y' => $currentYear]);
                $catData = $stmt->fetch();

                $catName = $catData['name'] ?? 'Kategori Terpilih';
                $catCurrent = (float)($catData['cat_expense'] ?? 0);
                $savingsPerMonth = ($catCurrent * $reducePercent) / 100;
                $projectedExpense = max(0, $baselineExpense - $savingsPerMonth);
                $projectedSavings = $baselineIncome - $projectedExpense;
                $annualizedSavings = $savingsPerMonth * 12;

                $results['projected'] = [
                    'category_name'       => $catName,
                    'category_current'    => $catCurrent,
                    'reduction_percent'   => $reducePercent,
                    'monthly_savings'     => $savingsPerMonth,
                    'annualized_savings'  => $annualizedSavings,
                    'new_total_expense'   => $projectedExpense,
                    'new_net_savings'     => $projectedSavings,
                ];

                $results['comparison_table'] = [
                    ['parameter' => "Pengeluaran {$catName}", 'baseline' => $catCurrent, 'simulated' => max(0, $catCurrent - $savingsPerMonth), 'diff' => -$savingsPerMonth],
                    ['parameter' => 'Total Pengeluaran Bulanan', 'baseline' => $baselineExpense, 'simulated' => $projectedExpense, 'diff' => -$savingsPerMonth],
                    ['parameter' => 'Arus Kas Bersih (Sisa Dana)', 'baseline' => $baselineSavings, 'simulated' => $projectedSavings, 'diff' => +$savingsPerMonth],
                ];

                // Data proyeksi 6 bulan ke depan
                $chartLabels = [];
                $baseCum = [];
                $projCum = [];
                for ($i = 1; $i <= 6; $i++) {
                    $chartLabels[] = "Bulan {$i}";
                    $baseCum[] = $baselineSavings * $i;
                    $projCum[] = $projectedSavings * $i;
                }
                $results['chart_data'] = [
                    'labels' => $chartLabels,
                    'series' => [
                        ['name' => 'Akumulasi Kas Normal', 'data' => $baseCum],
                        ['name' => 'Akumulasi Kas Pasca Hemat', 'data' => $projCum],
                    ]
                ];

                $results['summary_text'] = "Jika Anda memotong pengeluaran pada pos '{$catName}' sebesar {$reducePercent}%, Anda menghemat Rp " . number_format($savingsPerMonth, 0, ',', '.') . " per bulan, atau setara dengan Rp " . number_format($annualizedSavings, 0, ',', '.') . " per tahun!";
                break;

            case 'monthly_saving_target':
                $targetAmount = max(100000, (float)($params['target_amount'] ?? 10000000));
                $monthlyContribution = max(10000, (float)($params['monthly_contribution'] ?? 500000));

                $estMonths = (int)ceil($targetAmount / $monthlyContribution);
                $estYears = round($estMonths / 12, 1);

                $acceleratedContrib = $monthlyContribution * 1.5;
                $estAcceleratedMonths = (int)ceil($targetAmount / $acceleratedContrib);

                $results['projected'] = [
                    'target_amount'         => $targetAmount,
                    'monthly_contribution'  => $monthlyContribution,
                    'estimated_months'      => $estMonths,
                    'estimated_years'       => $estYears,
                    'accelerated_contrib'   => $acceleratedContrib,
                    'accelerated_months'    => $estAcceleratedMonths,
                    'months_saved'          => max(0, $estMonths - $estAcceleratedMonths),
                ];

                $results['comparison_table'] = [
                    ['parameter' => 'Nominal Setoran / Bulan', 'baseline' => $monthlyContribution, 'simulated' => $acceleratedContrib, 'diff' => +($acceleratedContrib - $monthlyContribution)],
                    ['parameter' => 'Waktu Capai Target (Bulan)', 'baseline' => $estMonths, 'simulated' => $estAcceleratedMonths, 'diff' => -($estMonths - $estAcceleratedMonths)],
                ];

                $chartLabels = [];
                $normalTrack = [];
                $accelTrack = [];
                $samplePoints = min(12, max(4, $estMonths));
                $step = max(1, (int)ceil($estMonths / $samplePoints));
                for ($m = 0; $m <= $estMonths; $m += $step) {
                    $chartLabels[] = "Bln {$m}";
                    $normalTrack[] = min($targetAmount, $m * $monthlyContribution);
                    $accelTrack[] = min($targetAmount, $m * $acceleratedContrib);
                }
                $results['chart_data'] = [
                    'labels' => $chartLabels,
                    'series' => [
                        ['name' => 'Skema Normal (Rp ' . number_format($monthlyContribution, 0, ',', '.') . '/bln)', 'data' => $normalTrack],
                        ['name' => 'Skema Cepat (Rp ' . number_format($acceleratedContrib, 0, ',', '.') . '/bln)', 'data' => $accelTrack],
                    ]
                ];

                $results['summary_text'] = "Dengan menabung Rp " . number_format($monthlyContribution, 0, ',', '.') . " per bulan, target Rp " . number_format($targetAmount, 0, ',', '.') . " akan tercapai dalam {$estMonths} bulan (~{$estYears} tahun). Menambah 50% setoran akan mempercepat pencapaian hingga {$estAcceleratedMonths} bulan!";
                break;

            case 'income_drop':
                $dropPercent = min(80, max(5, (float)($params['drop_percent'] ?? 10)));
                $dropAmount = ($baselineIncome * $dropPercent) / 100;
                $newIncome = max(0, $baselineIncome - $dropAmount);
                $newSavings = $newIncome - $baselineExpense;

                $results['projected'] = [
                    'drop_percent'    => $dropPercent,
                    'income_reduction'=> $dropAmount,
                    'new_income'      => $newIncome,
                    'new_savings'     => $newSavings,
                    'is_deficit'      => $newSavings < 0,
                    'deficit_amount'  => $newSavings < 0 ? abs($newSavings) : 0,
                ];

                $results['comparison_table'] = [
                    ['parameter' => 'Pemasukan Bulanan', 'baseline' => $baselineIncome, 'simulated' => $newIncome, 'diff' => -$dropAmount],
                    ['parameter' => 'Pengeluaran Bulanan', 'baseline' => $baselineExpense, 'simulated' => $baselineExpense, 'diff' => 0],
                    ['parameter' => 'Sisa Kas (Surplus/Defisit)', 'baseline' => $baselineSavings, 'simulated' => $newSavings, 'diff' => -$dropAmount],
                ];

                $results['summary_text'] = "Jika pemasukan turun {$dropPercent}% (-Rp " . number_format($dropAmount, 0, ',', '.') . "), sisa kas Anda menjadi Rp " . number_format($newSavings, 0, ',', '.') . " per bulan." . ($newSavings < 0 ? " Perhatian: Anda akan mengalami defisit sebesar Rp " . number_format(abs($newSavings), 0, ',', '.') . " jika pengeluaran tidak segera dipangkas!" : " Anda masih berada di zona aman surplus.");
                break;

            case 'expense_cut_for_target':
                $targetAmt = max(100000, (float)($params['target_amount'] ?? 5000000));
                $targetMonths = max(1, min(60, (int)($params['target_months'] ?? 6)));
                $neededMonthly = $targetAmt / $targetMonths;

                $currentSurplus = max(0, $baselineIncome - $baselineExpense);
                $extraCutNeeded = max(0, $neededMonthly - $currentSurplus);

                $results['projected'] = [
                    'target_amount'      => $targetAmt,
                    'target_months'      => $targetMonths,
                    'needed_monthly'     => $neededMonthly,
                    'current_surplus'    => $currentSurplus,
                    'extra_cut_needed'   => $extraCutNeeded,
                    'is_achievable'      => $extraCutNeeded <= $baselineExpense,
                ];

                $results['comparison_table'] = [
                    ['parameter' => 'Kebutuhan Tabungan Bulanan', 'baseline' => $currentSurplus, 'simulated' => $neededMonthly, 'diff' => +($neededMonthly - $currentSurplus)],
                    ['parameter' => 'Pemotongan Pengeluaran Diperlukan', 'baseline' => 0, 'simulated' => $extraCutNeeded, 'diff' => +$extraCutNeeded],
                ];

                $results['summary_text'] = "Untuk mencapai Rp " . number_format($targetAmt, 0, ',', '.') . " dalam {$targetMonths} bulan, Anda perlu menyisihkan Rp " . number_format($neededMonthly, 0, ',', '.') . " per bulan. " . ($extraCutNeeded > 0 ? "Pengeluaran Anda harus dipangkas ekstra sebesar Rp " . number_format($extraCutNeeded, 0, ',', '.') . " per bulan." : "Surplus kas saat ini sudah mencukupi target ini!");
                break;

            default:
                $results['summary_text'] = 'Skenario simulasi tidak dikenali.';
                break;
        }

        return $results;
    }
}
