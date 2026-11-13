<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class SavingsGoal extends BaseModel
{
    protected string $table = 'savings_goals';

    public function getAllForUser(int $userId): array
    {
        $stmt = $this->db->prepare("
            SELECT g.*, 
                   COUNT(c.id) AS total_contributions
            FROM {$this->table} g
            LEFT JOIN savings_contributions c ON g.id = c.savings_goal_id
            WHERE g.user_id = :user_id
            GROUP BY g.id
            ORDER BY g.status ASC, g.target_date ASC, g.id DESC
        ");
        $stmt->execute(['user_id' => $userId]);
        $goals = $stmt->fetchAll();

        foreach ($goals as &$g) {
            $target = (float)$g['target_amount'];
            $current = (float)$g['current_amount'];
            $g['percentage'] = $target > 0 ? min(100, round(($current / $target) * 100, 1)) : 0;
            $g['remaining'] = max(0, $target - $current);
        }

        return $goals;
    }

    public function findByIdAndUser(int $id, int $userId): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = :id AND user_id = :user_id LIMIT 1");
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        $res = $stmt->fetch();
        if ($res) {
            $target = (float)$res['target_amount'];
            $current = (float)$res['current_amount'];
            $res['percentage'] = $target > 0 ? min(100, round(($current / $target) * 100, 1)) : 0;
            $res['remaining'] = max(0, $target - $current);
            return $res;
        }
        return null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO {$this->table} (user_id, name, target_amount, current_amount, target_date, color, icon, status)
            VALUES (:user_id, :name, :target_amount, 0.00, :target_date, :color, :icon, 'active')
        ");

        $stmt->execute([
            'user_id'       => $data['user_id'],
            'name'          => trim($data['name']),
            'target_amount' => (float)$data['target_amount'],
            'target_date'   => !empty($data['target_date']) ? $data['target_date'] : null,
            'color'         => $data['color'] ?? '#198754',
            'icon'          => $data['icon'] ?? 'bi-piggy-bank',
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function updateGoal(int $id, int $userId, array $data): bool
    {
        $stmt = $this->db->prepare("
            UPDATE {$this->table}
            SET name = :name,
                target_amount = :target_amount,
                target_date = :target_date,
                color = :color,
                icon = :icon,
                status = :status
            WHERE id = :id AND user_id = :user_id
        ");

        return $stmt->execute([
            'id'            => $id,
            'user_id'       => $userId,
            'name'          => trim($data['name']),
            'target_amount' => (float)$data['target_amount'],
            'target_date'   => !empty($data['target_date']) ? $data['target_date'] : null,
            'color'         => $data['color'] ?? '#198754',
            'icon'          => $data['icon'] ?? 'bi-piggy-bank',
            'status'        => $data['status'] ?? 'active',
        ]);
    }

    public function adjustCurrentAmount(int $id, float $amountDelta): void
    {
        $stmt = $this->db->prepare("
            UPDATE {$this->table}
            SET current_amount = current_amount + :amount_delta,
                status = CASE WHEN (current_amount + :amount_check) >= target_amount THEN 'achieved' ELSE 'active' END
            WHERE id = :id
        ");
        $stmt->execute([
            'id'           => $id, 
            'amount_delta' => $amountDelta,
            'amount_check' => $amountDelta,
        ]);
    }

    public function deleteGoal(int $id, int $userId): bool
    {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = :id AND user_id = :user_id");
        return $stmt->execute(['id' => $id, 'user_id' => $userId]);
    }
}
