<?php

declare(strict_types=1);

namespace App\Services;

use App\Config\Env;
use App\Models\Transaction;
use App\Models\Bill;
use App\Models\SavingsGoal;
use App\Models\AiInsight;
use App\Models\UserPreference;
use App\Config\Database;
use PDO;
use Throwable;

/**
 * AiService - Layanan terpusat untuk Asisten Keuangan Berbasis AI (Prompt 8 Enhanced).
 * Mengintegrasikan Financial Health Score, pola pengeluaran, agregasi ringkasan data finansial,
 * sanitasi privasi, rate limiting, pembagian jenis insight multi-kategori, dan timestamp periode analisis.
 */
class AiService
{
    private AiProviderInterface $provider;
    private AiInsight $aiInsightModel;
    private UserPreference $preferenceModel;
    private FinancialIntelligenceService $intelService;
    private PDO $db;

    public function __construct(?AiProviderInterface $provider = null)
    {
        $this->aiInsightModel = new AiInsight();
        $this->preferenceModel = new UserPreference();
        $this->intelService = new FinancialIntelligenceService();
        $this->db = Database::getConnection();

        if ($provider !== null) {
            $this->provider = $provider;
        } else {
            $this->provider = $this->resolveProvider();
        }
    }

    /**
     * Inisialisasi provider berdasarkan variabel konfigurasi lingkungan (.env).
     */
    private function resolveProvider(): AiProviderInterface
    {
        $providerName = strtolower(trim((string)Env::get('AI_PROVIDER', 'mock')));
        $apiKey = trim((string)Env::get('AI_API_KEY', ''));
        $model = trim((string)Env::get('AI_MODEL', ''));
        $baseUrl = trim((string)Env::get('AI_BASE_URL', 'https://api.openai.com/v1'));
        $timeout = (int)Env::get('AI_TIMEOUT', 30);

        return match ($providerName) {
            'openai' => new OpenAiProvider($apiKey, $model ?: 'gpt-4o-mini', $baseUrl ?: 'https://api.openai.com/v1', $timeout),
            'gemini' => new GeminiProvider($apiKey, $model ?: 'gemini-1.5-flash', $timeout),
            default  => new MockAiProvider($model ?: 'mock-heuristic-v2'),
        };
    }

    public function getProvider(): AiProviderInterface
    {
        return $this->provider;
    }

    /**
     * Membangun payload ringkasan keuangan agregat yang kaya namun tetap aman (Privacy-Preserving).
     * TIDAK mengirimkan nama, email, nomor rekening, catatan pribadi, atau kredensial.
     */
    public function buildFinancialSummary(int $userId): array
    {
        $currentMonth = (int)date('n');
        $currentYear = (int)date('Y');

        // 1. Ringkasan Pemasukan & Pengeluaran Bulan Berjalan
        $txModel = new Transaction();
        $monthly = $txModel->getMonthlySummary($userId, $currentMonth, $currentYear);

        // 2. Kategori Pengeluaran Teratas (Top Categories)
        $reportService = new ReportService();
        $firstDay = date('Y-m-01');
        $lastDay = date('Y-m-t');
        $expenseCatData = $reportService->getExpenseByCategory($userId, $firstDay, $lastDay);

        $topExpenseCategories = [];
        if (!empty($expenseCatData['raw'])) {
            foreach ($expenseCatData['raw'] as $item) {
                $topExpenseCategories[] = [
                    'name' => (string)$item['name'],
                    'amount' => (float)$item['total_amount']
                ];
            }
        }

        // 3. Tagihan Mendatang & Belum Lunas
        $billModel = new Bill();
        $allBills = $billModel->getAllForUser($userId);
        $billSummary = [];
        $totalUnpaidAmount = 0.0;
        foreach ($allBills as $bill) {
            if ($bill['status'] === 'paid') {
                continue;
            }
            $amt = (float)$bill['amount'];
            $totalUnpaidAmount += $amt;
            $billSummary[] = [
                'title' => (string)($bill['name'] ?? 'Tagihan'),
                'amount' => $amt,
                'due_date' => (string)$bill['due_date'],
                'is_overdue' => $bill['status'] === 'overdue'
            ];
        }

        // 4. Target Tabungan
        $savingsModel = new SavingsGoal();
        $savingsList = $savingsModel->getAllForUser($userId);
        $savingsSummary = [];
        foreach ($savingsList as $s) {
            $savingsSummary[] = [
                'name' => (string)$s['name'],
                'target_amount' => (float)$s['target_amount'],
                'current_amount' => (float)$s['current_amount'],
                'progress_percentage' => (float)($s['percentage'] ?? 0),
                'is_achieved' => ($s['status'] ?? '') === 'achieved'
            ];
        }

        // 5. Tambahan Prompt 8: Financial Health Score & Tren Pola Pengeluaran
        $healthScore = $this->intelService->calculateFinancialHealthScore($userId);
        $patterns = $this->intelService->detectSpendingPatterns($userId);

        return [
            'timestamp' => date('Y-m-d H:i:s'),
            'period' => [
                'month' => $currentMonth,
                'year' => $currentYear,
                'label' => date('F Y'),
                'range' => $firstDay . ' s/d ' . $lastDay,
            ],
            'monthly_overview' => [
                'total_income' => (float)$monthly['income'],
                'total_expense' => (float)$monthly['expense'],
                'net_savings' => (float)$monthly['net_savings'],
                'transaction_count' => (int)$monthly['count']
            ],
            'health_score' => [
                'has_data' => $healthScore['has_sufficient_data'],
                'score' => $healthScore['score'],
                'category' => $healthScore['category'],
            ],
            'top_expense_categories' => array_slice($topExpenseCategories, 0, 5),
            'detected_patterns_count' => $patterns['total_detected'] ?? 0,
            'bills' => [
                'unpaid_count' => count($billSummary),
                'total_unpaid_amount' => $totalUnpaidAmount,
                'unpaid_bills' => $billSummary
            ],
            'savings' => [
                'goal_count' => count($savingsSummary),
                'goals' => $savingsSummary
            ]
        ];
    }

