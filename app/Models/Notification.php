<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class Notification extends BaseModel
{
    protected string $table = 'notifications';

    public function getAllForUser(int $userId, int $limit = 30): array
    {
        $stmt = $this->db->prepare("
            SELECT * FROM {$this->table}
            WHERE user_id = :user_id
            ORDER BY is_read ASC, created_at DESC
            LIMIT :limit
        ");
        $stmt->bindValue('user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getUnreadCount(int $userId): int
    {
        if (!$this->db) {
            return 0;
        }
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM {$this->table} WHERE user_id = :user_id AND is_read = 0");
        $stmt->execute(['user_id' => $userId]);
        return (int)$stmt->fetchColumn();
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO {$this->table} (user_id, title, message, type, is_read, action_url)
            VALUES (:user_id, :title, :message, :type, 0, :action_url)
        ");

        $stmt->execute([
            'user_id'    => $data['user_id'],
            'title'      => trim($data['title']),
            'message'    => trim($data['message']),
            'type'       => $data['type'] ?? 'info',
            'action_url' => $data['action_url'] ?? null,
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function markAsRead(int $id, int $userId): bool
    {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET is_read = 1 WHERE id = :id AND user_id = :user_id");
        return $stmt->execute(['id' => $id, 'user_id' => $userId]);
    }

    public function markAllAsRead(int $userId): bool
    {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET is_read = 1 WHERE user_id = :user_id");
        return $stmt->execute(['user_id' => $userId]);
    }

    public function existsRecent(int $userId, string $title, string $type, string $sinceDate): bool
    {
        $stmt = $this->db->prepare("
            SELECT id FROM {$this->table} 
            WHERE user_id = :user_id AND title = :title AND type = :type AND created_at >= :sinceDate 
            LIMIT 1
        ");
        $stmt->execute([
            'user_id'   => $userId,
            'title'     => $title,
            'type'      => $type,
            'sinceDate' => $sinceDate,
        ]);
        return (bool)$stmt->fetch();
    }
}
