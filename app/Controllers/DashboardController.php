<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Account;
use App\Models\Transaction;
use App\Models\UserPreference;
use App\Services\FinancialIntelligenceService;
use App\Services\SmartNotificationService;
use App\Helpers\Session;
use App\Helpers\Format;

class DashboardController extends BaseController
{
    private Account $accountModel;
    private Transaction $txModel;
    private UserPreference $prefModel;
    private FinancialIntelligenceService $intelService;
    private SmartNotificationService $smartNotifService;

    public function __construct()
    {
        $this->accountModel = new Account();
        $this->txModel = new Transaction();
        $this->prefModel = new UserPreference();
        $this->intelService = new FinancialIntelligenceService();
        $this->smartNotifService = new SmartNotificationService();
    }

    public function index(): void
    {
        $userId = (int)Session::get('user_id');

        // Preferensi pengguna (personalisasi)
        $preferences = $this->prefModel->getForUser($userId);

        // Evaluasi notifikasi cerdas jika diaktifkan (non-blocking)
        if (!empty($preferences['notif_bill_due']) || !empty($preferences['notif_spending_increase'])) {
            $this->smartNotifService->evaluateSmartNotifications($userId);
        }

        // Tentukan periode ringkasan berdasarkan preferensi pengguna
        $periodType = $preferences['dashboard_period'] ?? 'this_month';
        $currentMonth = (int)date('n');
        $currentYear = (int)date('Y');

        if ($periodType === 'last_month') {
            $prevTime = strtotime("-1 month");
            $targetMonth = (int)date('n', $prevTime);
            $targetYear = (int)date('Y', $prevTime);
            $periodLabel = date('F Y', $prevTime);
        } else {
            $targetMonth = $currentMonth;
            $targetYear = $currentYear;
            $periodLabel = Format::tanggalIndo(date('Y-m-d'));
        }

        // Total saldo riil seluruh dompet/rekening
        $totalBalance = $this->accountModel->getTotalBalance($userId);

        // Ringkasan periode terpilih
        $monthly = $this->txModel->getMonthlySummary($userId, $targetMonth, $targetYear);

        // Total akumulasi sepanjang waktu
        $lifetime = $this->txModel->getLifetimeSummary($userId);

        // Data akun aktif
        $accounts = $this->accountModel->getForUser($userId);

        // Transaksi terbaru
        $recentTransactions = $this->txModel->getRecent($userId, 5);

        // Tren 6 bulan untuk grafik
        $trendData = $this->txModel->getTrendLast6Months($userId);

        // Modul Kecerdasan Finansial untuk widget dashboard
        $healthScore = null;
        if (!empty($preferences['widget_health_score'])) {
            $healthScore = $this->intelService->calculateFinancialHealthScore($userId);
        }

        $spendingPatterns = null;
        if (!empty($preferences['widget_spending_patterns'])) {
            $spendingPatterns = $this->intelService->detectSpendingPatterns($userId);
        }

        $savingRecs = null;
        if (!empty($preferences['widget_saving_recommendations'])) {
            $savingRecs = $this->intelService->getSmartSavingRecommendations($userId);
        }

        $budgetRecs = null;
        if (!empty($preferences['widget_budget_recommendations'])) {
            $budgetRecs = $this->intelService->generateBudgetRecommendations($userId);
        }

        $this->view('dashboard.index', [
            'title'               => 'Dashboard Keuangan - DompetCerdas',
            'active_nav'          => 'dashboard',
            'preferences'         => $preferences,
            'period_type'         => $periodType,
            'total_balance'       => Format::rupiah($totalBalance),
            'monthly_income'      => Format::rupiah($monthly['income']),
            'monthly_expense'     => Format::rupiah($monthly['expense']),
            'monthly_savings'     => Format::rupiah($monthly['net_savings']),
            'monthly_count'       => $monthly['count'],
            'total_income'        => Format::rupiah($lifetime['total_income']),
            'total_expense'       => Format::rupiah($lifetime['total_expense']),
            'accounts'            => $accounts,
            'recent_transactions' => $recentTransactions,
            'trend_data'          => $trendData,
            'current_period'      => $periodLabel,
            'health_score'        => $healthScore,
            'spending_patterns'  => $spendingPatterns,
            'saving_recs'         => $savingRecs,
            'budget_recs'         => $budgetRecs,
        ]);
    }
}
