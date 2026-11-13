<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class RecurringTransaction extends BaseModel
{
    protected string $table = 'recurring_transactions';

    public function getAllForUser(int $userId): array
    {
        $stmt = $this->db->prepare("
            SELECT r.*, 
                   c.name AS category_name, c.icon AS category_icon, c.color AS category_color,
                   a.name AS account_name
            FROM {$this->table} r
            LEFT JOIN categories c ON r.category_id = c.id
            LEFT JOIN accounts a ON r.account_id = a.id
            WHERE r.user_id = :user_id
            ORDER BY r.is_active DESC, r.start_date DESC
        ");
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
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
            INSERT INTO {$this->table} (user_id, account_id, category_id, type, amount, frequency, start_date, end_date, description, is_active)
            VALUES (:user_id, :account_id, :category_id, :type, :amount, :frequency, :start_date, :end_date, :description, 1)
        ");

        $stmt->execute([
            'user_id'     => $data['user_id'],
            'account_id'  => !empty($data['account_id']) ? (int)$data['account_id'] : null,
            'category_id' => !empty($data['category_id']) ? (int)$data['category_id'] : null,
            'type'        => $data['type'],
            'amount'      => (float)$data['amount'],
            'frequency'   => $data['frequency'] ?? 'monthly',
            'start_date'  => $data['start_date'],
            'end_date'    => !empty($data['end_date']) ? $data['end_date'] : null,
            'description' => !empty($data['description']) ? trim($data['description']) : null,
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function updateRecurring(int $id, int $userId, array $data): bool
    {
        $stmt = $this->db->prepare("
            UPDATE {$this->table}
            SET account_id = :account_id,
                category_id = :category_id,
                type = :type,
                amount = :amount,
                frequency = :frequency,
                start_date = :start_date,
                end_date = :end_date,
                description = :description,
                is_active = :is_active
            WHERE id = :id AND user_id = :user_id
        ");

        return $stmt->execute([
            'id'          => $id,
            'user_id'     => $userId,
            'account_id'  => !empty($data['account_id']) ? (int)$data['account_id'] : null,
            'category_id' => !empty($data['category_id']) ? (int)$data['category_id'] : null,
            'type'        => $data['type'],
            'amount'      => (float)$data['amount'],
            'frequency'   => $data['frequency'] ?? 'monthly',
            'start_date'  => $data['start_date'],
            'end_date'    => !empty($data['end_date']) ? $data['end_date'] : null,
            'description' => !empty($data['description']) ? trim($data['description']) : null,
            'is_active'   => (int)($data['is_active'] ?? 1),
        ]);
    }

    public function toggleActive(int $id, int $userId): bool
    {
        $stmt = $this->db->prepare("
            UPDATE {$this->table}
            SET is_active = IF(is_active = 1, 0, 1)
            WHERE id = :id AND user_id = :user_id
        ");
        return $stmt->execute(['id' => $id, 'user_id' => $userId]);
    }

    public function deleteRecurring(int $id, int $userId): bool
    {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = :id AND user_id = :user_id");
        return $stmt->execute(['id' => $id, 'user_id' => $userId]);
    }
}
