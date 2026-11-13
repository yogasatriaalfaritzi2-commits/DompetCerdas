<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class Bill extends BaseModel
{
    protected string $table = 'bills';

    public function getAllForUser(int $userId): array
    {
        $stmt = $this->db->prepare("
            SELECT b.*, c.name AS category_name, c.icon AS category_icon, c.color AS category_color
            FROM {$this->table} b
            LEFT JOIN categories c ON b.category_id = c.id
            WHERE b.user_id = :user_id
            ORDER BY 
                CASE 
                    WHEN b.status = 'overdue' THEN 1
                    WHEN b.status = 'unpaid' THEN 2
                    ELSE 3
                END,
                b.due_date ASC
        ");
        $stmt->execute(['user_id' => $userId]);
        $bills = $stmt->fetchAll();

        $today = date('Y-m-d');
        foreach ($bills as &$b) {
            // Evaluasi otomatis overdue jika belum dibayar dan due_date telah lewat
            if ($b['status'] === 'unpaid' && $b['due_date'] < $today) {
                $b['status'] = 'overdue';
            }
        }

        return $bills;
    }

    public function findByIdAndUser(int $id, int $userId): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = :id AND user_id = :user_id LIMIT 1");
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        $res = $stmt->fetch();
        return $res ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO {$this->table} (user_id, category_id, name, amount, due_date, frequency, reminder_days, status)
            VALUES (:user_id, :category_id, :name, :amount, :due_date, :frequency, :reminder_days, 'unpaid')
        ");

        $stmt->execute([
            'user_id'       => $data['user_id'],
            'category_id'   => !empty($data['category_id']) ? (int)$data['category_id'] : null,
            'name'          => trim($data['name']),
            'amount'        => (float)$data['amount'],
            'due_date'      => $data['due_date'],
            'frequency'     => $data['frequency'] ?? 'monthly',
            'reminder_days' => (int)($data['reminder_days'] ?? 3),
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function updateBill(int $id, int $userId, array $data): bool
    {
        $stmt = $this->db->prepare("
            UPDATE {$this->table}
            SET category_id = :category_id,
                name = :name,
                amount = :amount,
                due_date = :due_date,
                frequency = :frequency,
                reminder_days = :reminder_days
            WHERE id = :id AND user_id = :user_id
        ");

        return $stmt->execute([
            'id'            => $id,
            'user_id'       => $userId,
            'category_id'   => !empty($data['category_id']) ? (int)$data['category_id'] : null,
            'name'          => trim($data['name']),
            'amount'        => (float)$data['amount'],
            'due_date'      => $data['due_date'],
            'frequency'     => $data['frequency'] ?? 'monthly',
            'reminder_days' => (int)($data['reminder_days'] ?? 3),
        ]);
    }

    public function markAsPaid(int $id, int $userId): bool
    {
        $stmt = $this->db->prepare("
            UPDATE {$this->table}
            SET status = 'paid', paid_at = NOW()
            WHERE id = :id AND user_id = :user_id
        ");
        return $stmt->execute(['id' => $id, 'user_id' => $userId]);
    }

    public function deleteBill(int $id, int $userId): bool
    {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = :id AND user_id = :user_id");
        return $stmt->execute(['id' => $id, 'user_id' => $userId]);
    }
}
