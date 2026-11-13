<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class BudgetRecommendation extends BaseModel
{
    protected string $table = 'budget_recommendations';

    public function getForUserAndPeriod(int $userId, int $month, int $year): array
    {
        $stmt = $this->db->prepare("
            SELECT b.*, c.name AS category_name, c.icon AS category_icon, c.color AS category_color
            FROM {$this->table} b
            JOIN categories c ON b.category_id = c.id
            WHERE b.user_id = :uid AND b.period_month = :m AND b.period_year = :y
            ORDER BY b.recommended_amount DESC
        ");
        $stmt->execute([
            'uid' => $userId,
            'm'   => $month,
            'y'   => $year,
        ]);
        return $stmt->fetchAll();
    }

    public function saveRecommendation(int $userId, int $categoryId, float $recommended, float $historicalAvg, string $rationale, int $month, int $year): void
    {
        $stmt = $this->db->prepare("
            INSERT INTO {$this->table} (user_id, category_id, recommended_amount, historical_average, rationale, period_month, period_year)
            VALUES (:uid, :cid, :rec, :hist, :rat, :m, :y)
            ON DUPLICATE KEY UPDATE 
                recommended_amount = VALUES(recommended_amount),
                historical_average = VALUES(historical_average),
                rationale = VALUES(rationale),
                updated_at = NOW()
        ");
        $stmt->execute([
            'uid'  => $userId,
            'cid'  => $categoryId,
            'rec'  => $recommended,
            'hist' => $historicalAvg,
            'rat'  => $rationale,
            'm'    => $month,
            'y'    => $year,
        ]);
    }

    public function clearForUserAndPeriod(int $userId, int $month, int $year): void
    {
        $stmt = $this->db->prepare("
            DELETE FROM {$this->table}
            WHERE user_id = :uid AND period_month = :m AND period_year = :y
        ");
        $stmt->execute([
            'uid' => $userId,
            'm'   => $month,
            'y'   => $year,
        ]);
    }
}
