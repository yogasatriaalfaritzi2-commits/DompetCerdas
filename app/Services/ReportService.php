<?php

declare(strict_types=1);

namespace App\Services;

use App\Config\Database;
use App\Models\Transaction;
use App\Models\SavingsGoal;
use App\Models\Bill;
use App\Models\Account;
use PDO;

class ReportService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Mengambil ringkasan keuangan dan daftar transaksi berdasarkan filter komprehensif milik user.
     */
    public function getFilteredReport(int $userId, array $filters = []): array
    {
        $sql = "
            SELECT t.*, 
                   c.name AS category_name, c.icon AS category_icon, c.color AS category_color,
                   a.name AS account_name,
                   to_a.name AS to_account_name
            FROM transactions t
            LEFT JOIN categories c ON t.category_id = c.id
            LEFT JOIN accounts a ON t.account_id = a.id
            LEFT JOIN accounts to_a ON t.to_account_id = to_a.id
            WHERE t.user_id = :user_id
        ";

        $params = ['user_id' => $userId];

        if (!empty($filters['start_date'])) {
            $sql .= " AND t.transaction_date >= :start_date";
            $params['start_date'] = $filters['start_date'];
        }

        if (!empty($filters['end_date'])) {
            $sql .= " AND t.transaction_date <= :end_date";
            $params['end_date'] = $filters['end_date'];
        }

        if (!empty($filters['type'])) {
            $sql .= " AND t.type = :type";
            $params['type'] = $filters['type'];
        }

        if (!empty($filters['account_id'])) {
            $sql .= " AND (t.account_id = :account_id OR t.to_account_id = :account_id)";
            $params['account_id'] = (int)$filters['account_id'];
        }

        if (!empty($filters['category_id'])) {
            $sql .= " AND t.category_id = :category_id";
            $params['category_id'] = (int)$filters['category_id'];
        }

        $sql .= " ORDER BY t.transaction_date DESC, t.id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $transactions = $stmt->fetchAll();

        $totalIncome = 0.0;
        $totalExpense = 0.0;
        $totalTransfer = 0.0;

        foreach ($transactions as $t) {
            $amt = (float)$t['amount'];
            if ($t['type'] === 'income') {
                $totalIncome += $amt;
            } elseif ($t['type'] === 'expense') {
                $totalExpense += $amt;
            } elseif ($t['type'] === 'transfer') {
                $totalTransfer += $amt;
            }
        }

        return [
            'transactions'   => $transactions,
            'total_income'   => $totalIncome,
            'total_expense'  => $totalExpense,
            'total_transfer' => $totalTransfer,
            'net_savings'    => $totalIncome - $totalExpense,
            'count'          => count($transactions),
        ];
    }

    /**
     * Mengambil perbandingan antar dua periode (misal bulan ini vs bulan lalu).
     */
    public function getPeriodComparison(int $userId, int $currentMonth, int $currentYear): array
    {
        $txModel = new Transaction();

        // Periode berjalan
        $currentSummary = $txModel->getMonthlySummary($userId, $currentMonth, $currentYear);

        // Periode sebelumnya
        $prevTime = strtotime("{$currentYear}-{$currentMonth}-01 -1 month");
        $prevMonth = (int)date('n', $prevTime);
        $prevYear = (int)date('Y', $prevTime);
        $prevSummary = $txModel->getMonthlySummary($userId, $prevMonth, $prevYear);

        $incomeDiff = $currentSummary['income'] - $prevSummary['income'];
        $expenseDiff = $currentSummary['expense'] - $prevSummary['expense'];
        $savingsDiff = $currentSummary['net_savings'] - $prevSummary['net_savings'];

        $incomePercentChange = $prevSummary['income'] > 0 
            ? round(($incomeDiff / $prevSummary['income']) * 100, 1) 
            : ($currentSummary['income'] > 0 ? 100 : 0);

        $expensePercentChange = $prevSummary['expense'] > 0 
            ? round(($expenseDiff / $prevSummary['expense']) * 100, 1) 
            : ($currentSummary['expense'] > 0 ? 100 : 0);

        return [
            'current' => [
                'month'       => $currentMonth,
                'year'        => $currentYear,
                'income'      => $currentSummary['income'],
                'expense'     => $currentSummary['expense'],
                'net_savings' => $currentSummary['net_savings'],
                'count'       => $currentSummary['count'],
            ],
            'previous' => [
                'month'       => $prevMonth,
                'year'        => $prevYear,
                'income'      => $prevSummary['income'],
                'expense'     => $prevSummary['expense'],
                'net_savings' => $prevSummary['net_savings'],
                'count'       => $prevSummary['count'],
            ],
            'diff' => [
                'income'          => $incomeDiff,
                'expense'         => $expenseDiff,
                'savings'         => $savingsDiff,
                'income_percent'  => $incomePercentChange,
                'expense_percent' => $expensePercentChange,
            ]
        ];
    }

    /**
     * Mengambil distribusi pengeluaran per kategori untuk pie / doughnut chart.
     */
    public function getExpenseByCategory(int $userId, ?string $startDate = null, ?string $endDate = null): array
    {
        $sql = "
            SELECT c.name, c.color, c.icon, 
                   COALESCE(SUM(t.amount), 0) AS total_amount
            FROM categories c
            JOIN transactions t ON t.category_id = c.id
            WHERE t.user_id = :user_id 
              AND t.type = 'expense'
        ";
        $params = ['user_id' => $userId];

        if ($startDate) {
            $sql .= " AND t.transaction_date >= :start_date";
            $params['start_date'] = $startDate;
        }
        if ($endDate) {
            $sql .= " AND t.transaction_date <= :end_date";
            $params['end_date'] = $endDate;
        }

        $sql .= " GROUP BY c.id ORDER BY total_amount DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $labels = [];
        $data = [];
        $colors = [];

        foreach ($rows as $r) {
            $labels[] = $r['name'];
            $data[] = (float)$r['total_amount'];
            $colors[] = $r['color'] ?: '#0d6efd';
        }

        return [
            'labels' => $labels,
            'data'   => $data,
            'colors' => $colors,
            'raw'    => $rows,
        ];
    }

    /**
     * Mengambil tren pergerakan saldo bulanan (akumulasi net surplus) sepanjang 12 bulan terakhir.
     */
    public function getBalanceTrend12Months(int $userId): array
    {
        $labels = [];
        $incomes = [];
        $expenses = [];
        $netBalances = [];

        $runningBalance = (new Account())->getTotalBalance($userId);

        // Ambil data dari 11 bulan lalu hingga bulan berjalan
        for ($i = 11; $i >= 0; $i--) {
            $time = strtotime("-{$i} month");
            $m = (int)date('n', $time);
            $y = (int)date('Y', $time);
            $labels[] = date('M Y', $time);

            $stmt = $this->db->prepare("
                SELECT 
                    COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS inc,
                    COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS exp
                FROM transactions
                WHERE user_id = :user_id 
                  AND MONTH(transaction_date) = :m 
                  AND YEAR(transaction_date) = :y
            ");
            $stmt->execute(['user_id' => $userId, 'm' => $m, 'y' => $y]);
            $res = $stmt->fetch();

            $inc = (float)$res['inc'];
            $exp = (float)$res['exp'];

            $incomes[] = $inc;
            $expenses[] = $exp;
            $netBalances[] = $inc - $exp;
        }

        return [
            'labels'       => $labels,
            'income'       => $incomes,
            'expense'      => $expenses,
            'net_savings'  => $netBalances,
        ];
    }

    /**
     * Sanitasi sel CSV untuk mitigasi CSV Formula Injection (DDE attack).
     * Jika sebuah sel diawali dengan tanda =, +, -, @, tab, atau CR, tambahkan petik tunggal di depannya.
     */
    public static function sanitizeCsvCell(mixed $value): string
    {
        $str = (string)$value;
        if (preg_match('/^[\=\+\-\@\t\r]/', $str)) {
            $str = "'" . $str;
        }
        return $str;
    }
}
