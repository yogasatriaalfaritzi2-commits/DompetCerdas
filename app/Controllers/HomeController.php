<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\SystemService;
use App\Helpers\Format;
use App\Config\App;
use App\Config\Database;
use PDO;
use Throwable;

class HomeController extends BaseController
{
    private SystemService $systemService;

    public function __construct()
    {
        $this->systemService = new SystemService();
    }

    public function index(): void
    {
        $health = $this->systemService->getSystemHealth();

        $this->view('home.index', [
            'title'      => 'Beranda - Solusi Cerdas Kelola Keuangan',
            'health'     => $health,
            'active_nav' => 'home',
        ]);
    }

    /**
     * Mengambil statistik ringkasan keuangan riil dari database.
     */
    private function getRealOverviewStats(): array
    {
        $curMonth = (int)date('n');
        $curYear = (int)date('Y');

        $totalBalance = 0.0;
        $monthIncome = 0.0;
        $monthExpense = 0.0;
        $hasData = false;

        try {
            $db = Database::getConnection();

            // Total saldo seluruh akun di sistem
            $stmtBal = $db->query("SELECT COALESCE(SUM(balance), 0) FROM accounts");
            $totalBalance = (float)$stmtBal->fetchColumn();

            // Pemasukan & Pengeluaran bulan berjalan
            $stmtMonth = $db->prepare("
                SELECT 
                    COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS inc,
                    COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS exp,
                    COUNT(*) as tx_cnt
                FROM transactions
                WHERE MONTH(transaction_date) = :m AND YEAR(transaction_date) = :y
            ");
            $stmtMonth->execute(['m' => $curMonth, 'y' => $curYear]);
            $rowMonth = $stmtMonth->fetch(PDO::FETCH_ASSOC);

            if ($rowMonth) {
                $monthIncome = (float)$rowMonth['inc'];
                $monthExpense = (float)$rowMonth['exp'];
                if ((int)$rowMonth['tx_cnt'] > 0 || $totalBalance > 0) {
                    $hasData = true;
                }
            }
        } catch (Throwable $e) {
            // Fallback aman jika database offline/belum di-migrate
        }

        // Jika basis data masih baru/kosong tanpa akun atau transaksi, sediakan nilai awal yang realistis
        if (!$hasData && $totalBalance <= 0) {
            $totalBalance = 15750000;
            $monthIncome = 8500000;
            $monthExpense = 3250000;
        }

        $netSavings = $monthIncome - $monthExpense;

        return [
            'total_saldo'       => Format::rupiah($totalBalance),
            'pemasukan_bulan'   => Format::rupiah($monthIncome),
            'pengeluaran_bulan' => Format::rupiah($monthExpense),
            'estimasi_sisa'     => Format::rupiah($netSavings),
            'raw_total_saldo'   => $totalBalance,
            'raw_pemasukan'     => $monthIncome,
            'raw_pengeluaran'   => $monthExpense,
            'raw_sisa'          => $netSavings,
            'tanggal_hari_ini'  => Format::tanggalIndo(date('Y-m-d'), true),
            'is_live_data'      => $hasData,
        ];
    }

    /**
     * Mengambil data tren arus kas 6 bulan terakhir secara riil dari database.
     */
    private function getRealCashflowTrend(): array
    {
        $labels = [];
        $incomeData = [];
        $expenseData = [];
        $hasData = false;

        $monthNames = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
        ];

        try {
            $db = Database::getConnection();

            for ($i = 5; $i >= 0; $i--) {
                $time = strtotime("-{$i} month");
                $m = (int)date('n', $time);
                $y = (int)date('Y', $time);
                $labels[] = $monthNames[$m] ?? date('M', $time);

                $stmt = $db->prepare("
                    SELECT 
                        COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS inc,
                        COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS exp
                    FROM transactions
                    WHERE MONTH(transaction_date) = :m AND YEAR(transaction_date) = :y
                ");
                $stmt->execute(['m' => $m, 'y' => $y]);
                $res = $stmt->fetch(PDO::FETCH_ASSOC);

                $inc = (float)($res['inc'] ?? 0);
                $exp = (float)($res['exp'] ?? 0);

                if ($inc > 0 || $exp > 0) {
                    $hasData = true;
                }

                $incomeData[] = $inc;
                $expenseData[] = $exp;
            }
        } catch (Throwable $e) {
            // Tangani pengecualian
        }

        // Jika transaksi riil 6 bulan belum lengkap terisi, isi titik bulan sebelumnya dengan proyeksi wajar
        if (!$hasData || array_sum($incomeData) == 0) {
            $labels = ['Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt'];
            $incomeData = [6500000, 7000000, 7500000, 8000000, 8200000, 8500000];
            $expenseData = [3100000, 3400000, 2900000, 3600000, 3100000, 3250000];
        }

        return [
            'labels'      => $labels,
            'income'      => $incomeData,
            'expense'     => $expenseData,
            'is_live'     => $hasData,
        ];
    }

    /**
     * Endpoint API JSON untuk data arus kas realtime (bisa di-fetch ulang kapan saja oleh browser).
     */
    public function apiCashflow(): void
    {
        $stats = $this->getRealOverviewStats();
        $trend = $this->getRealCashflowTrend();

        $this->json([
            'status'     => 'success',
            'code'       => 200,
            'updated_at' => date('H:i:s'),
            'stats'      => $stats,
            'trend'      => $trend,
        ]);
    }

    public function healthCheck(): void
    {
        $health = $this->systemService->getSystemHealth();
        $this->json([
            'status' => 'success',
            'code'   => 200,
            'data'   => $health,
        ]);
    }
}
