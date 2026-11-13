<?php

declare(strict_types=1);

namespace App\Models;

use App\Config\Database;
use App\Config\Env;
use PDO;

/**
 * Model AiInsight – akses tabel ai_insights & ai_rate_limits.
 */
class AiInsight extends BaseModel
{
    protected string $table = 'ai_insights';

    // ─── Insights ────────────────────────────────────────────────

    /**
     * Ambil daftar insight milik pengguna (yang belum di-dismiss).
     */
    public function getForUser(int $userId, int $limit = 10): array
    {
        $db  = Database::getConnection();
        $sql = "SELECT * FROM ai_insights
                WHERE user_id = :uid AND is_dismissed = 0
                ORDER BY created_at DESC
                LIMIT :lim";
        $stmt = $db->prepare($sql);
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Ambil insight terbaru milik pengguna.
     */
    public function getLatestForUser(int $userId): ?array
    {
        $db   = Database::getConnection();
        $stmt = $db->prepare(
            "SELECT * FROM ai_insights WHERE user_id = :uid ORDER BY created_at DESC LIMIT 1"
        );
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Simpan insight baru ke database.
     */
    public function saveInsight(int $userId, string $type, string $title, string $content, float $score = 0.0): int|false
    {
        $db   = Database::getConnection();
        $stmt = $db->prepare(
            "INSERT INTO ai_insights (user_id, insight_type, title, content, score, is_dismissed, created_at)
             VALUES (:uid, :type, :title, :content, :score, 0, NOW())"
        );
        $stmt->bindValue(':uid',     $userId,  PDO::PARAM_INT);
        $stmt->bindValue(':type',    $type,    PDO::PARAM_STR);
        $stmt->bindValue(':title',   $title,   PDO::PARAM_STR);
        $stmt->bindValue(':content', $content, PDO::PARAM_STR);
        $stmt->bindValue(':score',   $score);
        if ($stmt->execute()) {
            return (int)$db->lastInsertId();
        }
        return false;
    }

    /**
     * Tandai insight sebagai dismissed.
     */
    public function dismissInsight(int $id, int $userId): bool
    {
        $db   = Database::getConnection();
        $stmt = $db->prepare(
            "UPDATE ai_insights SET is_dismissed = 1 WHERE id = :id AND user_id = :uid"
        );
        $stmt->bindValue(':id',  $id,     PDO::PARAM_INT);
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        return $stmt->execute() && $stmt->rowCount() > 0;
    }

    // ─── Rate Limiting ────────────────────────────────────────────

    public function checkRateLimit(int $userId): bool
    {
        $maxPerHour = (int) Env::get('AI_MAX_REQUESTS_PER_HOUR', 10);
        $db         = Database::getConnection();
        $stmt = $db->prepare(
            "SELECT requests_count, window_start FROM ai_rate_limits WHERE user_id = :uid"
        );
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        if (!$row) {
            return true;
        }
        if ((time() - strtotime($row['window_start'])) >= 3600) {
            return true;
        }
        return (int)$row['requests_count'] < $maxPerHour;
    }

    public function recordRequest(int $userId): void
    {
        $db = Database::getConnection();
        $stmt = $db->prepare(
            "SELECT id, requests_count, window_start FROM ai_rate_limits WHERE user_id = :uid"
        );
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        if (!$row) {
            $ins = $db->prepare(
                "INSERT INTO ai_rate_limits (user_id, requests_count, window_start)
                 VALUES (:uid, 1, NOW())"
            );
            $ins->bindValue(':uid', $userId, PDO::PARAM_INT);
            $ins->execute();
        } else {
            if ((time() - strtotime($row['window_start'])) >= 3600) {
                $upd = $db->prepare(
                    "UPDATE ai_rate_limits SET requests_count = 1, window_start = NOW() WHERE user_id = :uid"
                );
            } else {
                $upd = $db->prepare(
                    "UPDATE ai_rate_limits SET requests_count = requests_count + 1 WHERE user_id = :uid"
                );
            }
            $upd->bindValue(':uid', $userId, PDO::PARAM_INT);
            $upd->execute();
        }
    }

    public function remainingQuota(int $userId): int
    {
        $maxPerHour = (int) Env::get('AI_MAX_REQUESTS_PER_HOUR', 10);
        $db         = Database::getConnection();
        $stmt = $db->prepare(
            "SELECT requests_count, window_start FROM ai_rate_limits WHERE user_id = :uid"
        );
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        if (!$row) {
            return $maxPerHour;
        }
        if ((time() - strtotime($row['window_start'])) >= 3600) {
            return $maxPerHour;
        }
        return max(0, $maxPerHour - (int)$row['requests_count']);
    }
}
