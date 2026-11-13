<?php

declare(strict_types=1);

namespace App\Services;

/**
 * MockAiProvider - Provider AI simulasi lokal tanpa butuh eksternal API key (Prompt 8 Enhanced).
 * Menganalisis data finansial nyata pengguna secara deterministik dan berbasis fakta.
 * Menghasilkan 6 jenis insight:
 * - Ringkasan Keuangan
 * - Peluang Menghemat
 * - Peringatan Pengeluaran
 * - Rekomendasi Tabungan
 * - Evaluasi Anggaran
 * - Analisis Bulanan
 */
class MockAiProvider implements AiProviderInterface
{
    private string $model;

    public function __construct(string $model = 'mock-heuristic-v2')
    {
        $this->model = $model;
    }

    public function getName(): string
    {
        return 'mock';
    }

    public function generateInsights(array $summary): array
    {
        $disclaimer = 'Pemberitahuan: Seluruh saran dan wawasan keuangan yang disajikan bersifat edukasi serta simulasi analitik umum berdasarkan data historis Anda, bukan nasihat keuangan profesional, rekomendasi pajak, atau saran investasi berlisensi.';

        // Evaluasi kecukupan data
        $transactionCount = (int)($summary['monthly_overview']['transaction_count'] ?? 0);
        $totalExpense = (float)($summary['monthly_overview']['total_expense'] ?? 0);
        $totalIncome = (float)($summary['monthly_overview']['total_income'] ?? 0);
        $periodLabel = $summary['period']['label'] ?? date('F Y');

        if ($transactionCount === 0 && empty($summary['top_expense_categories'])) {
            return [
                'success' => true,
                'data' => [
                    'status' => 'insufficient_data',
                    'summary' => "Data transaksi untuk periode {$periodLabel} belum mencukupi untuk melakukan analisis yang akurat.",
                    'insights' => [],
                    'disclaimer' => $disclaimer,
                    'note' => 'Silakan catat beberapa transaksi pemasukan atau pengeluaran terlebih dahulu agar asisten AI dapat memberikan wawasan dan rekomendasi yang objektif.'
                ],
                'error' => null,
                'provider' => 'mock',
                'model' => $this->model
            ];
        }

        $insights = [];

        // 1. Ringkasan Keuangan
        $netSavings = $totalIncome - $totalExpense;
        $healthScore = $summary['health_score']['score'] ?? 0;
        $healthCategory = $summary['health_score']['category'] ?? 'Stabil';

        $insights[] = [
            'type' => 'investment_tip', // mapped to general summary / positive
            'title' => 'Ringkasan Keuangan: ' . $periodLabel,
            'reason' => "Tercatat total pemasukan sebesar Rp " . number_format($totalIncome, 0, ',', '.') . " dan pengeluaran Rp " . number_format($totalExpense, 0, ',', '.') . " dengan sisa arus kas bersih Rp " . number_format($netSavings, 0, ',', '.') . ". Skor kesehatan keuangan Anda berada di angka {$healthScore}/100 ({$healthCategory}).",
            'supporting_metric' => "Total transaksi: {$transactionCount} | Surplus/Defisit: Rp " . number_format($netSavings, 0, ',', '.'),
            'potential_savings' => null,
        ];

        // 2. Peluang Menghemat
        $topCategories = $summary['top_expense_categories'] ?? [];
        if (!empty($topCategories)) {
            $top = $topCategories[0];
            $pct = $totalExpense > 0 ? round(((float)$top['amount'] / $totalExpense) * 100, 1) : 0;
            $potentialSaving = round((float)$top['amount'] * 0.15, -3);

            $insights[] = [
                'type' => 'saving_recommendation',
                'title' => 'Peluang Menghemat: ' . $top['name'],
                'reason' => "Kategori '{$top['name']}' menyerap porsi terbesar yaitu {$pct}% dari seluruh belanja bulan ini (Rp " . number_format((float)$top['amount'], 0, ',', '.') . "). Memangkas 15% pengeluaran non-esensial pada pos ini berpotensi mengamankan dana ekstra.",
                'supporting_metric' => "Pengeluaran kategori: Rp " . number_format((float)$top['amount'], 0, ',', '.') . " ({$pct}% dari total)",
                'potential_savings' => $potentialSaving,
            ];
        }

        // 3. Peringatan Pengeluaran
        if ($totalIncome > 0 && ($totalExpense / $totalIncome) >= 0.85) {
            $ratioPct = round(($totalExpense / $totalIncome) * 100, 1);
            $insights[] = [
                'type' => 'spending_anomaly',
                'title' => 'Peringatan Pengeluaran: Rasio Beban Belanja Tinggi',
                'reason' => "Pengeluaran Anda telah menyerap {$ratioPct}% dari pemasukan bulan ini. Sisa batas pengaman kas Anda berada dalam kondisi ketat.",
                'supporting_metric' => "Rasio belanja vs pemasukan: {$ratioPct}% (Ambang batas aman: < 70%)",
                'potential_savings' => null,
            ];
        }

        // 4. Rekomendasi Tabungan
        $savingGoals = $summary['savings']['goals'] ?? [];
        if (!empty($savingGoals)) {
            $activeGoal = $savingGoals[0];
            $pctGoal = (float)$activeGoal['progress_percentage'];
            $deficit = (float)$activeGoal['target_amount'] - (float)$activeGoal['current_amount'];

            if ($deficit > 0) {
                $recommendedDeposit = $netSavings > 0 ? round($netSavings * 0.35, -3) : round($deficit * 0.1, -3);
                $insights[] = [
                    'type' => 'saving_recommendation',
                    'title' => 'Rekomendasi Tabungan: Akselerasi Target ' . $activeGoal['name'],
                    'reason' => "Target '{$activeGoal['name']}' saat ini tercapai {$pctGoal}%. Kekurangan dana untuk mencapai target ini adalah Rp " . number_format($deficit, 0, ',', '.') . ". Menyisihkan Rp " . number_format($recommendedDeposit, 0, ',', '.') . " bulan ini akan menjaga target tetap on-track.",
                    'supporting_metric' => "Terkumpul Rp " . number_format((float)$activeGoal['current_amount'], 0, ',', '.') . " dari Rp " . number_format((float)$activeGoal['target_amount'], 0, ',', '.') . " ({$pctGoal}%)",
                    'potential_savings' => $recommendedDeposit,
                ];
            }
        }

        // 5. Evaluasi Anggaran & Tagihan
        $unpaidBills = $summary['bills']['unpaid_bills'] ?? [];
        if (!empty($unpaidBills)) {
            $totalUnpaid = (float)($summary['bills']['total_unpaid_amount'] ?? 0);
            $insights[] = [
                'type' => 'spending_anomaly',
                'title' => 'Evaluasi Anggaran: Kewajiban Tagihan Aktif',
                'reason' => "Terdapat " . count($unpaidBills) . " tagihan belum terbayar dengan total Rp " . number_format($totalUnpaid, 0, ',', '.') . ". Amankan dana di dompet utama sebelum jatuh tempo agar tidak mengganggu arus kas operasional.",
                'supporting_metric' => "Total tagihan aktif: Rp " . number_format($totalUnpaid, 0, ',', '.') . " (" . count($unpaidBills) . " tagihan)",
                'potential_savings' => null,
            ];
        }

        // 6. Analisis Bulanan
        $overallSummary = "Berdasarkan data keuangan periode {$periodLabel}, tercatat pemasukan Rp " . number_format($totalIncome, 0, ',', '.') . " dan pengeluaran Rp " . number_format($totalExpense, 0, ',', '.') . " dari {$transactionCount} transaksi.";

        return [
            'success' => true,
            'data' => [
                'status' => 'success',
                'summary' => $overallSummary,
                'insights' => $insights,
                'disclaimer' => $disclaimer,
                'analysis_timestamp' => date('Y-m-d H:i:s'),
                'period_label' => $periodLabel,
            ],
            'error' => null,
            'provider' => 'mock',
            'model' => $this->model
        ];
    }
}
