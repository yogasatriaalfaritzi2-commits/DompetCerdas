<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class Transaction extends BaseModel
{
    protected string $table = 'transactions';

    /**
     * Mengambil daftar transaksi dengan filter, pencarian, dan pagination.
     */
    public function getFiltered(int $userId, array $filters = [], int $page = 1, int $perPage = 10): array
    {
        $sql = "
            SELECT t.*, 
                   c.name AS category_name, c.icon AS category_icon, c.color AS category_color,
                   a.name AS account_name, a.type AS account_type, a.color AS account_color,
                   to_a.name AS to_account_name, to_a.type AS to_account_type
            FROM {$this->table} t
            LEFT JOIN categories c ON t.category_id = c.id
            LEFT JOIN accounts a ON t.account_id = a.id
            LEFT JOIN accounts to_a ON t.to_account_id = to_a.id
            WHERE t.user_id = :user_id
        ";

        $params = ['user_id' => $userId];

        // Filter tipe
        if (!empty($filters['type'])) {
            $sql .= " AND t.type = :type";
            $params['type'] = $filters['type'];
        }

        // Filter kategori
        if (!empty($filters['category_id'])) {
            $sql .= " AND t.category_id = :category_id";
            $params['category_id'] = (int)$filters['category_id'];
        }

        // Filter akun sumber atau tujuan
        if (!empty($filters['account_id'])) {
            $sql .= " AND (t.account_id = :acc_id OR t.to_account_id = :acc_id)";
            $params['acc_id'] = (int)$filters['account_id'];
        }

        // Filter rentang tanggal
        if (!empty($filters['start_date'])) {
            $sql .= " AND t.transaction_date >= :start_date";
            $params['start_date'] = $filters['start_date'];
        }

        if (!empty($filters['end_date'])) {
            $sql .= " AND t.transaction_date <= :end_date";
            $params['end_date'] = $filters['end_date'];
        }

        // Filter pencarian catatan / deskripsi
        if (!empty($filters['search'])) {
            $sql .= " AND t.description LIKE :search";
            $params['search'] = '%' . trim($filters['search']) . '%';
        }

        // Hitung total data untuk pagination
        $countSql = "SELECT COUNT(*) FROM (" . $sql . ") AS count_table";
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute($params);
        $totalRows = (int)$countStmt->fetchColumn();

        // Urutan dan Limit Pagination
        $sql .= " ORDER BY t.transaction_date DESC, t.id DESC LIMIT :limit OFFSET :offset";
        $offset = ($page - 1) * $perPage;

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue('limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue('offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'data'        => $stmt->fetchAll(),
            'total'       => $totalRows,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => (int)ceil($totalRows / $perPage),
        ];
    }

    /**
     * Mengambil transaksi terbaru (untuk ringkasan dashboard).
     */
    public function getRecent(int $userId, int $limit = 5): array
    {
        $sql = "
            SELECT t.*, 
                   c.name AS category_name, c.icon AS category_icon, c.color AS category_color,
                   a.name AS account_name,
                   to_a.name AS to_account_name
            FROM {$this->table} t
            LEFT JOIN categories c ON t.category_id = c.id
            LEFT JOIN accounts a ON t.account_id = a.id
            LEFT JOIN accounts to_a ON t.to_account_id = to_a.id
            WHERE t.user_id = :user_id
            ORDER BY t.transaction_date DESC, t.id DESC
            LIMIT :limit
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue('user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Mengambil ringkasan keuangan untuk bulan tertentu.
     */
    public function getMonthlySummary(int $userId, int $month, int $year): array
    {
        $stmt = $this->db->prepare("
            SELECT 
                COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS total_income,
                COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS total_expense,
                COUNT(*) AS total_count
            FROM {$this->table}
            WHERE user_id = :user_id 
              AND MONTH(transaction_date) = :month 
              AND YEAR(transaction_date) = :year
              AND type IN ('income', 'expense')
        ");

        $stmt->execute([
            'user_id' => $userId,
            'month'   => $month,
            'year'    => $year,
        ]);

        $res = $stmt->fetch();
        $income = (float)($res['total_income'] ?? 0);
        $expense = (float)($res['total_expense'] ?? 0);

        return [
            'income'      => $income,
            'expense'     => $expense,
            'net_savings' => $income - $expense,
            'count'       => (int)($res['total_count'] ?? 0),
        ];
    }

    /**
     * Mengambil total saldo keseluruhan pemasukan dan pengeluaran sepanjang waktu.
     */
    public function getLifetimeSummary(int $userId): array
    {
        $stmt = $this->db->prepare("
            SELECT 
                COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS total_income,
                COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS total_expense
            FROM {$this->table}
            WHERE user_id = :user_id AND type IN ('income', 'expense')
        ");

        $stmt->execute(['user_id' => $userId]);
        $res = $stmt->fetch();
        return [
            'total_income'  => (float)($res['total_income'] ?? 0),
            'total_expense' => (float)($res['total_expense'] ?? 0),
        ];
    }

    /**
     * Mengambil data tren 6 bulan terakhir untuk Chart.js di Dashboard.
     */
    public function getTrendLast6Months(int $userId): array
    {
        $months = [];
        $incomeData = [];
        $expenseData = [];

        for ($i = 5; $i >= 0; $i--) {
            $time = strtotime("-{$i} month");
            $m = (int)date('n', $time);
            $y = (int)date('Y', $time);
            $monthLabel = date('M Y', $time);

            $summary = $this->getMonthlySummary($userId, $m, $y);
            $months[] = $monthLabel;
            $incomeData[] = $summary['income'];
            $expenseData[] = $summary['expense'];
        }

        return [
            'labels'   => $months,
            'income'   => $incomeData,
            'expense'  => $expenseData,
        ];
    }

    public function isOwnedByUser(int $id, int $userId): bool
    {
        $stmt = $this->db->prepare("SELECT id FROM {$this->table} WHERE id = :id AND user_id = :user_id LIMIT 1");
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        return (bool)$stmt->fetch();
    }

    public function findByIdAndUser(int $id, int $userId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT t.*, 
                   c.name AS category_name,
                   a.name AS account_name,
                   to_a.name AS to_account_name
            FROM {$this->table} t
            LEFT JOIN categories c ON t.category_id = c.id
            LEFT JOIN accounts a ON t.account_id = a.id
            LEFT JOIN accounts to_a ON t.to_account_id = to_a.id
            WHERE t.id = :id AND t.user_id = :user_id 
            LIMIT 1
        ");
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
