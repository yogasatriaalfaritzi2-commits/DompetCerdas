<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class SavingsContribution extends BaseModel
{
    protected string $table = 'savings_contributions';

    public function getForGoal(int $goalId, int $userId): array
    {
        $stmt = $this->db->prepare("
            SELECT c.*, a.name AS account_name
            FROM {$this->table} c
            LEFT JOIN accounts a ON c.account_id = a.id
            WHERE c.savings_goal_id = :goal_id AND c.user_id = :user_id
            ORDER BY c.contribution_date DESC, c.id DESC
        ");
        $stmt->execute(['goal_id' => $goalId, 'user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO {$this->table} (savings_goal_id, user_id, account_id, amount, contribution_date, notes)
            VALUES (:savings_goal_id, :user_id, :account_id, :amount, :contribution_date, :notes)
        ");

        $stmt->execute([
            'savings_goal_id'   => $data['savings_goal_id'],
            'user_id'           => $data['user_id'],
            'account_id'        => !empty($data['account_id']) ? (int)$data['account_id'] : null,
            'amount'            => (float)$data['amount'],
            'contribution_date' => $data['contribution_date'] ?? date('Y-m-d'),
            'notes'             => !empty($data['notes']) ? trim($data['notes']) : null,
        ]);

        return (int)$this->db->lastInsertId();
    }
}
