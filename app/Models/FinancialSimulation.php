<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class FinancialSimulation extends BaseModel
{
    protected string $table = 'financial_simulations';

    public function getAllForUser(int $userId, int $limit = 10): array
    {
        $stmt = $this->db->prepare("
            SELECT * FROM {$this->table}
            WHERE user_id = :uid
            ORDER BY created_at DESC
            LIMIT :lim
        ");
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $row['parameters'] = json_decode((string)$row['parameters'], true) ?: [];
            $row['results'] = json_decode((string)$row['results'], true) ?: [];
        }

        return $rows;
    }

    public function saveSimulation(int $userId, string $title, string $type, array $params, array $results): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO {$this->table} (user_id, title, scenario_type, parameters, results, created_at)
            VALUES (:uid, :title, :type, :params, :results, NOW())
        ");
        $stmt->execute([
            'uid'     => $userId,
            'title'   => trim($title),
            'type'    => $type,
            'params'  => json_encode($params, JSON_UNESCAPED_UNICODE),
            'results' => json_encode($results, JSON_UNESCAPED_UNICODE),
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function deleteForUser(int $id, int $userId): bool
    {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = :id AND user_id = :uid");
        return $stmt->execute(['id' => $id, 'uid' => $userId]);
    }
}