    /**
     * Memproses permintaan analisis AI lengkap dengan validasi privasi, preferensi, dan rate limit.
     */
    public function analyzeAndGenerateInsights(int $userId): array
    {
        // 0. Cek apakah AI diizinkan di Preferensi Privasi Pengguna
        $prefs = $this->preferenceModel->getForUser($userId);
        if (empty($prefs['ai_enabled'])) {
            return [
                'success' => false,
                'rate_limited' => false,
                'error' => 'Fitur AI dinonaktifkan pada pengaturan Pusat Privasi Anda. Aktifkan kembali di Pusat Privasi jika ingin menggunakan asisten AI.',
                'remaining_quota' => $this->aiInsightModel->remainingQuota($userId)
            ];
        }

        // 1. Cek Rate Limit
        if (!$this->aiInsightModel->checkRateLimit($userId)) {
            $maxPerHour = (int)Env::get('AI_MAX_REQUESTS_PER_HOUR', 10);
            return [
                'success' => false,
                'rate_limited' => true,
                'error' => "Batas frekuensi permintaan tercapai ({$maxPerHour}x per jam). Silakan coba lagi nanti untuk menjaga stabilitas sistem.",
                'remaining_quota' => 0
            ];
        }

        // 2. Bangun ringkasan statistik keuangan
        $summary = $this->buildFinancialSummary($userId);

        // 3. Catat pemakaian kuota
        $this->aiInsightModel->recordRequest($userId);

        // 4. Panggil provider AI
        $result = $this->provider->generateInsights($summary);

        if (!$result['success']) {
            return [
                'success' => false,
                'rate_limited' => false,
                'error' => $result['error'] ?? 'Terjadi kegagalan saat berkomunikasi dengan asisten AI.',
                'provider' => $result['provider'] ?? $this->provider->getName(),
                'model' => $result['model'] ?? 'unknown',
                'remaining_quota' => $this->aiInsightModel->remainingQuota($userId)
            ];
        }

        // 5. Simpan insight yang valid ke tabel ai_insights
        $insightsData = $result['data']['insights'] ?? [];
        $savedIds = [];
        if (!empty($insightsData) && is_array($insightsData)) {
            foreach ($insightsData as $item) {
                // Mapping tipe ke ENUM valid MySQL: 'spending_anomaly', 'saving_recommendation', 'investment_tip'
                $rawType = $item['type'] ?? '';
                $type = match ($rawType) {
                    'spending_anomaly', 'warning', 'peringatan' => 'spending_anomaly',
                    'investment_tip', 'summary', 'ringkasan'     => 'investment_tip',
                    default                                      => 'saving_recommendation',
                };

                $title = trim((string)($item['title'] ?? 'Saran Finansial'));
                $content = trim((string)($item['reason'] ?? ''));
                if (!empty($item['supporting_metric'])) {
                    $content .= "\n\nData Pendukung: " . $item['supporting_metric'];
                }
                if (!empty($item['potential_savings'])) {
                    $content .= "\nPotensi Penghematan: Rp " . number_format((float)$item['potential_savings'], 0, ',', '.');
                }

                $score = !empty($item['potential_savings']) ? (float)$item['potential_savings'] : 0.0;
                $insertedId = $this->aiInsightModel->saveInsight($userId, $type, $title, $content, $score);
                if ($insertedId) {
                    $savedIds[] = $insertedId;
                }
            }
        }

        return [
            'success' => true,
            'rate_limited' => false,
            'data' => $result['data'],
            'provider' => $result['provider'],
            'model' => $result['model'],
            'saved_insights_count' => count($savedIds),
            'remaining_quota' => $this->aiInsightModel->remainingQuota($userId),
            'analyzed_at' => date('Y-m-d H:i:s'),
            'analyzed_period' => $summary['period']['label'] ?? date('F Y'),
        ];
    }
}
